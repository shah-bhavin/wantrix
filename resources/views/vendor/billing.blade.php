@extends('layouts.app')
@section('title', 'Billing')
@section('content')
<x-page-title title="Billing" subtitle="Your plan, usage and payment history." />

@if(! $gatewayReady)<div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm">Online payment is not switched on yet. Please contact support to activate your plan.</div>@endif

<div class="mb-6 grid gap-4 lg:grid-cols-3">
  <div class="card p-5 lg:col-span-2">
    @if($subscription)
      <div class="flex flex-wrap items-start justify-between gap-2">
        <div><div class="text-xs font-medium uppercase tracking-wide text-slate-500">Current plan</div><div class="mt-1 text-2xl font-bold">{{ $subscription->plan->name }}</div></div>
        <x-badge :color="$subscription->status->color()">{{ $subscription->status->label() }}</x-badge>
      </div>
      @php $total = max(1, $subscription->starts_at->diffInDays($subscription->ends_at)); $pct = min(100, max(0, 100 - ($vendor->daysLeft() / $total * 100))); @endphp
      <div class="mt-4 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full {{ $vendor->daysLeft() <= 3 ? 'bg-amber-500' : 'bg-brand-500' }}" style="width:{{ $pct }}%"></div></div>
      <div class="mt-2 flex justify-between text-xs text-slate-500"><span>Started {{ $subscription->starts_at->format('d M Y') }}</span><span><b>{{ $vendor->daysLeft() }} day(s) left</b> · ends {{ $subscription->ends_at->format('d M Y') }}</span></div>
    @else
      <div class="flex items-center gap-3 text-red-700"><i data-lucide="alert-triangle" class="h-6 w-6"></i><div><div class="font-bold">No active plan</div><div class="text-sm">Your data is safe. Choose a plan below to start sending messages again.</div></div></div>
    @endif
  </div>
  <div class="card p-5">
    <div class="mb-3 text-sm font-semibold">Usage</div>
    <div class="space-y-2.5">
      @foreach($usage as $u)
        @php $pct = $u['limit'] ? min(100, round($u['used'] / max(1, $u['limit']) * 100)) : 0; @endphp
        <div><div class="mb-1 flex justify-between text-xs"><span class="text-slate-600">{{ $u['label'] }}</span><span class="text-slate-500">{{ number_format($u['used']) }} / {{ $u['limit'] === null ? '∞' : number_format($u['limit']) }}</span></div>
          <div class="h-1.5 rounded-full bg-slate-100"><div class="h-1.5 rounded-full {{ $pct >= 90 ? 'bg-red-500' : 'bg-brand-500' }}" style="width:{{ $u['limit'] ? $pct : 3 }}%"></div></div></div>
      @endforeach
    </div>
  </div>
</div>

@if($credit['available'] > 0 || $credit['pending'] > 0)
<div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
  <span><b>Referral credit:</b> @money($credit['available']) available @if($credit['pending'] > 0)· @money($credit['pending']) unlocking soon @endif. It is taken off your next bill automatically.</span>
  <a href="/referrals" class="link">Refer more businesses</a>
</div>
@endif

<h2 class="mb-3 text-lg font-semibold">Choose a plan</h2>
<div class="mb-8 grid gap-4 md:grid-cols-2 xl:grid-cols-{{ min(4, max(2, $plans->count())) }}">
  @forelse($plans as $plan)
    @php $current = $subscription && $subscription->plan_id === $plan->id && $subscription->status->value === 'active'; @endphp
    <div class="card flex flex-col p-5 {{ $plan->is_popular ? 'ring-2 ring-brand-500' : '' }}">
      <div class="flex items-center justify-between"><div class="text-lg font-bold">{{ $plan->name }}</div>@if($plan->is_popular)<x-badge color="emerald">Popular</x-badge>@endif</div>
            @php $use = min($credit['available'], $plan->price_paise); @endphp
      <div class="mt-2 text-3xl font-bold">@money($plan->price_paise - $use)</div>
      @if($use > 0)<div class="text-xs font-medium text-emerald-700">List price @money($plan->price_paise) − referral credit @money($use)</div>@endif

      <div class="text-xs text-slate-500">for {{ $plan->duration_days }} days · incl. GST</div>
      <p class="mt-2 text-sm text-slate-500">{{ $plan->description }}</p>
      <ul class="mt-4 flex-1 space-y-1.5 text-sm text-slate-600">
        <li>{{ $plan->limitText('contacts') }} contacts</li><li>{{ $plan->limitText('members') }} team members</li><li>{{ $plan->limitText('numbers') }} WhatsApp number(s)</li>
        <li>{{ $plan->limitText('campaigns_per_month') }} campaigns / month</li><li>{{ $plan->limitText('messages_per_month') }} messages / month</li>
        @foreach($plan->features ?? [] as $f)<li class="text-brand-700">✓ {{ \App\Enums\Feature::from($f)->label() }}</li>@endforeach
      </ul>
      @if(auth()->user()->isVendorAdmin())
        <button onclick="buy({{ $plan->id }}, this)" class="btn btn-primary mt-5 w-full" @disabled(! $gatewayReady)>{{ $current ? 'Renew (adds '.$plan->duration_days.' days)' : 'Choose '.$plan->name }}</button>
      @endif
    </div>
  @empty<div class="card md:col-span-4"><x-empty icon="credit-card" title="No plans available yet" text="Please contact support." /></div>@endforelse
</div>

<h2 class="mb-3 text-lg font-semibold">Payment history</h2>
<div class="card overflow-hidden"><div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Date</th><th>Plan</th><th>Amount</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($payments as $p)
  <tr><td>{{ ($p->paid_at ?? $p->created_at)->format('d M Y') }}</td><td>{{ $p->plan->name }}</td><td>@money($p->amount_paise)</td><td><x-badge :color="$p->status->color()">{{ $p->status->label() }}</x-badge></td>
    <td class="text-right">@if($p->status->value === 'paid')<a href="/billing/payments/{{ $p->id }}/invoice" target="_blank" class="link">Invoice</a>@endif</td></tr>
@empty<tr><td colspan="5"><x-empty icon="receipt" title="No payments yet" /></td></tr>@endforelse
</tbody></table></div></div>

<script src="https://checkout.razorpay.com/v1/checkout.js" data-navigate-once></script>
<script>
  var csrf = document.querySelector('meta[name=csrf-token]').content;
  async function buy(planId, btn) {
    btn.disabled = true;
    try {
      // 1) we create the order   2) customer pays in Razorpay's popup   3) we verify the payment
      const r = await fetch('/billing/plans/' + planId + '/checkout', {method: 'POST', headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'}});
      const o = await r.json();
      if (!r.ok) { alert(o.error || o.message || 'Could not start the payment.'); btn.disabled = false; return; }
      if (o.free) { location.href = '/dashboard'; return; }   // credit paid everything
      const rzp = new Razorpay({
        key: o.key, amount: o.amount, currency: o.currency, name: o.name, description: o.description, order_id: o.order_id, prefill: o.prefill,
        theme: {color: '#059669'}, modal: {ondismiss: () => { btn.disabled = false; }},
        handler: async function (resp) {
          const v = await fetch('/billing/verify', {method: 'POST', headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json'}, body: JSON.stringify(resp)});
          const j = await v.json();
          if (v.ok) location.href = '/dashboard'; else { alert(j.error || 'Verification failed'); btn.disabled = false; }
        },
      });
      rzp.on('payment.failed', (e) => { alert('Payment failed: ' + (e.error && e.error.description ? e.error.description : 'please try again')); btn.disabled = false; });
      rzp.open();
    } catch (e) { alert('Something went wrong. Please try again.'); btn.disabled = false; }
  }
</script>
@endsection
