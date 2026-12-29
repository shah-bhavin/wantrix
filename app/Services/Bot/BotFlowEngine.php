<?php

namespace App\Services\Bot;

use App\Enums\BotNodeType;
use App\Enums\BotTrigger;
use App\Enums\ConversationStatus;
use App\Enums\MessageSource;
use App\Enums\MessageType;
use App\Jobs\ResumeBotFlowJob;
use App\Models\BotFlow;
use App\Models\BotSession;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Tag;
use App\Models\Template;
use App\Services\Automation\AutomationEngine;
use App\Services\Whatsapp\CloudApi;
use App\Services\Whatsapp\CloudApiException;
use App\Services\Whatsapp\MessageSender;
use App\Services\Whatsapp\SendBlockedException;
use App\Support\Phone;
use App\Support\SafeUrl;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Runs chatbot flows (like AiSensy / WATI).
 *
 * A flow is a list of steps. The bot runs steps one after another until it reaches a step that needs an
 * answer (buttons, list, question). It then WAITS. When the customer answers, the flow continues from there.
 * A "Wait" step pauses the flow and a queue job continues it later.
 * Where the customer is inside a flow is remembered in bot_sessions.
 */
class BotFlowEngine
{
    protected const MAX_STEPS = 25;      // safety: a mistake in a flow can never loop forever
    protected const MAX_JUMPS = 5;       // safety: flows that jump to each other

    protected int $jumps = 0;

    public function __construct(protected MessageSender $sender, protected AutomationEngine $texts) {}

    /** Returns true when the bot handled this message (so automations and the AI bot stay quiet). */
    public function handleInbound(Message $message, bool $isNewContact): bool
    {
        $conversation = Conversation::with('contact', 'account')->find($message->conversation_id);
        if (! $conversation || ! $conversation->bot_enabled || $message->type === MessageType::Reaction) {
            return false;
        }

        $text = trim((string) $message->body);
        $tapped = in_array($message->type, [MessageType::Interactive, MessageType::Button], true);
        $replyId = $tapped ? data_get($message->payload, 'id') : null;     // filled when the customer tapped a button or list row

        $session = BotSession::where('conversation_id', $conversation->id)->first();
        $waiting = $session && $session->status === 'waiting' && $session->updated_at->gt(now()->subHours(24));

        // 1) A keyword can start (or restart) a flow at any time, unless the customer just tapped one of our buttons.
        if (! $replyId && $text !== '' && ($flow = $this->flowForKeyword($text))) {
            return $this->start($flow, $conversation);
        }

        // 2) The customer is answering the bot.
        if ($waiting) {
            return $this->answer($session, $conversation, $message);
        }

        // 3) Outside working hours (once every 6 hours per chat).
        if (($flow = $this->outsideHoursFlow()) && ! $this->recentlyHandled($conversation, 6)) {
            return $this->start($flow, $conversation);
        }

        // 4) A brand-new customer.
        if ($isNewContact && ($flow = $this->flowFor(BotTrigger::FirstMessage))) {
            return $this->start($flow, $conversation);
        }

        // 5) Default reply when nothing else matched (at most once every 12 hours per chat).
        if (($flow = $this->flowFor(BotTrigger::Default)) && ! $this->recentlyHandled($conversation, 12)) {
            return $this->start($flow, $conversation);
        }
        return false;
    }

    /** Starts a chatbot on purpose (used by Meta ad rules: "when someone comes from this ad, start this chatbot"). */
    public function startFlowFor(int $flowId, Conversation $c): bool
    {
        $flow = BotFlow::where('is_active', true)->find($flowId);
        return $flow ? $this->start($flow, $c) : false;
    }

    /** Called by the queue after a "Wait" step. */
    public function resume(BotSession $session): void
    {
        $conversation = Conversation::with('contact', 'account')->find($session->conversation_id);
        $flow = BotFlow::find($session->bot_flow_id);
        if (! $conversation || ! $flow || ! $flow->is_active || ! $conversation->bot_enabled || ! $session->current_node) {
            $session->update(['status' => 'finished']);
            return;
        }
        $this->run($flow, $session, $conversation, $session->current_node);
    }

    // ---------------------------------------------------------------- finding flows

    protected function flowFor(BotTrigger $trigger): ?BotFlow
    {
        return BotFlow::where('is_active', true)->where('trigger', $trigger->value)->orderBy('id')->first();
    }

    protected function outsideHoursFlow(): ?BotFlow
    {
        foreach (BotFlow::where('is_active', true)->where('trigger', BotTrigger::OutsideHours->value)->orderBy('id')->get() as $flow) {
            $start = Carbon::parse($flow->settings['start'] ?? '09:00');
            $end = Carbon::parse($flow->settings['end'] ?? '18:00');
            if (! now()->between($start, $end)) {
                return $flow;
            }
        }
        return null;
    }

    protected function flowForKeyword(string $text): ?BotFlow
    {
        $text = mb_strtolower($text);
        foreach (BotFlow::where('is_active', true)->where('trigger', BotTrigger::Keyword->value)->orderBy('id')->get() as $flow) {
            foreach ($flow->keywords ?? [] as $keyword) {
                $keyword = mb_strtolower(trim($keyword));
                if ($keyword === '') {
                    continue;
                }
                $hit = match ($flow->match) {
                    'exact' => $text === $keyword,
                    'starts_with' => str_starts_with($text, $keyword),
                    default => str_contains($text, $keyword),
                };
                if ($hit) {
                    return $flow;
                }
            }
        }
        return null;
    }

    protected function recentlyHandled(Conversation $c, int $hours): bool
    {
        return BotSession::where('conversation_id', $c->id)->where('updated_at', '>', now()->subHours($hours))->exists();
    }

    // ---------------------------------------------------------------- running

    protected function start(BotFlow $flow, Conversation $c): bool
    {
        $first = $flow->startNode();
        if (! $first) {
            return false;
        }
        $flow->increment('run_count');
        $session = BotSession::updateOrCreate(['conversation_id' => $c->id],
            ['bot_flow_id' => $flow->id, 'current_node' => $first['id'], 'variables' => [], 'status' => 'running']);
        $this->run($flow, $session, $c, $first['id']);
        return true;
    }

    /** The customer replied while the bot was waiting. */
    protected function answer(BotSession $session, Conversation $c, Message $message): bool
    {
        $flow = BotFlow::find($session->bot_flow_id);
        $node = $flow && $flow->is_active && $session->current_node ? $flow->node($session->current_node) : null;
        if (! $node) {
            $session->update(['status' => 'finished']);
            return false;
        }

        $vars = $session->variables ?? [];
        $type = BotNodeType::tryFrom($node['type'] ?? '');
        $next = null;

        try {
            if ($type === BotNodeType::Buttons || $type === BotNodeType::ListMenu) {
                $option = $this->chosenOption($node['options'] ?? [], $message);
                if (! $option) {                                          // not one of our options: ask again
                    $this->say($c, 'Sorry, please choose one of the options below.');
                    $this->prompt($type, $node, $c, $vars);
                    return true;
                }
                $vars['last_choice'] = $option['title'];
                $next = $option['goto'] ?? null;
            } elseif ($type === BotNodeType::Question) {
                $value = trim((string) $message->body);
                if (! $this->isValid($node['validate'] ?? 'text', $value, $c)) {
                    $this->say($c, ($node['error_text'] ?? '') ?: "That doesn't look right. Please try again.");
                    return true;
                }
                $vars[$node['var']] = $value;
                $this->saveAnswer($node['save_to'] ?? '', $node['var'], $value, $c);
                $next = $node['next'] ?? null;
            }
        } catch (SendBlockedException|CloudApiException $e) {
            Log::warning('Bot reply failed: '.$e->getMessage());
            return true;
        }

        $session->update(['variables' => $vars]);
        $this->run($flow, $session, $c, $next);
        return true;
    }

    /** Runs steps from $nodeId until the flow ends, pauses, or a step needs an answer. */
    protected function run(BotFlow $flow, BotSession $session, Conversation $c, ?string $nodeId): void
    {
        $vars = $session->variables ?? [];

        for ($steps = 0; $nodeId && $steps < self::MAX_STEPS; $steps++) {
            $node = $flow->node($nodeId);
            if (! $node) {
                break;
            }
            $type = BotNodeType::tryFrom($node['type'] ?? '');

            // Wait: stop now, a queue job continues the flow later.
            if ($type === BotNodeType::Delay) {
                $next = $node['next'] ?? null;
                if ($next) {
                    $session->update(['current_node' => $next, 'variables' => $vars, 'status' => 'delayed']);
                    ResumeBotFlowJob::dispatch($session->vendor_id, $session->id, $next)->delay(now()->addMinutes(max(1, min(1440, (int) ($node['minutes'] ?? 1)))));
                    return;
                }
                break;
            }

            // Jump to another chatbot: that chatbot takes over this chat.
            if ($type === BotNodeType::GoTo) {
                $target = BotFlow::where('is_active', true)->find($node['flow_id'] ?? 0);
                if ($target && ++$this->jumps <= self::MAX_JUMPS) {
                    $session->update(['variables' => $vars]);
                    $this->start($target, $c);
                    return;
                }
                break;
            }

            try {
                [$next, $wait] = $this->execute($type, $node, $c, $vars);
            } catch (SendBlockedException|CloudApiException $e) {
                Log::warning("Bot flow {$flow->id}, step {$nodeId} failed: ".$e->getMessage());
                break;
            }
            if ($wait) {
                $session->update(['current_node' => $nodeId, 'variables' => $vars, 'status' => 'waiting']);
                return;
            }
            $nodeId = $next;
        }
        $session->update(['current_node' => null, 'variables' => $vars, 'status' => 'finished']);
    }

    /** @return array{0: ?string, 1: bool} [next step id, should we wait for the customer] */
    protected function execute(?BotNodeType $type, array $node, Conversation $c, array &$vars): array
    {
        $next = $node['next'] ?? null;

        switch ($type) {
            case BotNodeType::Message:
                $this->say($c, $this->fill($node['text'] ?? '', $c, $vars));
                return [$next, false];

            case BotNodeType::Media:
                $this->sender->media($c, MessageType::from($node['media_type'] ?? 'image'), $this->fill($node['url'] ?? '', $c, $vars),
                    $this->fill($node['caption'] ?? '', $c, $vars) ?: null, $node['filename'] ?? null, MessageSource::Bot);
                return [$next, false];

            case BotNodeType::Buttons:
            case BotNodeType::ListMenu:
            case BotNodeType::Question:
                $this->prompt($type, $node, $c, $vars);
                return [null, true];

            case BotNodeType::Condition:
                return [$this->passes($node, $c, $vars) ? ($node['yes'] ?? null) : ($node['no'] ?? null), false];

            case BotNodeType::SetVariable:
                $value = $this->fill((string) ($node['value'] ?? ''), $c, $vars);
                $vars[$node['var']] = $value;
                $this->saveAnswer($node['save_to'] ?? '', $node['var'], $value, $c);
                return [$next, false];

            case BotNodeType::Api:
                return [$this->callApi($node, $c, $vars) ? $next : ($node['error_next'] ?? null), false];

            case BotNodeType::Tag:
                if (! empty($node['tag'])) {
                    $c->contact->tags()->syncWithoutDetaching([Tag::firstOrCreate(['name' => $node['tag']])->id]);
                }
                return [$next, false];

            case BotNodeType::Assign:
                $c->update(['assigned_to' => $node['user_id'] ?: null]);
                return [$next, false];

            case BotNodeType::Template:
                if ($template = Template::find($node['template_id'] ?? 0)) {
                    $values = array_map(fn ($v) => $this->fill((string) $v, $c, $vars), $node['vars'] ?? []);
                    $this->sender->template($c, $template, $values, MessageSource::Bot);
                }
                return [$next, false];

            case BotNodeType::Webhook:
                try {
                    SafeUrl::assertPublic($node['url'] ?? '');
                    Http::timeout(10)->withoutRedirecting()->post($node['url'], [
                        'conversation_id' => $c->id, 'wa_id' => $c->contact->wa_id, 'name' => $c->contact->name, 'answers' => $vars,
                    ]);
                } catch (Throwable $e) {
                    Log::warning('Bot webhook failed: '.$e->getMessage());
                }
                return [$next, false];

            case BotNodeType::Handoff:
                if (! empty($node['text'])) {
                    $this->say($c, $this->fill($node['text'], $c, $vars));
                }
                $c->update(['bot_enabled' => false, 'status' => ConversationStatus::Pending]);   // a person takes over
                return [null, false];

            default:                                                                              // End, or an unknown step
                return [null, false];
        }
    }

    /**
     * "Call an API" step: asks your server a question and saves parts of the answer as variables.
     * Example: GET https://shop.com/api/orders/{{order_id}}  with map  "order_status = data.status".
     */
    protected function callApi(array $node, Conversation $c, array &$vars): bool
    {
        try {
            $url = $this->fill($node['url'] ?? '', $c, $vars);
            SafeUrl::assertPublic($url);

            $request = Http::timeout(10)->withoutRedirecting()->acceptJson();
            if (! empty($node['header_name'])) {
                $request = $request->withHeaders([$node['header_name'] => $this->fill((string) ($node['header_value'] ?? ''), $c, $vars)]);
            }
            $response = strtoupper($node['method'] ?? 'GET') === 'POST'
                ? $request->withBody($this->fill((string) (($node['body'] ?? '') ?: '{}'), $c, $vars), 'application/json')->post($url)
                : $request->get($url);

            $vars['api_status'] = (string) $response->status();
            if (! $response->successful()) {
                return false;
            }
            $json = $response->json() ?? [];
            foreach ($node['map'] ?? [] as $row) {
                $value = data_get($json, $row['path']);
                $vars[$row['var']] = is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE);
            }
            return true;
        } catch (Throwable $e) {
            Log::warning('Bot API step failed: '.$e->getMessage());
            $vars['api_status'] = 'error';
            return false;
        }
    }

    // ---------------------------------------------------------------- sending

    protected function say(Conversation $c, string $text): void
    {
        if (trim($text) !== '') {
            $this->sender->text($c, $text, MessageSource::Bot);
        }
    }

    /** Sends buttons, a list menu, or a plain question. */
    protected function prompt(BotNodeType $type, array $node, Conversation $c, array $vars): void
    {
        $text = $this->fill($node['text'] ?? '', $c, $vars);
        $to = $c->contact->wa_id;
        $options = $node['options'] ?? [];

        if ($type === BotNodeType::Buttons) {
            $this->sender->interactive($c, $text."\n".implode('  |  ', array_column($options, 'title')),
                CloudApi::buttonsPayload($to, $text, $options, $node['footer'] ?? null), ['options' => $options]);
        } elseif ($type === BotNodeType::ListMenu) {
            $this->sender->interactive($c, $text."\n".implode('  |  ', array_column($options, 'title')),
                CloudApi::listPayload($to, $text, $node['button'] ?? 'Choose', $options), ['options' => $options]);
        } else {
            $this->say($c, $text);
        }
    }

    // ---------------------------------------------------------------- helpers

    /** Which button / list row did the customer choose? By id, by typed title, or by typed number (1, 2, 3). */
    protected function chosenOption(array $options, Message $message): ?array
    {
        $id = in_array($message->type, [MessageType::Interactive, MessageType::Button], true) ? data_get($message->payload, 'id') : null;
        $typed = mb_strtolower(trim((string) $message->body));

        foreach ($options as $i => $option) {
            if (($id !== null && (string) $option['id'] === (string) $id)
                || mb_strtolower(trim($option['title'])) === $typed || (string) ($i + 1) === $typed) {
                return $option;
            }
        }
        return null;
    }

    protected function isValid(string $rule, string $value, Conversation $c): bool
    {
        return match ($rule) {
            'number' => is_numeric($value),
            'email' => (bool) filter_var($value, FILTER_VALIDATE_EMAIL),
            'phone' => Phone::normalize($value, $c->account->vendor->default_country_code) !== null,
            'date' => strtotime($value) !== false,
            default => $value !== '',
        };
    }

    /** Copy an answer to the customer's contact record, so it shows in Contacts. */
    protected function saveAnswer(string $target, string $var, string $value, Conversation $c): void
    {
        $contact = $c->contact;
        match ($target) {
            'name' => $contact->update(['name' => $value]),
            'email' => $contact->update(['email' => $value]),
            'custom' => $contact->update(['custom_fields' => array_merge($contact->custom_fields ?? [], [$var => $value])]),
            default => null,
        };
    }

    protected function passes(array $node, Conversation $c, array $vars): bool
    {
        $name = $node['var'] ?? '';
        $actual = (string) match ($name) { 'name' => $c->contact->name, 'phone' => $c->contact->wa_id, default => $vars[$name] ?? '' };
        $wanted = (string) ($node['value'] ?? '');

        return match ($node['op'] ?? 'equals') {
            'not_equals' => mb_strtolower($actual) !== mb_strtolower($wanted),
            'contains' => str_contains(mb_strtolower($actual), mb_strtolower($wanted)),
            'greater' => is_numeric($actual) && (float) $actual > (float) $wanted,
            'less' => is_numeric($actual) && (float) $actual < (float) $wanted,
            'filled' => $actual !== '',
            'empty' => $actual === '',
            default => mb_strtolower($actual) === mb_strtolower($wanted),
        };
    }

    /** {{name}}, {{first_name}}, {{phone}} and every answer the customer gave, e.g. {{city}}. */
    protected function fill(string $text, Conversation $c, array $vars): string
    {
        $text = $this->texts->fill($text, $c);
        foreach ($vars as $key => $value) {
            $text = str_replace('{{'.$key.'}}', (string) $value, $text);
        }
        return $text;
    }
}
