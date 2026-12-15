<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Decides WHEN an agent's commission may be paid. */
class CommissionSchedule
{
    public static function payoutDay(): int
    {
        return max(1, min(28, (int) config('wantrix.agents.payout_day', 5)));
    }

    /**
     * next_month mode: a payment made in June becomes payable on the payout day of July.
     * It never becomes payable before the refund window (hold_days) is over.
     */
    public static function payableAt(?Carbon $paidAt = null): Carbon
    {
        $paidAt = ($paidAt ?? now())->copy();
        $earliest = $paidAt->copy()->addDays((int) config('wantrix.agents.hold_days', 7));

        if (config('wantrix.agents.payout_mode') !== 'next_month') {
            return $earliest;
        }

        $payoutDate = $paidAt->copy()->startOfMonth()->addMonthNoOverflow()->day(self::payoutDay())->startOfDay();
        return $payoutDate->max($earliest);
    }

    /** The next payout day on the calendar, shown to agents. */
    public static function nextPayoutDate(): Carbon
    {
        $thisMonth = now()->startOfMonth()->day(self::payoutDay());
        return $thisMonth->isFuture() ? $thisMonth : now()->startOfMonth()->addMonthNoOverflow()->day(self::payoutDay());
    }
}