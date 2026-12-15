<?php

namespace App\Actions\Agents;

use App\Enums\CommissionStatus;
use App\Enums\PaymentStatus;
use App\Models\Commission;

/** On the payout date, "On hold" commissions become "Ready to pay", but only if the member's payment is still Paid (not refunded). */
class ReleaseCommissionsAction
{
    public function execute(): int
    {
        return Commission::where('status', CommissionStatus::Pending->value)
            ->where('payable_at', '<=', now())
            ->whereHas('payment', fn ($q) => $q->where('status', PaymentStatus::Paid->value))
            ->update(['status' => CommissionStatus::Payable->value]);
    }
}