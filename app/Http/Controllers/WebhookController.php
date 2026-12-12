<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessWhatsappWebhookJob;
use App\Models\WebhookLog;
use App\Models\WhatsappAccount;
use App\Services\Whatsapp\InboundMessageProcessor;
use App\Support\VendorContext;
use Illuminate\Http\Request;
use Throwable;

/**
 * Meta -> Wantrix. Meta calls these URLs when a customer writes or a message status changes.
 * GET  = Meta checks that the URL is ours ("verification").
 * POST = the real news. We save a copy in webhook_logs, then store the message.
 */
class WebhookController extends Controller
{
    public function __construct(protected InboundMessageProcessor $processor) {}

    protected function findAccount(string $key): WhatsappAccount
    {
        return VendorContext::withoutVendor(fn () => WhatsappAccount::with('vendor')->where('webhook_key', $key)->firstOrFail());
    }

    /** PHP can turn "hub.mode" into "hub_mode". Accept both. */
    protected function hub(Request $request, string $name): string
    {
        return (string) ($request->query('hub_'.$name) ?? $request->query('hub.'.$name) ?? '');
    }

    protected function verification(Request $request, ?string $expectedToken)
    {
        if ($expectedToken && $this->hub($request, 'mode') === 'subscribe' && hash_equals($expectedToken, $this->hub($request, 'verify_token'))) {
            return response($this->hub($request, 'challenge'), 200)->header('Content-Type', 'text/plain');
        }
        return response('Forbidden', 403);
    }

    protected function signatureIsValid(Request $request, array $secrets): bool
    {
        $secrets = array_values(array_filter($secrets));
        $given = (string) $request->header('X-Hub-Signature-256');
        foreach ($secrets as $secret) {
            if (hash_equals('sha256='.hash_hmac('sha256', $request->getContent(), $secret), $given)) {
                return true;
            }
        }
        return empty($secrets) && config('wantrix.allow_unsigned_webhooks');
    }

    // ---------------------------------------------------- one URL per WhatsApp number
    public function verify(Request $request, string $key)
    {
        return $this->verification($request, $this->findAccount($key)->verify_token);
    }

    public function receive(Request $request, string $key)
    {
        $account = $this->findAccount($key);
        if (! $this->signatureIsValid($request, array_merge([$account->app_secret], config('wantrix.app_secrets')))) {
            return response('Invalid signature', 403);
        }
        $this->accept($account, $request->json()->all());
        return response('OK', 200);          // answer quickly, otherwise Meta retries
    }

    // ---------------------------------------------------- ONE app-level URL for all numbers (Tech Provider apps)
    public function verifyGlobal(Request $request)
    {
        return $this->verification($request, config('wantrix.meta.verify_token'));
    }

    public function receiveGlobal(Request $request)
    {
        if (! $this->signatureIsValid($request, config('wantrix.app_secrets'))) {
            return response('Invalid signature', 403);
        }
        $payload = $request->json()->all();

        $numberIds = [];
        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                if ($id = $change['value']['metadata']['phone_number_id'] ?? null) {
                    $numberIds[$id] = true;
                }
            }
        }
        $accounts = $numberIds
            ? VendorContext::withoutVendor(fn () => WhatsappAccount::with('vendor')->whereIn('phone_number_id', array_keys($numberIds))->get())
            : collect();
        foreach ($accounts as $account) {
            $this->accept($account, $payload);     // the processor ignores changes that belong to other numbers
        }
        return response('OK', 200);
    }

    /**
     * Keep a copy of the payload, then save the chat.
     * With WANTRIX_INBOUND_SYNC=true (default) the chat is saved right now, so it shows up even if the queue worker is off.
     */
    protected function accept(WhatsappAccount $account, array $payload): void
    {
        if (($payload['object'] ?? null) !== 'whatsapp_business_account') {
            return;
        }
        $log = WebhookLog::create([
            'vendor_id' => $account->vendor_id, 'whatsapp_account_id' => $account->id, 'source' => 'meta',
            'event' => $this->describe($payload), 'payload' => $payload,
        ]);

        if (! config('wantrix.inbound_sync')) {
            ProcessWhatsappWebhookJob::dispatch($account->id, $payload, $log->id);
            return;
        }
        try {
            $this->processor->handle($account, $payload);
            $log->update(['status' => 'processed']);
        } catch (Throwable $e) {
            report($e);
            $log->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500)]);
            ProcessWhatsappWebhookJob::dispatch($account->id, $payload, $log->id)->delay(now()->addMinute());   // try again later
        }
    }

    protected function describe(array $payload): string
    {
        $value = $payload['entry'][0]['changes'][0]['value'] ?? [];
        return isset($value['messages']) ? 'message' : (isset($value['statuses']) ? 'status:'.($value['statuses'][0]['status'] ?? '') : 'other');
    }
}
