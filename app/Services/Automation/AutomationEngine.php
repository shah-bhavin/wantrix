<?php

namespace App\Services\Automation;

use App\Enums\AutomationAction;
use App\Enums\AutomationCondition;
use App\Enums\AutomationTrigger;
use App\Enums\ConversationStatus;
use App\Enums\MessageSource;
use App\Jobs\ResumeAutomationJob;
use App\Models\Automation;
use App\Models\Conversation;
use App\Models\Deal;
use App\Models\Message;
use App\Models\Pipeline;
use App\Models\Tag;
use App\Models\Template;
use App\Services\Whatsapp\MessageSender;
use App\Support\SafeUrl;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Runs "When ... only if ... do ..." rules.
 *  Trigger    -> what starts it (a keyword, a new contact, any message)
 *  Conditions -> extra checks (has tag, working hours)
 *  Actions    -> what to do, step by step (a Wait step pauses and continues later)
 */
class AutomationEngine
{
    public function __construct(protected MessageSender $sender) {}

    /** Returns true when the AI bot should stay quiet for this message. */
    public function handleInbound(Message $message, bool $isNewContact): bool
    {
        $conversation = Conversation::with('contact', 'account')->find($message->conversation_id);
        if (! $conversation) {
            return false;
        }

        $silenceBot = false;
        foreach (Automation::where('is_active', true)->get() as $automation) {
            if (! $this->triggerMatches($automation, $message, $isNewContact) || ! $this->conditionsPass($automation, $conversation)) {
                continue;
            }
            $automation->increment('run_count');
            $this->run($automation, $conversation, 0);

            if ($automation->trigger === AutomationTrigger::Keyword || ($automation->trigger_config['stop_bot'] ?? false)) {
                $silenceBot = true;
            }
        }
        return $silenceBot;
    }

    /** Runs the action list starting at step $from. Used again after a Wait. */
    public function run(Automation $automation, Conversation $conversation, int $from): void
    {
        $steps = array_values($automation->actions ?? []);

        for ($i = $from; $i < count($steps); $i++) {
            $step = $steps[$i];
            try {
                if (AutomationAction::tryFrom($step['type'] ?? '') === AutomationAction::Wait) {
                    ResumeAutomationJob::dispatch($automation->vendor_id, $automation->id, $conversation->id, $i + 1)
                        ->delay(now()->addMinutes(max(1, (int) ($step['minutes'] ?? 1))));
                    return;
                }
                $this->perform($step, $conversation);
            } catch (Throwable $e) {
                Log::warning("Automation {$automation->id}, step {$i} failed: ".$e->getMessage());
            }
        }
    }

    // ---------------------------------------------------------------- trigger & conditions

    protected function triggerMatches(Automation $a, Message $m, bool $isNewContact): bool
    {
        return match ($a->trigger) {
            AutomationTrigger::NewContact => $isNewContact,
            AutomationTrigger::AnyMessage => true,
            AutomationTrigger::Keyword => $this->keywordMatches($a->trigger_config ?? [], (string) $m->body),
        };
    }

    protected function keywordMatches(array $config, string $text): bool
    {
        $text = mb_strtolower(trim($text));
        foreach ($config['keywords'] ?? [] as $keyword) {
            $keyword = mb_strtolower(trim($keyword));
            if ($keyword === '') {
                continue;
            }
            $hit = match ($config['match'] ?? 'contains') {
                'exact' => $text === $keyword,
                'starts_with' => str_starts_with($text, $keyword),
                default => str_contains($text, $keyword),
            };
            if ($hit) {
                return true;
            }
        }
        return false;
    }

    protected function conditionsPass(Automation $a, Conversation $c): bool
    {
        foreach ($a->conditions ?? [] as $cond) {
            $passes = match (AutomationCondition::tryFrom($cond['type'] ?? '')) {
                AutomationCondition::HasTag => $c->contact->tags()->where('name', $cond['value'] ?? '')->exists(),
                AutomationCondition::NotHasTag => ! $c->contact->tags()->where('name', $cond['value'] ?? '')->exists(),
                AutomationCondition::WithinHours => $this->insideHours($cond),
                AutomationCondition::OutsideHours => ! $this->insideHours($cond),
                default => true,
            };
            if (! $passes) {
                return false;
            }
        }
        return true;
    }

    protected function insideHours(array $cond): bool
    {
        return now()->between(Carbon::parse($cond['start'] ?? '09:00'), Carbon::parse($cond['end'] ?? '18:00'));
    }

    // ---------------------------------------------------------------- actions

    protected function perform(array $step, Conversation $c): void
    {
        $contact = $c->contact;

        switch (AutomationAction::tryFrom($step['type'] ?? '')) {
            case AutomationAction::SendText:
                $this->sender->text($c, $this->fill((string) ($step['text'] ?? ''), $c), MessageSource::Automation);
                break;
            case AutomationAction::SendTemplate:
                $template = Template::findOrFail($step['template_id']);
                $vars = array_map(fn ($v) => $this->fill((string) $v, $c), $step['vars'] ?? []);
                $this->sender->template($c, $template, $vars, MessageSource::Automation);
                break;
            case AutomationAction::AddTag:
                $contact->tags()->syncWithoutDetaching([Tag::firstOrCreate(['name' => $step['tag']])->id]);
                break;
            case AutomationAction::RemoveTag:
                if ($tag = Tag::where('name', $step['tag'])->first()) {
                    $contact->tags()->detach($tag->id);
                }
                break;
            case AutomationAction::Assign:
                $c->update(['assigned_to' => $step['user_id'] ?: null]);
                break;
            case AutomationAction::Close:
                $c->update(['status' => ConversationStatus::Closed]);
                break;
            case AutomationAction::EnableBot:
                $c->update(['bot_enabled' => true, 'bot_replies_count' => 0]);
                break;
            case AutomationAction::DisableBot:
                $c->update(['bot_enabled' => false, 'status' => ConversationStatus::Pending]);
                break;
            case AutomationAction::CreateDeal:
                $pipeline = Pipeline::with('stages')->find($step['pipeline_id'] ?? 0) ?? Pipeline::with('stages')->first();
                if ($pipeline?->stages->first()) {
                    Deal::create(['pipeline_id' => $pipeline->id, 'stage_id' => $pipeline->stages->first()->id, 'contact_id' => $contact->id,
                        'conversation_id' => $c->id, 'title' => $this->fill((string) ($step['title'] ?? 'New deal'), $c), 'value' => (float) ($step['value'] ?? 0)]);
                }
                break;
            case AutomationAction::Webhook:
                SafeUrl::assertPublic($step['url']);
                Http::timeout(10)->withoutRedirecting()->post($step['url'], ['conversation_id' => $c->id, 'wa_id' => $contact->wa_id, 'name' => $contact->name]);
                break;
            default:
                break;
        }
    }

    /** Replaces {{name}}, {{first_name}} and {{phone}} in a text. */
    public function fill(string $text, Conversation $c): string
    {
        $name = $c->contact->name ?: 'there';
        return strtr($text, ['{{name}}' => $name, '{{first_name}}' => explode(' ', trim($name))[0], '{{phone}}' => $c->contact->wa_id]);
    }
}
