@extends('layouts.app')
@section('title', 'Chatbots')
@section('content')
<x-page-title title="Chatbots" subtitle="Build conversations with buttons, list menus and questions, like AiSensy or WATI. No code.">
  <a href="/bots/create" class="btn btn-primary"><i data-lucide="plus" class="h-4 w-4"></i> New chatbot</a>
</x-page-title>

<div class="mb-6 grid gap-4 md:grid-cols-3">
  @foreach([['mouse-pointer-click','Buttons and lists','Customers tap an option instead of typing. Up to 3 buttons or 10 list rows per step.'],
            ['messages-square','Questions','Ask for a name, email, number or city. The answer is saved on the contact.'],
            ['git-branch','Branches and hand-over','If / else, tags, assign to a team member, or pass the chat to a person.']] as [$i,$t,$d])
    <div class="card p-5"><div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><i data-lucide="{{ $i }}" class="h-5 w-5"></i></div>
      <div class="font-semibold">{{ $t }}</div><p class="mt-1 text-sm text-slate-500">{{ $d }}</p></div>
  @endforeach
</div>

<div class="card divide-y">
@forelse($flows as $f)
  <div class="flex flex-wrap items-center justify-between gap-3 p-4">
    <div class="min-w-0">
      <a href="/bots/{{ $f->id }}/edit" class="link text-base">{{ $f->name }}</a>
      <div class="mt-0.5 text-xs text-slate-500">
        {{ $f->trigger->label() }}@if($f->trigger->value === 'keyword'): <b>{{ implode(', ', $f->keywords ?? []) }}</b>@endif
        · {{ count($f->nodes) }} step(s) · started {{ number_format($f->run_count) }}×
      </div>
    </div>
    <div class="flex items-center gap-3">
      <form method="POST" action="/bots/{{ $f->id }}/toggle">@csrf<button class="badge {{ $f->is_active ? 'badge-emerald' : 'badge-slate' }}">{{ $f->is_active ? 'Active' : 'Paused' }}</button></form>
      <a href="/bots/{{ $f->id }}/edit" class="btn btn-secondary btn-sm">Edit</a>
      <form method="POST" action="/bots/{{ $f->id }}" onsubmit="return confirm('Delete this chatbot?')">@csrf @method('DELETE')<button class="text-xs text-red-600 hover:underline">delete</button></form>
    </div>
  </div>
@empty
  <x-empty icon="bot" title="No chatbot yet" text="Start with the welcome menu example. It takes two minutes."><a href="/bots/create" class="btn btn-primary btn-sm">Create a chatbot</a></x-empty>
@endforelse
</div>
<p class="mt-3 text-xs text-slate-500">Order of helpers when a customer writes: chatbots first, then automations, then the AI assistant. The first one that answers wins. Interactive buttons and lists work inside the 24-hour reply window.</p>
@endsection
