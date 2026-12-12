@php $out = $m->isOutgoing(); $hasFile = ! empty($m->payload['id']); @endphp
<div class="mb-2 flex {{ $out ? 'justify-end' : 'justify-start' }}" data-id="{{ $m->id }}">
  <div class="max-w-[78%] rounded-2xl px-3.5 py-2 text-sm shadow-sm {{ $out ? 'rounded-br-md bg-brand-100 text-slate-900' : 'rounded-bl-md bg-white' }}">
    @if($hasFile && $m->type->value === 'image')<a href="/media/{{ $m->id }}" target="_blank"><img src="/media/{{ $m->id }}" class="mb-1 max-h-60 rounded-lg" loading="lazy"></a>
    @elseif($hasFile)<a href="/media/{{ $m->id }}" target="_blank" class="mb-1 flex items-center gap-1 font-medium text-brand-700 underline"><i data-lucide="paperclip" class="h-3.5 w-3.5"></i>{{ $m->type->label() }}</a>
    @elseif(! empty($m->payload['url']))<a href="{{ $m->payload['url'] }}" target="_blank" class="mb-1 flex items-center gap-1 font-medium text-brand-700 underline"><i data-lucide="paperclip" class="h-3.5 w-3.5"></i>{{ $m->payload['filename'] ?? $m->type->label() }}</a>@endif
    @if($m->type->value === 'template')<div class="mb-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-500">Template · {{ $m->payload['template'] ?? '' }}</div>@endif
    <div class="whitespace-pre-wrap break-words">{{ $m->body }}</div>
    <div class="mt-1 flex items-center justify-end gap-2 text-[10px] text-slate-500">
      @if($out && $m->source->value !== 'user')<span class="rounded bg-white/60 px-1">{{ $m->source->label() }}</span>@endif
      <span>{{ $m->created_at->format('H:i') }}</span>
      @if($out)<span class="{{ $m->status->value === 'failed' ? 'font-semibold text-red-600' : ($m->status->value === 'read' ? 'text-blue-600' : '') }}" title="{{ $m->error }}">{{ $m->status->value === 'failed' ? 'Failed' : $m->status->ticks() }}</span>@endif
    </div>
  </div>
</div>
