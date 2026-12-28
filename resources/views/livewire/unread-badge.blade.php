<span wire:poll.10s class="ml-auto">
  @if($count > 0)
    <span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-wa-green px-1.5 text-[11px] font-bold text-wa-dark" :class="$store.ui.collapsed ? 'lg:absolute lg:right-2 lg:top-1' : ''">{{ $count > 99 ? '99+' : $count }}</span>
  @endif
</span>
