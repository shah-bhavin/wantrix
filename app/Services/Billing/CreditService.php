<?php

namespace App\Services\Billing;

use App\Enums\CreditStatus;
use App\Enums\CreditType;
use App\Enums\PaymentStatus;
use App\Models\CreditEntry;
use App\Models\Payment;
use App\Models\User;
use App\Models\Vendor;

/**
 * Referral credit (a ledger). A business that refers another business earns credit.
 * The credit is taken off the next bill automatically. It is never paid out in cash.
 */
class CreditService
{
    protected function posted(Vendor $vendor)
    {
        return CreditEntry::where('vendor_id', $vendor->id)->where('status', CreditStatus::Posted->value);
    }

    /** Credit that can be used right now (rewards still inside the refund window are not counted). */
    public function available(Vendor $vendor): int
    {
        $sum = $this->posted($vendor)
            ->where(function ($q) {
                $q->whereNull('available_at')->orWhere('available_at', '<=', now());
            })->sum('amount_paise');

        return max(0, (int) $sum);
    }

    /** Rewards that are earned but still locked. */
    public function pending(Vendor $vendor): int
    {
        return (int) $this->posted($vendor)->where('available_at', '>', now())->sum('amount_paise');
    }

    public function totalEarned(Vendor $vendor): int
    {
        return (int) $this->posted($vendor)->where('type', CreditType::Reward->value)->sum('amount_paise');
    }

    public function totalUsed(Vendor $vendor): int
    {
        return abs((int) $this->posted($vendor)->where('type', CreditType::Used->value)->sum('amount_paise'));
    }

    /** Take the credit off the balance while the customer is paying the rest. */
    public function reserve(Payment $payment, int $amount): void
    {
        if ($amount <= 0) {
            return;
        }
        CreditEntry::create([
            'vendor_id' => $payment->vendor_id, 'type' => CreditType::Used, 'amount_paise' => -$amount, 'status' => CreditStatus::Posted,
            'payment_id' => $payment->id, 'note' => 'Applied to the '.$payment->plan->name.' bill',
        ]);
    }

    /** Safety: whatever way a payment got confirmed, its credit must be recorded as used. */
    public function ensureReserved(Payment $payment): void
    {
        if ($payment->credit_paise <= 0) {
            return;
        }
        $entry = CreditEntry::where('vendor_id', $payment->vendor_id)->where('payment_id', $payment->id)->where('type', CreditType::Used->value)->first();

        if (! $entry) {
            $this->reserve($payment, $payment->credit_paise);
        } elseif ($entry->status === CreditStatus::Cancelled) {
            $entry->update(['status' => CreditStatus::Posted]);
        }
    }

    /** A checkout that was never finished must not lock the credit forever. */
    public function releaseStaleReservations(Vendor $vendor): void
    {
        CreditEntry::where('vendor_id', $vendor->id)->where('type', CreditType::Used->value)->where('status', CreditStatus::Posted->value)
            ->whereHas('payment', fn ($q) => $q->whereIn('status', [PaymentStatus::Created->value, PaymentStatus::Failed->value])
                ->where('created_at', '<', now()->subMinutes(30)))
            ->update(['status' => CreditStatus::Cancelled->value]);
    }

    /** The referred business got a refund: the reward is cancelled. */
    public function cancelRewardForPayment(Payment $payment): void
    {
        CreditEntry::where('payment_id', $payment->id)->where('type', CreditType::Reward->value)->where('status', CreditStatus::Posted->value)
            ->update(['status' => CreditStatus::Cancelled->value]);
    }

    /** Super admin: add credit (+) or remove credit (-), for example after paying someone in cash. */
    public function adjust(Vendor $vendor, int $amountPaise, string $note, User $admin): CreditEntry
    {
        return CreditEntry::create([
            'vendor_id' => $vendor->id, 'type' => CreditType::Adjustment, 'amount_paise' => $amountPaise, 'status' => CreditStatus::Posted,
            'note' => $note, 'created_by' => $admin->id,
        ]);
    }
}