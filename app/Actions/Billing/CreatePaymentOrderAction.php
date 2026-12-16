<?php

namespace App\Actions\Billing;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Vendor;
use App\Services\Billing\CreditService;
use App\Services\Billing\PaymentGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Step 1 of paying. Referral credit is taken off the price first.
 *  - Something is left to pay: we ask Razorpay for an order for that smaller amount.
 *  - Credit covers everything: no Razorpay at all, the plan is switched on straight away.
 */
class CreatePaymentOrderAction
{
    public function __construct(
        protected PaymentGateway $gateway,
        protected CreditService $credits,
        protected ConfirmPaymentAction $confirm,
    ) {}

    public function execute(Vendor $vendor, Plan $plan): Payment
    {
        if (! $plan->is_active || $plan->isFree()) {
            throw ValidationException::withMessages(['plan' => 'This plan cannot be bought online.']);
        }

        $this->credits->releaseStaleReservations($vendor);

        $price = $plan->price_paise;
        $credit = min($this->credits->available($vendor), $price);
        $cash = $price - $credit;
        if ($cash > 0 && $cash < 100) {              // Razorpay cannot charge less than Rs 1
            $credit -= (100 - $cash);
            $cash = 100;
        }

        // Credit pays the whole bill.
        if ($cash === 0) {
            $payment = DB::transaction(function () use ($vendor, $plan, $credit) {
                $payment = Payment::create([
                    'vendor_id' => $vendor->id, 'plan_id' => $plan->id, 'razorpay_order_id' => 'credit_'.Str::uuid(),
                    'amount_paise' => 0, 'credit_paise' => $credit, 'currency' => $plan->currency, 'status' => PaymentStatus::Created,
                ]);
                $this->credits->reserve($payment, $credit);
                return $payment;
            });
            return $this->confirm->execute($payment, null, 'credit');
        }

        $order = $this->gateway->createOrder(
            $cash, $plan->currency, 'v'.$vendor->id.'-p'.$plan->id.'-'.now()->timestamp,
            ['vendor_id' => (string) $vendor->id, 'plan_id' => (string) $plan->id, 'credit_paise' => (string) $credit]
        );

        return DB::transaction(function () use ($vendor, $plan, $order, $cash, $credit) {
            $payment = Payment::create([
                'vendor_id' => $vendor->id, 'plan_id' => $plan->id, 'razorpay_order_id' => $order['id'],
                'amount_paise' => $cash, 'credit_paise' => $credit, 'currency' => $plan->currency, 'status' => PaymentStatus::Created,
            ]);
            $this->credits->reserve($payment, $credit);
            return $payment;
        });
    }
}