<?php

namespace App\Http\Controllers;

use App\Services\Billing\CreditService;
use Illuminate\Http\Request;

/** "Refer and earn" page for a business: its link, who it referred, and its bill credit. */
class ReferralsController extends Controller
{
    public function index(Request $request, CreditService $credits)
    {
        $vendor = $request->user()->vendor;
        $referred = $vendor->referredBusinesses()->latest()->get();
        $referred->each->currentSubscription();

        return view('vendor.referrals', [
            'vendor' => $vendor, 'link' => $vendor->referralUrl(), 'enabled' => (bool) config('wantrix.vendor_referral.enabled'),
            'percent' => config('wantrix.vendor_referral.percent'), 'rule' => config('wantrix.vendor_referral.rule'), 'holdDays' => config('wantrix.vendor_referral.hold_days'),
            'available' => $credits->available($vendor), 'pending' => $credits->pending($vendor),
            'earned' => $credits->totalEarned($vendor), 'used' => $credits->totalUsed($vendor),
            'referred' => $referred, 'entries' => $vendor->creditEntries()->with('sourceVendor')->limit(50)->get(),
        ]);
    }
}