<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

/** Forgot password: email a link, then choose a new password. */
class PasswordResetController extends Controller
{
    public function showForgot()
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        try {
            Password::sendResetLink($request->only('email'));
        } catch (Throwable $e) {
            report($e);                                       // the real reason is in storage/logs/laravel.log
            return back()->withInput()->withErrors(['email' => 'We could not send the email right now. Please tell the site owner (Admin, Email settings).']);
        }
        // The same answer whether or not the email has an account, so nobody can use this form to find out who is registered.
        return back()->with('status', 'If that email has an account, we have sent a link to reset the password. It is valid for 60 minutes.');
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => 'required|min:8|confirmed']);

        $status = Password::reset($data, function ($user, $password) {
            $user->forceFill(['password' => $password])->setRememberToken(Str::random(60));   // the "hashed" cast encrypts it
            $user->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect('/login')->with('status', 'Your password was changed. Please sign in.')
            : back()->withInput($request->only('email'))->withErrors(['email' => 'This reset link is invalid or has expired. Please ask for a new one.']);
    }
}
