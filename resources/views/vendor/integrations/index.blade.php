@extends('layouts.app')
@section('title', 'Integrations')
@section('content')
<x-page-title title="Integrations" subtitle="Send WhatsApp messages from your website and from Shopify. Opt-outs, daily limits and the 24-hour rule are always respected." />
@if($accounts->isEmpty())<div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm">Connect a WhatsApp number first (Settings, WhatsApp numbers).</div>@endif

<div class="grid gap-6 xl:grid-cols-2">
<section class="space-y-4">
  <h2 class="flex items-center gap-2 font-semibold"><i data-lucide="globe" class="h-4 w-4"></i> Website webhooks <span class="text-xs font-normal text-slate-500">any website, form or plugin sends a WhatsApp message</span></h2>
  @foreach($hooks as $h)
  <div class="card space-y-2 p-4 text-sm">
    <div class="flex items-start justify-between gap-2">
      <div><b>{{ $h->name }}</b><div class="text-xs text-slate-500">{{ $h->mode === 'template' ? 'template: '.$h->template?->name : 'plain text' }} · {{ $h->account->name }} · {{ $h->calls_count }} calls{{ $h->last_called_at ? ' · last '.$h->last_called_at->diffForHumans() : '' }}</div></div>
      <div class="flex items-center gap-2">
        <form method="POST" action="/integrations/hooks/{{ $h->id }}/toggle">@csrf<button class="badge {{ $h->is_active ? 'badge-emerald' : 'badge-slate' }}">{{ $h->is_active ? 'Active' : 'Paused' }}</button></form>
        <form method="POST" action="/integrations/hooks/{{ $h->id }}" onsubmit="return confirm('Delete this webhook? Websites using it will get an error.')">@csrf @method('DELETE')<button class="text-xs text-red-600">delete</button></form></div></div>
    <div><div class="text-xs text-slate-500">Webhook URL (keep it secret)</div><code class="break-all text-xs select-all">{{ $h->url() }}</code></div>
    <details><summary class="cursor-pointer text-xs font-medium text-brand-700">How to call it / send a test</summary>
      <pre class="mt-2 overflow-x-auto rounded-lg bg-slate-900 p-3 text-xs text-slate-100">curl -X POST {{ $h->url() }} \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: order-1001" \
  -d '{"{{ $h->phone_field }}":"+919876543210","{{ $h->name_field ?: 'name' }}":"Ravi"}'</pre>
      <p class="hint">Call it from your <b>server</b> (PHP, Node, WordPress, Zapier, n8n), never from browser JavaScript. Nested fields work: <code>@{{order.id}}</code>.</p>
      <form method="POST" action="/integrations/hooks/{{ $h->id }}/test" class="mt-2 flex gap-2">@csrf<input name="phone" required placeholder="Test number e.g. +919876543210" class="input"><button class="btn btn-secondary btn-sm">Send test</button></form>
    </details>
  </div>
  @endforeach

  <form method="POST" action="/integrations/hooks" class="card space-y-3 p-5 text-sm" x-data="{ mode: '{{ old('mode', 'template') }}' }">@csrf
    <div class="font-semibold">New website webhook</div>
    <input name="name" required value="{{ old('name') }}" placeholder="Name, e.g. WordPress order form" class="input">
    <select name="whatsapp_account_id" class="input">@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
    <select name="mode" x-model="mode" class="input"><option value="template">Send an approved template (works any time)</option><option value="text">Send plain text (only inside the 24h window)</option></select>
    <div x-show="mode === 'template'" class="space-y-2">
      <select name="template_id" class="input"><option value="">Choose approved template…</option><template x-for="t in TPL" :key="t.id"><option :value="t.id" x-text="t.name"></option></template></select>
      <textarea name="variables" rows="3" placeholder="One variable per line, in order&#10;@{{name}}&#10;@{{order_id}}" class="input font-mono text-xs">{{ old('variables') }}</textarea></div>
    <textarea x-show="mode === 'text'" name="text_body" rows="3" placeholder="Hi @{{name}}, thanks for your enquiry!" class="input">{{ old('text_body') }}</textarea>
    <div class="grid grid-cols-2 gap-3">
      <div><label class="label">Phone field in your data</label><input name="phone_field" value="{{ old('phone_field', 'phone') }}" required class="input"></div>
      <div><label class="label">Name field (optional)</label><input name="name_field" value="{{ old('name_field', 'name') }}" class="input"></div>
      <div><label class="label">Default country code</label><input name="country_code" value="{{ old('country_code') }}" placeholder="91" class="input"></div>
      <div><label class="label">Tag these contacts</label><input name="tag" value="{{ old('tag') }}" class="input"></div>
    </div>
    <button class="btn btn-primary">Create webhook</button>
  </form>
</section>

<section class="space-y-4">
  <h2 class="flex items-center gap-2 font-semibold"><i data-lucide="shopping-bag" class="h-4 w-4"></i> Shopify <span class="text-xs font-normal text-slate-500">store events become WhatsApp messages</span></h2>
  @foreach($stores as $s)
  <div class="card space-y-2 p-4 text-sm">
    <div class="flex justify-between"><div><b>{{ $s->name }}</b> <span class="text-xs text-slate-500">{{ $s->shop_domain }} · via {{ $s->account->name }}{{ $s->last_event_at ? ' · last event '.$s->last_event_at->diffForHumans() : ' · no events yet' }}</span></div>
      <form method="POST" action="/integrations/shopify/{{ $s->id }}" onsubmit="return confirm('Remove this store?')">@csrf @method('DELETE')<button class="text-xs text-red-600">remove</button></form></div>
    <div><div class="text-xs text-slate-500">Webhook URL, use it for every event</div><code class="break-all text-xs select-all">{{ $s->url() }}</code></div>
    <details><summary class="cursor-pointer text-xs font-medium text-brand-700">Edit rules and settings</summary>
      <form method="POST" action="/integrations/shopify/{{ $s->id }}" class="mt-3 space-y-2">@csrf @method('PUT')
        <input name="name" value="{{ $s->name }}" class="input">
        <input name="shop_domain" value="{{ $s->shop_domain }}" placeholder="my-store.myshopify.com" class="input">
        <input name="webhook_secret" placeholder="New signing secret (blank = keep)" class="input">
        <select name="whatsapp_account_id" class="input">@foreach($accounts as $a)<option value="{{ $a->id }}" @selected($a->id === $s->whatsapp_account_id)>{{ $a->name }}</option>@endforeach</select>
        <input name="country_code" value="{{ $s->country_code }}" placeholder="Default country code (91)" class="input">
        <label class="flex gap-2 text-xs"><input type="checkbox" name="is_active" value="1" @checked($s->is_active) class="rounded"> Active</label>
        @include('vendor.integrations._rules', ['rules' => collect($s->rules)->map(fn($r) => $r + ['varsText' => implode("\n", $r['vars'] ?? [])])->values()])
        <button class="btn btn-secondary btn-sm">Save</button>
      </form></details>
  </div>
  @endforeach

  <form method="POST" action="/integrations/shopify" class="card space-y-3 p-5 text-sm">@csrf
    <div class="font-semibold">Connect a Shopify store</div>
    <input name="name" required placeholder="Store name" class="input">
    <input name="shop_domain" placeholder="my-store.myshopify.com (recommended)" class="input">
    <input name="webhook_secret" required placeholder="Shopify webhook signing secret" class="input">
    <select name="whatsapp_account_id" class="input">@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
    <input name="country_code" placeholder="Default country code for local numbers (91)" class="input">
    @include('vendor.integrations._rules', ['rules' => [['topic' => 'orders/create', 'template_id' => '', 'varsText' => "@{{customer.first_name}}\n@{{name}}\n@{{total_price}} @{{currency}}", 'delay_minutes' => 0, 'require_consent' => false, 'enabled' => true]]])
    <button class="btn btn-primary">Add store</button>
    <ol class="list-decimal space-y-1 pl-4 pt-2 text-xs text-slate-500">
      <li>Shopify admin, Settings, Notifications, Webhooks, <b>Create webhook</b> (one per event).</li>
      <li>Format <b>JSON</b>. URL = this store's webhook URL (shown after adding). Copy Shopify's <b>signing secret</b> into the box above.</li>
      <li>Variables come from the order data, e.g. <code>@{{name}}</code> is the order number, <code>@{{fulfillments.0.tracking_url}}</code>, <code>@{{abandoned_checkout_url}}</code>.</li>
      <li>The order needs a phone number. Tick "require marketing consent" for promotional events such as abandoned checkout.</li>
    </ol>
  </form>
</section>
</div>

<section class="mt-8">
  <h2 class="mb-2 font-semibold">Recent activity</h2>
  <div class="card overflow-hidden"><div class="overflow-x-auto"><table class="tbl"><thead><tr><th>When</th><th>Source</th><th>Event</th><th>Phone</th><th>Result</th><th>Detail</th></tr></thead><tbody>
  @forelse($logs as $l)<tr><td class="whitespace-nowrap">{{ $l->created_at->format('d M H:i') }}</td><td>{{ $l->source }}</td><td>{{ $l->event }}</td><td>{{ $l->phone ? '+'.$l->phone : '—' }}</td>
    <td><x-badge :color="$l->status->color()">{{ $l->status->label() }}</x-badge></td><td class="text-xs text-slate-600">{{ $l->detail }}</td></tr>
  @empty<tr><td colspan="6" class="p-6 text-center text-slate-500">No activity yet.</td></tr>@endforelse</tbody></table></div></div>
</section>
<script>const TPL = @js($templates), TOPICS = @js($topics);</script>
@endsection
