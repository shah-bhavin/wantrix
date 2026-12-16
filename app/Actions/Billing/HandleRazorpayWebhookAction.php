<?php

namespace App\Actions\Billing;

use App\Actions\Agents\CancelCommissionAction;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\Billing\CreditService;

/**
 * Razorpay tells us about payments by webhook. This is the safety net: if the customer closed the browser
 * right after paying, the webhook still activates the plan.
 */
class HandleRazorpayWebhookAction
{
        public function __construct(protected ConfirmPaymentAction $confirm, protected CancelCommissionAction $cancelCommission, protected CreditService $credits) {}

    public function execute(array $payload): string
    {
        $event = $payload['event'] ?? '';

        switch ($event) {
            case 'payment.captured':
            case 'order.paid':
                $entity = $payload['payload']['payment']['entity'] ?? [];
                $payment = Payment::where('razorpay_order_id', $entity['order_id'] ?? '')->first();
                if (! $payment) {
                    return 'ignored: unknown order';
                }
                $this->confirm->execute($payment, $entity['id'] ?? null, $entity['method'] ?? null);
                return 'payment confirmed';

            case 'payment.failed':
                $entity = $payload['payload']['payment']['entity'] ?? [];
                $payment = Payment::where('razorpay_order_id', $entity['order_id'] ?? '')->first();
                if ($payment && $payment->status === PaymentStatus::Created) {
                    $payment->update(['status' => PaymentStatus::Failed, 'failure_reason' => $entity['error_description'] ?? 'Payment failed']);
                }
                return 'payment failed noted';

            case 'refund.processed':
                $entity = $payload['payload']['refund']['entity'] ?? [];
                $payment = Payment::where('razorpay_payment_id', $entity['payment_id'] ?? '')->first();
                if ($payment) {
                    $payment->update(['status' => PaymentStatus::Refunded]);
                    $this->cancelCommission->execute($payment);
                    $this->credits->cancelRewardForPayment($payment);
                }
                return 'refund noted';
        }
        return 'ignored: '.$event;
    }
}
