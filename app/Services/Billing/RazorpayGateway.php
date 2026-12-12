<?php

namespace App\Services\Billing;

use Illuminate\Support\Facades\Http;

/**
 * Talks to Razorpay (https://razorpay.com/docs/api/orders/).
 * Flow: we create an ORDER -> the customer pays in Razorpay's popup -> we verify the signature -> we activate the plan.
 */
class RazorpayGateway implements PaymentGateway
{
    public function isConfigured(): bool
    {
        return filled(config('wantrix.razorpay.key_id')) && filled(config('wantrix.razorpay.key_secret'));
    }

    public function publicKey(): string
    {
        return (string) config('wantrix.razorpay.key_id');
    }

    public function createOrder(int $amountPaise, string $currency, string $receipt, array $notes = []): array
    {
        if (! $this->isConfigured()) {
            throw new PaymentGatewayException('Razorpay is not set up yet. Add RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET to .env.');
        }

        $response = Http::withBasicAuth(config('wantrix.razorpay.key_id'), config('wantrix.razorpay.key_secret'))
            ->acceptJson()->timeout(20)
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => $amountPaise, 'currency' => $currency, 'receipt' => mb_substr($receipt, 0, 40), 'notes' => $notes,
            ]);

        if ($response->failed() || ! $response->json('id')) {
            throw new PaymentGatewayException($response->json('error.description') ?? 'Razorpay could not create the order.');
        }
        return $response->json();
    }

    public function isCheckoutSignatureValid(string $orderId, string $paymentId, string $signature): bool
    {
        $secret = (string) config('wantrix.razorpay.key_secret');
        if ($secret === '' || $signature === '') {
            return false;
        }
        return hash_equals(hash_hmac('sha256', $orderId.'|'.$paymentId, $secret), $signature);
    }

    public function isWebhookSignatureValid(string $rawBody, string $signature): bool
    {
        $secret = (string) config('wantrix.razorpay.webhook_secret');
        if ($secret === '' || $signature === '') {
            return false;
        }
        return hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature);
    }
}
