@php
  $tabs = ['all' => 'All', 'unread' => 'Unread', 'mine' => 'Mine', 'unassigned' => 'Unassigned', 'pending' => 'Needs a person', 'active' => 'Active', 'closed' => 'Closed'];
  $tones = ['bg-emerald-100 text-emerald-700', 'bg-sky-100 text-sky-700', 'bg-amber-100 text-amber-700', 'bg-rose-100 text-rose-700', 'bg-violet-100 text-violet-700', 'bg-teal-100 text-teal-700'];
@endphp
{{-- Everything below is ONE live component: it refreshes itself every 5 seconds and nothing reloads the page. --}}
<div wire:poll.5s class="flex min-h-0 flex-1 bg-white" x-data x-on:chat-url.window="history.replaceState(history.state, '', $event.detail.url)">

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
          $when = ($c->last_message_at ?? $c->created_at);
          $time = $when->isToday() ? $when->format('H:i') : ($when->isYesterday() ? 'Yesterday' : $when->format('d/m/y'));
        @endphp
        <button type="button" wire:key="chat-{{ $c->id }}" wire:click="open({{ $c->id }})" class="flex w-full items-center gap-3 px-3 text-left transition hover:bg-wa-bg {{ $active && $active->id === $c->id ? 'bg-wa-bg' : '' }}">
          <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full text-base font-semibold {{ $tones[$c->contact_id % 6] }}">{{ strtoupper(mb_substr($c->contact->label(), 0, 1)) }}</div>
          <div class="min-w-0 flex-1 border-b border-slate-100 py-3">
            <div class="flex items-baseline justify-between gap-2">
              <span class="flex min-w-0 items-center gap-1.5"><span class="truncate text-[15px] {{ $c->unread_count ? 'font-semibold' : 'font-medium' }} text-[#111b21]">{{ $c->contact->label() }}</span>@if(isset($adChats[$c->id]))<span class="shrink-0 rounded bg-blue-100 px-1 text-[10px] font-bold text-blue-700" title="Came from a Meta ad">AD</span>@endif</span>
              <span class="shrink-0 text-xs {{ $c->unread_count ? 'font-semibold text-[#00a884]' : 'text-[#667781]' }}">{{ $time }}</span>
            </div>
            <div class="mt-0.5 flex items-center justify-between gap-2">
              <span class="flex min-w-0 items-center gap-1 text-sm text-[#667781]">
                @if($last && $last->isDeleted())<i data-lucide="ban" class="h-3.5 w-3.5 shrink-0"></i><span class="truncate italic">This message was deleted</span>
                @elseif($last)
                  @if($last->isOutgoing())<i data-lucide="{{ in_array($last->status->value, ['delivered', 'read']) ? 'check-check' : 'check' }}" class="h-4 w-4 shrink-0 {{ $last->status->value === 'read' ? 'text-[#53bdeb]' : '' }}"></i>@endif
                  <span class="truncate">{{ $last->body ?: $last->type->preview() }}</span>
                @else<span class="truncate italic">No messages yet</span>@endif
              </span>
              <span class="flex shrink-0 items-center gap-1">
                @if($c->status->value === 'pending')<span class="rounded-full bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">Needs a person</span>@endif
                @if($c->unread_count)<span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-[#25d366] px-1.5 text-[11px] font-bold text-[#111b21]">{{ $c->unread_count }}</span>@endif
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
  <section class="flex min-w-0 flex-1 flex-col" wire:key="chat-pane-{{ $active->id }}">
    <div class="flex h-[3.75rem] shrink-0 items-center justify-between bg-wa-bg px-3 sm:px-4">
      <div class="flex min-w-0 items-center gap-3">
        <button type="button" wire:click="back" class="rounded-full p-1.5 text-[#54656f] hover:bg-black/5 md:hidden"><i data-lucide="arrow-left" class="h-5 w-5"></i></button>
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

    {{-- messages: stays scrolled to the bottom while new ones arrive, unless you scrolled up to read old ones --}}
    <div class="wa-wallpaper thin-scroll min-h-0 flex-1 overflow-y-auto px-3 py-4 sm:px-[6%]"
         x-data="{ stick: true }"
         x-init="const el = $el; el.scrollTop = el.scrollHeight;
                 new MutationObserver(() => { if (stick) el.scrollTop = el.scrollHeight; }).observe(el, { childList: true, subtree: true });
                 el.addEventListener('scroll', () => { stick = el.scrollHeight - el.scrollTop - el.clientHeight < 80; });">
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
      @php $lastDay = null; @endphp
      @forelse($messages as $m)
        @php $day = $m->created_at->toDateString(); @endphp
        @if($day !== $lastDay)
          <div wire:key="day-{{ $day }}" class="my-3 flex justify-center"><span class="rounded-lg bg-white/95 px-3 py-1 text-xs font-medium uppercase tracking-wide text-[#54656f] shadow-sm">{{ $m->created_at->isToday() ? 'Today' : ($m->created_at->isYesterday() ? 'Yesterday' : $m->created_at->format('d F Y')) }}</span></div>
          @php $lastDay = $day; @endphp
        @endif
        <div wire:key="m-{{ $m->id }}-{{ $m->status->value }}-{{ $m->revoked_at?->timestamp }}">@include('vendor.inbox._bubble', ['m' => $m])</div>
      @empty
        <div class="mx-auto mt-10 max-w-sm rounded-lg bg-[#fff5c4] p-4 text-center text-sm text-[#54656f] shadow-sm"><i data-lucide="message-circle-plus" class="mx-auto mb-2 h-6 w-6"></i>No messages yet. {{ $active->windowOpen() ? 'Say hello below.' : 'Send an approved template to start the conversation.' }}</div>
      @endforelse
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
      <form wire:submit="sendMessage" class="flex items-end gap-2">
        <label class="flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-full text-[#54656f] hover:bg-black/5" title="Attach a file"><i data-lucide="paperclip" class="h-5 w-5"></i><input type="file" wire:model="attachment" class="hidden"></label>
        <button type="button" wire:click="$toggle('showTemplate')" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-[#54656f] hover:bg-black/5" title="Send a template"><i data-lucide="file-text" class="h-5 w-5"></i></button>
        <button type="button" wire:click="aiDraft" wire:loading.attr="disabled" wire:target="aiDraft" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-[#54656f] hover:bg-black/5" title="AI draft"><i data-lucide="sparkles" class="h-5 w-5" wire:loading.class="animate-pulse text-brand-600" wire:target="aiDraft"></i></button>
        <div class="min-w-0 flex-1">
          @if($attachment)<span class="mb-1 flex items-center gap-1 text-xs text-slate-500"><i data-lucide="paperclip" class="h-3 w-3"></i><span class="truncate">{{ $attachment->getClientOriginalName() }}</span><button type="button" wire:click="$set('attachment', null)" class="text-red-500">✕</button></span>@endif
          <span wire:loading wire:target="attachment" class="mb-1 block text-xs text-brand-700">Uploading…</span>
          <textarea wire:model="body" rows="1" placeholder="Type a message" class="max-h-32 w-full resize-none rounded-lg border-0 bg-white px-4 py-2.5 text-[15px] shadow-sm placeholder-[#667781] focus:outline-none focus:ring-2 focus:ring-brand-500/30"
                    x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.sendMessage(); }"></textarea>
        </div>
        <button class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#00a884] text-white shadow hover:bg-[#008069]" title="Send" wire:loading.attr="disabled" wire:target="sendMessage,attachment"><i data-lucide="send-horizontal" class="h-5 w-5"></i></button>
      </form>
      @elseif(! $showTemplate)
        <button type="button" wire:click="$set('showTemplate', true)" class="btn btn-primary w-full"><i data-lucide="file-text" class="h-4 w-4"></i> Send a template message</button>
      @endif
    </div>
  </section>

  {{-- ================= RIGHT: details ================= --}}
  <aside class="thin-scroll hidden w-80 shrink-0 space-y-5 overflow-y-auto border-l border-slate-200 bg-white p-4 text-sm xl:block" wire:key="details-{{ $active->id }}">
    <div class="text-center">
      <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full text-3xl font-semibold {{ $tones[$active->contact_id % 6] }}">{{ strtoupper(mb_substr($active->contact->label(), 0, 1)) }}</div>
      <div class="mt-2 text-base font-semibold">{{ $active->contact->label() }}</div><div class="text-xs text-slate-500">+{{ $active->contact->wa_id }}</div>
      @if($active->contact->tags->isNotEmpty())<div class="mt-2 flex flex-wrap justify-center gap-1">@foreach($active->contact->tags as $t)<x-badge>{{ $t->name }}</x-badge>@endforeach</div>@endif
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

    <div><label class="label">Assigned to</label>
      <select wire:change="assign($event.target.value)" class="input"><option value="">Nobody</option>@foreach($team as $u)<option value="{{ $u->id }}" @selected($active->assigned_to === $u->id)>{{ $u->name }}</option>@endforeach</select></div>
    <div><label class="label">Status</label>
      <select wire:change="setStatus($event.target.value)" class="input">@foreach(\App\Enums\ConversationStatus::cases() as $s)<option value="{{ $s->value }}" @selected($active->status === $s)>{{ $s->label() }}</option>@endforeach</select></div>
    <div>
      <button type="button" wire:click="toggleBot" class="btn w-full {{ $active->bot_enabled ? 'btn-secondary' : 'bg-amber-100 text-amber-900 hover:bg-amber-200' }}"><i data-lucide="bot" class="h-4 w-4"></i>{{ $active->bot_enabled ? 'Chatbot / AI is ON' : 'Chatbot / AI is OFF' }}</button>
      <p class="hint">{{ $active->bot_enabled ? 'Click to take over yourself.' : 'Click to let the bots answer again.' }}</p>
    </div>

    <div>
      <div class="mb-2 font-semibold">Internal notes</div>
      <form wire:submit="addNote" class="mb-2">
        <textarea wire:model="noteBody" rows="2" required placeholder="Only your team can see this" class="input"></textarea>
        <button class="btn btn-secondary btn-sm mt-1">Add note</button></form>
      @foreach($notes as $n)<div wire:key="note-{{ $n->id }}" class="mb-1 rounded-lg bg-[#fff5c4] p-2 text-xs"><b>{{ $n->user?->name }}</b> · {{ $n->created_at->diffForHumans() }}<div class="mt-0.5 whitespace-pre-wrap">{{ $n->body }}</div></div>@endforeach
    </div>

    <form wire:submit="createDeal" class="space-y-2">
      <div class="font-semibold">Create a deal</div>
      <select wire:model="dealPipeline" required class="input"><option value="">Choose pipeline…</option>@foreach($pipelines as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
      <input wire:model="dealTitle" required placeholder="{{ $active->contact->label() }}" class="input">
      <input wire:model="dealValue" type="number" step="0.01" placeholder="Value" class="input">
      <button class="btn btn-primary btn-sm">Add to pipeline</button>
    </form>
  </aside>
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
</div>
