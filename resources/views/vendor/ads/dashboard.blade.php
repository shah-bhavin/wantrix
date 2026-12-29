@extends('layouts.app')
@section('title', 'Meta Ads')
@section('content')
<x-page-title title="Meta Ads" subtitle="See which Facebook and Instagram ads bring you chats, leads and sales.">
  <div class="flex gap-1 rounded-lg bg-white p-1 text-xs font-semibold ring-1 ring-slate-200">
    @foreach([7, 30, 90] as $d)<a href="/ads?days={{ $d }}" class="rounded-md px-3 py-1.5 {{ $days === $d ? 'bg-brand-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $d }} days</a>@endforeach
  </div>
</x-page-title>
@include('vendor.ads._tabs')

<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-6">
  <x-stat label="Chats from ads" :value="$kpi['chats']" icon="message-circle" tone="emerald" />
  <x-stat label="People" :value="$kpi['people']" icon="users" tone="blue" />
  <x-stat label="Form leads" :value="$kpi['leads']" icon="clipboard-list" tone="indigo" :hint="$kpi['leads_messaged'].' messaged'" />
  <x-stat label="Deals" :value="$kpi['deals']" icon="kanban" tone="amber" />
  <x-stat label="Sales won" :value="$kpi['won']" icon="badge-check" tone="emerald" />
  <x-stat label="Revenue" :value="\App\Support\Money::format((int) round($kpi['revenue'] * 100))" icon="indian-rupee" tone="emerald" />
</div>

@if($kpi['chats'] === 0 && $kpi['leads'] === 0)
  <div class="card mb-6 p-8 text-center">
    <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><i data-lucide="target" class="h-7 w-7"></i></div>
    <div class="text-lg font-bold">No ad chats yet</div>
    <p class="mx-auto mt-1 max-w-xl text-sm text-slate-500">When someone taps your Click-to-WhatsApp ad, Meta sends the ad details with their first message and it shows here. Lead form ads show up too once the Page is connected.</p>
    <div class="mt-4 flex justify-center gap-2"><a href="/ads/rules/create" class="btn btn-primary">Create a rule</a><a href="/ads/connect" class="btn btn-secondary">Connect lead forms</a></div>
  </div>
@else
  <div class="card mb-6 p-5">
    <div class="mb-3 text-sm font-semibold">Chats from ads, per day</div>
    <div class="flex h-32 items-end gap-1">
      @foreach($chart as $c)
        <div class="group flex h-full flex-1 flex-col items-center justify-end" title="{{ $c['day'] }}: {{ $c['n'] }}">
          <div class="w-full rounded-t bg-brand-500/80 group-hover:bg-brand-600" style="height: {{ max(2, round($c['n'] / $chartMax * 100)) }}%"></div>
        </div>
      @endforeach
    </div>
    <div class="mt-1 flex justify-between text-[10px] text-slate-400"><span>{{ $chart->first()['day'] }}</span><span>{{ $chart->last()['day'] }}</span></div>
  </div>

  <div class="card mb-6 overflow-hidden">
    <div class="border-b px-5 py-4 font-semibold">Your ads</div>
    <div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Ad</th><th>Chats</th><th>People</th><th>Deals</th><th>Won</th><th>Revenue</th></tr></thead><tbody>
      @forelse($ads as $a)
        <tr>
          <td><div class="flex items-center gap-3">
            @if($a->media_url)<img src="{{ $a->media_url }}" class="h-11 w-11 rounded-lg object-cover" loading="lazy" onerror="this.style.display='none'">@else<span class="flex h-11 w-11 items-center justify-center rounded-lg bg-slate-100 text-slate-400"><i data-lucide="image" class="h-5 w-5"></i></span>@endif
            <div class="min-w-0"><div class="max-w-xs truncate font-medium">{{ $a->headline ?: 'Ad '.$a->ad_id }}</div><div class="text-xs text-slate-400">ID {{ $a->ad_id }}</div></div></div></td>
          <td class="font-semibold">{{ $a->chats }}</td><td>{{ $a->people }}</td><td>{{ $a->deals }}</td><td>{{ $a->won }}</td><td>@money((int) round($a->revenue * 100))</td>
        </tr>
      @empty<tr><td colspan="6"><x-empty icon="target" title="No ad chats in this period" /></td></tr>@endforelse
    </tbody></table></div>
  </div>
@endif

<div class="grid gap-6 lg:grid-cols-2">
  <div class="card overflow-hidden"><div class="border-b px-5 py-4 font-semibold">Latest lead-form leads</div>
    <table class="tbl"><tbody>
      @forelse($recentLeads as $l)
        <tr><td><div class="font-medium">{{ $l->name ?: 'No name' }}</div><div class="text-xs text-slate-500">{{ $l->phone }} · {{ $l->campaign_name ?: $l->ad_name }}</div>@if($l->detail)<div class="mt-0.5 text-xs text-slate-400">{{ $l->detail }}</div>@endif</td>
          <td class="whitespace-nowrap text-xs text-slate-500">{{ $l->created_at->diffForHumans() }}</td>
          <td><x-badge :color="['messaged' => 'emerald', 'new' => 'blue', 'skipped' => 'slate', 'failed' => 'red'][$l->status] ?? 'slate'">{{ ucfirst($l->status) }}</x-badge></td></tr>
      @empty<tr><td><x-empty icon="clipboard-list" title="No leads yet" text="Connect your Facebook Page under Connect." /></td></tr>@endforelse
    </tbody></table></div>

  <div class="card overflow-hidden"><div class="border-b px-5 py-4 font-semibold">Sent to Meta (Conversions API)</div>
    <table class="tbl"><tbody>
      @forelse($events as $e)
        <tr><td><div class="font-medium">{{ $e->event_name }}@if($e->value) <span class="text-slate-500">· @money((int) round($e->value * 100))</span>@endif</div><div class="text-xs text-slate-400">{{ $e->detail }}</div></td>
          <td class="whitespace-nowrap text-xs text-slate-500">{{ $e->created_at->diffForHumans() }}</td>
          <td><x-badge :color="$e->status === 'sent' ? 'emerald' : 'red'">{{ ucfirst($e->status) }}</x-badge></td></tr>
      @empty<tr><td><x-empty icon="send" title="Nothing sent yet" text="When a deal reaches Won, or you press the button in a chat, Meta is told about the sale." /></td></tr>@endforelse
    </tbody></table></div>
</div>
@endsection
