@extends('layouts.app')
@section('title', 'Settings')
@section('content')
@php
  $badge = fn ($key) => match ($sources[$key] ?? 'none') {
    'database' => '<span class="badge badge-emerald">Saved in admin</span>',
    'env' => '<span class="badge badge-blue">From .env</span>',
    default => '<span class="badge badge-amber">Not set</span>',
  };
  $isLive = str_starts_with($keyId, 'rzp_live_');
@endphp
<x-page-title title="Platform settings" subtitle="Change these here. Values saved here win over the .env file." />

<form method="POST" action="/admin/settings" class="space-y-6">
  @csrf @method('PUT')

  {{-- ===================== Agent program ===================== --}}
  <div class="card max-w-3xl space-y-4 p-6 text-sm">
    <div class="text-base font-semibold">Agent / freelancer program</div>

    <div class="grid gap-4 sm:grid-cols-3">
      <div><label class="label">When is commission paid? (AGENT_PAYOUT_MODE)</label>
        <select name="payout_mode" class="input">
          <option value="next_month" @selected(config('wantrix.agents.payout_mode') === 'next_month')>On a fixed day of next month</option>
          <option value="hold_days" @selected(config('wantrix.agents.payout_mode') === 'hold_days')>After the hold days only</option>
        </select></div>
      <div><label class="label">Payout day of the month, 1 to 28 (AGENT_PAYOUT_DAY)</label>
        <input name="payout_day" type="number" min="1" max="28" value="{{ old('payout_day', config('wantrix.agents.payout_day')) }}" class="input"></div>
      <div><label class="label">Minimum wait in days (AGENT_COMMISSION_HOLD_DAYS)</label>
        <input name="hold_days" type="number" min="0" max="90" value="{{ old('hold_days', config('wantrix.agents.hold_days')) }}" class="input"><p class="hint">Refund window after the member's payment.</p></div>
    </div>

    <div class="space-y-2">
      <label class="flex items-start gap-2"><input type="checkbox" name="self_signup" value="1" @checked(config('wantrix.agents.self_signup')) class="mt-0.5 rounded">
        <span><b>Freelancers can register themselves</b> at <code>/partner/join</code> (AGENT_SELF_SIGNUP)</span></label>
      <label class="flex items-start gap-2"><input type="checkbox" name="require_approval" value="1" @checked(config('wantrix.agents.require_approval')) class="mt-0.5 rounded">
        <span><b>I must approve each new freelancer</b> before they can log in (AGENT_REQUIRE_APPROVAL)</span></label>
    </div>
    <label class="flex items-center gap-2 text-xs text-slate-500"><input type="checkbox" name="reset_agents" value="1" class="rounded"> Reset the agent settings above to the .env values</label>
  </div>
  
  
  {{-- ===================== Business referral (bill credit) ===================== --}}
  <div class="card max-w-3xl space-y-4 p-6 text-sm">
    <div class="text-base font-semibold">Business referral: bill credit</div>
    <p class="text-slate-500">A business that refers another business gets <b>credit on its next bill</b>, not cash. Fully managed in <a href="/admin/credits" class="link">Referral credits</a>.</p>
    <label class="flex items-center gap-2"><input type="checkbox" name="ref_enabled" value="1" @checked(config('wantrix.vendor_referral.enabled')) class="rounded"> <b>Referral program is ON</b> (VENDOR_REFERRAL_ENABLED)</label>
    <div class="grid gap-4 sm:grid-cols-3">
      <div><label class="label">Reward % of the referred business's payment, without GST (VENDOR_REFERRAL_PERCENT)</label>
        <input name="ref_percent" type="number" step="0.01" min="0" max="100" value="{{ old('ref_percent', config('wantrix.vendor_referral.percent')) }}" class="input"></div>
      <div><label class="label">Reward on (VENDOR_REFERRAL_RULE)</label>
        <select name="ref_rule" class="input">
          <option value="first_payment" @selected(config('wantrix.vendor_referral.rule') === 'first_payment')>First payment only</option>
          <option value="every_payment" @selected(config('wantrix.vendor_referral.rule') === 'every_payment')>Every payment (renewals too)</option>
        </select></div>
      <div><label class="label">Credit unlocks after days (VENDOR_REFERRAL_HOLD_DAYS)</label>
        <input name="ref_hold_days" type="number" min="0" max="90" value="{{ old('ref_hold_days', config('wantrix.vendor_referral.hold_days')) }}" class="input"><p class="hint">Refund window.</p></div>
    </div>
    <label class="flex items-center gap-2 text-xs text-slate-500"><input type="checkbox" name="reset_referral" value="1" class="rounded"> Reset the business referral settings above to the .env values</label>
  </div>


  {{-- ===================== Payment app ===================== --}}
  <div class="card max-w-3xl space-y-4 p-6 text-sm">
    <div class="flex items-center justify-between">
      <div class="text-base font-semibold">Payment app: Razorpay</div>
      @if($keyId)<span class="badge {{ $isLive ? 'badge-red' : 'badge-amber' }}">{{ $isLive ? 'LIVE mode' : 'TEST mode' }}</span>@endif
    </div>
    <p class="text-slate-500">Leave a box empty to keep the current value. If nothing is saved here, the keys from your <code>.env</code> file are used (RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET, RAZORPAY_WEBHOOK_SECRET).</p>

    <div class="grid gap-4 sm:grid-cols-2">
      <div><label class="label">Key Id {!! $badge('razorpay.key_id') !!}</label>
        <input name="key_id" value="{{ old('key_id', $keyId) }}" placeholder="rzp_live_xxxxxxxx" class="input font-mono text-xs" autocomplete="off"></div>
      <div><label class="label">Key Secret {!! $badge('razorpay.key_secret') !!}</label>
        <input name="key_secret" type="password" placeholder="{{ $sources['razorpay.key_secret'] === 'none' ? 'Paste the key secret' : '•••••••• saved (type to replace)' }}" class="input font-mono text-xs" autocomplete="new-password"></div>
      <div class="sm:col-span-2"><label class="label">Webhook Secret {!! $badge('razorpay.webhook_secret') !!}</label>
        <input name="webhook_secret" type="password" placeholder="{{ $sources['razorpay.webhook_secret'] === 'none' ? 'The secret you typed when creating the Razorpay webhook' : '•••••••• saved (type to replace)' }}" class="input font-mono text-xs" autocomplete="new-password"></div>
    </div>

    <div class="rounded-xl bg-slate-50 p-4 text-xs text-slate-600">
      <div class="mb-1 font-semibold text-slate-700">Webhook to create in the Razorpay dashboard</div>
      URL: <code class="select-all">{{ url('/api/webhooks/razorpay') }}</code><br>
      Events: <code>payment.captured</code>, <code>order.paid</code>, <code>payment.failed</code>, <code>refund.processed</code>
    </div>

    <label class="flex items-center gap-2 text-xs text-slate-500"><input type="checkbox" name="clear_payments" value="1" class="rounded"> Remove the credentials saved here and use the .env file instead</label>
    <p class="text-xs text-slate-400">Secrets saved here are encrypted with your APP_KEY and are never shown again. If you prefer, keep them only in .env.</p>
  </div>

  <button class="btn btn-primary">Save settings</button>
</form>

<form method="POST" action="/admin/settings/test-razorpay" class="mt-4">@csrf
  <button class="btn btn-secondary"><i data-lucide="plug-zap" class="h-4 w-4"></i> Test Razorpay connection</button>
  <span class="ml-2 text-xs text-slate-500">Save first, then test.</span>
</form>
@endsection