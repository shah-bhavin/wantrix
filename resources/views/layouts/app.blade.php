<!doctype html>
<html lang="en" class="h-full">
@php
  $user = auth()->user();
  $type = $user->type->value;
  $vendor = $type === 'vendor' ? $user->vendor : null;
  $full = request()->is('inbox*');                        // the inbox uses the whole screen, like WhatsApp Web
  // Normal pages set @section('title'); Livewire pages set #[Title('...')]
  $pageTitle = trim($__env->yieldContent('title')) ?: ($title ?? 'Dashboard');

  // [icon, label, url, active-pattern]
  if ($type === 'super_admin') {
    $nav = [['Overview', [['layout-dashboard','Dashboard','/admin','admin'], ['credit-card','Plans','/admin/plans','admin/plans*'], ['building-2','Businesses','/admin/vendors','admin/vendors*'],
            ['receipt','Payments','/admin/payments','admin/payments*']]],
            ['Partners', [['handshake','Agents','/admin/agents','admin/agents*'], ['banknote','Payouts','/admin/payouts','admin/payouts*'], ['gift','Referral credits','/admin/credits','admin/credits*']]],
            ['System', [['settings','Settings','/admin/settings','admin/settings*'], ['mail','Email','/admin/email','admin/email*']]]];
  } elseif ($type === 'agent') {
    $nav = [['Partner', [['layout-dashboard','Dashboard','/agent','agent'], ['building-2','My customers','/agent/customers','agent/customers*'], ['coins','Commissions','/agent/commissions','agent/commissions*'],
            ['banknote','Payouts','/agent/payouts','agent/payouts*'], ['wallet','Payment settings','/agent/settings','agent/settings*']]]];
  } else {
    $work = [['layout-dashboard','Dashboard','/dashboard','dashboard'], ['message-circle','Inbox','/inbox','inbox*'], ['users','Contacts','/contacts','contacts*'], ['kanban','Pipeline','/pipeline','pipeline*']];
    $nav = [['Work', $work]];
    if ($user->isVendorAdmin()) {
      $nav[] = ['Grow', [['file-text','Templates','/templates','templates*'], ['megaphone','Campaigns','/campaigns','campaigns*'], ['bot','Chatbots','/bots','bots*'], ['zap','Automations','/automations','automations*'],
               ['book-open','Knowledge base','/knowledge','knowledge*'], ['plug','Integrations','/integrations','integrations*'], ['target','Meta Ads','/ads','ads*']]];
    }
    $manage = [['gift','Refer & earn','/referrals','referrals*'], ['credit-card','Billing','/billing','billing*']];
    if ($user->isVendorAdmin()) array_unshift($manage, ['settings','Settings','/settings/accounts','settings*']);
    $nav[] = ['Manage', $manage];
  }
  $sub = $vendor?->currentSubscription();
  $daysLeft = $vendor?->daysLeft();
  $initial = strtoupper(mb_substr($user->name, 0, 1));
@endphp
<head>
  <title>{{ $pageTitle }} · {{ config('wantrix.name') }}</title>
  @include('layouts._head', ['spa' => true])
  @livewireStyles
</head>
<body class="h-full overflow-hidden bg-wa-bg font-sans text-slate-800 antialiased">
<div class="flex h-full">

  <div x-data x-show="$store.ui.mobile" x-cloak @click="$store.ui.mobile = false" class="fixed inset-0 z-30 bg-black/50 lg:hidden"></div>

  {{-- ============ SIDEBAR ============
       @persist keeps it on screen while pages change, so it does not flash or lose its scroll. --}}
  @persist('sidebar')
  <aside x-data="{ path: location.pathname, userMenu: false,
                   isActive(p) { const a = this.path.replace(/^\/+|\/+$/g, ''); const b = p.replace(/^\/+/, ''); return b.endsWith('*') ? a.startsWith(b.slice(0, -1)) : a === b; } }"
         @wx-nav.window="path = location.pathname; $store.ui.mobile = false"
         :class="[$store.ui.collapsed ? 'lg:w-[4.5rem]' : 'lg:w-64', $store.ui.mobile ? 'translate-x-0' : '-translate-x-full lg:translate-x-0']"
         class="fixed inset-y-0 left-0 z-40 flex h-dvh w-64 shrink-0 flex-col overflow-hidden bg-wa-dark text-slate-300 transition-all duration-200 lg:static">
    <div class="flex h-16 items-center gap-3 border-b border-white/5 px-4" :class="$store.ui.collapsed ? 'lg:justify-center lg:px-0' : ''">
      <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-wa-green text-wa-dark"><i data-lucide="message-square-text" class="h-5 w-5"></i></div>
      <div :class="$store.ui.collapsed ? 'lg:hidden' : ''" class="min-w-0">
        <div class="truncate text-base font-extrabold leading-none tracking-tight text-white">{{ config('wantrix.name') }}</div>
        <div class="mt-1 truncate text-[11px] text-slate-400">{{ $user->type->label() }}</div>
      </div>
    </div>

    <nav class="thin-scroll flex-1 space-y-4 overflow-y-auto px-3 py-4">
      @foreach($nav as [$group, $items])
        <div>
          <div :class="$store.ui.collapsed ? 'lg:hidden' : ''" class="mb-1.5 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $group }}</div>
          <div :class="$store.ui.collapsed ? 'lg:mx-3 lg:mb-2 lg:border-t lg:border-white/10' : 'hidden'" class="hidden"></div>
          @foreach($items as [$icon, $label, $url, $pattern])
            <a href="{{ $url }}" class="group relative mb-0.5 flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition"
               :class="[isActive('{{ $pattern }}') ? 'bg-wa-panel text-white' : 'hover:bg-white/5 hover:text-white', $store.ui.collapsed ? 'lg:justify-center lg:px-0' : '']">
              <span x-show="isActive('{{ $pattern }}')" class="absolute inset-y-2 left-0 w-1 rounded-r bg-wa-green"></span>
              <i data-lucide="{{ $icon }}" class="h-[18px] w-[18px] shrink-0" :class="isActive('{{ $pattern }}') ? 'text-wa-green' : ''"></i>
              <span :class="$store.ui.collapsed ? 'lg:hidden' : ''" class="truncate">{{ $label }}</span>
              @if($label === 'Inbox' && $vendor)<livewire:unread-badge />@endif
              <span x-show="$store.ui.collapsed" class="pointer-events-none absolute left-full top-1/2 z-50 ml-3 hidden -translate-y-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2.5 py-1.5 text-xs font-medium text-white shadow-lg lg:group-hover:block">{{ $label }}</span>
            </a>
          @endforeach
        </div>
      @endforeach
    </nav>

    <div class="border-t border-white/5 p-3">
      @if($vendor)
        <div :class="$store.ui.collapsed ? 'lg:hidden' : ''" class="mb-3 rounded-xl bg-wa-panel p-3 text-xs">
          <div class="truncate font-semibold text-white">{{ $vendor->name }}</div>
          @if($sub)<div class="mt-1 text-slate-400">{{ $sub->plan->name }} · {{ $sub->status->label() }}</div>
            <div class="mt-0.5 font-medium {{ $daysLeft <= 3 ? 'text-amber-400' : 'text-wa-green' }}">{{ $daysLeft }} day(s) left</div>
          @else<div class="mt-1 text-red-400">No active plan</div>@endif
        </div>
      @endif

      <button type="button" @click="$store.ui.toggle()" class="group relative mb-1 hidden w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-400 transition hover:bg-white/5 hover:text-white lg:flex" :class="$store.ui.collapsed ? 'lg:justify-center lg:px-0' : ''">
        <i data-lucide="chevrons-left" class="h-[18px] w-[18px] transition" :class="$store.ui.collapsed ? 'rotate-180' : ''"></i><span :class="$store.ui.collapsed ? 'lg:hidden' : ''">Collapse menu</span>
        <span x-show="$store.ui.collapsed" class="pointer-events-none absolute left-full top-1/2 z-50 ml-3 hidden -translate-y-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2.5 py-1.5 text-xs text-white shadow-lg lg:group-hover:block">Expand menu</span>
      </button>

      <div class="relative">
        <button type="button" @click="userMenu = !userMenu" class="flex w-full items-center gap-3 rounded-lg px-2 py-2 text-left hover:bg-white/5" :class="$store.ui.collapsed ? 'lg:justify-center' : ''">
          <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-bold text-white">{{ $initial }}</span>
          <span :class="$store.ui.collapsed ? 'lg:hidden' : ''" class="min-w-0"><span class="block truncate text-sm font-medium text-white">{{ $user->name }}</span><span class="block truncate text-[11px] text-slate-400">{{ $user->role?->label() ?? $user->type->label() }}</span></span>
        </button>
        <div x-show="userMenu" x-cloak @click.outside="userMenu = false" class="absolute bottom-full left-0 z-50 mb-2 w-48 rounded-xl bg-white py-1 text-sm text-slate-700 shadow-xl ring-1 ring-black/5">
          <a href="/account" class="flex items-center gap-2 px-4 py-2 hover:bg-slate-50"><i data-lucide="user-circle" class="h-4 w-4"></i> My profile</a>
          <form method="POST" action="/logout">@csrf<button class="flex w-full items-center gap-2 px-4 py-2 text-left text-red-600 hover:bg-slate-50"><i data-lucide="log-out" class="h-4 w-4"></i> Sign out</button></form>
        </div>
      </div>
    </div>
  </aside>
  @endpersist

  {{-- ============ CONTENT ============ --}}
  <div class="flex min-w-0 flex-1 flex-col">
    <header class="flex h-14 shrink-0 items-center justify-between bg-wa-dark px-4 text-white lg:hidden" x-data>
      <div class="flex items-center gap-3"><button @click="$store.ui.mobile = true" class="rounded-lg bg-white/10 p-2"><i data-lucide="menu" class="h-5 w-5"></i></button><span class="font-bold">{{ config('wantrix.name') }}</span></div>
      <span class="text-xs text-slate-300">{{ $pageTitle }}</span>
    </header>

    @unless($full)
    <header class="hidden h-16 shrink-0 items-center justify-between border-b border-slate-200 bg-white px-8 lg:flex">
      <div class="text-sm text-slate-500">{{ config('wantrix.name') }} <span class="mx-1 text-slate-300">/</span> <span class="font-semibold text-slate-800">{{ $pageTitle }}</span></div>
      <div class="flex items-center gap-4">
        @if($vendor && $sub)<a href="/billing" class="flex items-center gap-2 rounded-full bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-700"><i data-lucide="crown" class="h-3.5 w-3.5"></i>{{ $sub->plan->name }} · {{ $daysLeft }}d left</a>@endif
        <a href="/account" class="flex items-center gap-2"><span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-600 text-xs font-bold text-white">{{ $initial }}</span><span class="text-sm font-medium">{{ $user->name }}</span></a>
      </div>
    </header>
    @endunless

    <main class="min-h-0 flex-1 {{ $full ? 'flex flex-col overflow-hidden' : 'thin-scroll overflow-y-auto p-4 lg:p-8' }}">
      <div class="{{ $full ? 'shrink-0 px-4 pt-3 empty:hidden' : '' }}">
        @if($vendor && $user->isVendorAdmin() && ! \App\Support\QueueHealth::isRunning())
          <div class="mb-4 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <i data-lucide="server-off" class="mt-0.5 h-4 w-4 shrink-0"></i>
            <div><b>The background worker is not running.</b> Incoming chats are still saved, but campaigns, chatbots, automations, bot replies and emails are paused. Ask your developer to run <code>php artisan queue:work</code> and the scheduler (cron).</div>
          </div>
        @endif
        @if($vendor && $sub && ($sub->status->value === 'trial' || $daysLeft <= 7))
          <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-900">
            <span><b>{{ $sub->status->value === 'trial' ? 'Free trial' : 'Plan ending soon' }}:</b> {{ $daysLeft }} day(s) left.</span>
            <a href="/billing" class="btn btn-primary btn-sm">Choose a plan</a>
          </div>
        @endif
        @include('_flash')
      </div>
      {{-- Livewire pages fill $slot. Normal pages use @section('content'). --}}
      @isset($slot){{ $slot }}@else @yield('content') @endisset
    </main>
  </div>
</div>
@livewireScripts
</body>
</html>
