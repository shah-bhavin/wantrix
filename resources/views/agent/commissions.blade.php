@extends('layouts.app')
@section('title', 'Commissions')
@section('content')
<x-page-title title="Commissions" subtitle="Money you earned from payments of your customers." />
<div class="card overflow-hidden"><div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Date</th><th>Business</th><th>Payment (excl. GST)</th><th>Your %</th><th>Commission</th><th>Status</th></tr></thead><tbody>
@forelse($commissions as $c)
  <tr><td>{{ $c->created_at->format('d M Y') }}</td><td>{{ $c->vendor->name }}</td><td>@money($c->base_paise)</td><td>{{ $c->percent }}%</td><td class="font-medium">@money($c->amount_paise)</td>
    <td><x-badge :color="$c->status->color()">{{ $c->status->label() }}</x-badge>@if($c->status->value === 'pending')<div class="text-xs text-slate-400">ready {{ $c->payable_at->format('d M') }}</div>@endif</td></tr>
@empty<tr><td colspan="6"><x-empty icon="coins" title="No commissions yet" /></td></tr>@endforelse
</tbody></table></div></div>
<div class="mt-4">{{ $commissions->links() }}</div>
@endsection
