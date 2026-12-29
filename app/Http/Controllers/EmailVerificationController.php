<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\VerifyEmailAddress;
use Illuminate\Http\Request;
use Throwable;

class EmailVerificationController extends Controller
{
    /** The link inside the email (it is signed, so nobody can forge it). Works even if the person is not logged in. */
    public function verify(Request $request, int $id, string $hash)
    {
        $user = User::findOrFail($id);
        abort_unless(hash_equals(sha1($user->email), $hash), 403);

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }
        return redirect('/home')->with('status', 'Your email is verified. Thank you!');
    }

    /** The "send again" button in the yellow banner. */
    public function send(Request $request)
    {
        $user = $request->user();
        if ($user->email_verified_at) {
            return back()->with('status', 'Your email is already verified.');
        }
        try {
            $user->notify(new VerifyEmailAddress);
        } catch (Throwable $e) {
            report($e);
            return back()->with('error', 'We could not send the email. Ask the site owner to check Admin, Email, and press "Send test now".');
        }
        return back()->with('status', 'We sent a verification link to '.$user->email.'.');
    }
}
