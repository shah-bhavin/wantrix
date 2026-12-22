@php
  $out = $m->isOutgoing();
  $gone = $m->isDeleted();                                   // the customer deleted it for everyone
  $hasFile = ! empty($m->payload['id']) && ! $gone && $m->type->hasMediaFile();
@endphp
@if($m->type->value === 'system')
  {{-- small notice in the middle (edited message, unsupported content...) --}}
  <div class="my-2 flex justify-center" data-id="{{ $m->id }}">
    <span class="max-w-[85%] rounded-lg bg-[#fff5c4] px-3 py-1.5 text-center text-xs text-[#54656f] shadow-sm">{{ $m->body }}</span>
  </div>
@else
<div class="mb-1.5 flex {{ $out ? 'justify-end' : 'justify-start' }}" data-id="{{ $m->id }}">
  <div class="relative max-w-[88%] rounded-lg px-2.5 pb-1 pt-1.5 text-[14.2px] leading-snug text-[#111b21] shadow-[0_1px_.5px_rgba(11,20,26,.13)] sm:max-w-[68%] {{ $out ? 'bubble-out rounded-tr-none bg-wa-out' : 'bubble-in rounded-tl-none bg-white' }}">
    @if($gone)
      <div class="flex items-center gap-1.5 pr-14 italic text-slate-500"><i data-lucide="ban" class="h-3.5 w-3.5"></i> This message was deleted</div>
    @else
      @if($hasFile && $m->type->value === 'image')<a href="/media/{{ $m->id }}" target="_blank"><img src="/media/{{ $m->id }}" class="mb-1 max-h-72 rounded-md" loading="lazy"></a>
      @elseif($hasFile)<a href="/media/{{ $m->id }}" target="_blank" class="mb-1 flex items-center gap-2 rounded-md bg-black/5 px-3 py-2 font-medium text-brand-700"><i data-lucide="file-down" class="h-4 w-4"></i>{{ $m->type->label() }}</a>
      @elseif(! empty($m->payload['url']))<a href="{{ $m->payload['url'] }}" target="_blank" class="mb-1 flex items-center gap-2 rounded-md bg-black/5 px-3 py-2 font-medium text-brand-700"><i data-lucide="paperclip" class="h-4 w-4"></i>{{ $m->payload['filename'] ?? $m->type->label() }}</a>@endif
      @if($m->type->value === 'template')<div class="mb-0.5 text-[10px] font-bold uppercase tracking-wide text-brand-700">Template · {{ $m->payload['template'] ?? '' }}</div>@endif
      @if($m->type->value === 'interactive' && $out)<div class="mb-0.5 text-[10px] font-bold uppercase tracking-wide text-brand-700">Buttons / list</div>@endif
      <div class="whitespace-pre-wrap break-words pr-14">{{ $m->body }}</div>
    @endif
    <div class="-mt-3 flex items-center justify-end gap-1 text-[11px] text-[#667781]">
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
