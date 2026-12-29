<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\MailSettings;
use App\Support\QueueHealth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Super admin: where emails are sent from, and a button that proves it works (and shows the real error when it does not). */
class EmailSettingsController extends Controller
{
    public function edit()
    {
        return view('admin.email', [
            's' => MailSettings::all(), 'driver' => config('mail.default'), 'host' => config('mail.mailers.smtp.host'),
            'from' => config('mail.from.address'), 'queueRunning' => QueueHealth::isRunning(), 'appUrl' => config('app.url'),
        ]);
    }

    public function update(Request $request)
    {
        $d = $request->validate([
            'host' => 'required|string|max:190', 'port' => 'required|integer|min:1|max:65535', 'username' => 'nullable|string|max:190',
            'password' => 'nullable|string|max:300', 'encryption' => 'required|in:tls,ssl', 'from_address' => 'required|email|max:190', 'from_name' => 'nullable|string|max:120',
        ]);
        MailSettings::save($d);
        return back()->with('status', 'Email settings saved. Now send a test email to check them.');
    }

    public function clear()
    {
        MailSettings::clear();
        return back()->with('status', 'Saved email settings removed. The .env file is used again.');
    }

    /** Sent right now (not through the queue), so a wrong password or blocked port shows up here as a clear message. */
    public function test(Request $request)
    {
        $to = $request->validate(['to' => 'required|email'])['to'];
        try {
            Mail::raw('This is a test email from '.config('app.name').'. If you can read this, your email settings work.', fn ($m) => $m->to($to)->subject('Test email from '.config('app.name')));
        } catch (Throwable $e) {
            return back()->withInput()->with('error', 'The email could not be sent: '.$e->getMessage());
        }

        $note = config('mail.default') === 'log' ? ' But the mail driver is "log", so it was only written to storage/logs/laravel.log. Save your SMTP details above.' : '';
        return back()->with($note ? 'error' : 'status', "Test email handed to the mail server for {$to}. Check the inbox and the spam folder.".$note);
    }
}
