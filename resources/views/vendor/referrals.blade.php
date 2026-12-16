@extends('layouts.app')
@section('title', 'Refer & earn')
@section('content')
<x-page-title title="Refer & earn" subtitle="Tell other businesses about us. When they pay, you get credit on your next bill." />

@unless($enabled)<div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm">The referral program is switched off right now.</div>@endunless

<div class="card mb-6 border-l-4 !border-l-brand-600 p-5" x-data="{ copied: false }">
  <div class="text-sm font-semibold">Your referral link</div>
  <p class="mt-1 text-sm text-slate-500">Every business that registers through this link is linked to you. You earn <b>{{ rtrim(rtrim(number_format($percent, 2), '0'), '.') }}%</b> of what they pay (without GST)
    {{ $rule === 'first_payment' ? 'on their first payment' : 'on every payment, renewals too' }}, as credit on your next bill. Credit unlocks after {{ $holdDays }} days (refund window).</p>
  <div class="mt-3 flex flex-wrap gap-2">
    <input readonly value="{{ $link }}" id="reflink" class="input max-w-xl select-all">
    <button type="button" class="btn btn-primary" @click="navigator.clipboard.writeText(document.getElementById('reflink').value); copied = true; setTimeout(() => copied = false, 1500)"><i data-lucide="copy" class="h-4 w-4"></i><span x-text="copied ? 'Copied!' : 'Copy link'"></span></button>
    <a class="btn btn-secondary" target="_blank" href="https://wa.me/?text={{ urlencode('Run your business on WhatsApp: '.$link) }}"><i data-lucide="share-2" class="h-4 w-4"></i> Share on WhatsApp</a>
  </div>
</div>

<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
  <x-stat label="Credit you can use" :value="\App\Support\Money::format($available)" icon="wallet" tone="emerald" hint="Taken off your next bill" />
  <x-stat label="Unlocking soon" :value="\App\Support\Money::format($pending)" icon="hourglass" tone="amber" hint="Inside the refund window" />
  <x-stat label="Total earned" :value="\App\Support\Money::format($earned)" icon="gift" tone="blue" />
  <x-stat label="Used on bills" :value="\App\Support\Money::format($used)" icon="receipt" tone="indigo" />
</div>

<div class="grid gap-6 lg:grid-cols-2">
  <div class="card overflow-hidden"><div class="border-b px-5 py-4 font-semibold">Businesses you referred</div>
    <table class="tbl"><tbody>
    @forelse($referred as $b)
      @php $s = $b->currentSubscription(); @endphp
      <tr><td class="font-medium">{{ $b->name }}</td><td class="text-slate-500">{{ $b->created_at->format('d M Y') }}</td>
        <td>@if($s)<x-badge :color="$s->status->color()">{{ $s->status->label() }}</x-badge>@else<x-badge color="red">No plan</x-badge>@endif</td></tr>
    @empty<tr><td><x-empty icon="gift" title="Nobody yet" text="Share your link to get started." /></td></tr>@endforelse
    </tbody></table></div>

  <div class="card overflow-hidden"><div class="border-b px-5 py-4 font-semibold">Credit history</div>
    <table class="tbl"><tbody>
    @forelse($entries as $e)
      <tr><td><div class="font-medium">{{ $e->note ?: $e->type->label() }}</div><div class="text-xs text-slate-500">{{ $e->created_at->format('d M Y') }}@if($e->available_at && $e->available_at->isFuture()) · unlocks {{ $e->available_at->format('d M') }}@endif</div></td>
        <td class="text-right font-medium {{ $e->amount_paise < 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $e->amount_paise < 0 ? '−' : '+' }}@money(abs($e->amount_paise))</td>
        <td><x-badge :color="$e->status->color()">{{ $e->status->label() }}</x-badge></td></tr>
    @empty<tr><td><x-empty icon="receipt" title="No credit yet" /></td></tr>@endforelse
    </tbody></table></div>
</div>
@endsection