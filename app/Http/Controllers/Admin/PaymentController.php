<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with('vendor', 'plan', 'commission')->latest('id');
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        return view('admin.payments.index', [
            'payments' => $query->paginate(30)->withQueryString(), 'status' => $status, 'statuses' => PaymentStatus::options(),
            'total' => Payment::where('status', PaymentStatus::Paid->value)->sum('amount_paise'),
        ]);
    }
}
