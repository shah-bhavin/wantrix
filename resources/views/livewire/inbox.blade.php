@php
  $tabs = ['all' => 'All', 'unread' => 'Unread', 'starred' => 'Starred', 'mine' => 'Mine', 'unassigned' => 'Unassigned', 'pending' => 'Needs a person', 'active' => 'Active', 'closed' => 'Closed'];
  $tones = ['bg-emerald-100 text-emerald-700', 'bg-sky-100 text-sky-700', 'bg-amber-100 text-amber-700', 'bg-rose-100 text-rose-700', 'bg-violet-100 text-violet-700', 'bg-teal-100 text-teal-700'];
  $emojis = ['😀','😃','😄','😁','😆','😅','😂','🤣','😊','😇','🙂','😉','😍','🥰','😘','😋','😎','🤩','🥳','😏','😒','😞','😔','😟','😕','🙁','😣','😖','😫','😩','🥺','😢','😭','😤','😠','😡','🤯','😳','🥵','🥶','😱','😨','😰','😥','😓','🤗','🤔','🤭','🤫','😶','😐','😑','😬','🙄','😯','😮','😲','🥱','😴','🤤','😪','🤐','🥴','🤢','🤧','😷','🤒','🤕','👍','👎','👌','✌️','🤞','🤝','🙏','👏','🙌','💪','❤️','🧡','💛','💚','💙','💜','🖤','🤍','💔','🔥','✨','🎉','🎂','🎁','✅','❌','⭐','💯','📞','📍','🕒','🙋','👋','🤷'];
@endphp
{{-- ONE live component. It refreshes itself every 5 seconds and nothing reloads the page. --}}
<div wire:poll.5s class="relative flex min-h-0 flex-1 bg-white" x-data="{ lightbox: null }"
     x-on:chat-url.window="history.replaceState(history.state, '', $event.detail.url)" x-on:lightbox.window="lightbox = $event.detail" x-on:keydown.escape.window="lightbox = null">

  {{-- ================= LEFT: chat list ================= --}}
  <section class="{{ $active ? 'hidden md:flex' : 'flex' }} w-full shrink-0 flex-col border-r border-slate-200 bg-white md:w-[22rem] xl:w-[26rem]">
    <div class="flex h-[3.75rem] shrink-0 items-center justify-between bg-wa-bg px-4">
      <h1 class="text-xl font-bold text-[#111b21]">Chats</h1>
      <button type="button" wire:click="$set('showNewChat', true)" class="flex h-9 w-9 items-center justify-center rounded-full text-[#54656f] hover:bg-black/5" title="New chat"><i data-lucide="message-square-plus" class="h-5 w-5"></i></button>
    </div>
    <div class="shrink-0 space-y-2 px-3 py-2">
      <div class="flex gap-2">
        <div class="relative flex-1"><i data-lucide="search" class="absolute left-3 top-2.5 h-4 w-4 text-[#667781]"></i>
          <input wire:model.live.debounce.400ms="search" placeholder="Search name or number" class="w-full rounded-lg border-0 bg-wa-bg py-2 pl-10 pr-3 text-sm placeholder-[#667781] focus:outline-none focus:ring-2 focus:ring-brand-500/30"></div>
        @if($accounts->count() > 1)
          <select wire:model.live="accountId" class="rounded-lg border-0 bg-wa-bg px-2 text-sm"><option value="">All numbers</option>@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
        @endif
      </div>
      <div class="thin-scroll flex gap-1.5 overflow-x-auto pb-1 text-[13px]">
        @foreach($tabs as $key => $label)
          <button type="button" wire:click="setFilter('{{ $key }}')" class="whitespace-nowrap rounded-full px-3 py-1 font-medium {{ $filter === $key ? 'bg-wa-out text-brand-700' : 'bg-wa-bg text-[#54656f] hover:bg-slate-200' }}">
            {{ $label }}@if($key === 'unread' && $counts['unread'])<span class="ml-1 font-bold">{{ $counts['unread'] }}</span>@endif @if($key === 'pending' && $counts['pending'])<span class="ml-1 font-bold text-amber-700">{{ $counts['pending'] }}</span>@endif
          </button>
        @endforeach
      </div>
    </div>

    <div class="thin-scroll min-h-0 flex-1 overflow-y-auto">
      @forelse($conversations as $c)
        @php
          $last = $c->latestMessage;
          if ($last && $c->cleared_at && $last->created_at->lte(\Illuminate\Support\Carbon::parse($c->cleared_at))) { $last = null; }   // the chat was cleared
          $when = ($c->last_message_at ?? $c->created_at);
          $time = $when->isToday() ? $when->format('H:i') : ($when->isYesterday() ? 'Yesterday' : $when->format('d/m/y'));
        @endphp
        <button type="button" wire:key="chat-{{ $c->id }}" wire:click="open({{ $c->id }})" class="group/row flex w-full items-center gap-3 px-3 text-left transition hover:bg-wa-bg {{ $active && $active->id === $c->id ? 'bg-wa-bg' : '' }}">
          <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full text-base font-semibold {{ $tones[$c->contact_id % 6] }}">{{ strtoupper(mb_substr($c->contact->label(), 0, 1)) }}</div>
          <div class="min-w-0 flex-1 border-b border-slate-100 py-3">
            <div class="flex items-baseline justify-between gap-2">
              <span class="flex min-w-0 items-center gap-1.5"><span class="truncate text-[15px] {{ $c->unread_count ? 'font-semibold' : 'font-medium' }} text-[#111b21]">{{ $c->contact->label() }}</span>@if(isset($adChats[$c->id]))<span class="shrink-0 rounded bg-blue-100 px-1 text-[10px] font-bold text-blue-700" title="Came from a Meta ad">AD</span>@endif</span>
              <span class="shrink-0 text-xs {{ $c->unread_count ? 'font-semibold text-[#00a884]' : 'text-[#667781]' }}">{{ $time }}</span>
            </div>
            <div class="mt-0.5 flex items-center justify-between gap-2">
              <span class="flex min-w-0 items-center gap-1 text-sm text-[#667781]">
                @if($last && $last->isDeleted())<i data-lucide="ban" class="h-3.5 w-3.5 shrink-0"></i><span class="truncate italic">This message was deleted</span>
                @elseif($last && $last->hidden_at)<span class="truncate italic">You deleted this message</span>
                @elseif($last)
                  @if($last->isOutgoing())<i data-lucide="{{ in_array($last->status->value, ['delivered', 'read']) ? 'check-check' : 'check' }}" class="h-4 w-4 shrink-0 {{ $last->status->value === 'read' ? 'text-[#53bdeb]' : '' }}"></i>@endif
                  <span class="truncate">{{ $last->body ?: $last->type->preview() }}</span>
                @else<span class="truncate italic">No messages yet</span>@endif
              </span>
              <span class="flex shrink-0 items-center gap-1">
                @if($c->status->value === 'pending')<span class="rounded-full bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">Needs a person</span>@endif
                @if($c->unread_count)<span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-[#25d366] px-1.5 text-[11px] font-bold text-[#111b21]">{{ $c->unread_count }}</span>@endif
                @if($c->pinned_at)<i data-lucide="pin" class="h-3.5 w-3.5 text-[#667781]"></i>@endif
              </span>
            </div>
            @if($c->assignee || $accounts->count() > 1 || $c->status->value === 'closed')
              <div class="mt-0.5 truncate text-[11px] text-slate-400">@if($c->status->value === 'closed')Closed · @endif{{ $c->assignee?->name }}@if($accounts->count() > 1) · {{ $c->account->name }}@endif</div>
            @endif
          </div>
        </button>
      @empty
        <x-empty icon="message-circle" title="No chats here" text="Chats appear when customers write to you. You can also start one yourself with New chat." />
      @endforelse
    </div>
  </section>

  @if($active)
  {{-- ================= MIDDLE: the chat ================= --}}
  <section class="relative flex min-w-0 flex-1 flex-col" wire:key="chat-pane-{{ $active->id }}">
    <div class="flex h-[3.75rem] shrink-0 items-center justify-between bg-wa-bg px-3 sm:px-4">
      <div class="flex min-w-0 items-center gap-3">
        <button type="button" wire:click="back" class="rounded-full p-1.5 text-[#54656f] hover:bg-black/5 md:hidden"><i data-lucide="arrow-left" class="h-5 w-5"></i></button>
        <button type="button" wire:click="openInfo('contact')" class="flex min-w-0 items-center gap-3 text-left">
          <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full font-semibold {{ $tones[$active->contact_id % 6] }}">{{ strtoupper(mb_substr($active->contact->label(), 0, 1)) }}</span>
          <span class="min-w-0"><span class="block truncate font-semibold leading-tight text-[#111b21]">{{ $active->contact->label() }}</span>
            <span class="block truncate text-xs text-[#667781]">+{{ $active->contact->wa_id }} · {{ $active->account->name }}@unless($active->contact->opted_in) · <span class="font-semibold text-red-600">opted out</span>@endunless</span></span>
        </button>
      </div>
      <div class="flex shrink-0 items-center gap-1">
        @if($active->windowOpen())<span class="mr-2 hidden items-center gap-1 rounded-full bg-wa-out px-2.5 py-1 text-xs font-semibold text-brand-700 lg:flex"><i data-lucide="clock" class="h-3 w-3"></i>Reply window open</span>
        @else<span class="mr-2 hidden items-center gap-1 rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800 lg:flex"><i data-lucide="clock" class="h-3 w-3"></i>24h window closed</span>@endif
        <button type="button" wire:click="toggleMsgSearch" class="rounded-full p-2 text-[#54656f] hover:bg-black/5 {{ $showMsgSearch ? 'bg-black/5' : '' }}" title="Search in this chat"><i data-lucide="search" class="h-5 w-5"></i></button>
        <button type="button" wire:click="openInfo('contact')" class="rounded-full p-2 text-[#54656f] hover:bg-black/5 {{ $showInfo ? 'bg-black/5' : '' }}" title="Contact info"><i data-lucide="user-round" class="h-5 w-5"></i></button>
        <div class="relative" x-data="{ open: false }">
          <button type="button" @click="open = ! open" class="rounded-full p-2 text-[#54656f] hover:bg-black/5" title="Menu"><i data-lucide="more-vertical" class="h-5 w-5"></i></button>
          <div x-show="open" x-cloak @click.outside="open = false" @click="open = false" class="absolute right-0 top-11 z-30 w-56 rounded-xl bg-white py-2 text-sm text-slate-700 shadow-xl ring-1 ring-black/5">
            <button type="button" wire:click="openInfo('contact')" class="flex w-full items-center gap-3 px-4 py-2 hover:bg-slate-50"><i data-lucide="user-round" class="h-4 w-4"></i> Contact info</button>
            <button type="button" wire:click="togglePin" class="flex w-full items-center gap-3 px-4 py-2 hover:bg-slate-50"><i data-lucide="pin" class="h-4 w-4"></i> {{ $active->pinned_at ? 'Unpin chat' : 'Pin chat' }}</button>
            <button type="button" wire:click="openInfo('starred')" class="flex w-full items-center gap-3 px-4 py-2 hover:bg-slate-50"><i data-lucide="star" class="h-4 w-4"></i> Starred messages</button>
            <button type="button" wire:click="openInfo('notes')" class="flex w-full items-center gap-3 px-4 py-2 hover:bg-slate-50"><i data-lucide="sticky-note" class="h-4 w-4"></i> Internal notes</button>
            @if($canAdmin)
              <div class="my-1 border-t"></div>
              <button type="button" wire:click="clearChat" wire:confirm="Clear all messages in this chat on your screen? The customer keeps their copy." class="flex w-full items-center gap-3 px-4 py-2 hover:bg-slate-50"><i data-lucide="eraser" class="h-4 w-4"></i> Clear chat</button>
              <button type="button" wire:click="deleteChat" wire:confirm="Delete this chat from your list? It comes back by itself when the customer writes again." class="flex w-full items-center gap-3 px-4 py-2 text-red-600 hover:bg-slate-50"><i data-lucide="trash-2" class="h-4 w-4"></i> Delete chat</button>
            @endif
          </div>
        </div>
      </div>
    </div>

    @if($showMsgSearch)
      <div class="flex shrink-0 items-center gap-2 border-b bg-white px-4 py-2"><i data-lucide="search" class="h-4 w-4 text-[#667781]"></i>
        <input wire:model.live.debounce.300ms="msgSearch" autofocus placeholder="Search in this chat" class="flex-1 border-0 bg-transparent text-sm focus:outline-none focus:ring-0">
        <button type="button" wire:click="toggleMsgSearch" class="text-slate-400 hover:text-slate-700"><i data-lucide="x" class="h-4 w-4"></i></button></div>
    @endif

    {{-- messages: stays scrolled to the bottom while new ones arrive, unless you scrolled up to read old ones --}}
    <div class="relative min-h-0 flex-1" x-data="{ stick: true, el: null }" x-init="el = $refs.thread; el.scrollTop = el.scrollHeight;
         new MutationObserver(() => { if (stick) el.scrollTop = el.scrollHeight; }).observe(el, { childList: true, subtree: true });
         el.addEventListener('scroll', () => { stick = el.scrollHeight - el.scrollTop - el.clientHeight < 80; });">
      <div x-ref="thread" class="wa-wallpaper thin-scroll absolute inset-0 overflow-y-auto px-3 py-4 sm:px-[6%]">
        @if($ad)
          <div class="mx-auto mb-4 max-w-md overflow-hidden rounded-xl bg-white shadow-sm">
            <div class="flex items-center gap-1.5 bg-blue-50 px-3 py-1.5 text-[11px] font-bold uppercase tracking-wide text-blue-700"><i data-lucide="megaphone" class="h-3.5 w-3.5"></i> Came from a Meta {{ $ad->source_type }}</div>
            <div class="flex gap-3 p-3">
              @if($ad->media_url)<img src="{{ $ad->media_url }}" class="h-16 w-16 shrink-0 rounded-lg object-cover" loading="lazy" onerror="this.style.display='none'">@endif
              <div class="min-w-0 text-sm"><div class="font-semibold">{{ $ad->headline ?: 'Ad '.$ad->source_id }}</div>@if($ad->body)<div class="line-clamp-2 text-xs text-slate-500">{{ $ad->body }}</div>@endif
                @if($ad->source_url)<a href="{{ $ad->source_url }}" target="_blank" rel="noopener" class="text-xs font-semibold text-brand-700 hover:underline">Open the ad</a>@endif</div>
            </div>
          </div>
        @endif

        @php $lastDay = null; $prev = null; @endphp
        @forelse($messages as $m)
          @php
            $day = $m->created_at->toDateString();
            $newDay = $day !== $lastDay;
            $first = $newDay || ! $prev || $prev->isOutgoing() !== $m->isOutgoing() || $prev->type->value === 'system' || abs($m->created_at->diffInMinutes($prev->created_at)) > 5;
          @endphp
          @if($newDay)
            <div wire:key="day-{{ $day }}" class="my-3 flex justify-center"><span class="rounded-lg bg-white/95 px-3 py-1 text-xs font-medium uppercase tracking-wide text-[#54656f] shadow-sm">{{ $m->created_at->isToday() ? 'Today' : ($m->created_at->isYesterday() ? 'Yesterday' : $m->created_at->format('d F Y')) }}</span></div>
            @php $lastDay = $day; @endphp
          @endif
          <div wire:key="m-{{ $m->id }}-{{ $m->status->value }}-{{ $m->revoked_at?->timestamp }}-{{ $m->starred_at ? 's' : 'n' }}">@include('vendor.inbox._bubble', ['m' => $m, 'live' => true, 'first' => $first])</div>
          @php $prev = $m; @endphp
        @empty
          <div class="mx-auto mt-10 max-w-sm rounded-lg bg-[#fff5c4] p-4 text-center text-sm text-[#54656f] shadow-sm"><i data-lucide="message-circle-plus" class="mx-auto mb-2 h-6 w-6"></i>{{ $msgSearch !== '' ? 'No message found.' : 'No messages yet. '.($active->windowOpen() ? 'Say hello below.' : 'Send an approved template to start the conversation.') }}</div>
        @endforelse
      </div>
      <button type="button" x-show="! stick" x-cloak @click="el.scrollTo({ top: el.scrollHeight, behavior: 'smooth' })" class="absolute bottom-4 right-5 flex h-10 w-10 items-center justify-center rounded-full bg-white text-[#54656f] shadow-lg ring-1 ring-black/5 hover:bg-slate-50"><i data-lucide="chevron-down" class="h-5 w-5"></i></button>
    </div>

    @if($notice)<div class="shrink-0 bg-amber-50 px-4 py-2 text-sm text-amber-900">{{ $notice }}</div>@endif
    @error('attachment')<div class="shrink-0 bg-red-50 px-4 py-2 text-sm text-red-700">{{ $message }}</div>@enderror

    {{-- composer --}}
    <div class="shrink-0 bg-wa-bg px-3 py-2.5 sm:px-4">
      @if(! $active->windowOpen())<div class="mb-2 rounded-lg bg-[#fff5c4] px-3 py-2 text-xs text-[#54656f]">The customer has not written in the last 24 hours, so WhatsApp only allows an approved <b>template</b> message.</div>@endif

      @if($showTemplate)
      <form wire:submit="sendTemplate" class="mb-2 space-y-2 rounded-xl bg-white p-3 shadow-sm">
        <div class="flex items-center justify-between"><div class="text-sm font-semibold">Send a template</div>@if($active->windowOpen())<button type="button" wire:click="$set('showTemplate', false)" class="text-slate-400 hover:text-slate-700"><i data-lucide="x" class="h-4 w-4"></i></button>@endif</div>
        <select wire:model.live="templateId" class="input"><option value="">Choose an approved template…</option>@foreach($templates as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select>
        @if($templates->isEmpty())<p class="hint">No approved templates for this number yet. Create one under Templates.</p>@endif
        @if($selectedTemplate)
          <p class="rounded-lg bg-wa-bg p-2 text-xs text-slate-600">{{ $selectedTemplate->bodyText() }}</p>
          @for($i = 0; $i < $selectedTemplate->variableCount(); $i++)
            <input wire:model="templateVars.{{ $i }}" placeholder="Value for variable {{ $i + 1 }}" class="input">
          @endfor
        @endif
        <button class="btn btn-primary btn-sm" wire:loading.attr="disabled" wire:target="sendTemplate">Send template</button>
      </form>
      @endif

      @if($active->windowOpen())
      <form wire:submit="sendMessage" class="flex items-end gap-1.5">
        {{-- emoji --}}
        <div class="relative" x-data="{ open: false, emojis: @js($emojis) }">
          <button type="button" @click="open = ! open" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-[#54656f] hover:bg-black/5" title="Emoji"><i data-lucide="smile" class="h-5 w-5"></i></button>
          <div x-show="open" x-cloak @click.outside="open = false" class="absolute bottom-12 left-0 z-30 w-72 rounded-xl bg-white p-2 shadow-xl ring-1 ring-black/5">
            <div class="thin-scroll grid max-h-56 grid-cols-8 gap-0.5 overflow-y-auto">
              <template x-for="e in emojis" :key="e"><button type="button" class="rounded p-1 text-xl hover:bg-slate-100"
                @click="const t = document.getElementById('composer-box'); const s = t.selectionStart; t.value = t.value.slice(0, s) + e + t.value.slice(t.selectionEnd); t.selectionStart = t.selectionEnd = s + e.length; t.dispatchEvent(new Event('input', { bubbles: true })); t.focus()" x-text="e"></button></template>
            </div>
          </div>
        </div>
        {{-- attach --}}
        <div class="relative" x-data="{ open: false }">
          <button type="button" @click="open = ! open" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-[#54656f] hover:bg-black/5" title="Attach"><i data-lucide="paperclip" class="h-5 w-5"></i></button>
          <div x-show="open" x-cloak @click.outside="open = false" class="absolute bottom-12 left-0 z-30 w-56 rounded-xl bg-white py-2 text-sm text-slate-700 shadow-xl ring-1 ring-black/5">
            <button type="button" @click="$refs.file.accept = 'image/*,video/*'; $refs.file.click(); open = false" class="flex w-full items-center gap-3 px-4 py-2 hover:bg-slate-50"><i data-lucide="image" class="h-4 w-4 text-violet-500"></i> Photos and videos</button>
            <button type="button" @click="$refs.file.accept = '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,audio/*'; $refs.file.click(); open = false" class="flex w-full items-center gap-3 px-4 py-2 hover:bg-slate-50"><i data-lucide="file-text" class="h-4 w-4 text-blue-500"></i> Document</button>
            <button type="button" wire:click="$set('showTemplate', true)" @click="open = false" class="flex w-full items-center gap-3 px-4 py-2 hover:bg-slate-50"><i data-lucide="layout-template" class="h-4 w-4 text-emerald-500"></i> Template message</button>
          </div>
          <input type="file" x-ref="file" wire:model="attachment" class="hidden">
        </div>
        <button type="button" wire:click="aiDraft" wire:loading.attr="disabled" wire:target="aiDraft" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-[#54656f] hover:bg-black/5" title="AI draft"><i data-lucide="sparkles" class="h-5 w-5" wire:loading.class="animate-pulse text-brand-600" wire:target="aiDraft"></i></button>
        <textarea id="composer-box" wire:model="body" rows="1" placeholder="Type a message" class="max-h-32 min-w-0 flex-1 resize-none rounded-lg border-0 bg-white px-4 py-2.5 text-[15px] shadow-sm placeholder-[#667781] focus:outline-none focus:ring-2 focus:ring-brand-500/30"
                  x-data x-init="$el.addEventListener('input', () => { $el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 128) + 'px'; })"
                  x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.sendMessage(); }"></textarea>
        <button class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#00a884] text-white shadow hover:bg-[#008069]" title="Send" wire:loading.attr="disabled" wire:target="sendMessage"><i data-lucide="send-horizontal" class="h-5 w-5"></i></button>
      </form>
      @elseif(! $showTemplate)
        <button type="button" wire:click="$set('showTemplate', true)" class="btn btn-primary w-full"><i data-lucide="file-text" class="h-4 w-4"></i> Send a template message</button>
      @endif
    </div>

    {{-- photo / file preview before sending, like WhatsApp Web --}}
    @if($attachment)
      @php $previewUrl = null; try { if ($attachment->isPreviewable()) { $previewUrl = $attachment->temporaryUrl(); } } catch (\Throwable $e) { } @endphp
      <div class="absolute inset-0 z-30 flex flex-col bg-[#e9edef]">
        <div class="flex h-14 shrink-0 items-center gap-3 bg-wa-bg px-4"><button type="button" wire:click="$set('attachment', null)" class="rounded-full p-2 text-[#54656f] hover:bg-black/5"><i data-lucide="x" class="h-5 w-5"></i></button><span class="truncate font-medium">{{ $attachment->getClientOriginalName() }}</span></div>
        <div class="flex min-h-0 flex-1 items-center justify-center p-6">
          @if($previewUrl)<img src="{{ $previewUrl }}" class="max-h-full max-w-full rounded-lg shadow-lg">
          @else<div class="rounded-2xl bg-white p-10 text-center shadow"><i data-lucide="file" class="mx-auto h-16 w-16 text-slate-400"></i><div class="mt-3 font-medium">{{ $attachment->getClientOriginalName() }}</div><div class="text-xs text-slate-500">{{ number_format($attachment->getSize() / 1024) }} KB</div></div>@endif
        </div>
        <form wire:submit="sendMessage" class="flex shrink-0 items-center gap-2 bg-wa-bg p-3">
          <input wire:model="body" placeholder="Add a caption" autofocus class="min-w-0 flex-1 rounded-lg border-0 bg-white px-4 py-2.5 shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30">
          <button class="flex h-11 w-11 items-center justify-center rounded-full bg-[#00a884] text-white shadow hover:bg-[#008069]" wire:loading.attr="disabled" wire:target="sendMessage"><i data-lucide="send-horizontal" class="h-5 w-5"></i></button>
        </form>
      </div>
    @endif
    <div wire:loading wire:target="attachment" class="absolute left-1/2 top-20 z-30 -translate-x-1/2 rounded-full bg-white px-4 py-1.5 text-xs font-medium text-brand-700 shadow-lg">Uploading…</div>
  </section>

  {{-- ================= RIGHT: panel (only when you click) ================= --}}
  @if($showInfo)
  <div class="fixed inset-0 z-20 bg-black/40 xl:hidden" wire:click="closeInfo"></div>
  <aside class="fixed inset-y-0 right-0 z-30 flex w-full max-w-sm shrink-0 flex-col bg-white shadow-2xl xl:static xl:z-auto xl:w-80 xl:max-w-none xl:border-l xl:border-slate-200 xl:shadow-none" wire:key="info-{{ $active->id }}">
    <div class="flex h-[3.75rem] shrink-0 items-center gap-3 bg-wa-bg px-4"><button type="button" wire:click="closeInfo" class="rounded-full p-1.5 text-[#54656f] hover:bg-black/5"><i data-lucide="x" class="h-5 w-5"></i></button><div class="font-semibold">Contact info</div></div>
    <div class="flex shrink-0 border-b text-[13px] font-semibold">
      @foreach(['contact' => 'Contact', 'notes' => 'Notes', 'starred' => 'Starred', 'deal' => 'Deal'] as $k => $l)
        <button type="button" wire:click="$set('infoTab', '{{ $k }}')" class="flex-1 border-b-2 px-2 py-2.5 {{ $infoTab === $k ? 'border-[#00a884] text-[#008069]' : 'border-transparent text-[#667781] hover:text-slate-800' }}">{{ $l }}</button>
      @endforeach
    </div>
    <div class="thin-scroll min-h-0 flex-1 space-y-5 overflow-y-auto p-4 text-sm">

      @if($infoTab === 'contact')
        <div class="text-center">
          <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full text-3xl font-semibold {{ $tones[$active->contact_id % 6] }}">{{ strtoupper(mb_substr($active->contact->label(), 0, 1)) }}</div>
          <div class="mt-2 text-xs text-slate-500">+{{ $active->contact->wa_id }}</div>
        </div>
        <div class="space-y-3">
          <div><label class="label">Name</label><input wire:model.blur="cName" class="input"></div>
          <div><label class="label">Email</label><input wire:model.blur="cEmail" type="email" class="input">@error('cEmail')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
          <label class="flex items-center gap-2"><input type="checkbox" wire:model.live="cOptedIn" class="rounded"> Can receive marketing messages</label>
        </div>

        <div>
          <div class="label">Tags</div>
          <div class="flex flex-wrap gap-1.5">@foreach($active->contact->tags as $t)<span wire:key="tag-{{ $t->id }}" class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700">{{ $t->name }}<button type="button" wire:click="removeTag({{ $t->id }})" class="text-brand-700/60 hover:text-red-600">✕</button></span>@endforeach</div>
          <input wire:model="newTag" wire:keydown.enter="addTag" placeholder="Add a tag and press Enter" class="input mt-2">
        </div>

        <div>
          <div class="label">Extra details</div>
          @foreach($active->contact->custom_fields ?? [] as $k => $v)
            <div wire:key="cf-{{ $k }}" class="mb-1 flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-1.5 text-xs"><span class="min-w-0 truncate"><b>{{ str_replace('_', ' ', $k) }}:</b> {{ $v }}</span><button type="button" wire:click="removeField('{{ $k }}')" class="text-slate-400 hover:text-red-600">✕</button></div>
          @endforeach
          <div class="mt-2 grid grid-cols-2 gap-2"><input wire:model="fieldKey" placeholder="e.g. city" class="input"><input wire:model="fieldValue" wire:keydown.enter="addField" placeholder="value" class="input"></div>
          <button type="button" wire:click="addField" class="link mt-1 text-xs">+ Add detail</button>
        </div>

        <div class="space-y-3 border-t pt-4">
          <div><label class="label">Assigned to</label>
            <select wire:change="assign($event.target.value)" class="input"><option value="">Nobody</option>@foreach($team as $u)<option value="{{ $u->id }}" @selected($active->assigned_to === $u->id)>{{ $u->name }}</option>@endforeach</select></div>
          <div><label class="label">Status</label>
            <select wire:change="setStatus($event.target.value)" class="input">@foreach(\App\Enums\ConversationStatus::cases() as $s)<option value="{{ $s->value }}" @selected($active->status === $s)>{{ $s->label() }}</option>@endforeach</select></div>
          <button type="button" wire:click="toggleBot" class="btn w-full {{ $active->bot_enabled ? 'btn-secondary' : 'bg-amber-100 text-amber-900 hover:bg-amber-200' }}"><i data-lucide="bot" class="h-4 w-4"></i>{{ $active->bot_enabled ? 'Chatbot / AI is ON' : 'Chatbot / AI is OFF' }}</button>
        </div>

        @if($ad)
          <div class="rounded-xl border border-blue-100 bg-blue-50/60 p-3 text-xs">
            <div class="mb-1 flex items-center gap-1.5 font-semibold text-blue-800"><i data-lucide="megaphone" class="h-3.5 w-3.5"></i> Meta ad</div>
            <div class="text-slate-600">Ad ID {{ $ad->source_id ?: 'unknown' }}@if($ad->rule) · rule "{{ $ad->rule->name }}"@endif</div>
            @if($ad->ctwa_clid && $capiReady)
              <form wire:submit="sendAdEvent" class="mt-2 space-y-2">
                <div class="text-[11px] font-semibold text-slate-600">Tell Meta about this customer</div>
                <select wire:model.live="adEvent" class="input !py-1.5 text-xs"><option value="LeadSubmitted">Lead submitted</option><option value="Purchase">Purchase (a sale)</option><option value="ViewContent">Viewed content</option></select>
                @if($adEvent === 'Purchase')<input wire:model="adEventValue" type="number" step="0.01" min="0" placeholder="Sale value in rupees" class="input !py-1.5 text-xs">@endif
                <button class="btn btn-secondary btn-sm w-full" wire:loading.attr="disabled" wire:target="sendAdEvent">Send to Meta</button>
              </form>
            @elseif($ad->ctwa_clid)<p class="mt-1 text-slate-500">Switch on the Conversions API (Meta Ads, Connect) to send sales back to Meta.</p>
            @else<p class="mt-1 text-slate-500">This ad type has no click id, so it cannot be sent to Meta.</p>@endif
          </div>
        @endif
      @endif

      @if($infoTab === 'notes')
        <form wire:submit="addNote"><textarea wire:model="noteBody" rows="3" required placeholder="Only your team can see this" class="input"></textarea><button class="btn btn-secondary btn-sm mt-1">Add note</button></form>
        @forelse($notes as $n)
          <div wire:key="note-{{ $n->id }}" class="rounded-lg bg-[#fff5c4] p-2.5 text-xs">
            <div class="flex items-center justify-between"><span><b>{{ $n->user?->name }}</b> · {{ $n->created_at->diffForHumans() }}</span>
              @if($n->user_id === auth()->id() || $canAdmin)<span class="flex gap-2 text-slate-500"><button type="button" wire:click="editNote({{ $n->id }})" class="hover:text-slate-900">edit</button><button type="button" wire:click="deleteNote({{ $n->id }})" wire:confirm="Delete this note?" class="hover:text-red-600">delete</button></span>@endif</div>
            @if($editNoteId === $n->id)
              <form wire:submit="saveNote" class="mt-1"><textarea wire:model="editNoteBody" rows="3" class="input text-xs"></textarea><button class="btn btn-primary btn-sm mt-1">Save</button> <button type="button" wire:click="$set('editNoteId', null)" class="text-xs text-slate-500">cancel</button></form>
            @else<div class="mt-1 whitespace-pre-wrap">{{ $n->body }}</div>@endif
          </div>
        @empty<p class="text-xs text-slate-500">No notes yet.</p>@endforelse
      @endif

      @if($infoTab === 'starred')
        @forelse($starred as $s)
          <div wire:key="star-{{ $s->id }}" class="rounded-lg border border-slate-200 p-2.5 text-xs">
            <div class="mb-1 flex items-center justify-between text-slate-500"><span>{{ $s->isOutgoing() ? 'You' : $active->contact->label() }} · {{ $s->created_at->format('d M, H:i') }}</span><button type="button" wire:click="toggleStar({{ $s->id }})" class="text-amber-500" title="Unstar"><i data-lucide="star" class="h-3.5 w-3.5 fill-current"></i></button></div>
            <div class="whitespace-pre-wrap break-words text-sm">{!! \App\Support\WaText::format($s->body ?: $s->type->preview()) !!}</div>
          </div>
        @empty<p class="text-xs text-slate-500">No starred messages. Hover a message, press the small arrow, then Star.</p>@endforelse
      @endif

      @if($infoTab === 'deal')
        @foreach($deals as $d)<div wire:key="deal-{{ $d->id }}" class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-xs"><span class="min-w-0 truncate font-medium">{{ $d->title }}</span><span class="shrink-0 text-slate-500">{{ $d->stage?->name }} · ₹{{ number_format($d->value) }}</span></div>@endforeach
        <form wire:submit="createDeal" class="space-y-2">
          <div class="font-semibold">Create a deal</div>
          <select wire:model="dealPipeline" required class="input"><option value="">Choose pipeline…</option>@foreach($pipelines as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
          <input wire:model="dealTitle" required placeholder="{{ $active->contact->label() }}" class="input">
          <input wire:model="dealValue" type="number" step="0.01" placeholder="Value" class="input">
          <button class="btn btn-primary btn-sm">Add to pipeline</button>
        </form>
      @endif
    </div>
  </aside>
  @endif
  @else
  <section class="wa-wallpaper hidden flex-1 items-center justify-center md:flex">
    <div class="max-w-sm rounded-2xl bg-white/90 p-8 text-center shadow-sm">
      <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-wa-out text-brand-600"><i data-lucide="message-circle" class="h-8 w-8"></i></div>
      <div class="text-lg font-semibold">{{ config('wantrix.name') }} Inbox</div>
      <p class="mt-1 text-sm text-slate-500">Select a chat on the left, or start a new one. Your whole team can answer from this one screen.</p>
      <button type="button" wire:click="$set('showNewChat', true)" class="btn btn-primary mt-4">New chat</button>
    </div>
  </section>
  @endif

  {{-- ================= New chat popup ================= --}}
  @if($showNewChat)
  <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" x-data x-on:keydown.escape.window="$wire.set('showNewChat', false)">
    <form wire:submit="startChat" class="card w-full max-w-md space-y-4 p-6">
      <div class="flex items-center justify-between"><h2 class="text-lg font-bold">Start a new chat</h2><button type="button" wire:click="$set('showNewChat', false)" class="rounded p-1 hover:bg-slate-100"><i data-lucide="x" class="h-5 w-5"></i></button></div>
      @if($accounts->isEmpty())
        <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Connect a WhatsApp number first. <a href="/settings/accounts" class="link">Go to Settings</a></p>
      @else
        <div><label class="label">Send from</label><select wire:model="newAccountId" required class="input"><option value="">Choose a number…</option>@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }} {{ $a->display_phone }}</option>@endforeach</select></div>
        <div><label class="label">Phone number (with country code)</label><input wire:model="newPhone" required placeholder="919876543210" class="input">@error('newPhone')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror<p class="hint">Local numbers get your default country code automatically.</p></div>
        <div><label class="label">Name (optional)</label><input wire:model="newName" class="input"></div>
        <button class="btn btn-primary w-full">Open chat</button>
      @endif
    </form>
  </div>
  @endif

  {{-- big photo --}}
  <div x-show="lightbox" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/85 p-6" @click="lightbox = null">
    <img :src="lightbox" class="max-h-full max-w-full rounded-lg shadow-2xl">
    <button type="button" class="absolute right-5 top-5 rounded-full bg-white/10 p-2 text-white hover:bg-white/20"><i data-lucide="x" class="h-6 w-6"></i></button>
  </div>
</div>
