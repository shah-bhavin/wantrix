@extends('layouts.app')
@section('title', 'Email')
@section('content')
<x-page-title title="Email settings" subtitle="Used for password reset, email verification, plan reminders and lead alerts." />

@if($driver === 'log')
  <div class="mb-4 max-w-3xl rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900"><b>Emails are not really being sent.</b> The mail driver is "log", so every email is only written to <code>storage/logs/laravel.log</code>. Fill in the SMTP details below.</div>
@endif
@unless($queueRunning)
  <div class="mb-4 max-w-3xl rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900"><b>The background worker is not running.</b> Password reset and verification emails are sent immediately and do not need it, but plan reminders and lead alerts wait in the queue until <code>php artisan queue:work</code> runs.</div>
@endunless

<form method="POST" action="/admin/email" x-data="{ preset(p) { const m = {
        gmail: ['smtp.gmail.com', 587, 'tls'], hostinger: ['smtp.hostinger.com', 465, 'ssl'], brevo: ['smtp-relay.brevo.com', 587, 'tls'],
        zoho: ['smtp.zoho.in', 465, 'ssl'], outlook: ['smtp.office365.com', 587, 'tls'], sendgrid: ['smtp.sendgrid.net', 587, 'tls'], }[p];
      if (m) { $refs.host.value = m[0]; $refs.port.value = m[1]; $refs.enc.value = m[2]; } }" class="card max-w-3xl space-y-4 p-6 text-sm">
  @csrf @method('PUT')
  <div>
    <div class="label">Quick fill</div>
    <div class="flex flex-wrap gap-2">@foreach(['gmail' => 'Gmail', 'hostinger' => 'Hostinger', 'brevo' => 'Brevo', 'zoho' => 'Zoho', 'outlook' => 'Outlook', 'sendgrid' => 'SendGrid'] as $k => $l)<button type="button" @click="preset('{{ $k }}')" class="btn btn-secondary btn-sm">{{ $l }}</button>@endforeach</div>
  </div>
  @if($errors->any())<div class="rounded-lg bg-red-50 px-3 py-2 text-red-700">{{ $errors->first() }}</div>@endif
  <div class="grid gap-4 sm:grid-cols-3">
    <div class="sm:col-span-2"><label class="label">SMTP host</label><input x-ref="host" name="host" required value="{{ old('host', $s['host']) }}" placeholder="smtp.gmail.com" class="input"></div>
    <div><label class="label">Port</label><input x-ref="port" name="port" type="number" required value="{{ old('port', $s['port'] ?: 587) }}" class="input"></div>
    <div><label class="label">Security</label><select x-ref="enc" name="encryption" class="input"><option value="tls" @selected(old('encryption', $s['encryption'] ?: 'tls') === 'tls')>TLS (port 587)</option><option value="ssl" @selected(old('encryption', $s['encryption']) === 'ssl')>SSL (port 465)</option></select></div>
    <div><label class="label">Username</label><input name="username" value="{{ old('username', $s['username']) }}" autocomplete="off" class="input" placeholder="you@gmail.com"></div>
    <div><label class="label">Password</label><input name="password" type="password" autocomplete="new-password" class="input" placeholder="{{ $s['password'] !== '' ? '•••••••• saved (type to replace)' : 'App password' }}"></div>
    <div><label class="label">Send from (email)</label><input name="from_address" type="email" required value="{{ old('from_address', $s['from_address'] ?: $from) }}" class="input"></div>
    <div><label class="label">Sender name</label><input name="from_name" value="{{ old('from_name', $s['from_name'] ?: config('app.name')) }}" class="input"></div>
  </div>
  <div class="rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
    <b>Gmail:</b> turn on 2-step verification, create an <b>App password</b> and use it here (your normal password will not work). The "Send from" address must be the same Gmail address.
    <b>Hostinger / business email:</b> use the SMTP details from your email panel. <b>Not arriving?</b> Check the spam folder, and make sure the "Send from" address belongs to the mail account.
  </div>
  <div class="flex gap-2"><button class="btn btn-primary">Save</button></div>
</form>

<div class="mt-6 grid max-w-3xl gap-6 md:grid-cols-2">
  <form method="POST" action="/admin/email/test" class="card space-y-3 p-6 text-sm">@csrf
    <div class="font-semibold">Send a test email</div>
    <input name="to" type="email" required value="{{ old('to', auth()->user()->email) }}" class="input">
    <button class="btn btn-secondary">Send test now</button>
    <p class="hint">It is sent immediately, so if something is wrong you see the exact reason here.</p>
  </form>
  <div class="card space-y-2 p-6 text-sm">
    <div class="font-semibold">Right now</div>
    <div class="flex justify-between"><span class="text-slate-500">Mail driver</span><b>{{ $driver }}</b></div>
    <div class="flex justify-between"><span class="text-slate-500">Server</span><b>{{ $host ?: 'none' }}</b></div>
    <div class="flex justify-between"><span class="text-slate-500">Site address</span><b class="truncate">{{ $appUrl }}</b></div>
    <p class="hint">Links inside emails use this site address. If it is wrong, set <code>APP_URL</code> in your .env file.</p>
    <form method="POST" action="/admin/email" onsubmit="return confirm('Remove the saved email settings?')">@csrf @method('DELETE')<button class="text-xs text-red-600 hover:underline">Remove saved settings (use .env)</button></form>
  </div>
</div>
@endsection
