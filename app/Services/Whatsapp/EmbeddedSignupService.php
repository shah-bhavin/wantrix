<?php

namespace App\Services\Whatsapp;

use App\Models\WhatsappAccount;
use Illuminate\Support\Facades\Http;

/**
 * Server side of WhatsApp "Embedded Signup" (the Connect button).
 * The browser gives us a one-time code. We swap it for an access token, then finish the setup.
 */
class EmbeddedSignupService
{
    public function __construct(protected TemplateSyncService $templates) {}

    public static function enabled(): bool
    {
        return filled(config('wantrix.meta.app_id')) && filled(config('wantrix.meta.es_config_id')) && ! empty(config('wantrix.app_secrets'));
    }

    public function exchangeCode(string $code): string
    {
        $r = Http::timeout(20)->acceptJson()->get('https://graph.facebook.com/'.config('wantrix.graph_version').'/oauth/access_token', [
            'client_id' => config('wantrix.meta.app_id'), 'client_secret' => config('wantrix.app_secrets')[0], 'code' => $code,
        ]);
        $token = $r->json('access_token');
        if ($r->failed() || ! $token) {
            $e = $r->json('error', []);
            throw new CloudApiException($e['message'] ?? 'Could not exchange the signup code. It may have expired. Run the signup again.', (int) ($e['code'] ?? $r->status()));
        }
        return $token;
    }

    /** After saving the number: subscribe webhooks, register the number, download templates. Never stops on one failure. */
    public function finishSetup(WhatsappAccount $account): array
    {
        $warnings = [];
        $api = new CloudApi($account);

        try {
            $api->subscribeWebhook($account->webhookUrl(), $account->verify_token);
            $account->update(['webhook_subscribed' => true]);
        } catch (CloudApiException $e) {
            $warnings[] = 'Webhook subscription failed ('.$e->getMessage().'). Fallback: set the app-level webhook in your Meta app to '.url('/api/webhooks/whatsapp').' using META_VERIFY_TOKEN.';
        }
        try {
            $api->registerNumber((string) $account->register_pin);
        } catch (CloudApiException $e) {
            $warnings[] = 'Number registration: '.$e->getMessage().' (ignore this if the number was already registered).';
        }
        try {
            $this->templates->sync($account);
        } catch (CloudApiException $e) {
            $warnings[] = 'Template sync: '.$e->getMessage();
        }
        return $warnings;
    }
}
