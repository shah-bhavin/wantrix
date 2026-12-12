@extends('layouts.app')
@section('title', 'Payouts')
@section('content')
<x-page-title title="Payouts" subtitle="Payments we have sent to you." />
<div class="card overflow-hidden"><table class="tbl"><thead><tr><th>Date</th><th>Amount</th><th>Sent to</th><th>Reference</th></tr></thead><tbody>
@forelse($payouts as $p)<tr><td>{{ $p->paid_at->format('d M Y') }}</td><td class="font-medium">@money($p->amount_paise)</td><td class="text-xs">{{ $p->destination }}</td><td class="text-xs">{{ $p->reference }}</td></tr>
@empty<tr><td colspan="4"><x-empty icon="banknote" title="No payouts yet" text="Once your commission is ready, we pay it to the details you saved." /></td></tr>@endforelse
</tbody></table></div>
@endsection
