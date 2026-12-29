@extends('layouts.app')
@section('title', 'Meta Ads connect')
@section('content')
<x-page-title title="Meta Ads" subtitle="Connect your Facebook Page for lead forms, and send sales back to Meta so your ads improve." />
@include('vendor.ads._tabs')

<div class="max-w-4xl space-y-6 text-sm">

  {{-- ============ A. Click-to-WhatsApp ============ --}}
  <div class="card p-6">
    <div class="flex items-center gap-2 text-base font-semibold"><i data-lucide="message-circle" class="h-5 w-5 text-brand-600"></i> Click-to-WhatsApp ads <span class="badge badge-emerald">Works automatically</span></div>
    <p class="mt-2 text-slate-600">Nothing to connect. When you run an ad with the goal <b>Messages, WhatsApp</b> in Meta Ads Manager and a customer taps it, Meta adds the ad details to their first message. Wantrix shows them in the chat and runs your <a href="/ads/rules" class="link">rules</a>.</p>
    <div class="mt-4 rounded-xl bg-slate-50 p-4">
      <div class="mb-2 font-semibold">Link maker (for posts, QR codes and buttons)</div>
      <div x-data="{ n: '{{ preg_replace('/\D/', '', (string) optional($accounts->first())->display_phone) }}', t: 'Hi! I saw your offer.', c: '' }" class="grid gap-3 sm:grid-cols-3">
        <div><label class="label">Your WhatsApp number</label><input x-model="n" class="input" placeholder="919876543210"></div>
        <div><label class="label">Pre-filled message</label><input x-model="t" class="input"></div>
        <div><label class="label">Tracking word (optional)</label><input x-model="c" class="input" placeholder="diwali"><p class="hint">Make a rule that matches this word in the first message.</p></div>
        <div class="sm:col-span-3 flex gap-2"><input readonly :value="'https://wa.me/' + n.replace(/\D/g, '') + '?text=' + encodeURIComponent(t + (c ? ' [' + c + ']' : ''))" class="input select-all font-mono text-xs">
          <button type="button" class="btn btn-secondary" @click="navigator.clipboard.writeText($el.previousElementSibling.value)">Copy</button></div>
      </div>
    </div>
  </div>

  {{-- ============ B. Lead forms ============ --}}
  <div class="card p-6">
    <div class="flex items-center gap-2 text-base font-semibold"><i data-lucide="clipboard-list" class="h-5 w-5 text-brand-600"></i> Lead form ads (Facebook and Instagram)
      @if($setting->lead_subscribed)<span class="badge badge-emerald">Connected</span>@else<span class="badge badge-amber">Not connected</span>@endif</div>
    <p class="mt-2 text-slate-600">When someone fills your instant form, Wantrix gets the lead within seconds, makes a contact, and runs your lead-form rule (usually: an approved template to the customer and an alert for your team).</p>

    <ol class="mt-4 list-decimal space-y-1.5 pl-5 text-slate-600">
      <li>In your Meta app, add the <b>Webhooks</b> product. Choose the object <b>Page</b>, press Subscribe on the field <b>leadgen</b>, and paste the address and token below.</li>
      <li>Your app needs the permissions <code>leads_retrieval</code>, <code>pages_manage_metadata</code>, <code>pages_show_list</code>, <code>pages_read_engagement</code> and <code>ads_management</code> (advanced access needs Meta App Review).</li>
      <li>Create a <b>Page access token</b> for your Page (Graph API Explorer, or a System User token with the Page assigned) and paste it below with the Page ID.</li>
      <li>Press <b>Save</b>, then <b>Test connection</b>, then <b>Send new leads to Wantrix</b>.</li>
    </ol>

    <div class="mt-4 grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-2">
      <div><label class="label">Callback URL (paste in Meta)</label><input readonly value="{{ $webhookUrl }}" class="input select-all font-mono text-xs"></div>
      <div><label class="label">Verify token (paste in Meta)</label><input readonly value="{{ $verifyToken ?: 'Set META_VERIFY_TOKEN in .env first' }}" class="input select-all font-mono text-xs"></div>
    </div>

    <form method="POST" action="/ads/connect/page" class="mt-4 space-y-4">@csrf @method('PUT')
      @if($errors->any())<div class="rounded-lg bg-red-50 px-3 py-2 text-red-700">{{ $errors->first() }}</div>@endif
      <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label">Facebook Page ID</label><input name="page_id" value="{{ old('page_id', $setting->page_id) }}" required class="input font-mono" placeholder="105234567890123">@if($setting->page_name)<p class="hint">Connected page: {{ $setting->page_name }}</p>@endif</div>
        <div><label class="label">Page access token</label><input name="page_token" type="password" autocomplete="new-password" class="input font-mono text-xs" placeholder="{{ $setting->page_token ? '•••••••• saved (type to replace)' : 'Paste the token' }}"></div>
        <div><label class="label">Send lead-form messages from</label><select name="lead_account_id" class="input"><option value="">My first WhatsApp number</option>@foreach($accounts as $a)<option value="{{ $a->id }}" @selected(old('lead_account_id', $setting->lead_account_id) == $a->id)>{{ $a->name }} {{ $a->display_phone }}</option>@endforeach</select></div>
        <div><label class="label">Consent question name (optional)</label><input name="consent_field" value="{{ old('consent_field', $setting->consent_field) }}" class="input font-mono" placeholder="whatsapp_consent"><p class="hint">If your form asks "Can we message you on WhatsApp?", enter that question's field name. Only people who answer yes are messaged.</p></div>
      </div>
      <button class="btn btn-primary">Save</button>
    </form>
    <div class="mt-3 flex flex-wrap gap-2">
      <form method="POST" action="/ads/connect/page/test">@csrf<button class="btn btn-secondary">Test connection</button></form>
      <form method="POST" action="/ads/connect/page/subscribe">@csrf<button class="btn btn-secondary">Send new leads to Wantrix</button></form>
    </div>
  </div>

  {{-- ============ C. Conversions API ============ --}}
  <div class="card p-6">
    <div class="flex items-center gap-2 text-base font-semibold"><i data-lucide="line-chart" class="h-5 w-5 text-brand-600"></i> Conversions API: send sales back to Meta
      @if($setting->capiReady())<span class="badge badge-emerald">On</span>@else<span class="badge badge-slate">Off</span>@endif</div>
    <p class="mt-2 text-slate-600">Tell Meta which clicks became real customers. Meta then shows your ads to more people like them, so the same budget brings better chats. It works for <b>Click-to-WhatsApp</b> ads: every chat from an ad carries a click id that links the sale to the click.</p>
    <ul class="mt-3 list-disc space-y-1 pl-5 text-slate-600">
      <li><b>Automatic:</b> when a deal reaches your "Won" stage, a Purchase with the deal value is sent.</li>
      <li><b>By rule:</b> a rule can send an event (for example "Lead submitted") when someone arrives.</li>
      <li><b>By hand:</b> a button inside the chat sends any event for that customer.</li>
    </ul>

    <form method="POST" action="/ads/connect/capi" class="mt-4 space-y-4">@csrf @method('PUT')
      <label class="flex items-center gap-2"><input type="checkbox" name="capi_enabled" value="1" @checked(old('capi_enabled', $setting->capi_enabled)) class="rounded"> <b>Send events to Meta</b></label>
      <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label">Access token (needs whatsapp_business_manage_events)</label><input name="capi_token" type="password" autocomplete="new-password" class="input font-mono text-xs" placeholder="{{ $setting->capi_token ? '•••••••• saved (type to replace)' : 'Paste the token' }}"></div>
        <div><label class="label">Dataset ID</label><input name="capi_dataset_id" value="{{ old('capi_dataset_id', $setting->capi_dataset_id) }}" class="input font-mono" placeholder="Press &quot;Get it from Meta&quot;"></div>
        <div><label class="label">A deal in this stage counts as a sale</label><input name="capi_won_stage" required value="{{ old('capi_won_stage', $setting->capi_won_stage ?: 'Won') }}" class="input"></div>
        <div><label class="label">Event for a sale</label><select name="capi_sale_event" class="input">@foreach($events as $k => $l)<option value="{{ $k }}" @selected(old('capi_sale_event', $setting->capi_sale_event ?: 'Purchase') === $k)>{{ $l }}</option>@endforeach</select></div>
      </div>
      <button class="btn btn-primary">Save</button>
    </form>
    <form method="POST" action="/ads/connect/capi/dataset" class="mt-3">@csrf<button class="btn btn-secondary">Get the Dataset ID from Meta</button> <span class="ml-2 text-xs text-slate-500">Save the token first.</span></form>
  </div>
</div>
@endsection
