<?php

namespace App\Http\Controllers;

use App\Actions\Billing\ConfirmPaymentAction;
use App\Actions\Billing\CreatePaymentOrderAction;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Plan;
use App\Services\Billing\CreditService;
use App\Services\Billing\InvoiceService;
use App\Services\Billing\PaymentGateway;
use App\Services\Billing\PaymentGatewayException;
use App\Services\Billing\UsageService;
use Illuminate\Http\Request;

/** The Billing page: current plan, plans to buy, payment history, invoices. Works even when the plan has ended. */
class BillingController extends Controller
{
    public function index(Request $request, UsageService $usage, PaymentGateway $gateway, CreditService $credits)
    {
        $vendor = $request->user()->vendor;
        $credits->releaseStaleReservations($vendor);
        $vendor = $request->user()->vendor;
        return view('vendor.billing', [
            'vendor' => $vendor,
            'subscription' => $vendor->currentSubscription(),
            'usage' => $usage->summary($vendor),
            'plans' => Plan::where('is_active', true)->where('price_paise', '>', 0)->orderBy('sort_order')->get(),
            'payments' => $vendor->payments()->with('plan')->where('status', '!=', PaymentStatus::Created->value)->limit(30)->get(),
            'gatewayReady' => $gateway->isConfigured(),
            'credit' => ['available' => $credits->available($vendor), 'pending' => $credits->pending($vendor)],
        ]);
    }

    /** Step 1: the page asks us to create a Razorpay order for the chosen plan. */
    public function checkout(Request $request, Plan $plan, CreatePaymentOrderAction $createOrder, PaymentGateway $gateway)
    {
        $this->onlyOwnerOrAdmin($request);
        try {
            $payment = $createOrder->execute($request->user()->vendor, $plan);
        } catch (PaymentGatewayException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

                // Referral credit paid the whole bill: no Razorpay popup is needed.
        if ($payment->status === PaymentStatus::Paid) {
            session()->flash('status', 'Your plan is active. The bill was paid fully with your referral credit.');
            return response()->json(['free' => true]);
        }

        return response()->json([
            'key' => $gateway->publicKey(),
            'order_id' => $payment->razorpay_order_id,
            'amount' => $payment->amount_paise,
            'currency' => $payment->currency,
            'name' => config('wantrix.name'),
            'description' => $plan->name . ' (' . $plan->duration_days . ' days)',
            'prefill' => ['name' => $request->user()->name, 'email' => $request->user()->email, 'contact' => $request->user()->phone],
        ]);
    }

    /** Step 3: after the customer paid, the browser sends the proof. We verify the signature, then switch the plan on. */
    public function verify(Request $request, ConfirmPaymentAction $confirm, PaymentGateway $gateway)
    {
        $data = $request->validate(['razorpay_order_id' => 'required|string', 'razorpay_payment_id' => 'required|string', 'razorpay_signature' => 'required|string']);

        $payment = Payment::where('vendor_id', $request->user()->vendor_id)->where('razorpay_order_id', $data['razorpay_order_id'])->firstOrFail();
        if (! $gateway->isCheckoutSignatureValid($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature'])) {
            return response()->json(['error' => 'Payment could not be verified. If money was deducted, it will be confirmed automatically in a few minutes.'], 422);
        }

        $confirm->execute($payment, $data['razorpay_payment_id'], null, $data['razorpay_signature']);
        session()->flash('status', 'Payment received. Your plan is active. Thank you!');
        return response()->json(['ok' => true]);
    }

    public function invoice(Request $request, Payment $payment, InvoiceService $invoices)
    {
        abort_unless($payment->vendor_id === $request->user()->vendor_id && $payment->status === PaymentStatus::Paid, 404);
        return view('vendor.invoice', ['payment' => $payment->load('plan', 'vendor'), 'lines' => $invoices->lines($payment)]);
    }

    protected function onlyOwnerOrAdmin(Request $request): void
    {
        abort_unless($request->user()->isVendorAdmin(), 403, 'Only an owner or admin can buy a plan.');
    }
}
