<?php

namespace App\Services\Webhooks;

use App\Jobs\DeliverWebhookJob;
use App\Models\OutboundWebhook;
use App\Models\WebhookDelivery;
use App\Support\VendorContext;
use Illuminate\Support\Arr;

/** Tells the business's own servers about events (new message, status change...). Signed, filterable, retried. */
class OutboundWebhookDispatcher
{
    public const EVENTS = ['message.received', 'message.sent', 'message.status', 'contact.created', 'campaign.completed'];

    public static function dispatch(string $event, array $data): void
    {
        $vendorId = VendorContext::id();
        if (! $vendorId) {
            return;
        }

        foreach (OutboundWebhook::where('is_active', true)->get() as $hook) {
            if (! in_array($event, $hook->events ?? [], true) && ! in_array('*', $hook->events ?? [], true)) {
                continue;
            }
            if (! self::passesFilters($hook->filters ?? [], $data)) {
                continue;
            }
            $delivery = WebhookDelivery::create([
                'outbound_webhook_id' => $hook->id, 'event' => $event,
                'payload' => ['event' => $event, 'data' => $data, 'timestamp' => now()->toIso8601String()],
            ]);
            DeliverWebhookJob::dispatch($vendorId, $delivery->id);
        }
    }

    /** Every filter must match. Example: field "body" contains "price". */
    public static function passesFilters(array $filters, array $data): bool
    {
        foreach ($filters as $f) {
            $actual = mb_strtolower((string) Arr::get($data, $f['field'] ?? '', ''));
            $wanted = mb_strtolower((string) ($f['value'] ?? ''));
            $ok = match ($f['operator'] ?? 'is') {
                'is' => $actual === $wanted,
                'is_not' => $actual !== $wanted,
                'contains' => str_contains($actual, $wanted),
                'starts_with' => str_starts_with($actual, $wanted),
                default => false,
            };
            if (! $ok) {
                return false;
            }
        }
        return true;
    }
}
