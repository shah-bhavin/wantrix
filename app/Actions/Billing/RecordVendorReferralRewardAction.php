<?php

namespace App\Actions\Billing;

use App\Enums\CreditStatus;
use App\Enums\CreditType;
use App\Models\CreditEntry;
use App\Models\Payment;
use App\Services\Billing\InvoiceService;

/** After a business pays: if another business referred it, that business earns bill credit (locked for the refund window). */
class RecordVendorReferralRewardAction
{
    public function __construct(protected InvoiceService $invoices) {}

    public function execute(Payment $payment): ?CreditEntry
    {
        if (! config('wantrix.vendor_referral.enabled')) {
            return null;
        }

        $vendor = $payment->vendor;
        $referrer = $vendor->referrer;
        if (! $referrer || $referrer->id === $vendor->id) {
            return null;
        }

        if (config('wantrix.vendor_referral.rule') === 'first_payment'
            && CreditEntry::where('vendor_id', $referrer->id)->where('source_vendor_id', $vendor->id)
                ->where('type', CreditType::Reward->value)->where('status', CreditStatus::Posted->value)->exists()) {
            return null;                                     // this referrer is rewarded for the first payment only
        }

        // Reward is a % of the CASH the business really paid, without GST. A bill paid fully with credit earns nothing.
        $base = $this->invoices->basePaise($payment->amount_paise);
        $amount = (int) round($base * (float) config('wantrix.vendor_referral.percent') / 100);

        if ($amount <= 0 || CreditEntry::where('payment_id', $payment->id)->where('type', CreditType::Reward->value)->exists()) {
            return null;
        }

        return CreditEntry::create([
            'vendor_id' => $referrer->id, 'type' => CreditType::Reward, 'amount_paise' => $amount, 'status' => CreditStatus::Posted,
            'available_at' => now()->addDays((int) config('wantrix.vendor_referral.hold_days')),
            'source_vendor_id' => $vendor->id, 'payment_id' => $payment->id, 'note' => 'Referral reward: '.$vendor->name,
        ]);
    }
}