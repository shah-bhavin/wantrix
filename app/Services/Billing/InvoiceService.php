<?php

namespace App\Services\Billing;

use App\Models\Payment;

/** Prices already include GST. This splits a paid amount into "price" and "GST" for invoices and commission. */
class InvoiceService
{
    public function gstPercent(): float
    {
        return (float) config('wantrix.billing.gst_percent', 0);
    }

    /** Amount without GST, in paise. */
    public function basePaise(int $totalPaise): int
    {
        $gst = $this->gstPercent();
        return $gst > 0 ? (int) round($totalPaise / (1 + $gst / 100)) : $totalPaise;
    }

    public function taxPaise(int $totalPaise): int
    {
        return $totalPaise - $this->basePaise($totalPaise);
    }

    public function lines(Payment $payment): array
    {
        return [
            'base' => $this->basePaise($payment->amount_paise),
            'gst' => $this->taxPaise($payment->amount_paise),
            'total' => $payment->amount_paise,
            'gst_percent' => $this->gstPercent(),
            'credit' => $payment->credit_paise,
            'list_price' => $payment->amount_paise + $payment->credit_paise,
        ];
    }
}
