@extends('layouts.guest')
@section('title', 'Choose a new password')
@section('body')
<div class="flex min-h-screen items-center justify-center bg-white p-6">
  <form method="POST" action="/reset-password" class="w-full max-w-sm space-y-5">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div><h1 class="text-3xl font-extrabold text-wa-dark">Choose a new password</h1><p class="mt-1 text-sm text-slate-500">At least 8 characters.</p></div>
    @if($errors->any())<div class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $errors->first() }}</div>@endif
    <div><label class="label">Email</label><input name="email" type="email" value="{{ old('email', $email) }}" required class="input !py-2.5"></div>
    <div><label class="label">New password</label><input name="password" type="password" required class="input !py-2.5"></div>
    <div><label class="label">Confirm password</label><input name="password_confirmation" type="password" required class="input !py-2.5"></div>
    <button class="btn btn-primary w-full !py-3">Change password</button>
  </form>
</div>
@endsection
