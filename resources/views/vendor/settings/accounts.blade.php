@extends('layouts.app')
@section('title', 'WhatsApp numbers')
@section('content')
@include('vendor.settings._nav')

@if($embeddedSignup)
<div class="card mb-6 border-l-4 !border-l-blue-600 p-5 text-sm" x-data="embeddedSignup()">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div><div class="font-semibold">Connect with WhatsApp (recommended)</div>
      <p class="mt-1 text-slate-600">Log in with Facebook, pick or create your WhatsApp Business account and number. No tokens to copy.</p></div>
    <button type="button" @click="launch()" :disabled="busy" class="btn bg-blue-600 text-white hover:bg-blue-700"><i data-lucide="link" class="h-4 w-4"></i><span x-text="busy ? 'Working…' : 'Connect WhatsApp number'"></span></button>
  </div>
  <p x-show="msg" x-text="msg" class="mt-3 text-xs" :class="ok ? 'text-emerald-700' : 'text-red-600'"></p>
</div>
<script>window.fbAsyncInit = function () { FB.init({appId: '{{ config('wantrix.meta.app_id') }}', autoLogAppEvents: true, xfbml: true, version: '{{ config('wantrix.graph_version') }}'}); };</script>
<script async defer crossorigin="anonymous" src="https://connect.facebook.net/en_US/sdk.js" data-navigate-once></script>
<script>
  function embeddedSignup() {
    return {
      busy: false, msg: '', ok: false, code: null, info: null, sending: false,
      init() {
        window.addEventListener('message', (e) => {
          if (!e.origin || !e.origin.endsWith('facebook.com')) return;
          let d; try { d = JSON.parse(e.data); } catch (_) { return; }
          if (d.type !== 'WA_EMBEDDED_SIGNUP') return;
          if (d.event === 'FINISH') { this.info = d.data; this.submit(); }
          else if (d.event === 'CANCEL') this.fail('Signup cancelled' + (d.data && d.data.current_step ? ' at step: ' + d.data.current_step : '') + '.');
          else if (d.event === 'ERROR') this.fail((d.data && d.data.error_message) || 'Meta reported an error.');
          else if (String(d.event).startsWith('FINISH')) this.fail('A WhatsApp account was created but no phone number was added. Run the signup again and add a number.');
        });
      },
      fail(m) { this.busy = false; this.ok = false; this.msg = m; },
      launch() {
        this.msg = ''; this.code = null; this.info = null; this.busy = true;
        if (typeof FB === 'undefined') return this.fail('The Facebook SDK did not load (ad-blocker or no HTTPS?).');
        FB.login((r) => {
          if (r.authResponse && r.authResponse.code) { this.code = r.authResponse.code; this.submit(); }
          else this.fail('Login was cancelled or not authorised.');
        }, {config_id: '{{ config('wantrix.meta.es_config_id') }}', response_type: 'code', override_default_response_type: true, extras: {setup: {}}});
      },
      async submit() {
        if (!this.code || !this.info || this.sending) return;
        this.sending = true; this.msg = 'Finishing setup with Meta…'; this.ok = true;
        try {
          const r = await fetch('/settings/accounts/embedded', {method: 'POST',
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content},
            body: JSON.stringify({code: this.code, phone_number_id: this.info.phone_number_id, waba_id: this.info.waba_id, business_id: this.info.business_id})});
          const j = await r.json();
          if (!r.ok) throw new Error((j.errors && j.errors.signup && j.errors.signup[0]) || j.message || 'Failed');
          location.reload();
        } catch (e) { this.sending = false; this.fail(e.message); }
      }
    };
  }
</script>
@else
<div class="mb-6 rounded-xl bg-slate-100 p-4 text-xs text-slate-600">One-click <b>Embedded Signup</b> is off. Set <code>META_APP_ID</code>, <code>META_APP_SECRET</code> and <code>META_ES_CONFIG_ID</code> in <code>.env</code> to enable it.</div>
@endif

<div class="grid gap-6 xl:grid-cols-2">
  <div class="space-y-4">
    @forelse($accounts as $a)
    <div class="card space-y-3 p-5 text-sm">
      <div class="flex items-start justify-between gap-2">
        <div><div class="text-base font-semibold">{{ $a->name }}</div><div class="text-slate-500">{{ $a->display_phone }}</div></div>
        <div class="flex flex-wrap justify-end gap-1"><x-badge :color="$a->is_active ? 'emerald' : 'slate'">{{ $a->is_active ? 'Active' : 'Off' }}</x-badge><x-badge :color="$a->connection->color()">{{ $a->connection->label() }}</x-badge></div>
      </div>

      {{-- health: this answers "why is my chat not coming?" --}}
      <div class="grid grid-cols-2 gap-2 text-xs">
        <div class="rounded-lg p-2 {{ $a->last_webhook_at && $a->last_webhook_at->gt(now()->subDays(7)) ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-900' }}">
          <div class="font-semibold">Meta → us</div>{{ $a->last_webhook_at ? 'Last news '.$a->last_webhook_at->diffForHumans() : 'Nothing received yet. Check the webhook setup below.' }}</div>
        <div class="rounded-lg p-2 {{ $queueRunning ? 'bg-emerald-50 text-emerald-800' : 'bg-red-50 text-red-800' }}"><div class="font-semibold">Background worker</div>{{ $queueRunning ? 'Running' : 'Not running' }}</div>
      </div>
      @if($a->paused_until && $a->paused_until->isFuture())<div class="rounded-lg bg-amber-50 p-2 text-xs text-amber-800">Sending is paused until {{ $a->paused_until->format('H:i') }} after repeated failures. Tick "Resume" under Edit to clear it.</div>@endif

      <div><div class="text-xs text-slate-500">Callback URL (paste in Meta, WhatsApp, Configuration)</div><code class="break-all text-xs select-all">{{ $a->webhookUrl() }}</code></div>
      <div><div class="text-xs text-slate-500">Verify token</div><code class="text-xs select-all">{{ $a->verify_token }}</code></div>
      <details><summary class="cursor-pointer text-xs font-medium text-brand-700">Edit</summary>
        <form method="POST" action="/settings/accounts/{{ $a->id }}" class="mt-3 space-y-2">@csrf @method('PUT')
          <input name="name" value="{{ $a->name }}" class="input">
          <input name="waba_id" value="{{ $a->waba_id }}" placeholder="WhatsApp Business Account ID (needed for templates)" class="input">
          <input name="access_token" placeholder="New access token (blank = keep)" class="input">
          <input name="app_secret" placeholder="New app secret (blank = keep)" class="input">
          <div><label class="label">Daily send limit (0 = no limit)</label><input name="daily_send_cap" type="number" min="0" value="{{ $a->daily_send_cap }}" class="input"></div>
          <label class="flex gap-2 text-xs"><input type="checkbox" name="is_active" value="1" @checked($a->is_active) class="rounded"> Active</label>
          <label class="flex gap-2 text-xs"><input type="checkbox" name="resume" value="1" class="rounded"> Resume paused sending</label>
          <button class="btn btn-secondary btn-sm">Save</button>
        </form>
        <form method="POST" action="/settings/accounts/{{ $a->id }}" onsubmit="return confirm('Remove this number and all its chats?')" class="mt-2">@csrf @method('DELETE')<button class="text-xs text-red-600 hover:underline">Remove number</button></form>
      </details>
    </div>
    @empty<div class="card"><x-empty icon="smartphone" title="No WhatsApp number connected" text="Use the Connect button above, or the manual form." /></div>@endforelse
  </div>

  <form method="POST" action="/settings/accounts" class="card space-y-3 p-5 text-sm">@csrf
    <div class="font-semibold">Connect manually (Cloud API details)</div>
    <input name="name" required placeholder="Label, e.g. Support" value="{{ old('name') }}" class="input">
    <input name="phone_number_id" required placeholder="Phone number ID" value="{{ old('phone_number_id') }}" class="input">
    <input name="waba_id" placeholder="WhatsApp Business Account ID" value="{{ old('waba_id') }}" class="input">
    <input name="access_token" required placeholder="Permanent access token (System User)" class="input">
    <input name="app_secret" placeholder="Meta App Secret (verifies webhook signatures)" class="input">
    <input name="daily_send_cap" type="number" min="0" placeholder="Daily send limit (default 1000)" class="input">
    <button class="btn btn-primary">Verify and connect</button>
    <ol class="list-decimal space-y-1 pl-4 pt-2 text-xs text-slate-500">
      <li>Meta for Developers, your app, WhatsApp, API Setup: copy the Phone number ID and Business Account ID.</li>
      <li>Create a permanent token with a System User (whatsapp_business_messaging + whatsapp_business_management).</li>
      <li>After connecting, paste the Callback URL and Verify token into WhatsApp, Configuration, Webhook, and subscribe to <b>messages</b>.</li>
      <li>Add your App Secret here so incoming webhooks are checked for authenticity.</li>
    </ol>
  </form>
</div>
@endsection
