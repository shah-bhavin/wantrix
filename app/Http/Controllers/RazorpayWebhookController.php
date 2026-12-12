<?php

namespace App\Http\Controllers;

use App\Actions\Billing\HandleRazorpayWebhookAction;
use App\Models\WebhookLog;
use App\Services\Billing\PaymentGateway;
use Illuminate\Http\Request;
use Throwable;

/** Razorpay -> Wantrix. Backup for the browser flow: confirms payments even if the customer closed the page. */
class RazorpayWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentGateway $gateway, HandleRazorpayWebhookAction $handle)
    {
        if (! $gateway->isWebhookSignatureValid($request->getContent(), (string) $request->header('X-Razorpay-Signature'))) {
            return response('Invalid signature', 403);
        }

        $payload = $request->json()->all();
        $log = WebhookLog::create(['source' => 'razorpay', 'event' => $payload['event'] ?? null, 'payload' => $payload]);

        try {
            $log->update(['status' => 'processed', 'error' => $handle->execute($payload)]);
        } catch (Throwable $e) {
            report($e);
            $log->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500)]);
            return response('Error', 500);       // Razorpay will retry
        }
        return response('OK');
    }
}
