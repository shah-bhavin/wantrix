@extends('layouts.guest')
@section('title', config('wantrix.name').' - WhatsApp Business Platform')
@section('body')
@php
  $features = [
    ['message-circle','Shared team inbox','One WhatsApp number, your whole team. Assign chats, add notes, reply with files and templates.'],
    ['bot','Chatbot builder','Buttons, list menus and questions like AiSensy or WATI. Build flows without writing code.'],
    ['megaphone','Broadcast campaigns','Send approved templates to thousands of opted-in customers with delivery and read stats.'],
    ['sparkles','AI assistant','Answers from your own FAQ, and hands over to a person when it is not sure.'],
    ['shopping-bag','Shopify and website','Order updates and form enquiries on WhatsApp, automatically.'],
    ['shield-check','Official Cloud API','Built on Meta\'s WhatsApp Business Cloud API with Embedded Signup. No risky workarounds.'],
  ];
  $faqs = [
    ['Do I need my own WhatsApp Business account?', 'Yes. You connect your number with one click using Meta\'s official Embedded Signup. We never touch your personal WhatsApp.'],
    ['Is there a free trial?', 'Yes. Every new business starts with a free trial. No card is needed.'],
    ['Can my whole team use one number?', 'Yes. Invite teammates, assign chats, add internal notes and see who answered what.'],
    ['What about WhatsApp message charges?', 'Meta charges for some conversation types directly. Our plans cover the software, not Meta\'s per-message fees.'],
    ['Can I cancel any time?', 'Plans run for a fixed number of days and do not auto-renew. You simply do not renew.'],
  ];
@endphp
<div class="min-h-screen bg-white text-slate-800">

  {{-- announcement bar --}}
  <div class="bg-wa-dark px-4 py-2 text-center text-sm text-white">🎉 <b>Free trial for new businesses.</b> Connect your WhatsApp number in minutes. <a href="/register" class="ml-1 font-semibold text-wa-green underline">Start now</a></div>

  {{-- navbar --}}
  <header class="sticky top-0 z-30 border-b border-slate-100 bg-white/90 backdrop-blur" x-data="{ open: false }">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4">
      <a href="/" class="flex items-center gap-2 text-xl font-extrabold tracking-tight text-wa-dark"><span class="flex h-9 w-9 items-center justify-center rounded-xl bg-wa-green"><i data-lucide="message-square-text" class="h-5 w-5"></i></span>{{ config('wantrix.name') }}</a>
      <nav class="hidden items-center gap-8 text-sm font-medium text-slate-600 md:flex">
        <a href="#features" class="hover:text-brand-700">Features</a><a href="#how" class="hover:text-brand-700">How it works</a><a href="#pricing" class="hover:text-brand-700">Pricing</a><a href="#faq" class="hover:text-brand-700">FAQ</a>
        <a href="/partner/join" class="hover:text-brand-700">Partners</a>
      </nav>
      <div class="hidden items-center gap-3 md:flex"><a href="/login" class="text-sm font-semibold text-slate-700 hover:text-brand-700">Sign in</a>@if(config('wantrix.signup_enabled'))<a href="/register" class="btn btn-primary">Start free trial</a>@endif</div>
      <button class="md:hidden" @click="open = !open"><i data-lucide="menu" class="h-6 w-6"></i></button>
    </div>
    <div x-show="open" x-cloak class="space-y-2 border-t px-4 py-3 text-sm font-medium md:hidden">
      <a href="#features" class="block py-1">Features</a><a href="#pricing" class="block py-1">Pricing</a><a href="#faq" class="block py-1">FAQ</a><a href="/login" class="block py-1">Sign in</a><a href="/register" class="btn btn-primary w-full">Start free trial</a>
    </div>
  </header>

  {{-- hero --}}
  <section class="relative overflow-hidden bg-gradient-to-b from-brand-50 via-white to-white">
    <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 py-16 lg:grid-cols-2 lg:py-24">
      <div>
        <span class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1 text-xs font-semibold text-brand-700 shadow-sm ring-1 ring-brand-100"><i data-lucide="badge-check" class="h-4 w-4"></i> Official WhatsApp Cloud API</span>
        <h1 class="mt-5 text-4xl font-extrabold leading-tight tracking-tight text-wa-dark sm:text-5xl lg:text-6xl">Grow your business on <span class="text-brand-600">WhatsApp</span></h1>
        <p class="mt-5 max-w-xl text-lg text-slate-600">One shared inbox, chatbots, campaigns and an AI assistant. Everything your team needs to reply faster and sell more.</p>
        <div class="mt-8 flex flex-wrap gap-3"><a href="/register" class="btn btn-primary !px-7 !py-3.5 !text-base">Start free trial</a><a href="#how" class="btn btn-secondary !px-7 !py-3.5 !text-base">See how it works</a></div>
        <ul class="mt-8 grid max-w-md gap-2 text-sm text-slate-600 sm:grid-cols-2">
          @foreach(['No credit card needed', 'Connect in minutes', 'Whole team, one number', 'Cancel any time'] as $t)<li class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4 text-brand-600"></i>{{ $t }}</li>@endforeach
        </ul>
      </div>

      {{-- product mock-up --}}
      <div class="relative mx-auto w-full max-w-md">
        <div class="absolute -inset-4 rounded-[2rem] bg-gradient-to-tr from-brand-200 to-wa-green/30 blur-2xl"></div>
        <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
          <div class="flex items-center gap-3 bg-wa-bg px-4 py-3"><span class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-100 font-semibold text-emerald-700">R</span><div><div class="text-sm font-semibold">Ravi Patel</div><div class="text-xs text-slate-500">online · Ahmedabad</div></div></div>
          <div class="wa-wallpaper space-y-2 px-4 py-5 text-[13px]">
            <div class="flex"><div class="relative max-w-[78%] rounded-lg rounded-tl-none bg-white px-3 py-2 shadow-sm">Hi! Do you have the Growth plan for 10 users?</div></div>
            <div class="flex justify-end"><div class="relative max-w-[80%] rounded-lg rounded-tr-none bg-wa-out px-3 py-2 shadow-sm">Hello Ravi! 👋 Yes. Pick an option and we will set it up.</div></div>
            <div class="flex justify-end"><div class="w-[80%] overflow-hidden rounded-lg bg-white shadow-sm"><div class="px-3 py-2">What would you like to do?</div>
              <div class="divide-y border-t text-center font-semibold text-[#00a884]"><div class="py-2">View pricing</div><div class="py-2">Book a demo</div><div class="py-2">Talk to a person</div></div></div></div>
            <div class="flex"><div class="rounded-lg rounded-tl-none bg-white px-3 py-2 shadow-sm">Book a demo</div></div>
            <div class="flex justify-end"><div class="rounded-lg rounded-tr-none bg-wa-out px-3 py-2 shadow-sm">Great! What is your city? <span class="text-[11px] text-slate-500">✓✓</span></div></div>
          </div>
        </div>
      </div>
    </div>
  </section>

  {{-- trust strip --}}
  <section class="border-y border-slate-100 bg-white"><div class="mx-auto grid max-w-7xl gap-6 px-4 py-8 text-center sm:grid-cols-4">
    @foreach([['24x7','Always-on automation'],['1 inbox','For your whole team'],['Razorpay','Secure online payments'],['GST','Invoices included']] as [$a,$b])
      <div><div class="text-2xl font-extrabold text-brand-700">{{ $a }}</div><div class="mt-1 text-sm text-slate-500">{{ $b }}</div></div>@endforeach
  </div></section>

  {{-- features --}}
  <section id="features" class="mx-auto max-w-7xl px-4 py-20">
    <div class="mx-auto max-w-2xl text-center"><div class="text-sm font-bold uppercase tracking-wider text-brand-600">Features</div><h2 class="mt-2 text-3xl font-extrabold text-wa-dark sm:text-4xl">Everything to run customer chats</h2><p class="mt-3 text-slate-600">Replace scattered phones and spreadsheets with one professional workspace.</p></div>
    <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
      @foreach($features as [$icon, $title, $text])
        <div class="rounded-2xl border border-slate-200 p-6 transition hover:-translate-y-1 hover:border-brand-200 hover:shadow-lg">
          <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><i data-lucide="{{ $icon }}" class="h-6 w-6"></i></div>
          <h3 class="text-lg font-bold text-wa-dark">{{ $title }}</h3><p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $text }}</p>
        </div>
      @endforeach
    </div>
  </section>

  {{-- how it works --}}
  <section id="how" class="bg-wa-dark py-20 text-white"><div class="mx-auto max-w-7xl px-4">
    <div class="mx-auto max-w-2xl text-center"><h2 class="text-3xl font-extrabold sm:text-4xl">Live in three simple steps</h2><p class="mt-3 text-slate-300">No developer needed.</p></div>
    <div class="mt-12 grid gap-8 md:grid-cols-3">
      @foreach([['1','Create your account','Sign up free and start your trial.'],['2','Connect WhatsApp','Log in with Facebook and pick your number. Templates sync automatically.'],['3','Start chatting','Reply from the shared inbox, turn on chatbots and send campaigns.']] as [$n,$t,$d])
        <div class="rounded-2xl bg-wa-panel p-6"><div class="mb-4 flex h-10 w-10 items-center justify-center rounded-full bg-wa-green font-extrabold text-wa-dark">{{ $n }}</div><div class="text-lg font-bold">{{ $t }}</div><p class="mt-2 text-sm text-slate-300">{{ $d }}</p></div>
      @endforeach
    </div></div></section>

  {{-- pricing --}}
  @if($plans->isNotEmpty())
  <section id="pricing" class="mx-auto max-w-7xl px-4 py-20">
    <div class="mx-auto max-w-2xl text-center"><div class="text-sm font-bold uppercase tracking-wider text-brand-600">Pricing</div><h2 class="mt-2 text-3xl font-extrabold text-wa-dark sm:text-4xl">Simple plans that grow with you</h2><p class="mt-3 text-slate-600">All prices include GST. Start with a free trial.</p></div>
    <div class="mt-12 grid gap-6 md:grid-cols-2 xl:grid-cols-{{ min(4, max(2, $plans->count())) }}">
      @foreach($plans as $plan)
        <div class="relative flex flex-col rounded-2xl border bg-white p-7 {{ $plan->is_popular ? 'border-brand-600 shadow-xl ring-2 ring-brand-600' : 'border-slate-200' }}">
          @if($plan->is_popular)<span class="absolute -top-3 left-1/2 -translate-x-1/2 rounded-full bg-brand-600 px-3 py-1 text-xs font-bold text-white">Most popular</span>@endif
          <div class="text-lg font-bold text-wa-dark">{{ $plan->name }}</div><p class="mt-1 min-h-[2.5rem] text-sm text-slate-500">{{ $plan->description }}</p>
          <div class="mt-4"><span class="text-4xl font-extrabold text-wa-dark">@money($plan->price_paise)</span><span class="text-sm text-slate-500"> / {{ $plan->duration_days }} days</span></div>
          <a href="/register" class="btn {{ $plan->is_popular ? 'btn-primary' : 'btn-secondary' }} mt-5 w-full">Start free trial</a>
          <ul class="mt-6 flex-1 space-y-2.5 text-sm text-slate-600">
            @foreach([$plan->limitText('contacts').' contacts', $plan->limitText('members').' team members', $plan->limitText('numbers').' WhatsApp number(s)', $plan->limitText('messages_per_month').' messages / month'] as $line)
              <li class="flex items-center gap-2"><i data-lucide="check" class="h-4 w-4 text-brand-600"></i>{{ $line }}</li>@endforeach
            @foreach($plan->features ?? [] as $f)<li class="flex items-center gap-2"><i data-lucide="check" class="h-4 w-4 text-brand-600"></i>{{ \App\Enums\Feature::from($f)->label() }}</li>@endforeach
          </ul>
        </div>
      @endforeach
    </div>
  </section>
  @endif

  {{-- partner band --}}
  <section class="mx-auto max-w-7xl px-4 pb-20"><div class="flex flex-col items-center justify-between gap-6 rounded-3xl bg-gradient-to-r from-brand-700 to-brand-600 p-10 text-white md:flex-row">
    <div><div class="text-2xl font-extrabold">Earn by referring businesses</div><p class="mt-1 max-w-xl text-brand-100">Freelancers and agencies get a personal link and a commission on every customer they bring.</p></div>
    <a href="/partner/join" class="btn bg-white !px-6 !py-3 text-brand-700 hover:bg-brand-50">Become a partner</a></div></section>

  {{-- FAQ --}}
  <section id="faq" class="mx-auto max-w-3xl px-4 pb-20" x-data="{ open: 0 }">
    <h2 class="text-center text-3xl font-extrabold text-wa-dark">Frequently asked questions</h2>
    <div class="mt-8 divide-y rounded-2xl border border-slate-200">
      @foreach($faqs as $i => [$q, $a])
        <div><button @click="open = open === {{ $i + 1 }} ? 0 : {{ $i + 1 }}" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">{{ $q }}<i data-lucide="chevron-down" class="h-5 w-5 transition" :class="open === {{ $i + 1 }} ? 'rotate-180' : ''"></i></button>
          <p x-show="open === {{ $i + 1 }}" x-cloak class="px-6 pb-5 text-sm leading-relaxed text-slate-600">{{ $a }}</p></div>
      @endforeach
    </div>
  </section>

  {{-- final CTA --}}
  <section class="bg-wa-dark py-16 text-center text-white"><div class="mx-auto max-w-2xl px-4">
    <h2 class="text-3xl font-extrabold">Ready to talk to your customers where they already are?</h2>
    <a href="/register" class="btn btn-primary mt-6 !px-8 !py-3.5 !text-base">Start your free trial</a></div></section>

  <footer class="bg-[#0b141a] px-4 py-12 text-sm text-slate-400"><div class="mx-auto grid max-w-7xl gap-8 md:grid-cols-4">
    <div><div class="text-lg font-extrabold text-white">{{ config('wantrix.name') }}</div><p class="mt-2">Customer conversations on WhatsApp, made simple.</p></div>
    <div><div class="mb-2 font-semibold text-white">Product</div><a href="#features" class="block py-0.5 hover:text-white">Features</a><a href="#pricing" class="block py-0.5 hover:text-white">Pricing</a><a href="#faq" class="block py-0.5 hover:text-white">FAQ</a></div>
    <div><div class="mb-2 font-semibold text-white">Company</div><a href="/partner/join" class="block py-0.5 hover:text-white">Partner program</a><a href="/login" class="block py-0.5 hover:text-white">Sign in</a></div>
    <div><div class="mb-2 font-semibold text-white">Legal</div><a href="/privacy" class="block py-0.5 hover:text-white">Privacy policy</a><a href="/terms" class="block py-0.5 hover:text-white">Terms of service</a><a href="/data-deletion" class="block py-0.5 hover:text-white">Data deletion</a><a href="/contact" class="block py-0.5 hover:text-white">Contact Us</a></div>
  </div><div class="mx-auto mt-8 max-w-7xl border-t border-white/10 pt-6 text-xs">© {{ date('Y') }} {{ config('wantrix.billing.company.name') }}. WhatsApp is a trademark of Meta Platforms, Inc. This product is not affiliated with or endorsed by Meta.</div></footer>
</div>
@endsection
