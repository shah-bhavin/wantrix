@extends('layouts.guest')
@section('title', $invitation ? 'Join your team' : 'Start free trial')
@section('body')
<div class="flex min-h-screen items-center justify-center p-4">
  <div class="w-full max-w-md">
    <div class="mb-6 text-center text-white">
      <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-600"><i data-lucide="rocket" class="h-6 w-6"></i></div>
      <h1 class="text-2xl font-bold">{{ $invitation ? 'Join your team' : 'Start your free trial' }}</h1>
      <p class="mt-1 text-sm text-slate-300">{{ $invitation ? 'Invited as '.$invitation->email.' ('.$invitation->role->label().')' : 'No card needed. Set up WhatsApp in minutes.' }}</p>
      @if(! $invitation && $referralCode)<p class="mt-2 inline-block rounded-full bg-white/10 px-3 py-1 text-xs">Referred by a partner</p>@endif
    </div>
    <form method="POST" action="{{ $invitation ? '/invite/'.$invitation->token : '/register' }}" class="card space-y-4 p-6">
      @csrf
      @if($errors->any())<div class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
      @unless($invitation)<div><label class="label">Business name</label><input name="company" value="{{ old('company') }}" required class="input"></div>@endunless
      <div><label class="label">Your name</label><input name="name" value="{{ old('name') }}" required class="input"></div>
      @unless($invitation)<div><label class="label">Email</label><input name="email" type="email" value="{{ old('email') }}" required class="input"></div>@endunless
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Password</label><input name="password" type="password" required class="input" placeholder="Min 8 characters"></div>
        <div><label class="label">Confirm</label><input name="password_confirmation" type="password" required class="input"></div>
      </div>
      <button class="btn btn-primary w-full">{{ $invitation ? 'Join team' : 'Create my account' }}</button>
      <p class="text-center text-sm text-slate-500">Already registered? <a href="/login" class="link">Sign in</a></p>
    </form>
  </div>
</div>
@endsection
