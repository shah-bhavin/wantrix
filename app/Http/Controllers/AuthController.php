<?php

namespace App\Http\Controllers;

use App\Actions\Auth\AcceptInvitationAction;
use App\Actions\Auth\RegisterVendorAction;
use App\Models\Invitation;
use App\Support\VendorContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /** "/home": send each kind of user to their own area. */
    public function home(Request $request)
    {
        return redirect($request->user()->type->home());
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required']);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Wrong email or password.'])->onlyInput('email');
        }
        $user = $request->user();
        if ($user->is_active === false) {
            Auth::logout();
            return back()->withErrors(['email' => $user->isAgent() ? 'Your partner account is waiting for approval (or has been switched off).' : 'This account is switched off.']);
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        return redirect()->intended($user->type->home());
    }

    public function showRegister(Request $request)
    {
        abort_unless(config('wantrix.signup_enabled'), 404);
        return view('auth.register', ['invitation' => null, 'referralCode' => $request->session()->get('referral_code') ?? $request->cookie('ref')]);
    }

    public function register(Request $request, RegisterVendorAction $register)
    {
        abort_unless(config('wantrix.signup_enabled'), 404);
        $data = $request->validate([
            'company' => 'required|string|max:120', 'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email', 'password' => 'required|min:8|confirmed',
        ]);

        $user = $register->execute($data, $request->session()->get('referral_code') ?? $request->cookie('ref'));
        Auth::login($user);
        $request->session()->regenerate();
        return redirect('/settings/accounts')->with('status', 'Welcome! Your free trial has started. Connect your WhatsApp number to begin.');
    }

    public function showInvite(string $token)
    {
        return view('auth.register', ['invitation' => $this->findInvitation($token), 'referralCode' => null]);
    }

    public function acceptInvite(Request $request, string $token, AcceptInvitationAction $accept)
    {
        $invitation = $this->findInvitation($token);
        $data = $request->validate(['name' => 'required|string|max:120', 'password' => 'required|min:8|confirmed']);

        Auth::login($accept->execute($invitation, $data));
        return redirect('/dashboard');
    }

    protected function findInvitation(string $token): Invitation
    {
        return VendorContext::withoutVendor(fn () => Invitation::where('token', $token)->where('expires_at', '>', now())->firstOrFail());
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
}
