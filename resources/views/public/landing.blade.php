@extends('layouts.guest')
@section('body')
<div class="mx-auto max-w-6xl px-4 py-10 text-white">
  <header class="flex items-center justify-between">
    <div class="flex items-center gap-2 text-lg font-bold"><span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-600"><i data-lucide="message-square-text" class="h-5 w-5"></i></span>{{ config('wantrix.name') }}</div>
    <div class="flex gap-2"><a href="/login" class="btn btn-ghost !text-white hover:!bg-white/10">Sign in</a>@if(config('wantrix.signup_enabled'))<a href="/register" class="btn btn-primary">Start free trial</a>@endif</div>
  </header>
  <section class="py-16 text-center">
    <h1 class="mx-auto max-w-3xl text-4xl font-bold tracking-tight sm:text-5xl">Run your whole business on <span class="text-brand-500">WhatsApp</span></h1>
    <p class="mx-auto mt-4 max-w-2xl text-lg text-slate-300">Shared team inbox, campaigns, automations, an AI assistant, Shopify and website integrations. Built on the official WhatsApp Cloud API.</p>
    <div class="mt-8 flex justify-center gap-3"><a href="/register" class="btn btn-primary !px-6 !py-3">Start free trial</a></div>
  </section>
  <section class="grid gap-4 sm:grid-cols-3">
    @foreach([['message-circle','Shared inbox','Your whole team answers customers from one WhatsApp number.'],['megaphone','Campaigns','Send approved offers to thousands, with delivery and read stats.'],['bot','AI & automations','Auto-replies, away messages and an AI that knows your business.']] as [$i,$t,$d])
      <div class="rounded-2xl bg-white/5 p-5 ring-1 ring-white/10"><i data-lucide="{{ $i }}" class="mb-3 h-6 w-6 text-brand-500"></i><div class="font-semibold">{{ $t }}</div><p class="mt-1 text-sm text-slate-300">{{ $d }}</p></div>
    @endforeach
  </section>
  @if($plans->isNotEmpty())
  <section class="py-16">
    <h2 class="mb-8 text-center text-2xl font-bold">Simple pricing</h2>
    <div class="grid gap-4 md:grid-cols-{{ min(4, max(2, $plans->count())) }}">
      @foreach($plans as $plan)
        <div class="rounded-2xl bg-white p-6 text-slate-800 {{ $plan->is_popular ? 'ring-4 ring-brand-500' : '' }}">
          @if($plan->is_popular)<span class="badge badge-emerald mb-2">Most popular</span>@endif
          <div class="text-lg font-bold">{{ $plan->name }}</div>
          <div class="mt-2 text-3xl font-bold">@money($plan->price_paise)<span class="text-sm font-normal text-slate-500"> / {{ $plan->duration_days }} days</span></div>
          <p class="mt-2 text-sm text-slate-500">{{ $plan->description }}</p>
          <ul class="mt-4 space-y-1.5 text-sm text-slate-600">
            <li>{{ $plan->limitText('contacts') }} contacts</li><li>{{ $plan->limitText('members') }} team members</li><li>{{ $plan->limitText('numbers') }} WhatsApp number(s)</li><li>{{ $plan->limitText('messages_per_month') }} messages / month</li>
            @foreach($plan->features ?? [] as $f)<li class="text-brand-700">✓ {{ \App\Enums\Feature::from($f)->label() }}</li>@endforeach
          </ul>
          <a href="/register" class="btn btn-primary mt-5 w-full">Start free trial</a>
        </div>
      @endforeach
    </div>
    <p class="mt-4 text-center text-xs text-slate-400">Prices include GST.</p>
  </section>
  @endif
</div>
@endsection
