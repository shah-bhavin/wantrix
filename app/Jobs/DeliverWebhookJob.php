<?php

namespace App\Jobs;

use App\Models\WebhookDelivery;
use App\Support\SafeUrl;
use App\Support\VendorContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Throwable;

class DeliverWebhookJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public int $vendorId, public int $deliveryId) {}

    /** Wait 10s, 1min, 5min, 15min between attempts. */
    public function backoff(): array
    {
        return [10, 60, 300, 900];
    }

    public function handle(): void
    {
        VendorContext::run($this->vendorId, function () {
            $delivery = WebhookDelivery::with("webhook")->find($this->deliveryId);
            if (! $delivery || ! $delivery->webhook || $delivery->delivered_at) {
                return;
            }
            $body = json_encode($delivery->payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $delivery->increment("attempts");
            try {
                SafeUrl::assertPublic($delivery->webhook->url);
                $response = Http::timeout(10)->withoutRedirecting()->withHeaders([
                    "X-Wantrix-Event" => $delivery->event,
                    "X-Wantrix-Signature" => "sha256=".hash_hmac("sha256", $body, $delivery->webhook->secret),
                ])->withBody($body, "application/json")->post($delivery->webhook->url);

                $delivery->update(["status_code" => $response->status(), "error" => null]);
                if (! $response->successful()) {
                    throw new \RuntimeException("HTTP ".$response->status());
                }
                $delivery->update(["delivered_at" => now()]);
            } catch (Throwable $e) {
                $delivery->update(["error" => mb_substr($e->getMessage(), 0, 500)]);
                throw $e;
            }
        });
    }
}
