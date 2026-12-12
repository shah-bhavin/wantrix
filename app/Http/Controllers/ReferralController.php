<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use Illuminate\Http\Request;

/** An agent shares  https://yoursite.com/r/CODE . We remember the code for 30 days and use it at sign-up. */
class ReferralController extends Controller
{
    public function __invoke(Request $request, string $code)
    {
        if (Agent::where('referral_code', $code)->where('is_active', true)->exists()) {
            $request->session()->put('referral_code', $code);
            cookie()->queue(cookie('ref', $code, 60 * 24 * 30));
        }
        return redirect('/register');
    }
}
