<?php

namespace App\Jobs;

use App\Enums\IntegrationStatus;
use App\Enums\MessageSource;
use App\Models\ShopifyStore;
use App\Models\Template;
use App\Services\Integrations\IntegrationSender;
use App\Support\Phone;
use App\Support\Placeholders;
use App\Support\VendorContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

class ProcessShopifyWebhookJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $vendorId, public int $storeId, public string $topic, public array $payload, public bool $delayed = false) {}

    public function handle(IntegrationSender $sender): void
    {
        VendorContext::run($this->vendorId, function () use ($sender) {
            $store = ShopifyStore::with("account.vendor")->find($this->storeId);
            if (! $store || ! $store->is_active) {
                return;
            }
            $p = $this->payload;
            $log = fn (IntegrationStatus $s, ?string $phone, string $why) => IntegrationSender::log("shopify", $store->id, $this->topic, $s, $phone, $why);

            // An order that came from a checkout cancels the "abandoned checkout" reminder for that checkout.
            if ($this->topic === "orders/create" && ! empty($p["checkout_token"])) {
                Cache::put("shopify:done:{$store->id}:{$p["checkout_token"]}", 1, now()->addDays(3));
            }

            $rule = collect($store->rules ?? [])->first(fn ($r) => ($r["topic"] ?? "") === $this->topic && ($r["enabled"] ?? true));
            if (! $rule) {
                return;
            }

            // Delay (used for abandoned checkout): come back later, then re-check.
            $delay = (int) ($rule["delay_minutes"] ?? 0);
            if ($delay > 0 && ! $this->delayed) {
                self::dispatch($this->vendorId, $this->storeId, $this->topic, $p, true)->delay(now()->addMinutes($delay));
                return;
            }
            if ($this->topic === "checkouts/create" && Cache::has("shopify:done:{$store->id}:".($p["token"] ?? "-"))) {
                $log(IntegrationStatus::Skipped, null, "Checkout was completed, no reminder sent.");
                return;
            }

            $wa = $this->findPhone($p, $store->country_code);
            if (! $wa) {
                $log(IntegrationStatus::Skipped, null, "No usable phone number in the Shopify data.");
                return;
            }
            if (($rule["require_consent"] ?? false) && ! $this->hasConsent($p)) {
                $log(IntegrationStatus::Skipped, $wa, "Customer has not given marketing consent.");
                return;
            }
            $template = Template::find($rule["template_id"] ?? 0);
            if (! $template) {
                $log(IntegrationStatus::Failed, $wa, "The template for this rule no longer exists.");
                return;
            }

            $name = trim(data_get($p, "customer.first_name")." ".data_get($p, "customer.last_name")) ?: data_get($p, "shipping_address.name");
            $data = $p + ["_first_name" => explode(" ", (string) $name)[0] ?: "there", "_name" => $name ?: "there"];
            $vars = array_map(fn ($v) => Placeholders::param((string) $v, $data), $rule["vars"] ?? []);

            $sender->deliver($store->account, $wa, $name ?: null, $template, $vars, null, "shopify", MessageSource::Shopify, $store->id, $this->topic);
        });
    }

    protected function findPhone(array $p, ?string $countryCode): ?string
    {
        foreach (["phone", "customer.phone", "shipping_address.phone", "billing_address.phone", "default_address.phone"] as $path) {
            if ($number = Phone::normalize((string) data_get($p, $path, ""), $countryCode)) {
                return $number;
            }
        }
        return null;
    }

    protected function hasConsent(array $p): bool
    {
        $state = data_get($p, "customer.sms_marketing_consent.state") ?? data_get($p, "sms_marketing_consent.state");
        return $state === "subscribed" || data_get($p, "customer.accepts_marketing") === true || data_get($p, "buyer_accepts_marketing") === true;
    }
}
