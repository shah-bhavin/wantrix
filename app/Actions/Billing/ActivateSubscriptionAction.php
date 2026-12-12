<?php

namespace App\Actions\Billing;

use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;

/**
 * Starts or extends a paid subscription.
 *  - Same plan again (renewal): the new days are ADDED to the time still left.
 *  - A different plan (or first payment after the trial): the old one is closed and the new one starts now.
 */
class ActivateSubscriptionAction
{
    public function execute(Vendor $vendor, Plan $plan, ?int $days = null, string $source = 'payment', ?string $notes = null): Subscription
    {
        $days ??= $plan->duration_days;

        return DB::transaction(function () use ($vendor, $plan, $days, $source, $notes) {
            $current = $vendor->currentSubscription();

            if ($current && $current->status === SubscriptionStatus::Active && $current->plan_id === $plan->id) {
                $current->update(['ends_at' => $current->ends_at->copy()->addDays($days), 'last_reminder_days' => null]);
                $subscription = $current;
            } else {
                $current?->update(['status' => SubscriptionStatus::Cancelled, 'cancelled_at' => now(), 'notes' => 'Replaced by a new plan.']);
                $subscription = Subscription::create([
                    'vendor_id' => $vendor->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Active, 'source' => $source,
                    'starts_at' => now(), 'ends_at' => now()->addDays($days), 'notes' => $notes,
                ]);
            }

            $vendor->forgetSubscriptionCache();
            return $subscription;
        });
    }
}
