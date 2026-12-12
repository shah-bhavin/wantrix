@extends('layouts.app')
@section('title', 'Pipeline')
@section('content')
<x-page-title title="Sales pipeline" subtitle="Track every lead from first message to a won deal.">
  <form method="POST" action="/pipelines" class="flex gap-2">@csrf<input name="name" required placeholder="New pipeline name" class="input !w-48"><button class="btn btn-secondary">Add</button></form>
</x-page-title>
<div class="mb-4 flex flex-wrap gap-2">
  @foreach($pipelines as $p)<a href="/pipeline?pipeline={{ $p->id }}" class="rounded-full px-4 py-1.5 text-sm font-medium {{ $pipeline?->id === $p->id ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">{{ $p->name }}</a>@endforeach
</div>
@if($pipeline)
<div class="mb-6 flex gap-4 overflow-x-auto pb-3">
  @foreach($stages as $s)
    <div class="w-72 shrink-0 rounded-2xl bg-slate-100 p-3">
      <div class="mb-3 flex items-center justify-between px-1"><span class="text-sm font-semibold">{{ $s->name }}</span><span class="text-xs text-slate-500">{{ $s->deals->count() }} · {{ number_format($s->deals->sum('value'), 0) }}</span></div>
      @foreach($s->deals as $d)
        <div class="mb-2 rounded-xl bg-white p-3 text-sm shadow-sm">
          <div class="font-medium">{{ $d->title }}</div>
          <div class="text-xs text-slate-500">{{ $d->contact?->label() }} · {{ number_format($d->value, 2) }}</div>
          <div class="mt-2 flex gap-1">
            <form method="POST" action="/deals/{{ $d->id }}" class="flex-1">@csrf @method('PATCH')
              <select name="stage_id" onchange="this.form.submit()" class="input !py-1 text-xs">@foreach($stages as $o)<option value="{{ $o->id }}" @selected($o->id === $s->id)>{{ $o->name }}</option>@endforeach</select></form>
            <form method="POST" action="/deals/{{ $d->id }}" onsubmit="return confirm('Delete this deal?')">@csrf @method('DELETE')<button class="rounded p-1.5 text-red-500 hover:bg-red-50"><i data-lucide="trash-2" class="h-4 w-4"></i></button></form>
          </div>
        </div>
      @endforeach
    </div>
  @endforeach
  <form method="POST" action="/pipelines/{{ $pipeline->id }}/stages" class="w-56 shrink-0">@csrf<input name="name" required placeholder="+ New stage" class="input"></form>
</div>
<form method="POST" action="/pipelines/{{ $pipeline->id }}/deals" class="card grid max-w-5xl gap-3 p-5 md:grid-cols-6">@csrf
  <input name="title" required placeholder="Deal title" class="input md:col-span-2">
  <input name="value" type="number" step="0.01" placeholder="Value" class="input">
  <select name="contact_id" class="input"><option value="">No contact</option>@foreach($contacts as $c)<option value="{{ $c->id }}">{{ $c->name ?: $c->wa_id }}</option>@endforeach</select>
  <select name="stage_id" class="input">@foreach($stages as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select>
  <button class="btn btn-primary">Add deal</button>
</form>
@endif
@endsection
