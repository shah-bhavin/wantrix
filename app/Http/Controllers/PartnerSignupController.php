<?php

namespace App\Http\Controllers;

use App\Actions\Agents\CreateAgentAction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** A freelancer / partner registers himself. He gets an AGENT login (not a business login) and a referral link. */
class PartnerSignupController extends Controller
{
    public function show()
    {
        abort_unless(config('wantrix.agents.self_signup'), 404);
        return view('auth.partner-join');
    }

    public function store(Request $request, CreateAgentAction $create)
    {
        abort_unless(config('wantrix.agents.self_signup'), 404);
        $data = $request->validate([
            'name' => 'required|string|max:120', 'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|max:20', 'password' => 'required|min:8|confirmed',
        ]);

        $agent = $create->execute($data + [
            'commission_percent' => config('wantrix.agents.default_commission_percent'), 'commission_rule' => 'every_payment',
        ]);

        if (config('wantrix.agents.require_approval')) {
            $agent->update(['is_active' => false]);
            $agent->user->update(['is_active' => false]);
            return redirect('/login')->with('status', 'Thank you! Your partner account is waiting for approval. You can log in once it is approved.');
        }

        Auth::login($agent->user);
        return redirect('/agent');
    }
}