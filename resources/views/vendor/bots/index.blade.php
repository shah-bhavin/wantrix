@extends('layouts.app')
@section('title', 'Chatbots')
@section('content')
<x-page-title title="Chatbots" subtitle="Build conversations with buttons, lists, questions and API calls, like AiSensy or WATI. No code.">
  <a href="/bots/create" class="btn btn-primary"><i data-lucide="plus" class="h-4 w-4"></i> New chatbot</a>
</x-page-title>

<div class="mb-2 text-sm font-semibold text-slate-700">Start from a ready-made chatbot</div>
<div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
  @foreach($gallery as $key => $g)
    <a href="/bots/create?template={{ $key }}" class="card group flex gap-4 p-4 transition hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-md">
      <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><i data-lucide="{{ $g['icon'] }}" class="h-5 w-5"></i></div>
      <div><div class="font-semibold text-slate-900">{{ $g['label'] }}</div><p class="mt-0.5 text-sm text-slate-500">{{ $g['description'] }}</p><span class="mt-2 inline-block text-xs font-semibold text-brand-700 group-hover:underline">Use this template</span></div>
    </a>
  @endforeach
</div>

<div class="card divide-y">
@forelse($flows as $f)
  <div class="flex flex-wrap items-center justify-between gap-3 p-4">
    <div class="min-w-0">
      <a href="/bots/{{ $f->id }}/edit" class="link text-base">{{ $f->name }}</a>
      <div class="mt-0.5 text-xs text-slate-500">
        {{ $f->trigger->label() }}@if($f->trigger->value === 'keyword'): <b>{{ implode(', ', $f->keywords ?? []) }}</b>@endif
        @if($f->trigger->value === 'outside_hours') ({{ $f->settings['start'] ?? '09:00' }} to {{ $f->settings['end'] ?? '18:00' }})@endif
        · {{ count($f->nodes) }} step(s)
      </div>
      <div class="mt-1 flex flex-wrap gap-2 text-xs"><span class="badge badge-slate">Started {{ number_format($f->run_count) }}×</span><span class="badge badge-amber">{{ $f->active_count }} in progress</span><span class="badge badge-emerald">{{ $f->done_count }} finished</span></div>
    </div>
    <div class="flex items-center gap-3">
      <form method="POST" action="/bots/{{ $f->id }}/toggle">@csrf<button class="badge {{ $f->is_active ? 'badge-emerald' : 'badge-slate' }}">{{ $f->is_active ? 'Active' : 'Paused' }}</button></form>
      <a href="/bots/{{ $f->id }}/edit" class="btn btn-secondary btn-sm">Edit</a>
      <form method="POST" action="/bots/{{ $f->id }}/duplicate">@csrf<button class="btn btn-ghost btn-sm" title="Make a copy"><i data-lucide="copy" class="h-4 w-4"></i></button></form>
      <form method="POST" action="/bots/{{ $f->id }}" onsubmit="return confirm('Delete this chatbot?')">@csrf @method('DELETE')<button class="text-xs text-red-600 hover:underline">delete</button></form>
    </div>
  </div>
@empty
  <x-empty icon="bot" title="No chatbot yet" text="Pick a template above to get going in two minutes." />
@endforelse
</div>
<p class="mt-3 text-xs text-slate-500">When a customer writes: chatbots answer first, then automations, then the AI assistant. The first one that answers wins. Buttons and lists work inside the 24-hour reply window.</p>
@endsection
