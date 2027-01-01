<div class="relative">
  <x-page-title title="QR codes & links" subtitle="One short link for ads, posts, packaging and visiting cards. People tap or scan it and WhatsApp opens with your message already typed.">
    <button type="button" wire:click="create" class="btn btn-primary"><i data-lucide="plus" class="h-4 w-4"></i> New link</button>
  </x-page-title>

  @if($notice)
    <div class="mb-4 flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><span>{{ $notice }}</span><button type="button" wire:click="$set('notice', null)" class="text-emerald-700/60 hover:text-emerald-900">✕</button></div>
  @endif

  @if($links->isEmpty())
    <div class="card p-10 text-center">
      <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><i data-lucide="qr-code" class="h-7 w-7"></i></div>
      <div class="text-lg font-bold">Make your first link</div>
      <p class="mx-auto mt-1 max-w-lg text-sm text-slate-500">Each link gets a QR code, a short address, a website chat button, and counts of clicks, scans and chats it started.</p>
      <button type="button" wire:click="create" class="btn btn-primary mt-4">Create a link</button>
    </div>
  @else
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
      @foreach($links as $l)
        <div wire:key="link-{{ $l->id }}" class="card flex flex-col p-5 {{ $l->is_active ? '' : 'opacity-60' }}">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0"><button type="button" wire:click="open({{ $l->id }})" class="block max-w-full truncate text-left text-base font-semibold text-slate-900 hover:text-brand-700">{{ $l->name }}</button>
              <div class="mt-0.5 truncate font-mono text-xs text-slate-500">{{ $l->shortUrl() }}</div></div>
            <button type="button" wire:click="toggle({{ $l->id }})" class="badge shrink-0 {{ $l->is_active ? 'badge-emerald' : 'badge-slate' }}" title="Click to switch on or off">{{ $l->is_active ? 'Active' : 'Off' }}</button>
          </div>
          <div class="mt-4 grid grid-cols-4 gap-2 text-center">
            @foreach([['Clicks', $l->clicks_count], ['Scans', $l->scans_count], ['Button', $l->widget_count], ['Chats', $l->chats_count]] as [$label, $n])
              <div class="rounded-lg bg-slate-50 py-2"><div class="text-lg font-bold">{{ number_format($n) }}</div><div class="text-[10px] uppercase tracking-wide text-slate-500">{{ $label }}</div></div>
            @endforeach
          </div>
          <div class="mt-4 flex items-center justify-between border-t pt-3 text-xs">
            <span class="text-slate-400">{{ $l->last_hit_at ? 'Last used '.$l->last_hit_at->diffForHumans() : 'Not used yet' }}</span>
            <span class="flex gap-3"><button type="button" wire:click="open({{ $l->id }})" class="font-semibold text-brand-700 hover:underline">QR and details</button><button type="button" wire:click="edit({{ $l->id }})" class="text-slate-500 hover:text-slate-900">Edit</button></span>
          </div>
        </div>
      @endforeach
    </div>
  @endif

  {{-- ================= side panel: link, QR, website button, numbers ================= --}}
  @if($open)
    <div class="fixed inset-0 z-30 bg-black/30" wire:click="closePanel"></div>
    <aside wire:key="panel-{{ $open->id }}-{{ $tab }}" class="fixed inset-y-0 right-0 z-40 flex w-full max-w-md flex-col bg-white shadow-2xl">
      <div class="flex h-16 shrink-0 items-center justify-between border-b px-5"><div class="truncate font-semibold">{{ $open->name }}</div><button type="button" wire:click="closePanel" class="rounded-full p-2 text-slate-500 hover:bg-slate-100"><i data-lucide="x" class="h-5 w-5"></i></button></div>
      <div class="flex shrink-0 border-b text-sm font-semibold">
        @foreach(['link' => 'Link and QR', 'widget' => 'Website button', 'stats' => 'Numbers'] as $k => $l)
          <button type="button" wire:click="$set('tab', '{{ $k }}')" class="flex-1 border-b-2 px-2 py-3 {{ $tab === $k ? 'border-[#00a884] text-[#008069]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">{{ $l }}</button>
        @endforeach
      </div>
      <div class="thin-scroll min-h-0 flex-1 space-y-5 overflow-y-auto p-5 text-sm">

        @if($tab === 'link')
          @if(! $open->whatsappUrl())<div class="rounded-lg bg-amber-50 p-3 text-xs text-amber-900">No WhatsApp number is set for this link yet. Connect a number or edit the link and type one.</div>@endif
          <div wire:ignore class="mx-auto w-fit rounded-2xl border border-slate-200 p-4"
               x-data="{ url: @js($open->shortUrl('qr')), code: @js($open->code),
                 async init() {
                   if (! window.QRCode) { await new Promise((ok, fail) => { const s = document.createElement('script'); s.src = 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js'; s.onload = ok; s.onerror = fail; document.head.appendChild(s); }); }
                   this.$refs.qr.innerHTML = '';
                   new QRCode(this.$refs.qr, { text: this.url, width: 240, height: 240, colorDark: '#0b141a', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M });
                 },
                 download() { const c = this.$refs.qr.querySelector('canvas'); if (! c) return; const a = document.createElement('a'); a.href = c.toDataURL('image/png'); a.download = 'qr-' + this.code + '.png'; a.click(); } }">
            <div x-ref="qr" class="flex h-[240px] w-[240px] items-center justify-center"></div>
            <button type="button" @click="download()" class="btn btn-secondary mt-3 w-full"><i data-lucide="download" class="h-4 w-4"></i> Download QR (PNG)</button>
          </div>
          <div>
            <label class="label">Short link</label>
            <div class="flex gap-2" x-data="{ copied: false }"><input readonly value="{{ $open->shortUrl() }}" class="input select-all font-mono text-xs"><button type="button" class="btn btn-secondary" @click="navigator.clipboard.writeText('{{ $open->shortUrl() }}'); copied = true; setTimeout(() => copied = false, 1500)" x-text="copied ? 'Copied' : 'Copy'"></button></div>
            <p class="hint">Opens WhatsApp with: <i>{{ \Illuminate\Support\Str::limit(trim((string) $open->message.($open->add_ref ? ' [ref:'.$open->code.']' : '')), 90) ?: 'an empty message' }}</i></p>
          </div>
          <div class="flex items-center justify-between border-t pt-4"><button type="button" wire:click="edit({{ $open->id }})" class="btn btn-secondary btn-sm">Edit</button>
            <button type="button" wire:click="delete({{ $open->id }})" wire:confirm="Delete this link? Every QR code and button that uses it stops working." class="text-xs font-semibold text-red-600 hover:underline">Delete</button></div>
        @endif

        @if($tab === 'widget')
          <p class="text-slate-600">Paste this line on your website, just before <code>&lt;/body&gt;</code>. A WhatsApp button appears in the corner. Every tap is counted.</p>
          @php $snippet = '<script src="'.url('/w/'.$open->code.'.js').'" async></script>'; @endphp
          <div x-data="{ copied: false }"><textarea readonly rows="2" class="input select-all font-mono text-xs">{{ $snippet }}</textarea>
            <button type="button" class="btn btn-secondary btn-sm mt-2" @click="navigator.clipboard.writeText(@js($snippet)); copied = true; setTimeout(() => copied = false, 1500)" x-text="copied ? 'Copied' : 'Copy the code'"></button></div>
          <div>
            <div class="label">Preview</div>
            <div class="relative h-40 overflow-hidden rounded-xl bg-slate-100">
              <div class="absolute bottom-3 {{ $open->widget_position === 'left' ? 'left-3 items-start' : 'right-3 items-end' }} flex flex-col gap-2">
                @if($open->widget_greeting)<div class="max-w-[200px] rounded-xl bg-white px-3 py-2 text-xs shadow">{{ $open->widget_greeting }}</div>@endif
                <div class="flex items-center gap-2 rounded-full px-4 py-2.5 text-sm font-semibold text-white shadow-lg" style="background: {{ $open->widget_color }}"><i data-lucide="message-circle" class="h-4 w-4"></i>{{ $open->widget_text }}</div>
              </div>
            </div>
            <button type="button" wire:click="edit({{ $open->id }})" class="link mt-2 text-xs">Change text, colour, side or delay</button>
          </div>
        @endif

        @if($tab === 'stats')
          <div class="grid grid-cols-2 gap-3">
            @foreach([['Link clicks', $open->clicks_count], ['QR scans', $open->scans_count], ['Website button taps', $open->widget_count], ['Chats started', $open->chats_count]] as [$label, $n])
              <div class="rounded-xl bg-slate-50 p-4"><div class="text-2xl font-bold">{{ number_format($n) }}</div><div class="text-xs text-slate-500">{{ $label }}</div></div>
            @endforeach
          </div>
          <div class="rounded-xl border p-4"><div class="mb-2 text-xs font-semibold text-slate-600">Last 14 days (all visits)</div>
            <div class="flex h-24 items-end gap-1">@foreach($chart as $c)<div class="flex h-full flex-1 flex-col justify-end" title="{{ $c['day'] }}: {{ $c['n'] }}"><div class="rounded-t bg-brand-500/80" style="height: {{ max(3, round($c['n'] / $chartMax * 100)) }}%"></div></div>@endforeach</div></div>
          <p class="hint">"Chats started" counts people who really sent the first message. It needs "Add a tracking code" switched on in the link.</p>
        @endif
      </div>
    </aside>
  @endif

  {{-- ================= create / edit popup ================= --}}
  @if($showForm)
    <div class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/50 p-4" x-data x-on:keydown.escape.window="$wire.set('showForm', false)">
      <form wire:submit="save" class="card my-6 w-full max-w-xl space-y-4 p-6 text-sm">
        <div class="flex items-center justify-between"><h2 class="text-lg font-bold">{{ $editId ? 'Edit link' : 'New link' }}</h2><button type="button" wire:click="$set('showForm', false)" class="rounded p-1 hover:bg-slate-100"><i data-lucide="x" class="h-5 w-5"></i></button></div>
        <div><label class="label">Name (only you see it)</label><input wire:model="name" required autofocus placeholder="Diwali poster" class="input">@error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
        <div class="grid gap-3 sm:grid-cols-2">
          <div><label class="label">WhatsApp number</label><select wire:model="accountId" class="input"><option value="">My first connected number</option>@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }} {{ $a->display_phone }}</option>@endforeach</select></div>
          <div><label class="label">Or type another number</label><input wire:model="phone" placeholder="919876543210" class="input">@error('phone')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
        </div>
        <div><label class="label">Message that appears in WhatsApp</label><textarea wire:model="message" rows="2" class="input"></textarea></div>
        <div class="grid gap-3 sm:grid-cols-2">
          <label class="flex items-center gap-2"><input type="checkbox" wire:model="addRef" class="rounded"> Add a tracking code <span class="text-xs text-slate-400">(counts chats)</span></label>
          <div><input wire:model="tag" placeholder="Tag for people who use it (optional)" class="input"></div>
        </div>
        <div class="rounded-xl bg-slate-50 p-4">
          <div class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Website chat button</div>
          <div class="grid gap-3 sm:grid-cols-2">
            <div><label class="label">Button text</label><input wire:model="widgetText" class="input"></div>
            <div><label class="label">Greeting bubble (optional)</label><input wire:model="widgetGreeting" placeholder="Hi! Need help?" class="input"></div>
            <div><label class="label">Colour</label><div class="flex gap-2"><input type="color" wire:model.live="widgetColor" class="h-10 w-12 cursor-pointer rounded border"><input wire:model="widgetColor" class="input font-mono"></div>@error('widgetColor')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
            <div class="grid grid-cols-2 gap-3"><div><label class="label">Side</label><select wire:model="widgetPosition" class="input"><option value="right">Right</option><option value="left">Left</option></select></div>
              <div><label class="label">Show after (sec)</label><input type="number" min="0" max="60" wire:model="widgetDelay" class="input"></div></div>
          </div>
        </div>
        <button class="btn btn-primary w-full" wire:loading.attr="disabled" wire:target="save">Save</button>
      </form>
    </div>
  @endif
</div>
