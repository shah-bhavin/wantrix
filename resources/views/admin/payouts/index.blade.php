@extends('layouts.app')
@section('title', 'Payouts')
@section('content')
<x-page-title title="Agent payouts" subtitle="Pay the agent by UPI or bank transfer yourself, then record it here so the books stay correct." />
<div class="mb-8 space-y-4">
@forelse($agents as $a)
  <div class="card p-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div><div class="text-lg font-semibold">{{ $a->user->name }}</div>
        <div class="mt-1 text-sm {{ $a->hasPayoutDetails() ? 'text-slate-600' : 'text-amber-700' }}">{{ $a->payoutDestination() ?? 'No payment details added by the agent yet.' }}</div></div>
      <div class="text-right"><div class="text-2xl font-bold">@money($a->payable ?? 0)</div><div class="text-xs text-slate-500">ready to pay · @money($a->on_hold ?? 0) on hold</div></div>
    </div>
    @if(($a->payable ?? 0) > 0)
      <form method="POST" action="/admin/payouts/{{ $a->id }}/pay" class="mt-4 grid gap-2 border-t pt-4 sm:grid-cols-4" onsubmit="return confirm('Record this payout? Make sure you have already sent the money.')">@csrf
        <input name="reference" required placeholder="UTR / transaction reference" class="input sm:col-span-2"><input name="notes" placeholder="Note (optional)" class="input">
        <button class="btn btn-primary" @disabled(! $a->hasPayoutDetails())>Mark @money($a->payable) as paid</button>
        @if(($a->payable ?? 0) < $minimum)<p class="hint sm:col-span-4">Below your usual minimum payout of @money($minimum).</p>@endif
      </form>
    @endif
  </div>
@empty<div class="card"><x-empty icon="banknote" title="Nothing to pay right now" text="Commissions appear here after a referred business pays and the hold period ends." /></div>@endforelse
</div>
<h2 class="mb-3 text-lg font-semibold">Payout history</h2>
<div class="card overflow-hidden"><div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Date</th><th>Agent</th><th>Amount</th><th>To</th><th>Reference</th><th>By</th></tr></thead><tbody>
@forelse($history as $p)<tr><td>{{ $p->paid_at->format('d M Y') }}</td><td>{{ $p->agent->user->name }}</td><td>@money($p->amount_paise)</td><td class="text-xs">{{ $p->destination }}</td><td class="text-xs">{{ $p->reference }}</td><td class="text-xs">{{ $p->paidBy?->name }}</td></tr>
@empty<tr><td colspan="6" class="p-6 text-center text-slate-500">No payouts yet.</td></tr>@endforelse</tbody></table></div></div>
@endsection
