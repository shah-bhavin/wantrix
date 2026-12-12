@extends('layouts.app')
@section('title', 'Business settings')
@section('content')
@include('vendor.settings._nav')
<form method="POST" action="/settings/business" class="card max-w-2xl space-y-4 p-6">@csrf @method('PUT')
  <div class="grid gap-4 sm:grid-cols-2">
    <div><label class="label">Business name</label><input name="name" value="{{ old('name', $vendor->name) }}" required class="input"></div>
    <div><label class="label">Business phone</label><input name="phone" value="{{ old('phone', $vendor->phone) }}" class="input"></div>
    <div><label class="label">Default country code</label><input name="default_country_code" value="{{ old('default_country_code', $vendor->default_country_code) }}" required class="input"><p class="hint">Added to phone numbers typed without a country code (India = 91).</p></div>
    <div><label class="label">GSTIN (for invoices)</label><input name="gstin" value="{{ old('gstin', $vendor->gstin) }}" class="input"></div>
  </div>
  <div><label class="label">Address (for invoices)</label><textarea name="address" rows="3" class="input">{{ old('address', $vendor->address) }}</textarea></div>
  <button class="btn btn-primary">Save</button>
</form>
@endsection
