<?php

namespace App\Actions\Automations;

use App\Enums\AutomationAction;
use App\Enums\AutomationCondition;
use App\Enums\AutomationTrigger;
use App\Models\Automation;
use App\Support\SafeUrl;
use Illuminate\Validation\ValidationException;

/** Validates the automation the form built (trigger, conditions, actions as JSON) and saves it. */
class SaveAutomationAction
{
    public function execute(Automation $automation, array $data): Automation
    {
        $actions = json_decode($data['actions'], true);
        if (! is_array($actions) || ! $actions) {
            throw ValidationException::withMessages(['actions' => 'Add at least one action.']);
        }
        foreach ($actions as $step) {
            if (! AutomationAction::tryFrom($step['type'] ?? '')) {
                throw ValidationException::withMessages(['actions' => 'Unknown action type.']);
            }
            if (($step['type'] ?? '') === AutomationAction::Webhook->value) {
                try {
                    SafeUrl::assertPublic($step['url'] ?? '');
                } catch (\Throwable $e) {
                    throw ValidationException::withMessages(['actions' => $e->getMessage()]);
                }
            }
        }

        $conditions = array_values(array_filter(json_decode($data['conditions'] ?? '[]', true) ?: [],
            fn ($c) => AutomationCondition::tryFrom($c['type'] ?? '') !== null));

        $trigger = AutomationTrigger::from($data['trigger']);
        $keywords = array_values(array_filter(array_map('trim', preg_split('/\R|,/', (string) ($data['keywords'] ?? '')))));
        if ($trigger === AutomationTrigger::Keyword && ! $keywords) {
            throw ValidationException::withMessages(['keywords' => 'Enter at least one keyword.']);
        }

        $automation->fill([
            'name' => $data['name'], 'trigger' => $trigger, 'actions' => $actions, 'conditions' => $conditions,
            'trigger_config' => ['keywords' => $keywords, 'match' => $data['match'] ?? 'contains', 'stop_bot' => (bool) ($data['stop_bot'] ?? false)],
        ])->save();
        return $automation;
    }
}
