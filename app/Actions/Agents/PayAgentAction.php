<?php

namespace App\Actions\Agents;

use App\Enums\CommissionStatus;
use App\Models\Agent;
use App\Models\Commission;
use App\Models\Payout;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The admin has sent the agent money (UPI / bank) OUTSIDE the app and now records it here.
 * All "Ready to pay" commissions of that agent are bundled into one payout and marked Paid.
 */
class PayAgentAction
{
    public function execute(Agent $agent, User $admin, string $reference, ?string $notes = null): Payout
    {
        return DB::transaction(function () use ($agent, $admin, $reference, $notes) {
            $commissions = Commission::where('agent_id', $agent->id)->where('status', CommissionStatus::Payable->value)->lockForUpdate()->get();
            if ($commissions->isEmpty()) {
                throw ValidationException::withMessages(['reference' => 'This agent has nothing ready to pay.']);
            }

            $payout = Payout::create([
                'agent_id' => $agent->id, 'amount_paise' => $commissions->sum('amount_paise'), 'method' => $agent->payout_method,
                'destination' => $agent->payoutDestination(), 'reference' => $reference, 'notes' => $notes,
                'paid_by' => $admin->id, 'paid_at' => now(),
            ]);

            Commission::whereIn('id', $commissions->pluck('id'))->update([
                'status' => CommissionStatus::Paid->value, 'paid_at' => now(), 'payout_id' => $payout->id,
            ]);
            return $payout;
        });
    }
}
