@extends('layouts.guest')
@section('title', $invitation ? 'Join your team' : 'Start free trial')
@section('body')
<div class="grid min-h-screen bg-white lg:grid-cols-2">
  <div class="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-[#0b141a] via-[#0b3b33] to-[#008069] p-12 text-white lg:flex">
    <a href="/" class="flex items-center gap-2 text-xl font-extrabold"><span class="flex h-9 w-9 items-center justify-center rounded-xl bg-wa-green text-wa-dark"><i data-lucide="message-square-text" class="h-5 w-5"></i></span>{{ config('wantrix.name') }}</a>
    <div><h2 class="text-4xl font-extrabold leading-tight">{{ $invitation ? 'Your team is waiting.' : 'Start your free trial today.' }}</h2>
      <ul class="mt-6 space-y-3 text-brand-100">@foreach(['No credit card needed','Connect your number in minutes','Cancel any time'] as $t)<li class="flex items-center gap-3"><i data-lucide="check-circle-2" class="h-5 w-5 text-wa-green"></i>{{ $t }}</li>@endforeach</ul></div>
    <div class="text-xs text-brand-100/70">Official WhatsApp Business Cloud API.</div>
  </div>
  <div class="flex items-center justify-center p-6 sm:p-12">
    <form method="POST" action="{{ $invitation ? '/invite/'.$invitation->token : '/register' }}" class="w-full max-w-sm space-y-4">
      @csrf
      <div><h1 class="text-3xl font-extrabold text-wa-dark">{{ $invitation ? 'Join your team' : 'Create your account' }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $invitation ? 'Invited as '.$invitation->email.' ('.$invitation->role->label().')' : 'Free trial. No card needed.' }}</p>
        @if(! $invitation && $referralCode)<span class="mt-2 inline-block rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">You were referred by a partner</span>@endif</div>
      @if($errors->any())<div class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
      @unless($invitation)<div><label class="label">Business name</label><input name="company" value="{{ old('company') }}" required class="input !py-2.5"></div>@endunless
      <div><label class="label">Your name</label><input name="name" value="{{ old('name') }}" required class="input !py-2.5"></div>
      @unless($invitation)<div><label class="label">Work email</label><input name="email" type="email" value="{{ old('email') }}" required class="input !py-2.5"></div>@endunless
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Password</label><input name="password" type="password" required class="input !py-2.5" placeholder="Min 8 characters"></div>
        <div><label class="label">Confirm</label><input name="password_confirmation" type="password" required class="input !py-2.5"></div>
      </div>
      <button class="btn btn-primary w-full !py-3">{{ $invitation ? 'Join team' : 'Create my account' }}</button>
      @unless($invitation)<p class="text-center text-xs text-slate-500">By signing up you agree to our <a href="/terms" class="link">Terms</a> and <a href="/privacy" class="link">Privacy policy</a>.</p>@endunless
      <p class="text-center text-sm text-slate-500">Already registered? <a href="/login" class="link">Sign in</a></p>
    </form>
  </div>
</div>
@endsection
