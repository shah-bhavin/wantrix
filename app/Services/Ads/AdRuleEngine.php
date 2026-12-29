<?php

namespace App\Services\Ads;

use App\Enums\AdAppliesTo;
use App\Enums\AdAssignMode;
use App\Enums\AdCustomerAction;
use App\Enums\MessageSource;
use App\Jobs\SendAdReplyJob;
use App\Jobs\SendCapiEventJob;
use App\Models\AdLead;
use App\Models\AdReferral;
use App\Models\AdRule;
use App\Models\Conversation;
use App\Models\Deal;
use App\Models\Message;
use App\Models\Pipeline;
use App\Models\Tag;
use App\Models\Template;
use App\Models\User;
use App\Services\Automation\AutomationEngine;
use App\Services\Bot\BotFlowEngine;
use App\Services\Whatsapp\MessageSender;
use App\Support\AdMatcher;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * "When someone comes from a Meta ad, do this."
 *
 * The first matching rule (lowest priority number first) runs these parts, each one safe on its own
 * (if the message fails, the tag, the assignment and the team alert still happen):
 *   tag  ->  assign  ->  deal  ->  message to the CUSTOMER  ->  alert for YOUR TEAM  ->  tell Meta (Conversions API)
 */
class AdRuleEngine
{
    /** The reason the last step failed, so the lead list can show it. */
    public ?string $lastError = null;

    public function __construct(
        protected MessageSender $sender,
        protected BotFlowEngine $bots,
        protected AutomationEngine $texts,
        protected AdTeamNotifier $team,
    ) {}

    /** Click-to-WhatsApp: a customer messaged you from an ad. Returns true when a rule replied (so other bots stay quiet). */
    public function handleReferral(AdReferral $ref, Conversation $c, Message $message, bool $isNewContact): bool
    {
        $rule = $this->pickRule(AdAppliesTo::ClickToWhatsapp, [
            'ad_id' => $ref->source_id, 'headline' => $ref->headline, 'body' => $ref->body, 'message' => $message->body,
        ], $c, $isNewContact, $ref->id, null);
        if (! $rule) {
            return false;
        }

        $ref->update(['rule_id' => $rule->id, 'handled_at' => now()]);
        $this->run($rule, $c, $this->vars($c, $ref->headline, $ref->source_id, null, []), $ref);

        return $rule->customer_action !== AdCustomerAction::None;
    }

    /** Lead form: a new lead arrived (the customer is already a contact now). */
    public function handleLead(AdLead $lead, Conversation $c, bool $isNewContact): ?AdRule
    {
        $rule = $this->pickRule(AdAppliesTo::LeadForm, ['form_id' => $lead->form_id, 'ad_id' => $lead->ad_id, 'headline' => $lead->ad_name], $c, $isNewContact, null, $lead->id);
        if (! $rule) {
            return null;
        }

        $lead->update(['rule_id' => $rule->id]);
        $this->run($rule, $c, $this->vars($c, $lead->ad_name, $lead->ad_id, $lead->campaign_name, $lead->answers ?? []), null);
        return $rule;
    }

    // ---------------------------------------------------------------- choosing the rule

    protected function pickRule(AdAppliesTo $kind, array $data, Conversation $c, bool $isNew, ?int $exceptReferral, ?int $exceptLead): ?AdRule
    {
        $now = now()->format('H:i');

        foreach (AdRule::where('is_active', true)->where('applies_to', $kind->value)->orderBy('priority')->orderBy('id')->get() as $rule) {
            if (! AdMatcher::inHours($rule->active_from, $rule->active_to, $now)) continue;
            if ($rule->only_new_contacts && ! $isNew) continue;
            if (! AdMatcher::matches($rule->match_type->value, $rule->match_value, $data)) continue;
            if ($this->inCooldown($rule, $kind, $c->contact_id, $exceptReferral, $exceptLead)) continue;
            return $rule;
        }
        return null;
    }

    /** The same person does not get the same rule again and again (for example when they click the ad twice). */
    protected function inCooldown(AdRule $rule, AdAppliesTo $kind, int $contactId, ?int $exceptReferral, ?int $exceptLead): bool
    {
        if ($rule->cooldown_hours <= 0) {
            return false;
        }
        $since = now()->subHours($rule->cooldown_hours);

        return $kind === AdAppliesTo::ClickToWhatsapp
            ? AdReferral::where('contact_id', $contactId)->where('rule_id', $rule->id)->where('handled_at', '>', $since)->when($exceptReferral, fn ($q) => $q->where('id', '!=', $exceptReferral))->exists()
            : AdLead::where('contact_id', $contactId)->where('rule_id', $rule->id)->where('created_at', '>', $since)->when($exceptLead, fn ($q) => $q->where('id', '!=', $exceptLead))->exists();
    }

    // ---------------------------------------------------------------- doing the work

    protected function run(AdRule $rule, Conversation $c, array $vars, ?AdReferral $ref): void
    {
        $this->lastError = null;
        $rule->increment('runs_count');

        $this->safely(fn () => $this->tag($rule, $c));
        $this->safely(fn () => $this->assign($rule, $c));
        $this->safely(fn () => $this->deal($rule, $c));

        if ($rule->customer_action !== AdCustomerAction::None) {
            if ($rule->delay_seconds > 0) {
                SendAdReplyJob::dispatch($c->vendor_id, $rule->id, $c->id, $vars)->delay(now()->addSeconds($rule->delay_seconds));
            } else {
                $this->safely(fn () => $this->message($rule, $c, $vars));
            }
        }

        if ($rule->team_alert) {
            $this->safely(fn () => $this->team->alert($rule, $c, $vars));
        }

        if ($rule->capi_event && $ref?->ctwa_clid) {
            SendCapiEventJob::dispatch($c->vendor_id, $c->id, $rule->capi_event);
        }
    }

    /** The message to the customer. Public because the delayed job calls it too. */
    public function message(AdRule $rule, Conversation $c, array $vars): void
    {
        match ($rule->customer_action) {
            AdCustomerAction::Text => $this->sender->text($c, $this->fill((string) $rule->customer_text, $c, $vars), MessageSource::Bot),
            AdCustomerAction::Bot => $this->bots->startFlowFor((int) $rule->bot_flow_id, $c),
            AdCustomerAction::Template => $this->template($rule->template, $rule->template_vars ?? [], $c, $vars),
            default => null,
        };
    }

    protected function template(?Template $template, array $values, Conversation $c, array $vars): void
    {
        if ($template) {
            $filled = array_map(fn ($v) => $this->fill((string) $v, $c, $vars), $values);
            $this->sender->template($c, $template, AdMatcher::fitVars($filled, $template->variableCount()), MessageSource::Bot);
        }
    }

    protected function tag(AdRule $rule, Conversation $c): void
    {
        $names = array_filter([$rule->applies_to === AdAppliesTo::LeadForm ? 'meta-lead' : 'meta-ad', $rule->tag]);
        $ids = array_map(fn ($n) => Tag::firstOrCreate(['name' => $n])->id, $names);
        $c->contact->tags()->syncWithoutDetaching($ids);
    }

    protected function assign(AdRule $rule, Conversation $c): void
    {
        $userId = match ($rule->assign_mode) {
            AdAssignMode::User => $rule->assign_user_id,
            AdAssignMode::RoundRobin => AdMatcher::nextInPool(User::where('vendor_id', $c->vendor_id)->whereIn('id', $rule->assign_pool ?? [])->pluck('id')->all(), $rule->last_assigned_user_id),
            default => null,
        };
        if ($userId) {
            $c->update(['assigned_to' => $userId]);
            $rule->update(['last_assigned_user_id' => $userId]);
        }
    }

    protected function deal(AdRule $rule, Conversation $c): void
    {
        $pipeline = $rule->create_deal && $rule->pipeline_id ? Pipeline::with('stages')->find($rule->pipeline_id) : null;
        if ($pipeline && $pipeline->stages->isNotEmpty()) {
            Deal::firstOrCreate(['conversation_id' => $c->id, 'pipeline_id' => $pipeline->id],
                ['stage_id' => $pipeline->stages->first()->id, 'contact_id' => $c->contact_id, 'title' => $c->contact->label().' (Meta ad)', 'value' => 0]);
        }
    }

    // ---------------------------------------------------------------- helpers

    protected function vars(Conversation $c, ?string $headline, ?string $adId, ?string $campaign, array $answers): array
    {
        return $answers + ['ad_headline' => (string) $headline, 'ad_id' => (string) $adId, 'campaign' => (string) $campaign];
    }

    /** {{name}}, {{first_name}}, {{phone}}, {{ad_headline}}, {{campaign}} and every lead-form answer, for example {{city}}. */
    protected function fill(string $text, Conversation $c, array $vars): string
    {
        $text = $this->texts->fill($text, $c);
        foreach ($vars as $key => $value) {
            $text = str_replace('{{'.$key.'}}', (string) $value, $text);
        }
        return $text;
    }

    protected function safely(callable $step): void
    {
        try {
            $step();
        } catch (Throwable $e) {
            $this->lastError = $e->getMessage();
            Log::warning('Meta ad rule step failed: '.$e->getMessage());
        }
    }
}
