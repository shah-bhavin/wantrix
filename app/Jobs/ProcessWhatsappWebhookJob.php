<?php

namespace App\Jobs;

use App\Models\WebhookLog;
use App\Models\WhatsappAccount;
use App\Services\Whatsapp\InboundMessageProcessor;
use App\Support\VendorContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ProcessWhatsappWebhookJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $accountId, public array $payload, public ?int $logId = null) {}

    /** Used when WANTRIX_INBOUND_SYNC=false. Does the same work as the webhook controller would do directly. */
    public function handle(InboundMessageProcessor $processor): void
    {
        $account = VendorContext::withoutVendor(fn () => WhatsappAccount::with("vendor")->find($this->accountId));
        if (! $account) {
            return;
        }
        $log = $this->logId ? WebhookLog::find($this->logId) : null;
        try {
            $processor->handle($account, $this->payload);
            $log?->update(["status" => "processed"]);
        } catch (Throwable $e) {
            $log?->update(["status" => "failed", "error" => mb_substr($e->getMessage(), 0, 500)]);
            throw $e;
        }
    }
}
