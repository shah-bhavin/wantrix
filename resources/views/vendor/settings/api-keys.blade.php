@extends('layouts.app')
@section('title', 'API keys')
@section('content')
@include('vendor.settings._nav')
<div class="grid gap-6 lg:grid-cols-2">
  <div class="space-y-4">
    @forelse($keys as $k)
    <div class="card flex justify-between gap-2 p-4 text-sm"><div><b>{{ $k->name }}</b> <code class="text-xs">{{ $k->prefix }}…</code>
      <div class="text-xs text-slate-500">{{ $k->role->label() }} · numbers: {{ $k->allowed_accounts ? count($k->allowed_accounts) : 'all' }} · chats: {{ $k->allowed_chats ? count($k->allowed_chats) : 'all' }}@if($k->allowed_ips) · IP-locked @endif · used {{ $k->last_used_at?->diffForHumans() ?? 'never' }}@if($k->expires_at) · expires {{ $k->expires_at->diffForHumans() }}@endif</div></div>
      <form method="POST" action="/settings/api-keys/{{ $k->id }}" onsubmit="return confirm('Revoke this key?')">@csrf @method('DELETE')<button class="text-xs text-red-600">revoke</button></form></div>
    @empty<div class="card"><x-empty icon="key-round" title="No API keys yet" /></div>@endforelse
    <pre class="overflow-x-auto rounded-2xl bg-slate-900 p-4 text-xs text-slate-100">curl -X POST {{ url('/api/v1/messages') }} \
  -H "X-API-Key: YOUR_KEY" -H "Content-Type: application/json" \
  -d '{"to":"919876543210","text":"Hello!"}'

GET  /api/v1/contacts   ·   POST /api/v1/contacts
GET  /api/v1/conversations   ·   GET /api/v1/conversations/{id}/messages
GET  /api/v1/templates   ·   POST /api/v1/messages/{id}/reactions
MCP  POST /api/mcp  (set MCP_ENABLED=true)</pre>
  </div>
  <form method="POST" action="/settings/api-keys" class="card space-y-3 p-5 text-sm">@csrf
    <div class="font-semibold">Create an API key</div>
    <input name="name" required placeholder="Name, e.g. Zapier" class="input">
    <select name="role" class="input">@foreach($roles as $v => $l)<option value="{{ $v }}" @selected($v === 'operator')>{{ $l }}</option>@endforeach</select>
    <div><div class="label">Limit to these numbers (none ticked = all)</div>@foreach($accounts as $a)<label class="mr-3"><input type="checkbox" name="accounts[]" value="{{ $a->id }}" class="rounded"> {{ $a->name }}</label>@endforeach</div>
    <textarea name="chats" rows="2" placeholder="Limit to chats: phone numbers, one per line (empty = all)" class="input"></textarea>
    <textarea name="ips" rows="2" placeholder="Allowed IPs or CIDRs, one per line (empty = any)" class="input"></textarea>
    <input name="expires_in_days" type="number" min="1" placeholder="Expires in (days), optional" class="input">
    <button class="btn btn-primary">Create key</button>
  </form>
</div>
@endsection
