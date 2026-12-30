@php
  $out = $m->isOutgoing();
  $gone = $m->isDeleted();                                   // the customer deleted it for everyone
  $live = $live ?? false;                                    // true inside the live inbox: shows the message menu
  $first = $first ?? true;                                   // first bubble of a run from the same side: gets the little tail
  $hasFile = ! empty($m->payload['id']) && ! $gone && $m->type->hasMediaFile();
@endphp
@if($m->type->value === 'system')
  <div class="my-2 flex justify-center" data-id="{{ $m->id }}">
    <span class="max-w-[85%] rounded-lg bg-[#fff5c4] px-3 py-1.5 text-center text-xs text-[#54656f] shadow-sm">{{ $m->body }}</span>
  </div>
@else
<div class="group/msg flex {{ $out ? 'justify-end' : 'justify-start' }} {{ $first ? 'mt-2' : 'mt-0.5' }}" data-id="{{ $m->id }}">
  <div @if($live) x-data="{ menu: false }" @endif
       class="relative max-w-[88%] rounded-lg px-2.5 pb-1 pt-1.5 text-[14.2px] leading-snug text-[#111b21] shadow-[0_1px_.5px_rgba(11,20,26,.13)] sm:max-w-[68%] {{ $out ? 'bg-wa-out' : 'bg-white' }} {{ $first ? ($out ? 'bubble-out rounded-tr-none' : 'bubble-in rounded-tl-none') : '' }}">

    @if($live && ! $gone)
      <div class="absolute right-1 top-1 z-10 opacity-100 sm:opacity-0 sm:transition sm:group-hover/msg:opacity-100" :class="menu ? '!opacity-100' : ''">
        <button type="button" @click="menu = ! menu" class="rounded-full {{ $out ? 'bg-wa-out' : 'bg-white' }} p-0.5 text-slate-500 hover:text-slate-800"><i data-lucide="chevron-down" class="h-4 w-4"></i></button>
        <div x-show="menu" x-cloak @click.outside="menu = false" class="absolute right-0 top-6 w-52 rounded-lg bg-white py-1 text-sm text-slate-700 shadow-xl ring-1 ring-black/5">
          <button type="button" wire:click="toggleStar({{ $m->id }})" @click="menu = false" class="flex w-full items-center gap-2 px-3 py-2 hover:bg-slate-50"><i data-lucide="star" class="h-4 w-4"></i> {{ $m->starred_at ? 'Unstar' : 'Star' }}</button>
          @if($m->body)<button type="button" @click="navigator.clipboard.writeText(@js($m->body)); menu = false" class="flex w-full items-center gap-2 px-3 py-2 hover:bg-slate-50"><i data-lucide="copy" class="h-4 w-4"></i> Copy</button>@endif
          <button type="button" wire:click="deleteMessage({{ $m->id }})" wire:confirm="Remove this message from your screen? The customer will still have it." @click="menu = false" class="flex w-full items-center gap-2 px-3 py-2 text-red-600 hover:bg-slate-50"><i data-lucide="trash-2" class="h-4 w-4"></i> Delete for me</button>
        </div>
      </div>
    @endif

    @if($gone)
      <div class="flex items-center gap-1.5 pr-14 italic text-slate-500"><i data-lucide="ban" class="h-3.5 w-3.5"></i> This message was deleted</div>
    @else
      @if($hasFile && $m->type->value === 'image')
        @if($live)<img src="/media/{{ $m->id }}" @click="$dispatch('lightbox', '/media/{{ $m->id }}')" class="mb-1 max-h-72 cursor-zoom-in rounded-md" loading="lazy">
        @else<a href="/media/{{ $m->id }}" target="_blank"><img src="/media/{{ $m->id }}" class="mb-1 max-h-72 rounded-md" loading="lazy"></a>@endif
      @elseif($hasFile)<a href="/media/{{ $m->id }}" target="_blank" class="mb-1 flex items-center gap-2 rounded-md bg-black/5 px-3 py-2 font-medium text-brand-700"><i data-lucide="file-down" class="h-4 w-4"></i>{{ $m->payload['filename'] ?? $m->type->label() }}</a>
      @elseif(! empty($m->payload['url']))<a href="{{ $m->payload['url'] }}" target="_blank" class="mb-1 flex items-center gap-2 rounded-md bg-black/5 px-3 py-2 font-medium text-brand-700"><i data-lucide="paperclip" class="h-4 w-4"></i>{{ $m->payload['filename'] ?? $m->type->label() }}</a>@endif
      @if($m->type->value === 'template')<div class="mb-0.5 text-[10px] font-bold uppercase tracking-wide text-brand-700">Template · {{ $m->payload['template'] ?? '' }}</div>@endif
      @if($m->type->value === 'interactive' && $out)<div class="mb-0.5 text-[10px] font-bold uppercase tracking-wide text-brand-700">Buttons / list</div>@endif
      @if($m->body)<div class="whitespace-pre-wrap break-words pr-14">{!! \App\Support\WaText::format($m->body) !!}</div>@endif
    @endif

    <div class="-mt-3 flex items-center justify-end gap-1 text-[11px] text-[#667781]">
      @if($m->starred_at)<i data-lucide="star" class="h-3 w-3 fill-current text-amber-500"></i>@endif
      @if($out && $m->source->value !== 'user')<span class="mr-1 rounded bg-black/5 px-1 text-[10px] uppercase">{{ $m->source->label() }}</span>@endif
      <span>{{ $m->created_at->format('H:i') }}</span>
      @if($out)
        @switch($m->status->value)
          @case('read')<i data-lucide="check-check" class="h-4 w-4 text-[#53bdeb]"></i>@break
          @case('delivered')<i data-lucide="check-check" class="h-4 w-4"></i>@break
          @case('sent')<i data-lucide="check" class="h-4 w-4"></i>@break
          @case('failed')<span title="{{ $m->error }}" class="flex items-center gap-0.5 font-semibold text-red-600"><i data-lucide="alert-circle" class="h-4 w-4"></i>Failed</span>@break
          @default<i data-lucide="clock" class="h-3.5 w-3.5"></i>
        @endswitch
      @endif
    </div>
  </div>
</div>
@endif
