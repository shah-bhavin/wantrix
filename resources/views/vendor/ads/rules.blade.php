@extends('layouts.app')
@section('title', 'Meta Ads rules')
@section('content')
<x-page-title title="Meta Ads" subtitle="Decide what happens when someone comes from your ad: who gets a message, who is told, who gets the lead.">
  <a href="/ads/rules/create" class="btn btn-primary"><i data-lucide="plus" class="h-4 w-4"></i> New rule</a>
</x-page-title>
@include('vendor.ads._tabs')

<div class="mb-6 grid gap-4 md:grid-cols-3">
  @foreach([['message-circle','The customer','Send a welcome message, start a chatbot, or send a template, as soon as they tap your ad.'],
            ['bell-ring','Your team','Tell your sales team on WhatsApp or email the moment a lead arrives, with the ad name.'],
            ['workflow','Your CRM','Tag the lead, give it to a person (or share leads equally) and add a deal to your pipeline.']] as [$i,$t,$d])
    <div class="card p-5"><div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><i data-lucide="{{ $i }}" class="h-5 w-5"></i></div><div class="font-semibold">{{ $t }}</div><p class="mt-1 text-sm text-slate-500">{{ $d }}</p></div>
  @endforeach
</div>

@foreach(\App\Enums\AdAppliesTo::cases() as $kind)
  <div class="mb-6">
    <div class="mb-2 flex items-center justify-between"><h2 class="font-semibold">{{ $kind->label() }}</h2><a href="/ads/rules/create?for={{ $kind->value }}" class="link text-sm">+ Add</a></div>
    <div class="card divide-y">
      @forelse($rules->where('applies_to', $kind) as $r)
        <div class="flex flex-wrap items-center justify-between gap-3 p-4">
          <div class="min-w-0">
            <a href="/ads/rules/{{ $r->id }}/edit" class="link text-base">{{ $r->name }}</a>
            <div class="mt-0.5 text-xs text-slate-500">
              {{ $r->match_type->label() }}@if($r->match_type->value !== 'all'): <b>{{ \Illuminate\Support\Str::limit(implode(', ', \App\Support\AdMatcher::list($r->match_value)), 50) }}</b>@endif
              · customer: {{ $r->customer_action->label() }}@if($r->customer_action->value === 'bot' && $r->botFlow) ({{ $r->botFlow->name }})@endif @if($r->customer_action->value === 'template' && $r->template) ({{ $r->template->name }})@endif
              @if($r->team_alert) · team: {{ implode(' + ', $r->team_channels ?? []) }}@endif
              @if($r->assign_mode->value !== 'none') · {{ $r->assign_mode->label() }}@endif
            </div>
            <div class="mt-1 flex flex-wrap gap-1.5 text-xs"><span class="badge badge-slate">Priority {{ $r->priority }}</span><span class="badge badge-slate">Ran {{ number_format($r->runs_count) }}×</span>@if($r->active_from)<span class="badge badge-blue">{{ $r->active_from }}–{{ $r->active_to }}</span>@endif @if($r->capi_event)<span class="badge badge-violet">tells Meta: {{ $r->capi_event }}</span>@endif</div>
          </div>
          <div class="flex items-center gap-3">
            <form method="POST" action="/ads/rules/{{ $r->id }}/toggle">@csrf<button class="badge {{ $r->is_active ? 'badge-emerald' : 'badge-slate' }}">{{ $r->is_active ? 'Active' : 'Paused' }}</button></form>
            <a href="/ads/rules/{{ $r->id }}/edit" class="btn btn-secondary btn-sm">Edit</a>
            <form method="POST" action="/ads/rules/{{ $r->id }}" onsubmit="return confirm('Delete this rule?')">@csrf @method('DELETE')<button class="text-xs text-red-600 hover:underline">delete</button></form>
          </div>
        </div>
      @empty
        <x-empty icon="target" title="No rule yet" text="Without a rule nothing is sent automatically. Chats from ads still appear in your inbox with the ad details." />
      @endforelse
    </div>
  </div>
@endforeach
<p class="text-xs text-slate-500">Rules are checked from the smallest priority number. The first rule that fits runs. A rule that replies to the customer also keeps the chatbot and AI quiet for that message.</p>
@endsection
