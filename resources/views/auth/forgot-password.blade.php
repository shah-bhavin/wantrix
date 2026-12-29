@extends('layouts.guest')
@section('title', 'Forgot password')
@section('body')
<div class="flex min-h-screen items-center justify-center bg-white p-6">
  <form method="POST" action="/forgot-password" class="w-full max-w-sm space-y-5">
    @csrf
    <div><a href="/login" class="text-sm text-slate-500 hover:text-brand-700">&larr; Back to sign in</a>
      <h1 class="mt-3 text-3xl font-extrabold text-wa-dark">Forgot password?</h1><p class="mt-1 text-sm text-slate-500">Enter your email and we will send you a link to choose a new one.</p></div>
    @if(session('status'))<div class="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $errors->first() }}</div>@endif
    <div><label class="label">Email</label><input name="email" type="email" value="{{ old('email') }}" required autofocus class="input !py-2.5"></div>
    <button class="btn btn-primary w-full !py-3">Send reset link</button>
  </form>
</div>
@endsection
