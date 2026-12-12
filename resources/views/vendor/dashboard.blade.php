@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<x-page-title title="Dashboard" :subtitle="'Welcome back, '.auth()->user()->name">
  <a href="/inbox" class="btn btn-primary"><i data-lucide="message-circle" class="h-4 w-4"></i> Open inbox</a>
</x-page-title>

<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
  <x-stat label="Active chats" :value="$open" icon="message-circle" />
  <x-stat label="Unread" :value="$unread" icon="mail" tone="amber" />
  <x-stat label="Contacts" :value="number_format($contacts)" icon="users" tone="blue" />
  <x-stat label="Messages today" :value="$messagesToday" icon="send" />
  <x-stat label="Avg first reply" :value="$avgReply === null ? '—' : $avgReply.' min'" icon="timer" tone="indigo" />
  <x-stat label="Pipeline value" :value="number_format($pipelineValue, 0)" icon="kanban" tone="amber" />
</div>

@if(collect($checklist)->contains(fn($s) => ! $s[1]))
<div class="card mb-6 p-5">
  <div class="mb-3 flex items-center justify-between"><div class="font-semibold">Get started</div><div class="text-xs text-slate-500">{{ collect($checklist)->where(1, true)->count() }} of {{ count($checklist) }} done</div></div>
  <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-4">
    @foreach($checklist as [$label, $done, $url])
      <a href="{{ $url }}" class="flex items-center gap-3 rounded-xl border p-3 text-sm {{ $done ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-slate-200 hover:border-brand-500' }}">
        <i data-lucide="{{ $done ? 'check-circle-2' : 'circle' }}" class="h-5 w-5 shrink-0"></i><span>{{ $label }}</span>
      </a>
    @endforeach
  </div>
</div>
@endif

<div class="grid gap-6 lg:grid-cols-3">
  <div class="card p-5 lg:col-span-2">
    <div class="mb-4 flex items-center justify-between"><div class="font-semibold">Messages, last 7 days</div>
      <div class="flex gap-3 text-xs text-slate-500"><span class="flex items-center gap-1"><i class="h-2 w-2 rounded-full bg-brand-500"></i>Received</span><span class="flex items-center gap-1"><i class="h-2 w-2 rounded-full bg-slate-300"></i>Sent</span></div></div>
    @php $max = max(1, $chart->max(fn($d) => max($d['in'], $d['out']))); @endphp
    <div class="flex h-44 items-end gap-3">
      @foreach($chart as $d)
        <div class="flex h-full flex-1 flex-col items-center justify-end">
          <div class="flex h-36 w-full items-end justify-center gap-1">
            <div class="w-1/3 rounded-t bg-brand-500" style="height:{{ $d['in'] / $max * 100 }}%" title="{{ $d['in'] }} received"></div>
            <div class="w-1/3 rounded-t bg-slate-300" style="height:{{ $d['out'] / $max * 100 }}%" title="{{ $d['out'] }} sent"></div>
          </div>
          <div class="mt-2 text-xs text-slate-500">{{ $d['day'] }}</div>
        </div>
      @endforeach
    </div>
  </div>

  <div class="card p-5">
    <div class="mb-3 font-semibold">Your plan usage</div>
    <div class="space-y-3">
      @foreach($usage as $u)
        @php $pct = $u['limit'] ? min(100, round($u['used'] / max(1, $u['limit']) * 100)) : 0; @endphp
        <div><div class="mb-1 flex justify-between text-xs"><span class="text-slate-600">{{ $u['label'] }}</span><span class="text-slate-500">{{ number_format($u['used']) }} / {{ $u['limit'] === null ? '∞' : number_format($u['limit']) }}</span></div>
          <div class="h-1.5 rounded-full bg-slate-100"><div class="h-1.5 rounded-full {{ $pct >= 90 ? 'bg-red-500' : 'bg-brand-500' }}" style="width:{{ $u['limit'] ? $pct : 4 }}%"></div></div></div>
      @endforeach
    </div>
  </div>

  <div class="card lg:col-span-2">
    <div class="flex items-center justify-between border-b px-5 py-4"><div class="font-semibold">Recent chats</div><a href="/inbox" class="link text-sm">View all</a></div>
    @forelse($recent as $c)
      <a href="/inbox/{{ $c->id }}" class="flex items-center gap-3 border-b px-5 py-3 last:border-0 hover:bg-slate-50">
        <div class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-100 text-sm font-semibold text-brand-700">{{ strtoupper(mb_substr($c->contact->label(), 0, 1)) }}</div>
        <div class="min-w-0 flex-1"><div class="truncate text-sm font-medium">{{ $c->contact->label() }}</div><div class="truncate text-xs text-slate-500">{{ $c->latestMessage?->body ?? 'No messages yet' }}</div></div>
        <div class="text-xs text-slate-400">{{ $c->last_message_at?->diffForHumans(short: true) }}</div>
      </a>
    @empty<x-empty icon="message-circle" title="No chats yet" text="Connect your WhatsApp number and chats will appear here." />@endforelse
  </div>

  <div class="card">
    <div class="flex items-center justify-between border-b px-5 py-4"><div class="font-semibold">Latest campaigns</div><a href="/campaigns" class="link text-sm">All</a></div>
    @forelse($campaigns as $c)
      <a href="/campaigns/{{ $c->id }}" class="flex items-center justify-between border-b px-5 py-3 text-sm last:border-0 hover:bg-slate-50"><span class="truncate">{{ $c->name }}</span><x-badge :color="$c->status->color()">{{ $c->status->label() }}</x-badge></a>
    @empty<div class="px-5 py-6 text-sm text-slate-500">No campaigns yet.</div>@endforelse
  </div>
</div>
@endsection
