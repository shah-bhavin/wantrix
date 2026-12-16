<!doctype html>
<html lang="en" class="h-full bg-slate-50">
@php
  $user = auth()->user();
  $type = $user->type->value;
  $theme = ['super_admin' => 'indigo', 'agent' => 'blue', 'vendor' => 'emerald'][$type];
  $vendor = $type === 'vendor' ? $user->vendor : null;

  // [icon, label, url, active-pattern]
  if ($type === 'super_admin') {
    $nav = [['Overview', [['layout-dashboard','Dashboard','/admin','admin'], ['credit-card','Plans','/admin/plans','admin/plans*'], ['building-2','Businesses','/admin/vendors','admin/vendors*'],
            ['receipt','Payments','/admin/payments','admin/payments*']]],
            ['Partners', [['handshake','Agents','/admin/agents','admin/agents*'], ['banknote','Payouts','/admin/payouts','admin/payouts*'], ['gift','Referral credits','/admin/credits','admin/credits*']]],
            ['System', [['settings','Settings','/admin/settings','admin/settings*']]]];  } 
  elseif ($type === 'agent') {
    $nav = [['Agent', [['layout-dashboard','Dashboard','/agent','agent'], ['building-2','My customers','/agent/customers','agent/customers*'], ['coins','Commissions','/agent/commissions','agent/commissions*'],
            ['banknote','Payouts','/agent/payouts','agent/payouts*'], ['wallet','Payment settings','/agent/settings','agent/settings*']]]];
  } else {
    $work = [['layout-dashboard','Dashboard','/dashboard','dashboard'], ['message-circle','Inbox','/inbox','inbox*'], ['users','Contacts','/contacts','contacts*'], ['kanban','Pipeline','/pipeline','pipeline*']];
    $grow = [];
    if ($user->isVendorAdmin()) {
      $grow = [['file-text','Templates','/templates','templates*'], ['megaphone','Campaigns','/campaigns','campaigns*'], ['zap','Automations','/automations','automations*'],
               ['book-open','Knowledge base','/knowledge','knowledge*'], ['plug','Integrations','/integrations','integrations*']];
    }
    $nav = [['Work', $work]];
    if ($grow) $nav[] = ['Grow', $grow];
    $manage = [['gift','Refer & earn','/referrals','referrals*'], ['credit-card','Billing','/billing','billing*']];
    if ($user->isVendorAdmin()) array_unshift($manage, ['settings','Settings','/settings/accounts','settings*']);
    $nav[] = ['Manage', $manage];
  }
  $sub = $vendor?->currentSubscription();
  $daysLeft = $vendor?->daysLeft();
@endphp
<head>
  <title>@yield('title', 'Dashboard') · {{ config('wantrix.name') }}</title>
  @include('layouts._head')
</head>
<body class="h-full font-sans text-slate-800 antialiased">
<div x-data="{ open: false }" class="min-h-full lg:flex">

  {{-- mobile top bar --}}
  <header class="flex items-center justify-between bg-slate-900 px-4 py-3 text-white lg:hidden">
    <span class="font-semibold">{{ config('wantrix.name') }}</span>
    <button @click="open = !open" class="rounded-lg bg-white/10 p-2"><i data-lucide="menu" class="h-5 w-5"></i></button>
  </header>

  {{-- sidebar --}}
  <aside :class="open ? 'block' : 'hidden'" class="w-full shrink-0 bg-slate-900 text-slate-300 lg:sticky lg:top-0 lg:block lg:h-screen lg:w-64 lg:overflow-y-auto">
    <div class="hidden items-center gap-2 px-5 py-5 lg:flex">
      <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-600 text-white"><i data-lucide="message-square-text" class="h-5 w-5"></i></div>
      <div><div class="font-bold leading-none text-white">{{ config('wantrix.name') }}</div><div class="mt-1 text-[11px] text-slate-400">{{ $user->type->label() }}</div></div>
    </div>
    <nav class="space-y-5 px-3 pb-4 pt-2">
      @foreach($nav as [$group, $items])
        <div>
          <div class="mb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $group }}</div>
          @foreach($items as [$icon, $label, $url, $pattern])
            <a href="{{ $url }}" class="mb-0.5 flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->is($pattern) ? 'bg-brand-600 text-white shadow' : 'hover:bg-white/5 hover:text-white' }}">
              <i data-lucide="{{ $icon }}" class="h-4 w-4"></i>{{ $label }}
            </a>
          @endforeach
        </div>
      @endforeach
    </nav>
    <div class="border-t border-white/10 px-4 py-4 text-xs">
      @if($vendor)
        <div class="mb-3 rounded-xl bg-white/5 p-3">
          <div class="font-semibold text-white">{{ $vendor->name }}</div>
          @if($sub)<div class="mt-1 text-slate-400">{{ $sub->plan->name }} · {{ $sub->status->label() }}</div>
            <div class="mt-0.5 {{ $daysLeft <= 3 ? 'text-amber-400' : 'text-slate-400' }}">{{ $daysLeft }} day(s) left</div>
          @else<div class="mt-1 text-red-400">No active plan</div>@endif
        </div>
      @endif
      <a href="/account" class="flex items-center gap-2 text-slate-300 hover:text-white"><i data-lucide="user-circle" class="h-4 w-4"></i><span class="truncate">{{ $user->name }}</span></a>
      <form method="POST" action="/logout" class="mt-2">@csrf<button class="flex items-center gap-2 text-slate-400 hover:text-white"><i data-lucide="log-out" class="h-4 w-4"></i>Sign out</button></form>
    </div>
  </aside>

  <main class="min-w-0 flex-1 p-4 lg:p-8">
    {{-- @if($vendor && $user->isVendorAdmin() && ! \App\Support\QueueHealth::isRunning())
      <div class="mb-4 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <i data-lucide="server-off" class="mt-0.5 h-4 w-4 shrink-0"></i>
        <div><b>The background worker is not running.</b> Incoming chats are still saved, but campaigns, automations, bot replies and emails are paused. Ask your developer to run <code>php artisan queue:work</code> and the scheduler (cron).</div>
      </div>
    @endif --}}
    @if($vendor && $sub && ($sub->status->value === 'trial' || $daysLeft <= 7))
      <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-900">
        <span><b>{{ $sub->status->value === 'trial' ? 'Free trial' : 'Plan ending soon' }}:</b> {{ $daysLeft }} day(s) left.</span>
        <a href="/billing" class="btn btn-primary btn-sm">Choose a plan</a>
      </div>
    @endif
    @include('_flash')
    @yield('content')
  </main>
</div>
<script>lucide.createIcons();</script>
</body>
</html>
