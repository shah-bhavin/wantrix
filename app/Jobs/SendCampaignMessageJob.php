<?php

namespace App\Jobs;

use App\Actions\Campaigns\SendCampaignRecipientAction;
use App\Support\VendorContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendCampaignMessageJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;   // never retry a send: it could create a duplicate message

    public function __construct(public int $vendorId, public int $recipientId) {}

    public function handle(SendCampaignRecipientAction $action): void
    {
        VendorContext::run($this->vendorId, fn () => $action->execute($this->recipientId));
    }
}
