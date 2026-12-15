@extends('layouts.guest')
@section('title', 'Become a partner')
@section('body')
<div class="flex min-h-screen items-center justify-center p-4">
  <div class="w-full max-w-md">
    <div class="mb-6 text-center text-white">
      <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-600"><i data-lucide="handshake" class="h-6 w-6"></i></div>
      <h1 class="text-2xl font-bold">Become a partner</h1>
      <p class="mt-1 text-sm text-slate-300">Share your link, earn commission when your customers pay.</p>
    </div>
    <form method="POST" action="/partner/join" class="card space-y-4 p-6">
      @csrf
      @if($errors->any())<div class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
      <div><label class="label">Your name</label><input name="name" value="{{ old('name') }}" required class="input"></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Email</label><input name="email" type="email" value="{{ old('email') }}" required class="input"></div>
        <div><label class="label">Phone</label><input name="phone" value="{{ old('phone') }}" required class="input"></div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Password</label><input name="password" type="password" required class="input" placeholder="Min 8 characters"></div>
        <div><label class="label">Confirm</label><input name="password_confirmation" type="password" required class="input"></div>
      </div>
      <button class="btn btn-primary w-full">Create partner account</button>
      <p class="text-center text-sm text-slate-500">Already a partner? <a href="/login" class="link">Sign in</a></p>
    </form>
  </div>
</div>
@endsection