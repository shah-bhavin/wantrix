<?php

namespace App\Actions\Agents;

use App\Enums\CommissionStatus;
use App\Models\Commission;
use App\Models\Payment;

/** A refunded payment must not pay the agent (unless the agent was already paid for it). */
class CancelCommissionAction
{
    public function execute(Payment $payment): void
    {
        Commission::where('payment_id', $payment->id)
            ->whereIn('status', [CommissionStatus::Pending->value, CommissionStatus::Payable->value])
            ->update(['status' => CommissionStatus::Cancelled->value]);
    }
}
