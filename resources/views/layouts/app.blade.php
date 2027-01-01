<!doctype html>
<html lang="en" class="h-full">
@php
  use Illuminate\Support\Facades\Route as R;
  $user = auth()->user();
  $type = $user->type->value;
  $vendor = $type === 'vendor' ? $user->vendor : null;
  $full = request()->is('inbox*');                        // the inbox uses the whole screen, like WhatsApp Web
  $pageTitle = trim($__env->yieldContent('title')) ?: ($title ?? 'Dashboard');   // normal pages: @section('title'), Livewire pages: #[Title]

  /* Menu. A plain item is  [icon, label, url, active-pattern].
     An item with a submenu is  [icon, label, null, null, [[child label, url, active-pattern], ...]]. */
  if ($type === 'super_admin') {
    $nav = [
      ['Overview', [['layout-dashboard','Dashboard','/admin','admin'], ['credit-card','Plans','/admin/plans','admin/plans*'], ['building-2','Businesses','/admin/vendors','admin/vendors*'], ['receipt','Payments','/admin/payments','admin/payments*']]],
      ['Partners', [['handshake','Agents & money',null,null,[['Agents','/admin/agents','admin/agents*'], ['Payouts','/admin/payouts','admin/payouts*'], ['Referral credits','/admin/credits','admin/credits*']]]]],
      ['System', array_filter([['settings','Settings','/admin/settings','admin/settings*'], R::has('admin.email') ? ['mail','Email','/admin/email','admin/email*'] : null])],
    ];
  } elseif ($type === 'agent') {
    $nav = [['Partner', [['layout-dashboard','Dashboard','/agent','agent'], ['building-2','My customers','/agent/customers','agent/customers*'], ['coins','Commissions','/agent/commissions','agent/commissions*'],
            ['banknote','Payouts','/agent/payouts','agent/payouts*'], ['wallet','Payment settings','/agent/settings','agent/settings*']]]];
  } else {
    $nav = [['Work', [['layout-dashboard','Dashboard','/dashboard','dashboard'], ['message-circle','Inbox','/inbox','inbox*'], ['users','Contacts','/contacts','contacts*'], ['kanban','Pipeline','/pipeline','pipeline*']]]];
    if ($user->isVendorAdmin()) {
      $nav[] = ['Grow', [
        ['megaphone','Marketing',null,null,[['Templates','/templates','templates*'], ['Campaigns','/campaigns','campaigns*']]],
        ['qr-code','QR codes & links','/links','links*'],
        ['bot','Chatbots','/bots','bots*'], ['zap','Automations','/automations','automations*'], ['book-open','Knowledge base','/knowledge','knowledge*'],
        ['target','Meta Ads',null,null,[['Results','/ads','ads'], ['Rules','/ads/rules','ads/rules*'], ['Connect','/ads/connect','ads/connect*']]],
        ['plug','Integrations','/integrations','integrations*'],
      ]];
      $settings = [['Business','/settings/business','settings/business*'], ['WhatsApp numbers','/settings/accounts','settings/accounts*'], ['AI assistant','/settings/ai','settings/ai*'], ['Team','/settings/team','settings/team*']];
      if ($vendor?->canUse(\App\Enums\Feature::Api)) { $settings[] = ['API keys','/settings/api-keys','settings/api-keys*']; $settings[] = ['Webhooks','/settings/webhooks','settings/webhooks*']; }
      $settings[] = ['Webhook logs','/settings/webhook-logs','settings/webhook-logs*']; $settings[] = ['Audit log','/settings/audit','settings/audit*'];
      $manage = [['settings','Settings',null,null,$settings]];
    } else { $manage = []; }
    $manage[] = ['credit-card','Billing & plan',null,null,[['Plan & invoices','/billing','billing*'], ['Refer & earn','/referrals','referrals*']]];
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

  {{-- tooltip for the collapsed menu (fixed, so the scrolling menu cannot cut it off) --}}
  <div x-data x-show="$store.tip.text" x-cloak class="pointer-events-none fixed z-[60] -translate-y-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2.5 py-1.5 text-xs font-medium text-white shadow-lg"
       :style="'left:' + $store.tip.x + 'px; top:' + $store.tip.y + 'px'" x-text="$store.tip.text"></div>

  {{-- ============ SIDEBAR ============ --}}
  <aside x-data="{ path: location.pathname, userMenu: false, open: JSON.parse(sessionStorage.getItem('wxOpen') || '{}'),
                   isActive(p) { const a = this.path.replace(/^\/+|\/+$/g, ''); const b = p.replace(/^\/+/, ''); return b.endsWith('*') ? a.startsWith(b.slice(0, -1)) : a === b; },
                   isOpen(key, pats) { return key in this.open ? this.open[key] : pats.some(p => this.isActive(p)); },
                   toggle(key, pats) { this.open[key] = ! this.isOpen(key, pats); sessionStorage.setItem('wxOpen', JSON.stringify(this.open)); } }"
         x-init="$nextTick(() => { const n = $refs.nav; n.scrollTop = +sessionStorage.getItem('wxNavScroll') || 0; n.addEventListener('scroll', () => sessionStorage.setItem('wxNavScroll', n.scrollTop)); })"
         @wx-nav.window="path = location.pathname; $store.ui.mobile = false; Object.keys(open).forEach(k => delete open[k])"
         :class="[$store.ui.collapsed ? 'lg:w-[4.5rem]' : 'lg:w-64', $store.ui.mobile ? 'translate-x-0' : '-translate-x-full lg:translate-x-0']"
         class="fixed inset-y-0 left-0 z-40 flex h-full w-64 shrink-0 flex-col bg-wa-dark text-slate-300 transition-all duration-200 lg:static">

    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/5 px-4" :class="$store.ui.collapsed ? 'lg:justify-center lg:px-0' : ''">
      <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-wa-green text-wa-dark"><i data-lucide="message-square-text" class="h-5 w-5"></i></div>
      <div :class="$store.ui.collapsed ? 'lg:hidden' : ''" class="min-w-0">
        <div class="truncate text-base font-extrabold leading-none tracking-tight text-white">{{ config('wantrix.name') }}</div>
        <div class="mt-1 truncate text-[11px] text-slate-400">{{ $user->type->label() }}</div>
      </div>
    </div>

    {{-- min-h-0 is what lets this part scroll when the menu is longer than the screen --}}
    <nav x-ref="nav" class="thin-scroll min-h-0 flex-1 space-y-4 overflow-y-auto overflow-x-hidden px-3 py-4">
      @foreach($nav as [$group, $items])
        <div>
          <div :class="$store.ui.collapsed ? 'lg:hidden' : ''" class="mb-1.5 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $group }}</div>
          <div :class="$store.ui.collapsed ? 'lg:mx-3 lg:mb-2 lg:border-t lg:border-white/10' : 'hidden'" class="hidden"></div>

          @foreach($items as $item)
            @php [$icon, $label, $url, $pattern] = $item; $children = $item[4] ?? null; @endphp

            @if($children)
              @php $key = \Illuminate\Support\Str::slug($label); $pats = array_column($children, 2); @endphp
              <button type="button" @click="$store.ui.collapsed = false; toggle('{{ $key }}', @js($pats))" @mouseenter="$store.tip.show($el, '{{ $label }}')" @mouseleave="$store.tip.hide()"
                      class="mb-0.5 flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-medium transition"
                      :class="[@js($pats).some(p => isActive(p)) ? 'text-white' : 'hover:bg-white/5 hover:text-white', $store.ui.collapsed ? 'lg:justify-center lg:px-0' : '']">
                <i data-lucide="{{ $icon }}" class="h-[18px] w-[18px] shrink-0" :class="@js($pats).some(p => isActive(p)) ? 'text-wa-green' : ''"></i>
                <span :class="$store.ui.collapsed ? 'lg:hidden' : ''" class="flex-1 truncate">{{ $label }}</span>
                <i data-lucide="chevron-down" class="h-4 w-4 shrink-0 transition" :class="[isOpen('{{ $key }}', @js($pats)) ? 'rotate-180' : '', $store.ui.collapsed ? 'lg:hidden' : '']"></i>
              </button>
              <div x-show="isOpen('{{ $key }}', @js($pats)) && ! ($store.ui.collapsed && window.innerWidth >= 1024)" x-cloak class="mb-1 ml-5 space-y-0.5 border-l border-white/10 pl-3">
                @foreach($children as [$cLabel, $cUrl, $cPattern])
                  <a href="{{ $cUrl }}" class="block rounded-md px-3 py-2 text-[13px] font-medium transition" :class="isActive('{{ $cPattern }}') ? 'bg-wa-panel text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white'">{{ $cLabel }}</a>
                @endforeach
              </div>
            @else
              <a href="{{ $url }}" @mouseenter="$store.tip.show($el, '{{ $label }}')" @mouseleave="$store.tip.hide()" class="group relative mb-0.5 flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition"
                 :class="[isActive('{{ $pattern }}') ? 'bg-wa-panel text-white' : 'hover:bg-white/5 hover:text-white', $store.ui.collapsed ? 'lg:justify-center lg:px-0' : '']">
                <span x-show="isActive('{{ $pattern }}')" class="absolute inset-y-2 left-0 w-1 rounded-r bg-wa-green"></span>
                <i data-lucide="{{ $icon }}" class="h-[18px] w-[18px] shrink-0" :class="isActive('{{ $pattern }}') ? 'text-wa-green' : ''"></i>
                <span :class="$store.ui.collapsed ? 'lg:hidden' : ''" class="truncate">{{ $label }}</span>
                @if($label === 'Inbox' && $vendor && class_exists(\App\Livewire\UnreadBadge::class))<livewire:unread-badge />@endif
              </a>
            @endif
          @endforeach
        </div>
      @endforeach
    </nav>

    <div class="shrink-0 border-t border-white/5 p-3">
      @if($vendor)
        <div :class="$store.ui.collapsed ? 'lg:hidden' : ''" class="mb-3 rounded-xl bg-wa-panel p-3 text-xs">
          <div class="truncate font-semibold text-white">{{ $vendor->name }}</div>
          @if($sub)<div class="mt-1 text-slate-400">{{ $sub->plan->name }} · {{ $sub->status->label() }}</div>
            <div class="mt-0.5 font-medium {{ $daysLeft <= 3 ? 'text-amber-400' : 'text-wa-green' }}">{{ $daysLeft }} day(s) left</div>
          @else<div class="mt-1 text-red-400">No active plan</div>@endif
        </div>
      @endif

      <button type="button" @click="$store.ui.toggle(); $store.tip.hide()" @mouseenter="$store.tip.show($el, 'Expand menu')" @mouseleave="$store.tip.hide()"
              class="mb-1 hidden w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-400 transition hover:bg-white/5 hover:text-white lg:flex" :class="$store.ui.collapsed ? 'lg:justify-center lg:px-0' : ''">
        <i data-lucide="chevrons-left" class="h-[18px] w-[18px] transition" :class="$store.ui.collapsed ? 'rotate-180' : ''"></i><span :class="$store.ui.collapsed ? 'lg:hidden' : ''">Collapse menu</span>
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
        @if($user->email_verified_at === null && $type !== 'super_admin' && R::has('verification.send'))
          <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <span><b>Please confirm your email address</b> ({{ $user->email }}). We sent you a link.</span>
            <form method="POST" action="/email/verification-notification">@csrf<button class="btn btn-secondary btn-sm">Send the link again</button></form>
          </div>
        @endif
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
      @isset($slot){{ $slot }}@else @yield('content') @endisset
    </main>
  </div>
</div>
@livewireScripts
</body>
</html>
