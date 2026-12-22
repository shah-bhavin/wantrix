@extends('layouts.app')
@section('title', 'Inbox')
@section('content')
@php
  $tabs = ['all' => 'All', 'unread' => 'Unread', 'mine' => 'Mine', 'unassigned' => 'Unassigned', 'pending' => 'Needs a person', 'active' => 'Active', 'closed' => 'Closed'];
  $qs = fn ($f) => http_build_query(array_filter(['filter' => $f, 'account' => $accountId, 'q' => $search]));
  $tones = ['bg-emerald-100 text-emerald-700', 'bg-sky-100 text-sky-700', 'bg-amber-100 text-amber-700', 'bg-rose-100 text-rose-700', 'bg-violet-100 text-violet-700', 'bg-teal-100 text-teal-700'];
@endphp
<div class="flex min-h-0 flex-1 bg-white" x-data="{ newChat: false }">

  {{-- ================= LEFT: chat list ================= --}}
  <section class="{{ $active ? 'hidden md:flex' : 'flex' }} w-full shrink-0 flex-col border-r border-slate-200 bg-white md:w-[22rem] xl:w-[26rem]">
    <div class="flex h-[3.75rem] shrink-0 items-center justify-between bg-wa-bg px-4">
      <h1 class="text-xl font-bold text-[#111b21]">Chats</h1>
      <button @click="newChat = true" class="flex h-9 w-9 items-center justify-center rounded-full text-[#54656f] hover:bg-black/5" title="New chat"><i data-lucide="message-square-plus" class="h-5 w-5"></i></button>
    </div>
    <div class="shrink-0 space-y-2 px-3 py-2">
      <form method="GET" class="flex gap-2">
        <input type="hidden" name="filter" value="{{ $filter }}">
        <div class="relative flex-1"><i data-lucide="search" class="absolute left-3 top-2.5 h-4 w-4 text-[#667781]"></i>
          <input name="q" value="{{ $search }}" placeholder="Search name or number" class="w-full rounded-lg border-0 bg-wa-bg py-2 pl-10 pr-3 text-sm placeholder-[#667781] focus:outline-none focus:ring-2 focus:ring-brand-500/30"></div>
        @if($accounts->count() > 1)
          <select name="account" onchange="this.form.submit()" class="rounded-lg border-0 bg-wa-bg px-2 text-sm"><option value="">All numbers</option>@foreach($accounts as $a)<option value="{{ $a->id }}" @selected($accountId == $a->id)>{{ $a->name }}</option>@endforeach</select>
        @endif
      </form>
      <div class="thin-scroll flex gap-1.5 overflow-x-auto pb-1 text-[13px]">
        @foreach($tabs as $key => $label)
          <a href="/inbox?{{ $qs($key) }}" class="whitespace-nowrap rounded-full px-3 py-1 font-medium {{ $filter === $key ? 'bg-wa-out text-brand-700' : 'bg-wa-bg text-[#54656f] hover:bg-slate-200' }}">
            {{ $label }}@if($key === 'unread' && $counts['unread'])<span class="ml-1 font-bold">{{ $counts['unread'] }}</span>@endif @if($key === 'pending' && $counts['pending'])<span class="ml-1 font-bold text-amber-700">{{ $counts['pending'] }}</span>@endif
          </a>
        @endforeach
      </div>
    </div>
    <div id="chatlist" class="thin-scroll min-h-0 flex-1 overflow-y-auto">@include('vendor.inbox._list')</div>
  </section>

  @if($active)
  {{-- ================= MIDDLE: the chat ================= --}}
  <section class="flex min-w-0 flex-1 flex-col" x-data="composer()">
    <div class="flex h-[3.75rem] shrink-0 items-center justify-between bg-wa-bg px-3 sm:px-4">
      <div class="flex min-w-0 items-center gap-3">
        <a href="/inbox?{{ $qs($filter) }}" class="rounded-full p-1.5 text-[#54656f] hover:bg-black/5 md:hidden"><i data-lucide="arrow-left" class="h-5 w-5"></i></a>
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full font-semibold {{ $tones[$active->contact_id % 6] }}">{{ strtoupper(mb_substr($active->contact->label(), 0, 1)) }}</div>
        <div class="min-w-0">
          <div class="truncate font-semibold leading-tight text-[#111b21]">{{ $active->contact->label() }}</div>
          <div class="truncate text-xs text-[#667781]">+{{ $active->contact->wa_id }} · {{ $active->account->name }}@unless($active->contact->opted_in) · <span class="font-semibold text-red-600">opted out</span>@endunless</div>
        </div>
      </div>
      <div class="flex shrink-0 items-center gap-2">
        @if($active->windowOpen())<span class="hidden items-center gap-1 rounded-full bg-wa-out px-2.5 py-1 text-xs font-semibold text-brand-700 sm:flex"><i data-lucide="clock" class="h-3 w-3"></i>Reply window open</span>
        @else<span class="hidden items-center gap-1 rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800 sm:flex"><i data-lucide="clock" class="h-3 w-3"></i>24h window closed</span>@endif
        <a href="/contacts/{{ $active->contact_id }}" class="rounded-full p-2 text-[#54656f] hover:bg-black/5" title="Contact details"><i data-lucide="user-round" class="h-5 w-5"></i></a>
      </div>
    </div>

    <div id="thread" class="wa-wallpaper thin-scroll min-h-0 flex-1 overflow-y-auto px-3 py-4 sm:px-[6%]">
      @php $lastDay = null; @endphp
      @forelse($messages as $m)
        @php $day = $m->created_at->toDateString(); @endphp
        @if($day !== $lastDay)
          <div class="my-3 flex justify-center"><span class="rounded-lg bg-white/95 px-3 py-1 text-xs font-medium uppercase tracking-wide text-[#54656f] shadow-sm">{{ $m->created_at->isToday() ? 'Today' : ($m->created_at->isYesterday() ? 'Yesterday' : $m->created_at->format('d F Y')) }}</span></div>
          @php $lastDay = $day; @endphp
        @endif
        @include('vendor.inbox._bubble', ['m' => $m])
      @empty
        <div class="mx-auto mt-10 max-w-sm rounded-lg bg-[#fff5c4] p-4 text-center text-sm text-[#54656f] shadow-sm"><i data-lucide="message-circle-plus" class="mx-auto mb-2 h-6 w-6"></i>No messages yet. {{ $active->windowOpen() ? 'Say hello below.' : 'Send an approved template to start the conversation.' }}</div>
      @endforelse
    </div>

    @if($errors->has('send'))<div class="shrink-0 bg-red-50 px-4 py-2 text-sm text-red-700">{{ $errors->first('send') }}</div>@endif

    {{-- composer --}}
    <div class="shrink-0 bg-wa-bg px-3 py-2.5 sm:px-4" x-data="{ tpl: {{ $active->windowOpen() ? 'false' : 'true' }}, sel: '', tpls: @js($templates->map(fn($t) => ['id' => $t->id, 'name' => $t->name, 'body' => $t->bodyText(), 'n' => $t->variableCount()])->values()) }">
      @if(! $active->windowOpen())<div class="mb-2 rounded-lg bg-[#fff5c4] px-3 py-2 text-xs text-[#54656f]">The customer has not written in the last 24 hours, so WhatsApp only allows an approved <b>template</b> message.</div>@endif

      <form x-show="tpl" x-cloak method="POST" action="/inbox/{{ $active->id }}/send" class="mb-2 space-y-2 rounded-xl bg-white p-3 shadow-sm">
        @csrf
        <div class="flex items-center justify-between"><div class="text-sm font-semibold">Send a template</div>@if($active->windowOpen())<button type="button" @click="tpl = false" class="text-slate-400 hover:text-slate-700"><i data-lucide="x" class="h-4 w-4"></i></button>@endif</div>
        <select name="template_id" x-model.number="sel" required class="input"><option value="">Choose an approved template…</option><template x-for="t in tpls" :key="t.id"><option :value="t.id" x-text="t.name"></option></template></select>
        @if($templates->isEmpty())<p class="hint">No approved templates for this number yet. Create one under Templates.</p>@endif
        <template x-if="sel"><div class="space-y-1.5">
          <p class="rounded-lg bg-wa-bg p-2 text-xs text-slate-600" x-text="tpls.find(t => t.id === sel)?.body"></p>
          <template x-for="i in (tpls.find(t => t.id === sel)?.n || 0)" :key="i"><input name="vars[]" :placeholder="'Value for {{ '{{' }}'+i+'}}'" required class="input"></template>
        </div></template>
        <button class="btn btn-primary btn-sm">Send template</button>
      </form>

      @if($active->windowOpen())
      <form method="POST" action="/inbox/{{ $active->id }}/send" enctype="multipart/form-data" class="flex items-end gap-2">
        @csrf
        <label class="flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-full text-[#54656f] hover:bg-black/5" title="Attach a file"><i data-lucide="paperclip" class="h-5 w-5"></i><input type="file" name="attachment" class="hidden" @change="file = $event.target.files[0]?.name"></label>
        <button type="button" @click="tpl = !tpl" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-[#54656f] hover:bg-black/5" title="Send a template"><i data-lucide="file-text" class="h-5 w-5"></i></button>
        <button type="button" @click="draft()" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-[#54656f] hover:bg-black/5" title="AI draft"><i data-lucide="sparkles" class="h-5 w-5" :class="busy ? 'animate-pulse text-brand-600' : ''"></i></button>
        <div class="min-w-0 flex-1">
          <span x-show="file" x-cloak class="mb-1 flex items-center gap-1 text-xs text-slate-500"><i data-lucide="paperclip" class="h-3 w-3"></i><span x-text="file" class="truncate"></span></span>
          <textarea name="body" x-ref="body" rows="1" placeholder="Type a message" class="max-h-32 w-full resize-none rounded-lg border-0 bg-white px-4 py-2.5 text-[15px] shadow-sm placeholder-[#667781] focus:outline-none focus:ring-2 focus:ring-brand-500/30"
                    @keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $el.form.requestSubmit(); }">{{ old('body') }}</textarea>
          <p x-show="err" x-text="err" class="mt-1 text-xs text-red-600"></p>
        </div>
        <button class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#00a884] text-white shadow hover:bg-[#008069]" title="Send"><i data-lucide="send-horizontal" class="h-5 w-5"></i></button>
      </form>
      @else
        <button type="button" @click="tpl = true" class="btn btn-primary w-full" x-show="! tpl"><i data-lucide="file-text" class="h-4 w-4"></i> Send a template message</button>
      @endif
    </div>
  </section>

  {{-- ================= RIGHT: details ================= --}}
  <aside class="thin-scroll hidden w-80 shrink-0 space-y-5 overflow-y-auto border-l border-slate-200 bg-white p-4 text-sm xl:block">
    <div class="text-center">
      <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full text-3xl font-semibold {{ $tones[$active->contact_id % 6] }}">{{ strtoupper(mb_substr($active->contact->label(), 0, 1)) }}</div>
      <div class="mt-2 text-base font-semibold">{{ $active->contact->label() }}</div><div class="text-xs text-slate-500">+{{ $active->contact->wa_id }}</div>
      @if($active->contact->tags->isNotEmpty())<div class="mt-2 flex flex-wrap justify-center gap-1">@foreach($active->contact->tags as $t)<x-badge>{{ $t->name }}</x-badge>@endforeach</div>@endif
    </div>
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
      <button class="btn w-full {{ $active->bot_enabled ? 'btn-secondary' : 'bg-amber-100 text-amber-900 hover:bg-amber-200' }}"><i data-lucide="bot" class="h-4 w-4"></i>{{ $active->bot_enabled ? 'Chatbot / AI is ON' : 'Chatbot / AI is OFF' }}</button>
      <p class="hint">{{ $active->bot_enabled ? 'Click to take over yourself.' : 'Click to let the bots answer again.' }}</p>
    </form>

    <div>
      <div class="mb-2 font-semibold">Internal notes</div>
      <form method="POST" action="/inbox/{{ $active->id }}/notes" class="mb-2">@csrf
        <textarea name="body" rows="2" required placeholder="Only your team can see this" class="input"></textarea>
        <button class="btn btn-secondary btn-sm mt-1">Add note</button></form>
      @foreach($notes as $n)<div class="mb-1 rounded-lg bg-[#fff5c4] p-2 text-xs"><b>{{ $n->user?->name }}</b> · {{ $n->created_at->diffForHumans() }}<div class="mt-0.5 whitespace-pre-wrap">{{ $n->body }}</div></div>@endforeach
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
  <section class="wa-wallpaper hidden flex-1 items-center justify-center md:flex">
    <div class="max-w-sm rounded-2xl bg-white/90 p-8 text-center shadow-sm">
      <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-wa-out text-brand-600"><i data-lucide="message-circle" class="h-8 w-8"></i></div>
      <div class="text-lg font-semibold">{{ config('wantrix.name') }} Inbox</div>
      <p class="mt-1 text-sm text-slate-500">Select a chat on the left, or start a new one. Your whole team can answer from this one screen.</p>
      <button @click="newChat = true" class="btn btn-primary mt-4">New chat</button>
    </div>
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
  // refresh the chat list every 8 seconds so new chats, unread counts and deleted messages show up by themselves
  setInterval(async () => {
    try {
      const p = new URLSearchParams(location.search); p.set('active', '{{ $active->id ?? '' }}');
      const r = await fetch('/inbox/list?' + p.toString()); if (!r.ok) return;
      document.getElementById('chatlist').innerHTML = await r.text(); lucide.createIcons();
    } catch (e) {}
  }, 8000);
</script>
@endsection
