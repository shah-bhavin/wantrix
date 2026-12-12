<?php

namespace App\Services\Billing;

/** What the app needs from a payment company. Razorpay implements it today; another gateway could tomorrow. */
interface PaymentGateway
{
    public function isConfigured(): bool;

    /** Public key the browser needs to open the checkout popup. */
    public function publicKey(): string;

    /** Creates an order on the gateway. Returns the gateway's order array (must contain 'id'). */
    public function createOrder(int $amountPaise, string $currency, string $receipt, array $notes = []): array;

    /** Is the signature the browser sent after paying genuine? */
    public function isCheckoutSignatureValid(string $orderId, string $paymentId, string $signature): bool;

    /** Is this webhook really from the gateway? */
    public function isWebhookSignatureValid(string $rawBody, string $signature): bool;
}
