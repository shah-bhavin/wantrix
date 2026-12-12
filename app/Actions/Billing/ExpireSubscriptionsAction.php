<?php

namespace App\Actions\Billing;

use App\Enums\SubscriptionStatus;
use App\Events\SubscriptionExpired;
use App\Models\Subscription;

/** Closes every trial/paid subscription whose end date has passed. Run by the scheduler every hour. */
class ExpireSubscriptionsAction
{
    public function execute(): int
    {
        $count = 0;
        Subscription::with('vendor')->whereIn('status', SubscriptionStatus::liveValues())->where('ends_at', '<=', now())
            ->eachById(function (Subscription $subscription) use (&$count) {
                $subscription->update(['status' => SubscriptionStatus::Expired]);
                event(new SubscriptionExpired($subscription));
                $count++;
            });
        return $count;
    }
}
