<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CreditStatus;
use App\Enums\CreditType;
use App\Http\Controllers\Controller;
use App\Models\CreditEntry;
use App\Models\Vendor;
use App\Services\Billing\CreditService;
use App\Support\Money;
use Illuminate\Http\Request;

/** Super admin: see every business's referral credit, correct it, or cancel an entry. */
class CreditController extends Controller
{
    public function index(CreditService $credits)
    {
        $vendors = Vendor::whereHas('creditEntries')->orderBy('name')->limit(200)->get()->map(fn ($v) => [
            'vendor' => $v, 'available' => $credits->available($v), 'pending' => $credits->pending($v),
            'earned' => $credits->totalEarned($v), 'used' => $credits->totalUsed($v),
        ]);

        return view('admin.credits', [
            'rows' => $vendors, 'entries' => CreditEntry::with('vendor', 'sourceVendor', 'creator')->latest('id')->limit(40)->get(),
            'allVendors' => Vendor::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** Positive amount adds credit, negative amount removes it. */
    public function adjust(Request $request, CreditService $credits)
    {
        $data = $request->validate(['vendor_id' => 'required|exists:vendors,id', 'amount' => 'required|numeric|not_in:0', 'note' => 'required|string|max:200']);
        $credits->adjust(Vendor::findOrFail($data['vendor_id']), Money::toPaise($data['amount']), $data['note'], $request->user());
        return back()->with('status', 'Credit updated.');
    }

    public function cancel(CreditEntry $entry)
    {
        abort_if($entry->type === CreditType::Used, 422, 'Credit that was used on a bill cannot be cancelled.');
        $entry->update(['status' => CreditStatus::Cancelled]);
        return back()->with('status', 'Entry cancelled.');
    }
}