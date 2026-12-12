@php $q = http_build_query(array_filter(['filter' => $filter, 'account' => $accountId, 'q' => $search])); @endphp
@forelse($conversations as $c)
  @php $isActive = $active && $active->id === $c->id; $last = $c->latestMessage; @endphp
  <a href="/inbox/{{ $c->id }}{{ $q ? '?'.$q : '' }}" class="flex gap-3 border-b border-slate-100 px-4 py-3 transition hover:bg-slate-50 {{ $isActive ? 'bg-brand-50' : '' }}">
    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-sm font-semibold text-brand-700">{{ strtoupper(mb_substr($c->contact->label(), 0, 1)) }}</div>
    <div class="min-w-0 flex-1">
      <div class="flex items-baseline justify-between gap-2">
        <span class="truncate text-sm {{ $c->unread_count ? 'font-bold' : 'font-medium' }}">{{ $c->contact->label() }}</span>
        <span class="shrink-0 text-[11px] text-slate-400">{{ ($c->last_message_at ?? $c->created_at)->diffForHumans(short: true) }}</span>
      </div>
      <div class="flex items-center justify-between gap-2">
        <span class="truncate text-xs {{ $c->unread_count ? 'text-slate-800' : 'text-slate-500' }}">
          @if($last){{ $last->isOutgoing() ? 'You: ' : '' }}{{ $last->body ?: $last->type->preview() }}@else<i>No messages yet</i>@endif
        </span>
        @if($c->unread_count)<span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-brand-600 px-1.5 text-[11px] font-semibold text-white">{{ $c->unread_count }}</span>@endif
      </div>
      <div class="mt-1 flex flex-wrap items-center gap-1 text-[10px]">
        @if($c->status->value === 'pending')<x-badge color="amber">Needs a person</x-badge>@endif
        @if($c->status->value === 'closed')<x-badge>Closed</x-badge>@endif
        @if($c->assignee)<span class="text-slate-400">{{ $c->assignee->name }}</span>@endif
        @if(! $c->bot_enabled)<span class="text-slate-400">· bot off</span>@endif
        @if($accounts->count() > 1)<span class="text-slate-400">· {{ $c->account->name }}</span>@endif
      </div>
    </div>
  </a>
@empty
  <x-empty icon="message-circle" title="No chats here" text="Chats appear when customers write to you. You can also start one yourself with New chat." />
@endforelse
