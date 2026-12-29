<?php

namespace App\Actions\Ads;

use App\Enums\AdAppliesTo;
use App\Enums\AdAssignMode;
use App\Enums\AdCustomerAction;
use App\Models\AdRule;
use App\Models\User;
use App\Support\AdMatcher;
use App\Support\Phone;
use Illuminate\Validation\ValidationException;

/** Checks a rule from the form, cleans it, and saves it. The checks are the ones that save people from silent failures. */
class SaveAdRuleAction
{
    public const EVENTS = ['LeadSubmitted', 'Purchase', 'ViewContent'];

    public function execute(AdRule $rule, array $d, ?string $countryCode): AdRule
    {
        $applies = AdAppliesTo::from($d['applies_to']);
        $action = AdCustomerAction::from($d['customer_action']);
        $assign = AdAssignMode::from($d['assign_mode']);

        if ($applies === AdAppliesTo::LeadForm && in_array($action, [AdCustomerAction::Text, AdCustomerAction::Bot], true)) {
            $this->fail('customer_action', 'A lead form customer has not messaged you yet, so WhatsApp only allows an approved template message for them.');
        }
        match ($action) {
            AdCustomerAction::Text => empty(trim((string) ($d['customer_text'] ?? ''))) && $this->fail('customer_text', 'Write the message the customer should get.'),
            AdCustomerAction::Bot => empty($d['bot_flow_id']) && $this->fail('bot_flow_id', 'Choose the chatbot to start.'),
            AdCustomerAction::Template => empty($d['template_id']) && $this->fail('template_id', 'Choose an approved template.'),
            default => null,
        };

        // team alert
        $channels = array_values(array_intersect($d['team_channels'] ?? [], ['whatsapp', 'email']));
        $emails = AdMatcher::list($d['team_emails'] ?? '');
        foreach ($emails as $email) {
            filter_var($email, FILTER_VALIDATE_EMAIL) || $this->fail('team_emails', "{$email} is not a valid email.");
        }
        $numbers = array_values(array_filter(array_map(fn ($n) => Phone::normalize($n, $countryCode), AdMatcher::list($d['team_numbers'] ?? ''))));
        if (! empty($d['team_alert'])) {
            $channels || $this->fail('team_channels', 'Choose how your team should be told (WhatsApp, email or both).');
            in_array('whatsapp', $channels, true) && ! $numbers && $this->fail('team_numbers', 'Add at least one team phone number.');
        }

        // CRM
        $pool = array_values(array_filter(array_map('intval', $d['assign_pool'] ?? [])));
        $assign === AdAssignMode::User && empty($d['assign_user_id']) && $this->fail('assign_user_id', 'Choose the person to assign to.');
        $assign === AdAssignMode::RoundRobin && count($pool) < 2 && $this->fail('assign_pool', 'Round robin needs at least two people.');
        ! empty($d['create_deal']) && empty($d['pipeline_id']) && $this->fail('pipeline_id', 'Choose the pipeline for the deal.');

        $event = $d['capi_event'] ?? null;
        if ($event && ! in_array($event, self::EVENTS, true)) {
            $this->fail('capi_event', 'Unknown Meta event.');
        }
        if ($event && $applies === AdAppliesTo::LeadForm) {
            $event = null;                      // Meta links conversions to Click-to-WhatsApp clicks, not to lead forms
        }

        $vars = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($d['template_vars'] ?? ''))), fn ($v) => $v !== ''));

        $rule->fill([
            'name' => $d['name'], 'applies_to' => $applies, 'priority' => (int) ($d['priority'] ?? 100), 'is_active' => ! empty($d['is_active']),
            'match_type' => $d['match_type'], 'match_value' => $d['match_value'] ?? null, 'only_new_contacts' => ! empty($d['only_new_contacts']),
            'cooldown_hours' => (int) ($d['cooldown_hours'] ?? 24), 'active_from' => $d['active_from'] ?? null, 'active_to' => $d['active_to'] ?? null,
            'customer_action' => $action, 'customer_text' => $d['customer_text'] ?? null, 'bot_flow_id' => $d['bot_flow_id'] ?: null,
            'template_id' => $d['template_id'] ?: null, 'template_vars' => $vars, 'delay_seconds' => (int) ($d['delay_seconds'] ?? 0),
            'team_alert' => ! empty($d['team_alert']), 'team_channels' => $channels, 'team_template_id' => $d['team_template_id'] ?: null,
            'team_numbers' => $numbers, 'team_emails' => $emails,
            'assign_mode' => $assign, 'assign_user_id' => $assign === AdAssignMode::User ? (int) $d['assign_user_id'] : null,
            'assign_pool' => $assign === AdAssignMode::RoundRobin ? array_values(array_intersect($pool, User::where('vendor_id', auth()->user()->vendor_id)->pluck('id')->all())) : [],
            'tag' => trim((string) ($d['tag'] ?? '')) ?: null, 'create_deal' => ! empty($d['create_deal']), 'pipeline_id' => $d['pipeline_id'] ?: null,
            'capi_event' => $event ?: null,
        ])->save();

        return $rule;
    }

    protected function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
