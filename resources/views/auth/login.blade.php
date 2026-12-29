@extends('layouts.guest')
@section('title', 'Sign in')
@section('body')
<div class="grid min-h-screen bg-white lg:grid-cols-2">
  <div class="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-[#0b141a] via-[#0b3b33] to-[#008069] p-12 text-white lg:flex">
    <a href="/" class="flex items-center gap-2 text-xl font-extrabold"><span class="flex h-9 w-9 items-center justify-center rounded-xl bg-wa-green text-wa-dark"><i data-lucide="message-square-text" class="h-5 w-5"></i></span>{{ config('wantrix.name') }}</a>
    <div><h2 class="text-4xl font-extrabold leading-tight">Every customer chat,<br>one smart inbox.</h2>
      <ul class="mt-6 space-y-3 text-brand-100">@foreach(['Shared team inbox on one number','Chatbots with buttons and lists','Campaigns, automations and AI'] as $t)<li class="flex items-center gap-3"><i data-lucide="check-circle-2" class="h-5 w-5 text-wa-green"></i>{{ $t }}</li>@endforeach</ul></div>
    <div class="text-xs text-brand-100/70">Built on the official WhatsApp Business Cloud API.</div>
  </div>
  <div class="flex items-center justify-center p-6 sm:p-12">
    <form method="POST" action="/login" class="w-full max-w-sm space-y-5">
      @csrf
      <div><h1 class="text-3xl font-extrabold text-wa-dark">Welcome back</h1><p class="mt-1 text-sm text-slate-500">Sign in to your account</p></div>
      @if(session('status'))<div class="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700">{{ session('status') }}</div>@endif
      @if($errors->any())<div class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $errors->first() }}</div>@endif
      <div><label class="label">Email</label><input name="email" type="email" value="{{ old('email') }}" required autofocus class="input !py-2.5"></div>
      <div><div class="flex items-center justify-between"><label class="label !mb-0">Password</label><a href="/forgot-password" class="text-xs font-semibold text-brand-700 hover:underline">Forgot password?</a></div><input name="password" type="password" required class="input mt-1 !py-2.5"></div>
      <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" class="rounded"> Remember me</label>
      <button class="btn btn-primary w-full !py-3">Sign in</button>
      @if(config('wantrix.signup_enabled'))<p class="text-center text-sm text-slate-500">New here? <a href="/register" class="link">Start your free trial</a></p>@endif
      @if(config('wantrix.agents.self_signup'))<p class="text-center text-sm text-slate-500">Freelancer? <a href="/partner/join" class="link">Become a partner</a></p>@endif
    </form>
  </div>
</div>
@endsection
