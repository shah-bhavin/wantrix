@extends('layouts.app')
@section('title', 'Plans')
@section('content')
<x-page-title title="Plans" subtitle="What businesses can buy. A plan closes automatically when its days are over.">
  <a href="{{ route('admin.plans.create') }}" class="btn btn-primary"><i data-lucide="plus" class="h-4 w-4"></i> New plan</a>
</x-page-title>
<div class="card overflow-hidden"><div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Plan</th><th>Price</th><th>Duration</th><th>Limits</th><th>Features</th><th>Subscribers</th><th></th></tr></thead><tbody>
@foreach($plans as $p)
  <tr><td><b>{{ $p->name }}</b> @if($p->is_default)<x-badge color="blue">Signup / trial</x-badge>@endif @if($p->is_popular)<x-badge color="emerald">Popular</x-badge>@endif @unless($p->is_active)<x-badge>Hidden</x-badge>@endunless</td>
    <td>{{ $p->isFree() ? 'Free' : \App\Support\Money::format($p->price_paise) }}</td><td>{{ $p->duration_days }} days @if($p->is_default)<div class="text-xs text-slate-400">trial {{ $p->trial_days ?: config('wantrix.billing.default_trial_days') }}d</div>@endif</td>
    <td class="text-xs text-slate-500">{{ $p->limitText('contacts') }} contacts<br>{{ $p->limitText('members') }} members · {{ $p->limitText('numbers') }} numbers<br>{{ $p->limitText('messages_per_month') }} msgs/mo · {{ $p->limitText('campaigns_per_month') }} campaigns/mo</td>
    <td class="text-xs">{{ collect($p->features ?? [])->map(fn($f) => \App\Enums\Feature::from($f)->label())->implode(', ') ?: '—' }}</td><td>{{ $p->subscriptions_count }}</td>
    <td class="whitespace-nowrap text-right"><a href="{{ route('admin.plans.edit', $p) }}" class="link">Edit</a>
      <form method="POST" action="/admin/plans/{{ $p->id }}" class="ml-2 inline" onsubmit="return confirm('Delete this plan?')">@csrf @method('DELETE')<button class="text-xs text-red-600">delete</button></form></td></tr>
@endforeach
</tbody></table></div></div>
<p class="mt-3 text-xs text-slate-500">Prices include GST. A plan that already has subscribers is hidden instead of deleted, so history stays correct.</p>
@endsection
