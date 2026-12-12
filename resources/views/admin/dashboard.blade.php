@extends('layouts.app')
@section('title', 'Admin')
@section('content')
<x-page-title title="Platform overview" subtitle="Everything about your SaaS business at a glance." />
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
  <x-stat label="Revenue this month" :value="\App\Support\Money::format($revenueMonth)" icon="indian-rupee" :hint="'Total: '.\App\Support\Money::format($revenueTotal)" />
  <x-stat label="Businesses" :value="$vendors" icon="building-2" tone="blue" :hint="'+'.$newVendors.' in 30 days'" />
  <x-stat label="Paying" :value="$activePaid" icon="badge-check" tone="emerald" :hint="$trials.' on trial'" />
  <x-stat label="Agent payouts due" :value="\App\Support\Money::format($payable)" icon="banknote" tone="amber" :hint="\App\Support\Money::format($onHold).' on hold'" />
</div>
<div class="grid gap-6 lg:grid-cols-2">
  <div class="card"><div class="border-b px-5 py-4 font-semibold">Plans ending in 7 days</div>
    @forelse($expiring as $s)<a href="{{ route('admin.vendors.show', $s->vendor_id) }}" class="flex items-center justify-between border-b px-5 py-3 text-sm last:border-0 hover:bg-slate-50"><span>{{ $s->vendor->name }} <span class="text-xs text-slate-400">{{ $s->plan->name }}</span></span><span class="text-xs text-amber-600">{{ $s->ends_at->diffForHumans() }}</span></a>
    @empty<div class="px-5 py-8 text-center text-sm text-slate-500">Nothing ending soon.</div>@endforelse</div>
  <div class="card"><div class="border-b px-5 py-4 font-semibold">Latest payments</div>
    @forelse($recentPayments as $p)<div class="flex items-center justify-between border-b px-5 py-3 text-sm last:border-0"><span>{{ $p->vendor->name }} <span class="text-xs text-slate-400">{{ $p->plan->name }}</span></span><span class="font-medium">@money($p->amount_paise)</span></div>
    @empty<div class="px-5 py-8 text-center text-sm text-slate-500">No payments yet.</div>@endforelse</div>
</div>
@endsection
