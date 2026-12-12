<?php

namespace App\Actions\Agents;

use App\Enums\CommissionStatus;
use App\Models\Commission;

/** When the hold period is over, "On hold" money becomes "Ready to pay". */
class ReleaseCommissionsAction
{
    public function execute(): int
    {
        return Commission::where('status', CommissionStatus::Pending->value)->where('payable_at', '<=', now())
            ->update(['status' => CommissionStatus::Payable->value]);
    }
}
