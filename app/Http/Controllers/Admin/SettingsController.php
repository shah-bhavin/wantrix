<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Billing\PaymentGateway;
use App\Support\PlatformSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/** Super admin: agent program rules and the payment app (Razorpay) credentials. */
class SettingsController extends Controller
{
    public function edit()
    {
        return view('admin.settings', [
            'sources' => collect(array_keys(PlatformSettings::FIELDS))->mapWithKeys(fn ($k) => [$k => PlatformSettings::source($k)])->all(),
            'keyId' => (string) config('wantrix.razorpay.key_id'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'payout_mode' => 'required|in:next_month,hold_days',
            'payout_day' => 'required|integer|min:1|max:28',
            'hold_days' => 'required|integer|min:0|max:90',
            'ref_percent' => 'required|numeric|min:0|max:100',
            'ref_rule' => 'required|in:first_payment,every_payment',
            'ref_hold_days' => 'required|integer|min:0|max:90',
            'key_id' => ['nullable', 'regex:/^rzp_(test|live)_[A-Za-z0-9]+$/'],
            'key_secret' => 'nullable|string|max:200',
            'webhook_secret' => 'nullable|string|max:200',
        ], ['key_id.regex' => 'The Key Id must look like rzp_test_xxxx or rzp_live_xxxx.']);

        $agentKeys = ['agents.payout_mode', 'agents.payout_day', 'agents.hold_days', 'agents.self_signup', 'agents.require_approval'];
        $paymentKeys = ['razorpay.key_id', 'razorpay.key_secret', 'razorpay.webhook_secret'];

        // Agent program: either go back to the .env values, or save what the admin typed.
        if ($request->boolean('reset_agents')) {
            PlatformSettings::forget($agentKeys);
        } else {
            PlatformSettings::save([
                'agents.payout_mode' => $data['payout_mode'], 'agents.payout_day' => $data['payout_day'], 'agents.hold_days' => $data['hold_days'],
                'agents.self_signup' => $request->boolean('self_signup') ? '1' : '0',
                'agents.require_approval' => $request->boolean('require_approval') ? '1' : '0',
            ]);
        }

        // Business referral (bill credit)
        $referralKeys = ['vendor_referral.enabled', 'vendor_referral.percent', 'vendor_referral.rule', 'vendor_referral.hold_days'];
        if ($request->boolean('reset_referral')) {
            PlatformSettings::forget($referralKeys);
        } else {
            PlatformSettings::save([
                'vendor_referral.enabled' => $request->boolean('ref_enabled') ? '1' : '0', 'vendor_referral.percent' => $data['ref_percent'],
                'vendor_referral.rule' => $data['ref_rule'], 'vendor_referral.hold_days' => $data['ref_hold_days'],
            ]);
        }

        // Payment app: a blank box means "keep what is there". The checkbox removes the saved values (then .env is used).
        if ($request->boolean('clear_payments')) {
            PlatformSettings::forget($paymentKeys);
        } else {
            $typed = array_filter([
                'razorpay.key_id' => trim((string) ($data['key_id'] ?? '')),
                'razorpay.key_secret' => trim((string) ($data['key_secret'] ?? '')),
                'razorpay.webhook_secret' => trim((string) ($data['webhook_secret'] ?? '')),
            ], fn ($v) => $v !== '');
            PlatformSettings::save($typed);
        }

        return back()->with('status', 'Settings saved.');
    }

    /** Asks Razorpay a harmless question to prove the saved keys work. */
    public function testRazorpay(PaymentGateway $gateway)
    {
        if (! $gateway->isConfigured()) {
            return back()->with('error', 'Razorpay Key Id and Key Secret are not set yet.');
        }

        $response = Http::withBasicAuth(config('wantrix.razorpay.key_id'), config('wantrix.razorpay.key_secret'))
            ->timeout(15)->get('https://api.razorpay.com/v1/orders', ['count' => 1]);

        if ($response->successful()) {
            $mode = str_starts_with((string) config('wantrix.razorpay.key_id'), 'rzp_live_') ? 'LIVE' : 'TEST';
            return back()->with('status', "Razorpay connection works ({$mode} mode).");
        }
        return back()->with('error', 'Razorpay rejected these keys: '.($response->json('error.description') ?? 'HTTP '.$response->status()));
    }
}