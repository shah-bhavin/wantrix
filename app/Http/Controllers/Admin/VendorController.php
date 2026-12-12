<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Billing\ActivateSubscriptionAction;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Plan;
use App\Models\Vendor;
use App\Services\Billing\UsageService;
use Illuminate\Http\Request;

class VendorController extends Controller
{
    public function index(Request $request)
    {
        $query = Vendor::with('agent.user')->withCount('users');
        if ($search = trim((string) $request->query('q'))) {
            $query->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
        }
        $vendors = $query->latest()->paginate(25)->withQueryString();
        $vendors->getCollection()->each->currentSubscription();    // loads the plan once per row

        return view('admin.vendors.index', ['vendors' => $vendors]);
    }

    public function show(Vendor $vendor, UsageService $usage)
    {
        return view('admin.vendors.show', [
            'vendor' => $vendor->load('agent.user', 'users'), 'subscription' => $vendor->currentSubscription(),
            'history' => $vendor->subscriptions()->with('plan')->limit(15)->get(), 'payments' => $vendor->payments()->with('plan')->limit(15)->get(),
            'usage' => $usage->summary($vendor), 'plans' => Plan::orderBy('sort_order')->get(), 'agents' => Agent::with('user')->get(),
        ]);
    }

    /** Give a business a plan for N days without payment (gift, cash payment, support case). */
    public function grant(Request $request, Vendor $vendor, ActivateSubscriptionAction $activate)
    {
        $data = $request->validate(['plan_id' => 'required|exists:plans,id', 'days' => 'required|integer|min:1|max:3650', 'notes' => 'nullable|string|max:200']);
        $activate->execute($vendor, Plan::findOrFail($data['plan_id']), (int) $data['days'], 'admin', $data['notes'] ?? 'Granted by admin');
        return back()->with('status', 'Plan granted.');
    }

    /** End the current plan right now. */
    public function endPlan(Vendor $vendor)
    {
        $vendor->currentSubscription()?->update(['status' => SubscriptionStatus::Cancelled, 'cancelled_at' => now(), 'ends_at' => now(), 'notes' => 'Ended by admin']);
        return back()->with('status', 'Plan ended.');
    }

    public function toggleSuspend(Vendor $vendor)
    {
        $vendor->update(['is_suspended' => ! $vendor->is_suspended]);
        return back()->with('status', $vendor->is_suspended ? 'Business suspended.' : 'Business activated.');
    }

    public function assignAgent(Request $request, Vendor $vendor)
    {
        $data = $request->validate(['agent_id' => 'nullable|exists:agents,id']);
        $vendor->update(['agent_id' => $data['agent_id'] ?? null]);
        return back()->with('status', 'Agent updated. It affects future payments only.');
    }
}
