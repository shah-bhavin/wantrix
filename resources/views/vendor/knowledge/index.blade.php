@extends('layouts.app')
@section('title', 'Knowledge base')
@section('content')
<x-page-title title="Knowledge base" subtitle="Your FAQs, policies and prices. The AI assistant answers customers from this." />
<div class="grid gap-6 lg:grid-cols-2">
  <form method="POST" action="/knowledge" class="card space-y-3 p-5">@csrf
    <input name="title" required placeholder="Title, e.g. Shipping policy" class="input">
    <textarea name="content" rows="10" required placeholder="Paste the text. Put a blank line between different topics." class="input"></textarea>
    <button class="btn btn-primary">Add document</button>
  </form>
  <div class="card divide-y">
    @forelse($docs as $d)
      <div class="flex justify-between gap-3 p-4"><div><div class="font-medium">{{ $d->title }}</div><div class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($d->content, 130) }}</div></div>
        <form method="POST" action="/knowledge/{{ $d->id }}" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="text-xs text-red-600 hover:underline">delete</button></form></div>
    @empty<x-empty icon="book-open" title="Nothing here yet" text="Add your FAQ so the AI can answer questions about your business." />@endforelse
  </div>
</div>
@endsection
