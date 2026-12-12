@extends('layouts.app')
@section('title', $contact->label())
@section('content')
<a href="/contacts" class="mb-2 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-800"><i data-lucide="arrow-left" class="h-4 w-4"></i> Contacts</a>
<x-page-title :title="$contact->label()" :subtitle="'+'.$contact->wa_id.($contact->source ? ' · came from '.$contact->source : '')" />
<div class="grid gap-6 lg:grid-cols-3">
  <form method="POST" action="/contacts/{{ $contact->id }}" class="card space-y-3 p-5 lg:col-span-2"
        x-data="{ cf: @js(collect($contact->custom_fields ?? [])->map(fn($v, $k) => ['k' => $k, 'v' => $v])->values()) }">
    @csrf @method('PUT')
    <div class="grid gap-3 sm:grid-cols-2">
      <div><label class="label">Name</label><input name="name" value="{{ $contact->name }}" class="input"></div>
      <div><label class="label">Email</label><input name="email" value="{{ $contact->email }}" class="input"></div>
    </div>
    <div><label class="label">Tags (comma separated)</label><input name="tags" value="{{ $contact->tags->pluck('name')->implode(', ') }}" class="input"></div>
    <div><label class="label">Notes</label><textarea name="notes" rows="3" class="input">{{ $contact->notes }}</textarea></div>
    <div>
      <div class="label">Custom fields</div>
      <template x-for="(f, i) in cf" :key="i"><div class="mb-2 flex gap-2"><input name="cf_keys[]" x-model="f.k" placeholder="Field, e.g. city" class="input !w-1/3"><input name="cf_values[]" x-model="f.v" placeholder="Value" class="input"></div></template>
      <button type="button" @click="cf.push({k: '', v: ''})" class="link text-xs">+ Add field</button>
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="opted_in" value="1" @checked($contact->opted_in) class="rounded"> Opted in to receive messages</label>
    <button class="btn btn-primary">Save</button>
  </form>

  <div class="space-y-4">
    <form method="POST" action="/contacts/{{ $contact->id }}/chat" class="card space-y-3 p-5">@csrf
      <div class="font-semibold">Chat with this contact</div>
      <select name="whatsapp_account_id" class="input">@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
      <button class="btn btn-primary w-full"><i data-lucide="message-circle" class="h-4 w-4"></i> Open in inbox</button>
    </form>
    <div class="card p-5"><div class="mb-2 font-semibold">Conversations</div>
      @forelse($conversations as $c)<a href="/inbox/{{ $c->id }}" class="flex items-center justify-between py-1 text-sm"><span class="link">{{ $c->account->name }}</span><x-badge :color="$c->status->color()">{{ $c->status->label() }}</x-badge></a>
      @empty<p class="text-sm text-slate-500">No chats yet.</p>@endforelse</div>
    <form method="POST" action="/contacts/{{ $contact->id }}" onsubmit="return confirm('Delete this contact and all their chats?')">@csrf @method('DELETE')<button class="text-sm text-red-600 hover:underline">Delete contact</button></form>
  </div>
</div>
@endsection
