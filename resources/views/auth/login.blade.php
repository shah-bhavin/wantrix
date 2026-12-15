@extends('layouts.guest')
@section('title', 'Sign in')
@section('body')
<div class="flex min-h-screen items-center justify-center p-4">
  <div class="w-full max-w-md">
    <div class="mb-6 text-center text-white">
      <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-600"><i data-lucide="message-square-text" class="h-6 w-6"></i></div>
      <h1 class="text-2xl font-bold">{{ config('wantrix.name') }}</h1>
      <p class="mt-1 text-sm text-slate-300">Sign in to your account</p>
    </div>
    <form method="POST" action="/login" class="card space-y-4 p-6">
      @csrf
      @if($errors->any())<div class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $errors->first() }}</div>@endif
      @if(session('status'))<div class="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700">{{ session('status') }}</div>@endif
      <div><label class="label">Email</label><input name="email" type="email" value="{{ old('email') }}" required autofocus class="input"></div>
      <div><label class="label">Password</label><input name="password" type="password" required class="input"></div>
      <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" class="rounded"> Remember me</label>
      <button class="btn btn-primary w-full">Sign in</button>
      @if(config('wantrix.signup_enabled'))<p class="text-center text-sm text-slate-500">New here? <a href="/register" class="link">Start your free trial</a></p>@endif
      @if(config('wantrix.agents.self_signup'))<p class="text-center text-sm text-slate-500">Freelancer? <a href="/partner/join" class="link">Become a partner</a></p>@endif
    </form>
  </div>
</div>
@endsection
