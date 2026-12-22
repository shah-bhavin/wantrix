<?php

namespace App\Actions\Bots;

use App\Enums\BotNodeType;
use App\Enums\BotTrigger;
use App\Models\BotFlow;
use App\Models\Template;
use App\Support\SafeUrl;
use Illuminate\Validation\ValidationException;

/** Checks the flow the builder page sent (steps as JSON), cleans it, and saves it. */
class SaveBotFlowAction
{
    public function execute(BotFlow $flow, array $data): BotFlow
    {
        $nodes = json_decode($data['nodes'], true);
        if (! is_array($nodes) || ! $nodes) {
            throw ValidationException::withMessages(['nodes' => 'Add at least one step.']);
        }
        if (count($nodes) > 60) {
            throw ValidationException::withMessages(['nodes' => 'A flow can have at most 60 steps.']);
        }

        $ids = array_values(array_filter(array_map(fn ($n) => (string) ($n['id'] ?? ''), $nodes)));
        if (count($ids) !== count($nodes) || count(array_unique($ids)) !== count($ids)) {
            throw ValidationException::withMessages(['nodes' => 'Every step needs its own id.']);
        }
        $ref = fn ($v) => (is_string($v) && in_array($v, $ids, true)) ? $v : null;       // a link to a step that does not exist becomes "end"

        $clean = [];
        foreach ($nodes as $n) {
            $type = BotNodeType::tryFrom($n['type'] ?? '') ?? throw ValidationException::withMessages(['nodes' => 'Unknown step type.']);
            $node = ['id' => (string) $n['id'], 'type' => $type->value];
            $text = trim((string) ($n['text'] ?? ''));

            switch ($type) {
                case BotNodeType::Message:
                    $this->need($text, 'a message step');
                    $node += ['text' => $text, 'next' => $ref($n['next'] ?? null)];
                    break;

                case BotNodeType::Buttons:
                case BotNodeType::ListMenu:
                    $this->need($text, 'a buttons / list step');
                    $max = $type === BotNodeType::Buttons ? 3 : 10;
                    $titleMax = $type === BotNodeType::Buttons ? 20 : 24;
                    $options = [];
                    foreach (array_slice($n['options'] ?? [], 0, $max) as $i => $o) {
                        $title = trim((string) ($o['title'] ?? ''));
                        if ($title === '') {
                            continue;
                        }
                        $options[] = array_filter(['id' => $n['id'].'_o'.($i + 1), 'title' => mb_substr($title, 0, $titleMax),
                            'description' => $type === BotNodeType::ListMenu ? mb_substr((string) ($o['description'] ?? ''), 0, 72) : null,
                            'goto' => $ref($o['goto'] ?? null)], fn ($v) => $v !== null && $v !== '');
                    }
                    if (! $options) {
                        throw ValidationException::withMessages(['nodes' => 'A buttons / list step needs at least one option with a title.']);
                    }
                    $node += ['text' => $text, 'options' => $options];
                    if ($type === BotNodeType::Buttons) {
                        $node['footer'] = mb_substr(trim((string) ($n['footer'] ?? '')), 0, 60);
                    } else {
                        $node['button'] = mb_substr(trim((string) ($n['button'] ?? '')) ?: 'Choose', 0, 20);
                    }
                    break;

                case BotNodeType::Question:
                    $this->need($text, 'a question step');
                    $var = strtolower(trim((string) ($n['var'] ?? '')));
                    if (! preg_match('/^[a-z][a-z0-9_]{0,29}$/', $var)) {
                        throw ValidationException::withMessages(['nodes' => 'A question needs a variable name with small letters, numbers or _ (for example: city).']);
                    }
                    $node += ['text' => $text, 'var' => $var, 'validate' => in_array($n['validate'] ?? '', ['text', 'number', 'email', 'phone'], true) ? $n['validate'] : 'text',
                        'save_to' => in_array($n['save_to'] ?? '', ['', 'name', 'email', 'custom'], true) ? ($n['save_to'] ?? '') : '',
                        'error_text' => trim((string) ($n['error_text'] ?? '')), 'next' => $ref($n['next'] ?? null)];
                    break;

                case BotNodeType::Condition:
                    $node += ['var' => trim((string) ($n['var'] ?? '')), 'op' => in_array($n['op'] ?? '', ['equals', 'not_equals', 'contains', 'greater', 'less', 'filled', 'empty'], true) ? $n['op'] : 'equals',
                        'value' => (string) ($n['value'] ?? ''), 'yes' => $ref($n['yes'] ?? null), 'no' => $ref($n['no'] ?? null)];
                    break;

                case BotNodeType::Tag:
                    $this->need(trim((string) ($n['tag'] ?? '')), 'a tag step');
                    $node += ['tag' => trim((string) $n['tag']), 'next' => $ref($n['next'] ?? null)];
                    break;

                case BotNodeType::Assign:
                    $node += ['user_id' => (int) ($n['user_id'] ?? 0) ?: null, 'next' => $ref($n['next'] ?? null)];
                    break;

                case BotNodeType::Template:
                    $template = Template::find($n['template_id'] ?? 0) ?? throw ValidationException::withMessages(['nodes' => 'Choose an approved template for the template step.']);
                    $vars = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($n['varsText'] ?? ''))), fn ($v) => $v !== ''));
                    $node += ['template_id' => $template->id, 'vars' => $vars, 'next' => $ref($n['next'] ?? null)];
                    break;

                case BotNodeType::Webhook:
                    try {
                        SafeUrl::assertPublic((string) ($n['url'] ?? ''));
                    } catch (\Throwable $e) {
                        throw ValidationException::withMessages(['nodes' => 'Webhook step: '.$e->getMessage()]);
                    }
                    $node += ['url' => $n['url'], 'next' => $ref($n['next'] ?? null)];
                    break;

                case BotNodeType::Handoff:
                    $node += ['text' => $text];
                    break;

                case BotNodeType::End:
                    break;
            }
            $clean[] = $node;
        }

        $trigger = BotTrigger::from($data['trigger']);
        $keywords = array_values(array_filter(array_map('trim', preg_split('/\R|,/', (string) ($data['keywords'] ?? '')))));
        if ($trigger === BotTrigger::Keyword && ! $keywords) {
            throw ValidationException::withMessages(['keywords' => 'Enter at least one keyword.']);
        }

        $flow->fill([
            'name' => $data['name'], 'trigger' => $trigger, 'keywords' => $keywords ?: null, 'match' => $data['match'] ?? 'contains',
            'nodes' => $clean, 'start_node' => $clean[0]['id'],
        ])->save();
        return $flow;
    }

    protected function need(string $value, string $what): void
    {
        if ($value === '') {
            throw ValidationException::withMessages(['nodes' => "Please fill in the text of {$what}."]);
        }
    }
}
