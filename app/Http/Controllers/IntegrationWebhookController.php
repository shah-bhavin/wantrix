<?php

namespace App\Http\Controllers;

use App\Enums\IntegrationStatus;
use App\Jobs\ProcessShopifyWebhookJob;
use App\Jobs\SendHookMessageJob;
use App\Models\InboundHook;
use App\Models\ShopifyStore;
use App\Models\Vendor;
use App\Services\Integrations\IntegrationSender;
use App\Support\Phone;
use App\Support\Placeholders;
use App\Support\VendorContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Public endpoints: any website can ask us to send a WhatsApp message, and Shopify can tell us about orders. */
class IntegrationWebhookController extends Controller
{
    /** POST /api/hooks/{token}. Call it from your SERVER (never from browser JavaScript, the token is a secret). */
    public function hook(Request $request, string $token)
    {
        $hook = VendorContext::withoutVendor(fn () => InboundHook::where('token', $token)->first());
        abort_unless($hook && $hook->is_active, 404);

        return VendorContext::run($hook->vendor_id, function () use ($request, $hook) {
            if (! Vendor::find($hook->vendor_id)->hasAccess()) {
                return response()->json(['error' => 'Subscription is not active.'], 402);
            }
            $key = $request->header('Idempotency-Key');
            if ($key && ! Cache::add("hook:{$hook->id}:{$key}", 1, now()->addDay())) {
                return response()->json(['status' => 'duplicate']);
            }

            $data = $request->all();
            $wa = Phone::normalize((string) data_get($data, $hook->phone_field, ''), $hook->country_code ?: Vendor::find($hook->vendor_id)->default_country_code);
            if (! $wa) {
                IntegrationSender::log('webhook', $hook->id, 'hook.call', IntegrationStatus::Rejected, null, "No valid phone number in field '{$hook->phone_field}'.");
                return response()->json(['error' => "No valid phone number found in field '{$hook->phone_field}'. Send it with country code, e.g. +919876543210."], 422);
            }

            $name = $hook->name_field ? data_get($data, $hook->name_field) : null;
            $vars = array_map(fn ($v) => Placeholders::param((string) $v, $data), $hook->variables ?? []);
            $text = $hook->mode === 'text' ? Placeholders::fill((string) $hook->text_body, $data) : null;

            $hook->increment('calls_count');
            $hook->forceFill(['last_called_at' => now()])->saveQuietly();
            SendHookMessageJob::dispatch($hook->vendor_id, $hook->id, $wa, is_string($name) ? $name : null, $vars, $text);

            return response()->json(['status' => 'queued'], 202);
        });
    }

    /** POST /api/webhooks/shopify/{key}, verified with Shopify's HMAC signature. */
    public function shopify(Request $request, string $key)
    {
        $store = VendorContext::withoutVendor(fn () => ShopifyStore::where('webhook_key', $key)->first());
        abort_unless($store, 404);

        $expected = base64_encode(hash_hmac('sha256', $request->getContent(), $store->webhook_secret, true));
        if (! hash_equals($expected, (string) $request->header('X-Shopify-Hmac-Sha256'))) {
            return response('Invalid signature', 401);
        }
        $domain = (string) $request->header('X-Shopify-Shop-Domain');
        if ($store->shop_domain && $domain && strcasecmp($store->shop_domain, $domain) !== 0) {
            return response('Unexpected shop', 403);
        }

        $eventId = $request->header('X-Shopify-Event-Id') ?: $request->header('X-Shopify-Webhook-Id');
        if ($eventId && ! Cache::add("shopify:evt:{$eventId}", 1, now()->addDays(3))) {
            return response('OK');               // Shopify sent the same event twice
        }

        $store->forceFill(['last_event_at' => now()])->saveQuietly();
        ProcessShopifyWebhookJob::dispatch($store->vendor_id, $store->id, (string) $request->header('X-Shopify-Topic'), $request->json()->all());
        return response('OK');                   // Shopify needs an answer within 5 seconds
    }
}
