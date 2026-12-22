@php
  $q = http_build_query(array_filter(['filter' => $filter, 'account' => $accountId, 'q' => $search]));
  $tones = ['bg-emerald-100 text-emerald-700', 'bg-sky-100 text-sky-700', 'bg-amber-100 text-amber-700', 'bg-rose-100 text-rose-700', 'bg-violet-100 text-violet-700', 'bg-teal-100 text-teal-700'];
@endphp
@forelse($conversations as $c)
  @php
    $isActive = $active && $active->id === $c->id;
    $last = $c->latestMessage;
    $when = ($c->last_message_at ?? $c->created_at);
    $time = $when->isToday() ? $when->format('H:i') : ($when->isYesterday() ? 'Yesterday' : $when->format('d/m/y'));
  @endphp
  <a href="/inbox/{{ $c->id }}{{ $q ? '?'.$q : '' }}" class="flex items-center gap-3 px-3 transition hover:bg-wa-bg {{ $isActive ? 'bg-wa-bg' : '' }}">
    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full text-base font-semibold {{ $tones[$c->contact_id % 6] }}">{{ strtoupper(mb_substr($c->contact->label(), 0, 1)) }}</div>
    <div class="min-w-0 flex-1 border-b border-slate-100 py-3">
      <div class="flex items-baseline justify-between gap-2">
        <span class="truncate text-[15px] {{ $c->unread_count ? 'font-semibold' : 'font-medium' }} text-[#111b21]">{{ $c->contact->label() }}</span>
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
  </a>
@empty
  <x-empty icon="message-circle" title="No chats here" text="Chats appear when customers write to you. You can also start one yourself with New chat." />
@endforelse
