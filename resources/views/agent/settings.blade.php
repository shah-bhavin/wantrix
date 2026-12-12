@extends('layouts.app')
@section('title', 'Payment settings')
@section('content')
<x-page-title title="Payment settings" subtitle="Where should we send your commission?" />
<form method="POST" action="{{ route('agent.settings') }}" class="card max-w-2xl space-y-4 p-6 text-sm" x-data="{ method: '{{ old('payout_method', $agent->payout_method?->value ?? 'upi') }}' }">
  @csrf @method('PUT')
  <div class="flex gap-3">
    @foreach($methods as $v => $l)<label class="flex flex-1 cursor-pointer items-center gap-2 rounded-xl border p-3" :class="method === '{{ $v }}' ? 'border-brand-500 bg-brand-50' : ''"><input type="radio" name="payout_method" value="{{ $v }}" x-model="method"> {{ $l }}</label>@endforeach
  </div>
  <div x-show="method === 'upi'"><label class="label">UPI ID</label><input name="upi_id" value="{{ old('upi_id', $agent->upi_id) }}" placeholder="name@bank" class="input"></div>
  <div x-show="method === 'bank'" class="grid gap-4 sm:grid-cols-2">
    <div><label class="label">Account holder name</label><input name="bank_account_name" value="{{ old('bank_account_name', $agent->bank_account_name) }}" class="input"></div>
    <div><label class="label">Account number</label><input name="bank_account_number" value="{{ old('bank_account_number', $agent->bank_account_number) }}" class="input"></div>
    <div><label class="label">IFSC</label><input name="bank_ifsc" value="{{ old('bank_ifsc', $agent->bank_ifsc) }}" class="input"></div>
    <div><label class="label">Bank name</label><input name="bank_name" value="{{ old('bank_name', $agent->bank_name) }}" class="input"></div>
  </div>
  <div><label class="label">PAN (optional, may be needed for tax)</label><input name="pan" value="{{ old('pan', $agent->pan) }}" class="input uppercase"></div>
  <button class="btn btn-primary">Save payment details</button>
  <p class="hint">Your bank details are stored encrypted and only the platform owner can see them.</p>
</form>
@endsection
