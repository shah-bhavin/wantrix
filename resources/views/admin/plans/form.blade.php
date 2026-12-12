@extends('layouts.app')
@section('title', 'Plan')
@section('content')
<x-page-title :title="$plan->exists ? 'Edit plan' : 'New plan'" />
<form method="POST" action="{{ $plan->exists ? '/admin/plans/'.$plan->id : '/admin/plans' }}" class="card max-w-3xl space-y-5 p-6 text-sm">
  @csrf @if($plan->exists) @method('PUT') @endif
  <div class="grid gap-4 sm:grid-cols-2">
    <div><label class="label">Plan name</label><input name="name" value="{{ old('name', $plan->name) }}" required class="input"></div>
    <div><label class="label">Sort order</label><input name="sort_order" type="number" value="{{ old('sort_order', $plan->sort_order ?? 0) }}" class="input"></div>
  </div>
  <div><label class="label">Short description</label><input name="description" value="{{ old('description', $plan->description) }}" class="input"></div>
  <div class="grid gap-4 sm:grid-cols-3">
    <div><label class="label">Price in rupees (incl. GST)</label><input name="price" type="number" step="0.01" min="0" value="{{ old('price', $plan->exists ? $plan->price_paise / 100 : '') }}" required class="input"></div>
    <div><label class="label">Lasts how many days</label><input name="duration_days" type="number" min="1" value="{{ old('duration_days', $plan->duration_days) }}" required class="input"><p class="hint">30 = monthly, 365 = yearly.</p></div>
    <div><label class="label">Trial days (signup plan only)</label><input name="trial_days" type="number" min="0" value="{{ old('trial_days', $plan->trial_days ?? 0) }}" class="input"></div>
  </div>
  <div><div class="mb-2 font-semibold">Limits <span class="font-normal text-slate-400">(leave empty = unlimited)</span></div>
    <div class="grid gap-4 sm:grid-cols-3">
      @foreach(['max_contacts' => 'Contacts', 'max_members' => 'Team members', 'max_numbers' => 'WhatsApp numbers', 'max_campaigns_per_month' => 'Campaigns / month', 'max_messages_per_month' => 'Messages / month'] as $f => $l)
        <div><label class="label">{{ $l }}</label><input name="{{ $f }}" type="number" min="0" value="{{ old($f, $plan->{$f}) }}" placeholder="Unlimited" class="input"></div>
      @endforeach
    </div></div>
  <div><div class="mb-2 font-semibold">Features included</div>
    <div class="grid gap-2 sm:grid-cols-2">@foreach($features as $v => $l)<label class="flex items-center gap-2 rounded-lg border p-2"><input type="checkbox" name="features[]" value="{{ $v }}" @checked(in_array($v, old('features', $plan->features ?? []))) class="rounded"> {{ $l }}</label>@endforeach</div></div>
  <div class="flex flex-wrap gap-5">
    <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $plan->is_active)) class="rounded"> Visible and buyable</label>
    <label class="flex items-center gap-2"><input type="checkbox" name="is_popular" value="1" @checked(old('is_popular', $plan->is_popular)) class="rounded"> Mark as popular</label>
    <label class="flex items-center gap-2"><input type="checkbox" name="is_default" value="1" @checked(old('is_default', $plan->is_default)) class="rounded"> New signups start on this plan (free trial)</label>
  </div>
  <div class="flex gap-2"><button class="btn btn-primary">Save plan</button><a href="{{ route('admin.plans.index') }}" class="btn btn-secondary">Cancel</a></div>
</form>
@endsection
