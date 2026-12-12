<?php

namespace App\Listeners;

use App\Events\SubscriptionExpired;
use App\Mail\SubscriptionExpiredMail;
use Illuminate\Support\Facades\Mail;

class SendSubscriptionExpiredMail
{
    public function handle(SubscriptionExpired $event): void
    {
        $vendor = $event->subscription->vendor;
        $email = $vendor->owner()?->email ?? $vendor->email;
        if ($email) {
            Mail::to($email)->queue(new SubscriptionExpiredMail($event->subscription));
        }
    }
}
