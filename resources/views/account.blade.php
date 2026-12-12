@extends('layouts.app')
@section('title', 'My profile')
@section('content')
<x-page-title title="My profile" subtitle="Your name, phone and password" />
<form method="POST" action="/account" class="card max-w-xl space-y-4 p-6">
  @csrf @method('PUT')
  <div><label class="label">Name</label><input name="name" value="{{ old('name', auth()->user()->name) }}" required class="input"></div>
  <div><label class="label">Email (cannot be changed here)</label><input value="{{ auth()->user()->email }}" disabled class="input bg-slate-50"></div>
  <div><label class="label">Phone</label><input name="phone" value="{{ old('phone', auth()->user()->phone) }}" class="input"></div>
  <div class="border-t pt-4"><div class="mb-2 text-sm font-medium">Change password <span class="font-normal text-slate-400">(optional)</span></div>
    <div class="grid gap-3 sm:grid-cols-3">
      <input name="current_password" type="password" placeholder="Current password" class="input">
      <input name="password" type="password" placeholder="New password" class="input">
      <input name="password_confirmation" type="password" placeholder="Repeat new" class="input">
    </div></div>
  <button class="btn btn-primary">Save</button>
</form>
@endsection
