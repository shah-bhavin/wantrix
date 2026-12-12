@extends('layouts.app')
@section('title', $vendor->name)
@section('content')
<a href="{{ route('admin.vendors.index') }}" class="mb-2 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-800"><i data-lucide="arrow-left" class="h-4 w-4"></i> Businesses</a>
<x-page-title :title="$vendor->name" :subtitle="$vendor->email.' · joined '.$vendor->created_at->format('d M Y')">
  <form method="POST" action="/admin/vendors/{{ $vendor->id }}/suspend" onsubmit="return confirm('Are you sure?')">@csrf<button class="btn {{ $vendor->is_suspended ? 'btn-primary' : 'btn-danger' }}">{{ $vendor->is_suspended ? 'Activate business' : 'Suspend business' }}</button></form>
</x-page-title>
<div class="grid gap-6 lg:grid-cols-3">
  <div class="space-y-6 lg:col-span-2">
    <div class="card p-5"><div class="mb-2 font-semibold">Current plan</div>
      @if($subscription)<div class="flex items-center justify-between"><div><div class="text-xl font-bold">{{ $subscription->plan->name }}</div><div class="text-sm text-slate-500">ends {{ $subscription->ends_at->format('d M Y, H:i') }} ({{ $vendor->daysLeft() }} days)</div></div>
        <div class="flex items-center gap-2"><x-badge :color="$subscription->status->color()">{{ $subscription->status->label() }}</x-badge>
          <form method="POST" action="/admin/vendors/{{ $vendor->id }}/end-plan" onsubmit="return confirm('End this plan right now?')">@csrf<button class="text-xs text-red-600">end now</button></form></div></div>
      @else<div class="text-red-600">No active plan.</div>@endif
      <form method="POST" action="/admin/vendors/{{ $vendor->id }}/grant" class="mt-4 grid gap-2 border-t pt-4 sm:grid-cols-4">@csrf
        <select name="plan_id" class="input sm:col-span-2">@foreach($plans as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
        <input name="days" type="number" min="1" value="30" class="input" placeholder="Days"><button class="btn btn-primary">Grant plan</button>
        <input name="notes" class="input sm:col-span-4" placeholder="Note (e.g. paid by bank transfer)">
      </form></div>
    <div class="card overflow-hidden"><div class="border-b px-5 py-3 font-semibold">Payments</div><table class="tbl"><tbody>
      @forelse($payments as $p)<tr><td>{{ ($p->paid_at ?? $p->created_at)->format('d M Y') }}</td><td>{{ $p->plan->name }}</td><td>@money($p->amount_paise)</td><td><x-badge :color="$p->status->color()">{{ $p->status->label() }}</x-badge></td></tr>
      @empty<tr><td class="p-5 text-slate-500">No payments.</td></tr>@endforelse</tbody></table></div>
    <div class="card overflow-hidden"><div class="border-b px-5 py-3 font-semibold">Subscription history</div><table class="tbl"><tbody>
      @foreach($history as $h)<tr><td>{{ $h->plan->name }}</td><td><x-badge :color="$h->status->color()">{{ $h->status->label() }}</x-badge></td><td class="text-xs text-slate-500">{{ $h->starts_at->format('d M Y') }} → {{ $h->ends_at->format('d M Y') }} · {{ $h->source }}</td></tr>@endforeach</tbody></table></div>
  </div>
  <div class="space-y-6">
    <div class="card p-5"><div class="mb-3 font-semibold">Usage</div>
      @foreach($usage as $u)<div class="mb-2 flex justify-between text-sm"><span class="text-slate-600">{{ $u['label'] }}</span><span>{{ number_format($u['used']) }} / {{ $u['limit'] === null ? '∞' : number_format($u['limit']) }}</span></div>@endforeach</div>
    <form method="POST" action="/admin/vendors/{{ $vendor->id }}/agent" class="card space-y-2 p-5 text-sm">@csrf
      <div class="font-semibold">Referred by agent</div>
      <select name="agent_id" class="input"><option value="">No agent</option>@foreach($agents as $a)<option value="{{ $a->id }}" @selected($vendor->agent_id === $a->id)>{{ $a->user->name }} ({{ $a->commission_percent }}%)</option>@endforeach</select>
      <button class="btn btn-secondary btn-sm">Save</button><p class="hint">Changes apply to future payments only.</p></form>
    <div class="card p-5 text-sm"><div class="mb-2 font-semibold">Users</div>@foreach($vendor->users as $u)<div class="flex justify-between py-1"><span>{{ $u->name }}</span><span class="text-xs text-slate-500">{{ $u->role?->label() }}</span></div>@endforeach</div>
  </div>
</div>
@endsection
