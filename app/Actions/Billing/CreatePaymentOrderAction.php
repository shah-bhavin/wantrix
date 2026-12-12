<?php

namespace App\Actions\Billing;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Vendor;
use App\Services\Billing\PaymentGateway;
use Illuminate\Validation\ValidationException;

/** Step 1 of paying: ask Razorpay for an "order" for this plan's price and remember it as a Payment. */
class CreatePaymentOrderAction
{
    public function __construct(protected PaymentGateway $gateway) {}

    public function execute(Vendor $vendor, Plan $plan): Payment
    {
        if (! $plan->is_active || $plan->isFree()) {
            throw ValidationException::withMessages(['plan' => 'This plan cannot be bought online.']);
        }

        $order = $this->gateway->createOrder(
            $plan->price_paise, $plan->currency, 'v'.$vendor->id.'-p'.$plan->id.'-'.now()->timestamp,
            ['vendor_id' => (string) $vendor->id, 'plan_id' => (string) $plan->id]
        );

        return Payment::create([
            'vendor_id' => $vendor->id, 'plan_id' => $plan->id, 'razorpay_order_id' => $order['id'],
            'amount_paise' => $plan->price_paise, 'currency' => $plan->currency, 'status' => PaymentStatus::Created,
        ]);
    }
}
