@extends('layouts.app')
@section('title', 'Webhooks')
@section('content')
@include('vendor.settings._nav')
<div class="grid gap-6 lg:grid-cols-2">
  <div class="space-y-4">
    @forelse($hooks as $h)
    <div class="card flex justify-between gap-2 p-4 text-sm"><div class="min-w-0"><div class="break-all font-medium">{{ $h->url }}</div>
      <div class="text-xs text-slate-500">{{ implode(', ', $h->events) }}@if($h->filters) · {{ count($h->filters) }} filter(s)@endif</div></div>
      <form method="POST" action="/settings/webhooks/{{ $h->id }}" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="text-xs text-red-600">delete</button></form></div>
    @empty<div class="card"><x-empty icon="webhook" title="No outgoing webhooks" text="Get a signed call on your server whenever something happens in WhatsApp." /></div>@endforelse
    <div class="card p-4 text-xs"><div class="mb-1 text-sm font-semibold">Recent deliveries</div>
      @foreach($deliveries as $d)<div class="flex justify-between border-b py-1 last:border-0"><span>{{ $d->event }}</span><span class="{{ $d->delivered_at ? 'text-emerald-700' : 'text-red-600' }}">{{ $d->delivered_at ? 'ok' : 'failed' }} · {{ $d->status_code ?? '—' }} · try {{ $d->attempts }}</span></div>@endforeach</div>
    <p class="text-xs text-slate-500">Every call has <code>X-Wantrix-Event</code> and <code>X-Wantrix-Signature: sha256=HMAC(body, secret)</code>. Failed calls retry automatically.</p>
  </div>
  <form method="POST" action="/settings/webhooks" class="card space-y-3 p-5 text-sm" x-data="{ f: [] }">@csrf
    <div class="font-semibold">Add a webhook</div>
    <input name="url" type="url" required placeholder="https://your-server.com/hook" class="input">
    <div>@foreach($events as $e)<label class="block"><input type="checkbox" name="events[]" value="{{ $e }}" checked class="rounded"> {{ $e }}</label>@endforeach</div>
    <div class="text-xs text-slate-500">Smart filters. Fire only if ALL match (fields: from, body, type, direction, status):</div>
    <template x-for="(x, i) in f" :key="i"><div class="flex gap-1"><input name="f_field[]" placeholder="field" class="input !w-1/4"><select name="f_operator[]" class="input !w-auto"><option>is</option><option>is_not</option><option>contains</option><option>starts_with</option></select><input name="f_value[]" placeholder="value" class="input"></div></template>
    <button type="button" @click="f.push(1)" class="link text-xs">+ filter</button><br>
    <button class="btn btn-primary">Create</button>
  </form>
</div>
@endsection
