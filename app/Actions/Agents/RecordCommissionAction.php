<?php

namespace App\Actions\Agents;

use App\Enums\CommissionRule;
use App\Enums\CommissionStatus;
use App\Models\Commission;
use App\Models\Payment;
use App\Services\Billing\InvoiceService;
use App\Support\CommissionSchedule;

/** After a paid payment: if the business was brought by an agent, create that agent's commission (on hold for a few days). */
class RecordCommissionAction
{
    public function __construct(protected InvoiceService $invoices) {}

    public function execute(Payment $payment): ?Commission
    {
        $vendor = $payment->vendor;
        $agent = $vendor->agent;
        if (! $agent || ! $agent->is_active) {
            return null;
        }

        if ($agent->commission_rule === CommissionRule::FirstPayment
            && Commission::where('agent_id', $agent->id)->where('vendor_id', $vendor->id)->exists()) {
            return null;                                        // this agent only earns on the first payment
        }

        $base = $this->invoices->basePaise($payment->amount_paise);    // commission is on the price WITHOUT GST
        $amount = (int) round($base * ((float) $agent->commission_percent) / 100);
        if ($amount <= 0 || Commission::where('payment_id', $payment->id)->exists()) {
            return null;
        }

        return Commission::create([
            'agent_id' => $agent->id, 'vendor_id' => $vendor->id, 'payment_id' => $payment->id,
            'base_paise' => $base, 'percent' => $agent->commission_percent, 'amount_paise' => $amount,
            'status' => CommissionStatus::Pending, 'payable_at' => CommissionSchedule::payableAt($payment->paid_at),
        ]);
    }
}
