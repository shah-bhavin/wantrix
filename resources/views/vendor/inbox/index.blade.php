@extends('layouts.app')
@section('title', 'Inbox')
@section('content')
@php
  $tabs = ['all' => 'All', 'active' => 'Active', 'unread' => 'Unread', 'mine' => 'Mine', 'unassigned' => 'Unassigned', 'pending' => 'Needs a person', 'closed' => 'Closed'];
  $qs = fn ($f) => http_build_query(array_filter(['filter' => $f, 'account' => $accountId, 'q' => $search]));
@endphp
<div class="-m-4 flex h-[calc(100vh-3.5rem)] overflow-hidden bg-white lg:-m-8 lg:h-screen" x-data="{ newChat: false }">

  {{-- ================= LEFT: chat list ================= --}}
  <section class="{{ $active ? 'hidden md:flex' : 'flex' }} w-full shrink-0 flex-col border-r border-slate-200 md:w-80 lg:w-96">
    <div class="space-y-3 border-b border-slate-200 p-4">
      <div class="flex items-center justify-between">
        <h1 class="text-lg font-bold">Inbox</h1>
        <button @click="newChat = true" class="btn btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> New chat</button>
      </div>
      <form method="GET" class="flex gap-2">
        <input type="hidden" name="filter" value="{{ $filter }}">
        <div class="relative flex-1"><i data-lucide="search" class="absolute left-3 top-2.5 h-4 w-4 text-slate-400"></i>
          <input name="q" value="{{ $search }}" placeholder="Search name or number" class="input !pl-9"></div>
        @if($accounts->count() > 1)
          <select name="account" onchange="this.form.submit()" class="input !w-auto"><option value="">All numbers</option>@foreach($accounts as $a)<option value="{{ $a->id }}" @selected($accountId == $a->id)>{{ $a->name }}</option>@endforeach</select>
        @endif
      </form>
      <div class="-mx-1 flex gap-1 overflow-x-auto pb-1 text-xs">
        @foreach($tabs as $key => $label)
          <a href="/inbox?{{ $qs($key) }}" class="whitespace-nowrap rounded-full px-3 py-1.5 font-medium {{ $filter === $key ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
            {{ $label }}@if($key === 'unread' && $counts['unread']) <span class="ml-1 rounded-full bg-white/30 px-1.5">{{ $counts['unread'] }}</span>@endif @if($key === 'pending' && $counts['pending']) <span class="ml-1 rounded-full bg-amber-200 px-1.5 text-amber-900">{{ $counts['pending'] }}</span>@endif
          </a>
        @endforeach
      </div>
    </div>
    <div id="chatlist" class="flex-1 overflow-y-auto">@include('vendor.inbox._list')</div>
  </section>

  @if($active)
  {{-- ================= MIDDLE: the chat ================= --}}
  <section class="flex min-w-0 flex-1 flex-col bg-slate-100" x-data="composer()">
    <div class="flex items-center justify-between border-b border-slate-200 bg-white px-4 py-3">
      <div class="flex items-center gap-3">
        <a href="/inbox?{{ $qs($filter) }}" class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 md:hidden"><i data-lucide="arrow-left" class="h-5 w-5"></i></a>
        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-brand-100 font-semibold text-brand-700">{{ strtoupper(mb_substr($active->contact->label(), 0, 1)) }}</div>
        <div>
          <div class="font-semibold leading-tight">{{ $active->contact->label() }}</div>
          <div class="text-xs text-slate-500">+{{ $active->contact->wa_id }} · {{ $active->account->name }}
            @unless($active->contact->opted_in)<span class="font-medium text-red-600">· opted out</span>@endunless</div>
        </div>
      </div>
      <div class="flex items-center gap-2">
        @if($active->windowOpen())<x-badge color="emerald">Reply window open</x-badge>@else<x-badge color="amber">24h window closed</x-badge>@endif
        <a href="/contacts/{{ $active->contact_id }}" class="btn btn-secondary btn-sm">Contact</a>
      </div>
    </div>

    <div id="thread" class="flex-1 overflow-y-auto p-4">
      @forelse($messages as $m)@include('vendor.inbox._bubble', ['m' => $m])
      @empty<div class="mx-auto mt-10 max-w-sm rounded-xl bg-white p-5 text-center text-sm text-slate-500"><i data-lucide="message-circle-plus" class="mx-auto mb-2 h-6 w-6 text-slate-400"></i>No messages yet. {{ $active->windowOpen() ? 'Say hello below.' : 'Send an approved template to start the conversation.' }}</div>@endforelse
    </div>

    @if($errors->has('send'))<div class="bg-red-50 px-4 py-2 text-sm text-red-700">{{ $errors->first('send') }}</div>@endif

    <div class="border-t border-slate-200 bg-white p-3">
      @if($active->windowOpen())
        <form method="POST" action="/inbox/{{ $active->id }}/send" enctype="multipart/form-data" class="space-y-2">
          @csrf
          <textarea name="body" x-ref="body" rows="2" placeholder="Type a reply…" class="input resize-none">{{ old('body') }}</textarea>
          <div class="flex flex-wrap items-center gap-2">
            <label class="btn btn-secondary btn-sm cursor-pointer"><i data-lucide="paperclip" class="h-4 w-4"></i> Attach<input type="file" name="attachment" class="hidden" @change="file = $event.target.files[0]?.name"></label>
            <span x-show="file" x-text="file" class="max-w-[140px] truncate text-xs text-slate-500"></span>
            <button type="button" @click="draft()" class="btn btn-secondary btn-sm"><i data-lucide="sparkles" class="h-4 w-4"></i><span x-text="busy ? 'Thinking…' : 'AI draft'"></span></button>
            <button class="btn btn-primary btn-sm ml-auto"><i data-lucide="send" class="h-4 w-4"></i> Send</button>
          </div>
          <p x-show="err" x-text="err" class="text-xs text-red-600"></p>
        </form>
      @else
        <div class="mb-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">The customer has not written in the last 24 hours, so WhatsApp only allows an approved template message.</div>
      @endif
      <details class="mt-2" @if(! $active->windowOpen()) open @endif>
        <summary class="cursor-pointer text-xs font-medium text-brand-700">Send a template message</summary>
        <form method="POST" action="/inbox/{{ $active->id }}/send" class="mt-2 space-y-2" x-data="{ sel: '', tpls: @js($templates->map(fn($t) => ['id' => $t->id, 'name' => $t->name, 'body' => $t->bodyText(), 'n' => $t->variableCount()])->values()) }">
          @csrf
          <select name="template_id" x-model.number="sel" required class="input">
            <option value="">Choose an approved template…</option>
            <template x-for="t in tpls" :key="t.id"><option :value="t.id" x-text="t.name"></option></template>
          </select>
          @if($templates->isEmpty())<p class="hint">No approved templates for this number yet. Create one under Templates.</p>@endif
          <template x-if="sel"><div class="space-y-1">
            <p class="rounded-lg bg-slate-50 p-2 text-xs text-slate-600" x-text="tpls.find(t => t.id === sel)?.body"></p>
            <template x-for="i in (tpls.find(t => t.id === sel)?.n || 0)" :key="i"><input name="vars[]" :placeholder="'Value for {{ '{{' }}'+i+'}}'" required class="input"></template>
          </div></template>
          <button class="btn btn-secondary btn-sm">Send template</button>
        </form>
      </details>
    </div>
  </section>

  {{-- ================= RIGHT: details ================= --}}
  <aside class="hidden w-72 shrink-0 space-y-5 overflow-y-auto border-l border-slate-200 bg-white p-4 text-sm xl:block">
    <form method="POST" action="/inbox/{{ $active->id }}">@csrf @method('PATCH')
      <label class="label">Assigned to</label>
      <select name="assigned_to" onchange="this.form.submit()" class="input"><option value="">Nobody</option>@foreach($team as $u)<option value="{{ $u->id }}" @selected($active->assigned_to === $u->id)>{{ $u->name }}</option>@endforeach</select>
    </form>
    <form method="POST" action="/inbox/{{ $active->id }}">@csrf @method('PATCH')
      <label class="label">Status</label>
      <select name="status" onchange="this.form.submit()" class="input">@foreach(\App\Enums\ConversationStatus::cases() as $s)<option value="{{ $s->value }}" @selected($active->status === $s)>{{ $s->label() }}</option>@endforeach</select>
    </form>
    <form method="POST" action="/inbox/{{ $active->id }}">@csrf @method('PATCH')
      <input type="hidden" name="bot_enabled" value="{{ $active->bot_enabled ? 0 : 1 }}">
      <button class="btn w-full {{ $active->bot_enabled ? 'btn-secondary' : 'bg-amber-100 text-amber-900 hover:bg-amber-200' }}"><i data-lucide="bot" class="h-4 w-4"></i>{{ $active->bot_enabled ? 'AI bot is ON' : 'AI bot is OFF' }}</button>
      <p class="hint">{{ $active->bot_enabled ? 'Click to take over yourself.' : 'Click to let the bot answer again.' }}</p>
    </form>
    @if($active->contact->tags->isNotEmpty())<div class="flex flex-wrap gap-1">@foreach($active->contact->tags as $t)<x-badge>{{ $t->name }}</x-badge>@endforeach</div>@endif

    <div>
      <div class="mb-2 font-semibold">Internal notes</div>
      <form method="POST" action="/inbox/{{ $active->id }}/notes" class="mb-2">@csrf
        <textarea name="body" rows="2" required placeholder="Only your team can see this" class="input"></textarea>
        <button class="btn btn-secondary btn-sm mt-1">Add note</button></form>
      @foreach($notes as $n)<div class="mb-1 rounded-lg bg-amber-50 p-2 text-xs"><b>{{ $n->user?->name }}</b> · {{ $n->created_at->diffForHumans() }}<div class="mt-0.5 whitespace-pre-wrap">{{ $n->body }}</div></div>@endforeach
    </div>

    <form method="POST" action="/inbox/{{ $active->id }}/deal" class="space-y-2">@csrf
      <div class="font-semibold">Create a deal</div>
      <select name="pipeline_id" class="input">@foreach($pipelines as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
      <input name="title" required value="{{ $active->contact->label() }}" class="input">
      <input name="value" type="number" step="0.01" placeholder="Value" class="input">
      <button class="btn btn-primary btn-sm">Add to pipeline</button>
    </form>
  </aside>
  @else
  <section class="hidden flex-1 items-center justify-center bg-slate-50 md:flex">
    <x-empty icon="message-circle" title="Select a chat" text="Pick a conversation on the left, or start a new one."><button @click="newChat = true" class="btn btn-primary btn-sm">New chat</button></x-empty>
  </section>
  @endif

  {{-- ================= New chat popup ================= --}}
  <div x-show="newChat" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @keydown.escape.window="newChat = false">
    <form method="POST" action="/inbox/new" class="card w-full max-w-md space-y-4 p-6" @click.outside="newChat = false">
      @csrf
      <div class="flex items-center justify-between"><h2 class="text-lg font-bold">Start a new chat</h2><button type="button" @click="newChat = false" class="rounded p-1 hover:bg-slate-100"><i data-lucide="x" class="h-5 w-5"></i></button></div>
      @if($accounts->isEmpty())
        <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Connect a WhatsApp number first. <a href="/settings/accounts" class="link">Go to Settings</a></p>
      @else
        <div><label class="label">Send from</label><select name="whatsapp_account_id" class="input">@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }} {{ $a->display_phone }}</option>@endforeach</select></div>
        <div><label class="label">Phone number (with country code)</label><input name="phone" required placeholder="919876543210" class="input"><p class="hint">Local numbers get your default country code automatically.</p></div>
        <div><label class="label">Name (optional)</label><input name="name" class="input"></div>
        <button class="btn btn-primary w-full">Open chat</button>
      @endif
    </form>
  </div>
</div>

@if($active)
<script>
  const thread = document.getElementById('thread');
  let lastId = {{ $messages->last()->id ?? 0 }};
  thread.scrollTop = thread.scrollHeight;

  // new messages in this chat, every 4 seconds
  setInterval(async () => {
    try {
      const r = await fetch('/inbox/{{ $active->id }}/poll?after=' + lastId, {headers: {'Accept': 'application/json'}});
      if (!r.ok) return;
      const items = await r.json();
      items.forEach(m => { thread.insertAdjacentHTML('beforeend', m.html); lastId = m.id; });
      if (items.length) { thread.scrollTop = thread.scrollHeight; lucide.createIcons(); }
    } catch (e) {}
  }, 4000);

  function composer() {
    return { busy: false, err: '', file: '', async draft() {
      this.busy = true; this.err = '';
      try {
        const r = await fetch('/inbox/{{ $active->id }}/ai-draft', {method: 'POST', headers: {'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json'}});
        const j = await r.json(); if (!r.ok) throw new Error(j.error || 'Failed'); this.$refs.body.value = j.draft;
      } catch (e) { this.err = e.message; }
      this.busy = false;
    } };
  }
</script>
@endif
<script>
  // refresh the chat list every 8 seconds so new chats and unread counts show up by themselves
  setInterval(async () => {
    try {
      const p = new URLSearchParams(location.search); p.set('active', '{{ $active->id ?? '' }}');
      const r = await fetch('/inbox/list?' + p.toString()); if (!r.ok) return;
      document.getElementById('chatlist').innerHTML = await r.text(); lucide.createIcons();
    } catch (e) {}
  }, 8000);
</script>
@endsection