<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Agents\CreateAgentAction;
use App\Enums\CommissionRule;
use App\Enums\CommissionStatus;
use App\Http\Controllers\Controller;
use App\Models\Agent;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AgentController extends Controller
{
    public function index()
    {
        $agents = Agent::with('user')->withCount('vendors')
            ->withSum(['commissions as earned' => fn ($q) => $q->where('status', '!=', CommissionStatus::Cancelled->value)], 'amount_paise')
            ->withSum(['commissions as payable' => fn ($q) => $q->where('status', CommissionStatus::Payable->value)], 'amount_paise')
            ->latest()->get();
        return view('admin.agents.index', ['agents' => $agents]);
    }

    public function create()
    {
        return view('admin.agents.form', ['agent' => null, 'rules' => CommissionRule::options(), 'defaultPercent' => config('wantrix.agents.default_commission_percent')]);
    }

    public function store(Request $request, CreateAgentAction $create)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120', 'email' => 'required|email|unique:users,email', 'phone' => 'nullable|string|max:20',
            'password' => 'required|min:8', 'commission_percent' => 'required|numeric|min:0|max:100', 'commission_rule' => ['required', Rule::enum(CommissionRule::class)],
        ]);
        $agent = $create->execute($data);
        return redirect()->route('admin.agents.edit', $agent)->with('status', 'Agent created. Share the login and the referral link with them.');
    }

    public function edit(Agent $agent)
    {
        $agent->load('user', 'vendors');
        return view('admin.agents.form', [
            'agent' => $agent, 'rules' => CommissionRule::options(), 'defaultPercent' => config('wantrix.agents.default_commission_percent'),
            'commissions' => $agent->commissions()->with('vendor')->limit(20)->get(), 'payouts' => $agent->payouts()->limit(10)->get(),
        ]);
    }

    public function update(Request $request, Agent $agent)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120', 'phone' => 'nullable|string|max:20', 'password' => 'nullable|min:8',
            'commission_percent' => 'required|numeric|min:0|max:100', 'commission_rule' => ['required', Rule::enum(CommissionRule::class)], 'notes' => 'nullable|string|max:1000',
        ]);

        $agent->update(['commission_percent' => $data['commission_percent'], 'commission_rule' => CommissionRule::from($data['commission_rule']),
            'is_active' => $request->boolean('is_active'), 'notes' => $data['notes'] ?? null]);
        $agent->user->fill(['name' => $data['name'], 'phone' => $data['phone'] ?? null, 'is_active' => $request->boolean('is_active')]);
        if (! empty($data['password'])) {
            $agent->user->password = $data['password'];
        }
        $agent->user->save();
        return back()->with('status', 'Agent saved. A new commission % applies to future payments only.');
    }
}
