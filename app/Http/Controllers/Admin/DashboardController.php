<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CommissionStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\Vendor;

/** Super admin home: the health of the whole business at a glance. */
class DashboardController extends Controller
{
    public function index()
    {
        $paid = Payment::where('status', PaymentStatus::Paid->value);

        return view('admin.dashboard', [
            'vendors' => Vendor::count(),
            'newVendors' => Vendor::where('created_at', '>=', now()->subDays(30))->count(),
            'activePaid' => Subscription::where('status', SubscriptionStatus::Active->value)->where('ends_at', '>', now())->count(),
            'trials' => Subscription::where('status', SubscriptionStatus::Trial->value)->where('ends_at', '>', now())->count(),
            'revenueMonth' => (clone $paid)->where('paid_at', '>=', now()->startOfMonth())->sum('amount_paise'),
            'revenueTotal' => (clone $paid)->sum('amount_paise'),
            'payable' => Commission::where('status', CommissionStatus::Payable->value)->sum('amount_paise'),
            'onHold' => Commission::where('status', CommissionStatus::Pending->value)->sum('amount_paise'),
            'expiring' => Subscription::with('vendor', 'plan')->whereIn('status', SubscriptionStatus::liveValues())
                ->whereBetween('ends_at', [now(), now()->addDays(7)])->orderBy('ends_at')->limit(8)->get(),
            'recentPayments' => Payment::with('vendor', 'plan')->where('status', PaymentStatus::Paid->value)->latest('paid_at')->limit(8)->get(),
        ]);
    }
}
