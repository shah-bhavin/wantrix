<?php

namespace App\Actions\Billing;

use App\Enums\SubscriptionStatus;
use App\Mail\SubscriptionExpiringMail;
use App\Models\Subscription;
use Illuminate\Support\Facades\Mail;

/** Emails the business owner 3 days and 1 day before the plan ends (each reminder is sent once). */
class SendExpiryRemindersAction
{
    public function execute(): int
    {
        $sent = 0;
        Subscription::with('vendor', 'plan')->whereIn('status', SubscriptionStatus::liveValues())
            ->where('ends_at', '>', now())->where('ends_at', '<=', now()->addDays(3))
            ->eachById(function (Subscription $subscription) use (&$sent) {
                $daysLeft = (int) ceil(now()->diffInHours($subscription->ends_at, false) / 24);
                $milestone = $daysLeft <= 1 ? 1 : 3;

                if ($subscription->last_reminder_days !== null && $subscription->last_reminder_days <= $milestone) {
                    return;                                              // this reminder was already sent
                }
                $email = $subscription->vendor->owner()?->email ?? $subscription->vendor->email;
                if (! $email) {
                    return;
                }
                Mail::to($email)->queue(new SubscriptionExpiringMail($subscription, $daysLeft));
                $subscription->update(['last_reminder_days' => $milestone]);
                $sent++;
            });
        return $sent;
    }
}
