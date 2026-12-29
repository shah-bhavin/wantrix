<?php

namespace App\Jobs;

use App\Models\Conversation;
use App\Services\Ads\MetaConversionsService;
use App\Support\VendorContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Tells Meta about one event (for example "LeadSubmitted") for one chat. */
class SendCapiEventJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public int $vendorId, public int $conversationId, public string $event, public ?float $value = null) {}

    public function handle(MetaConversionsService $capi): void
    {
        VendorContext::run($this->vendorId, function () use ($capi) {
            if ($c = Conversation::with('account')->find($this->conversationId)) {
                $capi->send($c, $this->event, $this->value);
            }
        });
    }
}
