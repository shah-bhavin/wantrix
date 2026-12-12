<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Agents\PayAgentAction;
use App\Enums\CommissionStatus;
use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Payout;
use Illuminate\Http\Request;

/** Agents are paid OUTSIDE the app (UPI / bank). Here the admin sees who to pay and records the payment. */
class PayoutController extends Controller
{
    public function index()
    {
        $agents = Agent::with('user')
            ->withSum(['commissions as payable' => fn ($q) => $q->where('status', CommissionStatus::Payable->value)], 'amount_paise')
            ->withSum(['commissions as on_hold' => fn ($q) => $q->where('status', CommissionStatus::Pending->value)], 'amount_paise')
            ->get()->filter(fn ($a) => $a->payable > 0 || $a->on_hold > 0)->values();

        return view('admin.payouts.index', [
            'agents' => $agents, 'history' => Payout::with('agent.user', 'paidBy')->latest('id')->limit(30)->get(),
            'minimum' => config('wantrix.agents.min_payout_paise'),
        ]);
    }

    public function pay(Request $request, Agent $agent, PayAgentAction $pay)
    {
        $data = $request->validate(['reference' => 'required|string|max:100', 'notes' => 'nullable|string|max:300']);
        $payout = $pay->execute($agent, $request->user(), $data['reference'], $data['notes'] ?? null);
        return back()->with('status', 'Payout recorded: '.\App\Support\Money::format($payout->amount_paise).' to '.$agent->user->name.'.');
    }
}
