@extends('layouts.app')
@section('title', 'Automations')
@section('content')
<x-page-title title="Automations" subtitle="When something happens, do something. No code needed. A keyword automation also pauses the AI bot for that message.">
  <a href="/automations/create" class="btn btn-primary"><i data-lucide="plus" class="h-4 w-4"></i> New automation</a>
</x-page-title>
<div class="card divide-y">
@forelse($automations as $a)
  <div class="flex flex-wrap items-center justify-between gap-3 p-4">
    <div><a href="/automations/{{ $a->id }}/edit" class="link">{{ $a->name }}</a>
      <div class="mt-0.5 text-xs text-slate-500">{{ $a->trigger->label() }}@if($a->trigger->value === 'keyword'): {{ implode(', ', $a->trigger_config['keywords'] ?? []) }}@endif · {{ count($a->actions) }} action(s) · ran {{ $a->run_count }}×</div></div>
    <div class="flex items-center gap-3">
      <form method="POST" action="/automations/{{ $a->id }}/toggle">@csrf<button class="badge {{ $a->is_active ? 'badge-emerald' : 'badge-slate' }}">{{ $a->is_active ? 'Active' : 'Paused' }}</button></form>
      <form method="POST" action="/automations/{{ $a->id }}" onsubmit="return confirm('Delete this automation?')">@csrf @method('DELETE')<button class="text-xs text-red-600 hover:underline">delete</button></form>
    </div>
  </div>
@empty<x-empty icon="zap" title="No automations yet" text="Start with a welcome message or a keyword auto-reply.">
  <a href="/automations/create" class="btn btn-primary btn-sm">Create one</a></x-empty>@endforelse
</div>
@endsection
