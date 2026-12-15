<?php

namespace App\Http\Controllers\Agent;

use App\Enums\CommissionStatus;
use App\Enums\PayoutMethod;
use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Support\CommissionSchedule;

/** The Agent portal: referral link, the businesses they brought, commissions, payouts and payment settings. */
class PortalController extends Controller
{
    protected function agent(Request $request)
    {
        return $request->user()->agent;
    }

    public function dashboard(Request $request)
    {
        $agent = $this->agent($request);
        $sum = fn (CommissionStatus ...$statuses) => $agent->commissions()->whereIn('status', array_map(fn ($s) => $s->value, $statuses))->sum('amount_paise');

        return view('agent.dashboard', [
            'nextPayout' => config('wantrix.agents.payout_mode') === 'next_month' ? CommissionSchedule::nextPayoutDate() : null,
            'agent' => $agent,
            'customers' => $agent->vendors()->count(),
            'paying' => $agent->vendors()->get()->filter(fn (Vendor $v) => $v->currentSubscription()?->status->value === 'active')->count(),
            'onHold' => $sum(CommissionStatus::Pending), 'payable' => $sum(CommissionStatus::Payable), 'paid' => $sum(CommissionStatus::Paid),
            'recent' => $agent->commissions()->with('vendor')->limit(8)->get(),
        ]);
    }

    public function customers(Request $request)
    {
        $vendors = $this->agent($request)->vendors()->latest()->get();
        $vendors->each->currentSubscription();
        return view('agent.customers', ['vendors' => $vendors]);
    }

    public function commissions(Request $request)
    {
        return view('agent.commissions', ['commissions' => $this->agent($request)->commissions()->with('vendor', 'payment')->paginate(30)]);
    }

    public function payouts(Request $request)
    {
        return view('agent.payouts', ['payouts' => $this->agent($request)->payouts()->get()]);
    }

    public function settings(Request $request)
    {
        return view('agent.settings', ['agent' => $this->agent($request), 'methods' => PayoutMethod::options()]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'payout_method' => ['required', Rule::enum(PayoutMethod::class)], 'upi_id' => 'nullable|string|max:80',
            'bank_account_name' => 'nullable|string|max:120', 'bank_account_number' => 'nullable|string|max:30',
            'bank_ifsc' => 'nullable|string|max:16', 'bank_name' => 'nullable|string|max:80', 'pan' => 'nullable|string|max:12',
        ]);

        if ($data['payout_method'] === PayoutMethod::Upi->value && empty($data['upi_id'])) {
            throw ValidationException::withMessages(['upi_id' => 'Enter your UPI ID.']);
        }
        if ($data['payout_method'] === PayoutMethod::Bank->value
            && (empty($data['bank_account_number']) || empty($data['bank_ifsc']) || empty($data['bank_account_name']))) {
            throw ValidationException::withMessages(['bank_account_number' => 'Enter account holder name, account number and IFSC.']);
        }

        $this->agent($request)->update($data + ['payout_method' => PayoutMethod::from($data['payout_method'])]);
        return back()->with('status', 'Payment details saved.');
    }
}
