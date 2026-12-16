<?php

namespace App\Actions\Billing;

use App\Actions\Agents\RecordCommissionAction;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\Billing\CreditService;
use Illuminate\Support\Facades\DB;

/**
 * The payment is genuine (the caller already checked the signature). Mark it paid, switch the plan on,
 * give the referring agent their commission and the referring business its bill credit.
 * Safe to call twice: the second call does nothing.
 */
class ConfirmPaymentAction
{
    public function __construct(
        protected ActivateSubscriptionAction $activate,
        protected RecordCommissionAction $commission,
        protected RecordVendorReferralRewardAction $reward,
        protected CreditService $credits,
    ) {}

    public function execute(Payment $payment, ?string $razorpayPaymentId, ?string $method = null, ?string $signature = null): Payment
    {
        return DB::transaction(function () use ($payment, $razorpayPaymentId, $method, $signature) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status === PaymentStatus::Paid) {
                return $payment;
            }

            $payment->update([
                'status' => PaymentStatus::Paid, 'paid_at' => now(), 'razorpay_payment_id' => $razorpayPaymentId ?: $payment->razorpay_payment_id,
                'razorpay_signature' => $signature, 'method' => $method, 'failure_reason' => null,
            ]);

            $this->credits->ensureReserved($payment);

            $subscription = $this->activate->execute($payment->vendor, $payment->plan);
            $payment->update(['subscription_id' => $subscription->id]);

            $fresh = $payment->fresh();
            $this->commission->execute($fresh);      // agent (freelancer) commission
            $this->reward->execute($fresh);          // business referral credit
            return $payment;
        });
    }
}