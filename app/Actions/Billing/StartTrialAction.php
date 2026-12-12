<?php

namespace App\Actions\Billing;

use App\Enums\Feature;
use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Vendor;

/** Gives a new business a free trial on the "default" plan (the plan marked as default in the admin). */
class StartTrialAction
{
    public function execute(Vendor $vendor): Subscription
    {
        $plan = Plan::where('is_default', true)->first() ?? $this->createFallbackPlan();
        $days = $plan->trial_days ?: config('wantrix.billing.default_trial_days');

        return Subscription::create([
            'vendor_id' => $vendor->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Trial, 'source' => 'trial',
            'starts_at' => now(), 'ends_at' => now()->addDays($days),
        ]);
    }

    /** Only used when the admin has not created any plan yet, so sign-up never breaks. */
    protected function createFallbackPlan(): Plan
    {
        return Plan::firstOrCreate(['slug' => 'free-trial'], [
            'name' => 'Free Trial', 'description' => 'Try everything for a few days.', 'price_paise' => 0, 'duration_days' => 14,
            'trial_days' => config('wantrix.billing.default_trial_days'), 'is_default' => true, 'is_active' => false,
            'max_contacts' => 500, 'max_members' => 2, 'max_numbers' => 1, 'max_campaigns_per_month' => 3, 'max_messages_per_month' => 1000,
            'features' => array_map(fn (Feature $f) => $f->value, Feature::cases()),
        ]);
    }
}
