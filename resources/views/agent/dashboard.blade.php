@extends('layouts.app')
@section('title', 'Agent dashboard')
@section('content')
<x-page-title title="Agent dashboard" :subtitle="'Hello '.auth()->user()->name.'. You earn '.$agent->commission_percent.'% ('.strtolower($agent->commission_rule->label()).') on every business you bring.'" />

<div class="card mb-6 border-l-4 !border-l-blue-600 p-5" x-data="{ copied: false }">
  <div class="text-sm font-semibold">Your referral link</div>
  <p class="mt-1 text-sm text-slate-500">Share this link. Every business that signs up through it is linked to you automatically.</p>
  <div class="mt-3 flex flex-wrap gap-2">
    <input readonly value="{{ $agent->referralUrl() }}" class="input max-w-xl select-all" id="reflink">
    <button type="button" class="btn btn-primary" @click="navigator.clipboard.writeText(document.getElementById('reflink').value); copied = true; setTimeout(() => copied = false, 1500)"><i data-lucide="copy" class="h-4 w-4"></i><span x-text="copied ? 'Copied!' : 'Copy link'"></span></button>
    <a class="btn btn-secondary" target="_blank" href="https://wa.me/?text={{ urlencode('Run your business on WhatsApp: '.$agent->referralUrl()) }}"><i data-lucide="share-2" class="h-4 w-4"></i> Share on WhatsApp</a>
  </div>
</div>

@if($nextPayout)
  <p class="mb-4 text-sm text-slate-600">Next payout date: <b>{{ $nextPayout->format('d M Y') }}</b>. Commission from payments made this month is released the following month.</p>
@endif

@unless($agent->hasPayoutDetails())
  <div class="mb-6 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
    <span><b>Add your payment details</b> so we know where to send your commission.</span><a href="{{ route('agent.settings') }}" class="btn btn-primary btn-sm">Add now</a></div>
@endunless

<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-5">
  <x-stat label="Businesses referred" :value="$customers" icon="building-2" tone="blue" />
  <x-stat label="Paying now" :value="$paying" icon="badge-check" tone="emerald" />
  <x-stat label="On hold" :value="\App\Support\Money::format($onHold)" icon="hourglass" tone="amber" :hint="Released on the monthly payout date" />
  <x-stat label="Ready to be paid" :value="\App\Support\Money::format($payable)" icon="wallet" tone="indigo" />
  <x-stat label="Paid to you" :value="\App\Support\Money::format($paid)" icon="banknote" tone="emerald" />
</div>

<div class="card"><div class="flex items-center justify-between border-b px-5 py-4"><div class="font-semibold">Latest commissions</div><a href="{{ route('agent.commissions') }}" class="link text-sm">All</a></div>
  <table class="tbl"><tbody>
  @forelse($recent as $c)<tr><td>{{ $c->vendor->name }}</td><td class="text-slate-500">{{ $c->created_at->format('d M Y') }}</td><td class="font-medium">@money($c->amount_paise)</td><td><x-badge :color="$c->status->color()">{{ $c->status->label() }}</x-badge></td></tr>
  @empty<tr><td colspan="4"><x-empty icon="coins" title="No commissions yet" text="You earn when a business you referred pays for a plan." /></td></tr>@endforelse</tbody></table></div>
@endsection
