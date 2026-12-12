@extends('layouts.app')
@section('title', 'Contacts')
@section('content')
<x-page-title title="Contacts" subtitle="Everyone who has written to you, plus people you add or import.">
  <a href="/contacts/export" class="btn btn-secondary"><i data-lucide="download" class="h-4 w-4"></i> Export CSV</a>
</x-page-title>

<div class="mb-6 grid gap-4 lg:grid-cols-3">
  <form method="POST" action="/contacts" class="card space-y-3 p-5">@csrf
    <div class="font-semibold">Add a contact</div>
    <input name="phone" required placeholder="Phone, e.g. 919876543210" class="input">
    <input name="name" placeholder="Name" class="input">
    <input name="tags" placeholder="Tags (comma separated)" class="input">
    <button class="btn btn-primary">Add contact</button>
  </form>
  <form method="POST" action="/contacts/import" enctype="multipart/form-data" class="card space-y-3 p-5 lg:col-span-2">@csrf
    <div class="font-semibold">Import from CSV</div>
    <p class="text-sm text-slate-500">Columns: <code class="rounded bg-slate-100 px-1">phone,name,email,tags</code>. Separate several tags with <code class="rounded bg-slate-100 px-1">|</code>. Duplicate numbers are merged.</p>
    <input type="file" name="file" accept=".csv,.txt" required class="text-sm">
    <button class="btn btn-secondary">Import</button>
  </form>
</div>

<form method="GET" class="mb-4 flex flex-wrap gap-2">
  <input name="q" value="{{ request('q') }}" placeholder="Search name, number or email" class="input !w-72">
  <select name="tag" class="input !w-auto"><option value="">All tags</option>@foreach($tags as $t)<option value="{{ $t->id }}" @selected(request('tag') == $t->id)>{{ $t->name }}</option>@endforeach</select>
  <button class="btn btn-secondary">Filter</button>
</form>

<div class="card overflow-hidden">
  <div class="overflow-x-auto"><table class="tbl">
    <thead><tr><th>Contact</th><th>Tags</th><th>Opt-in</th><th>Last message</th><th></th></tr></thead>
    <tbody>
    @forelse($contacts as $c)
      <tr>
        <td><a href="/contacts/{{ $c->id }}" class="link">{{ $c->label() }}</a><div class="text-xs text-slate-500">+{{ $c->wa_id }}</div></td>
        <td>@foreach($c->tags as $t)<x-badge class="mr-1">{{ $t->name }}</x-badge>@endforeach</td>
        <td>{!! $c->opted_in ? '<span class="badge badge-emerald">Yes</span>' : '<span class="badge badge-red">Opted out</span>' !!}</td>
        <td class="text-slate-500">{{ $c->last_message_at?->diffForHumans() ?? '—' }}</td>
        <td class="text-right">
          @if($accounts->count() >= 1)
          <form method="POST" action="/contacts/{{ $c->id }}/chat" class="inline-flex gap-1">@csrf
            @if($accounts->count() === 1)<input type="hidden" name="whatsapp_account_id" value="{{ $accounts->first()->id }}">
            @else<select name="whatsapp_account_id" class="input !w-auto !py-1 text-xs">@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>@endif
            <button class="btn btn-secondary btn-sm"><i data-lucide="message-circle" class="h-3.5 w-3.5"></i> Chat</button>
          </form>
          @endif
        </td>
      </tr>
    @empty<tr><td colspan="5"><x-empty icon="users" title="No contacts yet" text="Add one above, import a CSV, or wait for customers to message you." /></td></tr>@endforelse
    </tbody></table></div>
</div>
<div class="mt-4">{{ $contacts->links() }}</div>
@endsection
