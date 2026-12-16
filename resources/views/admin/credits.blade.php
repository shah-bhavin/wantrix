@extends('layouts.app')
@section('title', 'Referral credits')
@section('content')
<x-page-title title="Referral credits" subtitle="Bill credit that businesses earn by referring other businesses. It is deducted from their next bill. Settings are under Settings." />

<form method="POST" action="/admin/credits/adjust" class="card mb-6 grid max-w-4xl gap-3 p-5 text-sm md:grid-cols-5">@csrf
  <div class="md:col-span-5 font-semibold">Add or remove credit by hand</div>
  <select name="vendor_id" required class="input md:col-span-2"><option value="">Choose business…</option>@foreach($allVendors as $v)<option value="{{ $v->id }}">{{ $v->name }}</option>@endforeach</select>
  <input name="amount" type="number" step="0.01" required placeholder="Rs, e.g. 500 or -200" class="input">
  <input name="note" required placeholder="Reason, e.g. Paid in cash" class="input">
  <button class="btn btn-primary">Save</button>
  <p class="hint md:col-span-5">Positive adds credit. Negative removes credit (use it when you pay someone in cash instead of deducting from a bill).</p>
</form>

<div class="card mb-6 overflow-hidden"><div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Business</th><th>Can use now</th><th>Unlocking</th><th>Earned</th><th>Used</th></tr></thead><tbody>
@forelse($rows as $r)
  <tr><td><a href="{{ route('admin.vendors.show', $r['vendor']) }}" class="link">{{ $r['vendor']->name }}</a></td>
    <td class="font-medium">@money($r['available'])</td><td>@money($r['pending'])</td><td>@money($r['earned'])</td><td>@money($r['used'])</td></tr>
@empty<tr><td colspan="5"><x-empty icon="gift" title="No credit yet" text="Credit appears when a referred business pays." /></td></tr>@endforelse
</tbody></table></div></div>

<h2 class="mb-2 font-semibold">Latest entries</h2>
<div class="card overflow-hidden"><div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Date</th><th>Business</th><th>Type</th><th>Amount</th><th>Note</th><th>Status</th><th></th></tr></thead><tbody>
@foreach($entries as $e)
  <tr><td class="whitespace-nowrap">{{ $e->created_at->format('d M Y H:i') }}</td><td>{{ $e->vendor->name }}</td><td><x-badge :color="$e->type->color()">{{ $e->type->label() }}</x-badge></td>
    <td class="font-medium {{ $e->amount_paise < 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $e->amount_paise < 0 ? '−' : '+' }}@money(abs($e->amount_paise))</td>
    <td class="text-xs text-slate-600">{{ $e->note }}@if($e->creator) <span class="text-slate-400">· by {{ $e->creator->name }}</span>@endif</td>
    <td><x-badge :color="$e->status->color()">{{ $e->status->label() }}</x-badge></td>
    <td class="text-right">@if($e->status->value === 'posted' && $e->type->value !== 'used')<form method="POST" action="/admin/credits/{{ $e->id }}/cancel" onsubmit="return confirm('Cancel this entry?')">@csrf<button class="text-xs text-red-600">cancel</button></form>@endif</td></tr>
@endforeach
</tbody></table></div></div>
@endsection