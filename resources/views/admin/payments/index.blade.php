@extends('layouts.app')
@section('title', 'Payments')
@section('content')
<x-page-title title="Payments" :subtitle="'Total collected: '.\App\Support\Money::format($total)">
  <form method="GET"><select name="status" onchange="this.form.submit()" class="input !w-auto"><option value="">All statuses</option>@foreach($statuses as $v => $l)<option value="{{ $v }}" @selected($status === $v)>{{ $l }}</option>@endforeach</select></form>
</x-page-title>
<div class="card overflow-hidden"><div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Date</th><th>Business</th><th>Plan</th><th>Amount</th><th>Method</th><th>Status</th><th>Razorpay ref</th><th>Agent commission</th></tr></thead><tbody>
@forelse($payments as $p)
  <tr><td class="whitespace-nowrap">{{ ($p->paid_at ?? $p->created_at)->format('d M Y H:i') }}</td><td><a href="{{ route('admin.vendors.show', $p->vendor_id) }}" class="link">{{ $p->vendor->name }}</a></td><td>{{ $p->plan->name }}</td>
    <td>@money($p->amount_paise)</td><td>{{ $p->method ?? '—' }}</td><td><x-badge :color="$p->status->color()">{{ $p->status->label() }}</x-badge>@if($p->failure_reason)<div class="text-xs text-red-600">{{ $p->failure_reason }}</div>@endif</td>
    <td class="text-xs text-slate-500">{{ $p->razorpay_payment_id ?? $p->razorpay_order_id }}</td>
    <td class="text-xs">{{ $p->commission ? \App\Support\Money::format($p->commission->amount_paise).' ('.$p->commission->status->label().')' : '—' }}</td></tr>
@empty<tr><td colspan="8"><x-empty icon="receipt" title="No payments" /></td></tr>@endforelse
</tbody></table></div></div>
<div class="mt-4">{{ $payments->links() }}</div>
@endsection
