@extends('layouts.app')
@section('title', 'Agent')
@section('content')
<a href="{{ route('admin.agents.index') }}" class="mb-2 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-800"><i data-lucide="arrow-left" class="h-4 w-4"></i> Agents</a>
<x-page-title :title="$agent ? $agent->user->name : 'New agent'" />
<div class="grid gap-6 lg:grid-cols-3">
  <form method="POST" action="{{ $agent ? '/admin/agents/'.$agent->id : '/admin/agents' }}" class="card space-y-4 p-6 text-sm lg:col-span-2">
    @csrf @if($agent) @method('PUT') @endif
    <div class="grid gap-4 sm:grid-cols-2">
      <div><label class="label">Name</label><input name="name" value="{{ old('name', $agent?->user->name) }}" required class="input"></div>
      <div><label class="label">Email (login)</label><input name="email" value="{{ old('email', $agent?->user->email) }}" {{ $agent ? 'disabled' : 'required' }} type="email" class="input {{ $agent ? 'bg-slate-50' : '' }}"></div>
      <div><label class="label">Phone</label><input name="phone" value="{{ old('phone', $agent?->user->phone) }}" class="input"></div>
      <div><label class="label">{{ $agent ? 'New password (blank = keep)' : 'Password' }}</label><input name="password" type="text" {{ $agent ? '' : 'required' }} class="input" placeholder="min 8 characters"></div>
      <div><label class="label">Commission %</label><input name="commission_percent" type="number" step="0.01" min="0" max="100" value="{{ old('commission_percent', $agent?->commission_percent ?? $defaultPercent) }}" required class="input"></div>
      <div><label class="label">Earns commission on</label><select name="commission_rule" class="input">@foreach($rules as $v => $l)<option value="{{ $v }}" @selected(old('commission_rule', $agent?->commission_rule->value ?? 'every_payment') === $v)>{{ $l }}</option>@endforeach</select></div>
    </div>
    @if($agent)<div><label class="label">Internal notes</label><textarea name="notes" rows="2" class="input">{{ old('notes', $agent->notes) }}</textarea></div>
      <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked($agent->is_active) class="rounded"> Active (can log in and earns commission)</label>@endif
    <button class="btn btn-primary">{{ $agent ? 'Save agent' : 'Create agent' }}</button>
    <p class="hint">Commission is calculated on the price without GST. It becomes ready to pay on day {{ config('wantrix.agents.payout_day') }} of the month after the member's payment (never earlier than {{ config('wantrix.agents.hold_days') }} days, the refund window).</p>
  </form>

  @if($agent)
  <div class="space-y-4">
    <div class="card p-5 text-sm"><div class="mb-1 font-semibold">Referral link</div><code class="break-all text-xs select-all">{{ $agent->referralUrl() }}</code>
      <div class="mt-3 font-semibold">Payment details</div><div class="text-slate-600">{{ $agent->payoutDestination() ?? 'The agent has not added them yet.' }}</div></div>
    <div class="card p-5 text-sm"><div class="mb-2 font-semibold">Latest commissions</div>
      @forelse($commissions as $c)<div class="flex justify-between border-b py-1.5 text-xs last:border-0"><span>{{ $c->vendor->name }}</span><span>@money($c->amount_paise) <x-badge :color="$c->status->color()">{{ $c->status->label() }}</x-badge></span></div>@empty<div class="text-slate-500">None yet.</div>@endforelse</div>
  </div>
  @endif
</div>
@endsection
