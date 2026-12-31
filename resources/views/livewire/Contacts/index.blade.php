@php $tones = ['bg-emerald-100 text-emerald-700', 'bg-sky-100 text-sky-700', 'bg-amber-100 text-amber-700', 'bg-rose-100 text-rose-700', 'bg-violet-100 text-violet-700', 'bg-teal-100 text-teal-700']; @endphp
<div class="relative">
  <x-page-title title="Contacts" subtitle="Everyone who has messaged you, filled a form or was imported. Search, tag and message them from here.">
    <div class="flex flex-wrap gap-2">
      <a href="/contacts/export" data-no-spa class="btn btn-secondary"><i data-lucide="download" class="h-4 w-4"></i> Export</a>
      @if($canWrite)
        <button type="button" wire:click="$set('showImport', true)" class="btn btn-secondary"><i data-lucide="upload" class="h-4 w-4"></i> Import</button>
        <button type="button" wire:click="$set('showAdd', true)" class="btn btn-primary"><i data-lucide="user-plus" class="h-4 w-4"></i> Add contact</button>
      @endif
    </div>
  </x-page-title>

  @if($notice)
    <div class="mb-4 flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><span>{{ $notice }}</span><button type="button" wire:click="$set('notice', null)" class="text-emerald-700/60 hover:text-emerald-900">✕</button></div>
  @endif

  {{-- numbers --}}
  <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
    @foreach([['All contacts', $stats['total'], 'users', ''], ['Can receive offers', $stats['in'], 'badge-check', 'in'], ['Opted out', $stats['out'], 'ban', 'out'], ['New this week', $stats['week'], 'sparkles', '']] as [$label, $n, $icon, $f])
      <button type="button" @if($f !== '')wire:click="$set('optin', '{{ $f }}')"@endif class="card flex items-center gap-3 p-4 text-left {{ $f !== '' ? 'transition hover:border-brand-200' : 'cursor-default' }}">
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><i data-lucide="{{ $icon }}" class="h-5 w-5"></i></span>
        <span><span class="block text-xl font-bold leading-tight">{{ number_format($n) }}</span><span class="text-xs text-slate-500">{{ $label }}</span></span>
      </button>
    @endforeach
  </div>

  {{-- filters --}}
  <div class="card mb-4 flex flex-wrap items-center gap-3 p-3">
    <div class="relative min-w-[14rem] flex-1"><i data-lucide="search" class="absolute left-3 top-2.5 h-4 w-4 text-slate-400"></i>
      <input wire:model.live.debounce.350ms="search" placeholder="Search name, number or email" class="input !pl-9"></div>
    <select wire:model.live="tag" class="input !w-auto"><option value="">All tags</option>@foreach($tags as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select>
    <select wire:model.live="optin" class="input !w-auto"><option value="">Everyone</option><option value="in">Opted in</option><option value="out">Opted out</option></select>
    <select wire:model.live="sort" class="input !w-auto"><option value="new">Newest first</option><option value="name">Name A to Z</option><option value="active">Last message</option></select>
    @if($search !== '' || $tag !== '' || $optin !== '' || $sort !== 'new')<button type="button" wire:click="clearFilters" class="text-xs font-semibold text-brand-700 hover:underline">Clear</button>@endif
    <span wire:loading.delay wire:target="search,tag,optin,sort" class="text-xs text-slate-400">Searching…</span>
  </div>

  {{-- bulk bar --}}
  @if(count($selected))
    <div class="sticky top-0 z-10 mb-3 flex flex-wrap items-center gap-2 rounded-xl bg-wa-dark px-4 py-2.5 text-sm text-white shadow-lg">
      <b>{{ count($selected) }} selected</b>
      @if($canWrite)
        <input wire:model="bulkTag" wire:keydown.enter="bulkAddTag" placeholder="Tag name" class="w-32 rounded-md border-0 bg-white/10 px-2 py-1 text-sm text-white placeholder-white/50 focus:ring-1 focus:ring-wa-green">
        <button type="button" wire:click="bulkAddTag" class="rounded-md bg-white/10 px-2.5 py-1 hover:bg-white/20">Add tag</button>
        <button type="button" wire:click="bulkRemoveTag" class="rounded-md bg-white/10 px-2.5 py-1 hover:bg-white/20">Remove tag</button>
        <button type="button" wire:click="bulkOptIn(true)" class="rounded-md bg-white/10 px-2.5 py-1 hover:bg-white/20">Opt in</button>
        <button type="button" wire:click="bulkOptIn(false)" class="rounded-md bg-white/10 px-2.5 py-1 hover:bg-white/20">Opt out</button>
      @endif
      @if($canAdmin)<button type="button" wire:click="bulkDelete" wire:confirm="Delete the selected contacts and ALL their chats? This cannot be undone." class="rounded-md bg-red-500/80 px-2.5 py-1 hover:bg-red-500">Delete</button>@endif
      <button type="button" wire:click="clearSelection" class="ml-auto text-white/70 hover:text-white">Clear selection</button>
    </div>
  @endif

  {{-- table --}}
  <div class="card overflow-hidden">
    <div class="overflow-x-auto">
      <table class="tbl">
        <thead><tr>
          <th class="w-10"><input type="checkbox" wire:click="toggleSelectPage" @checked($contacts->count() && collect($contacts->pluck('id'))->every(fn ($id) => in_array((string) $id, $selected))) class="rounded"></th>
          <th>Contact</th><th>Tags</th><th>Source</th><th>Offers</th><th>Last message</th><th></th>
        </tr></thead>
        <tbody>
        @forelse($contacts as $c)
          <tr wire:key="contact-{{ $c->id }}" class="{{ $openId === $c->id ? 'bg-brand-50/50' : '' }}">
            <td><input type="checkbox" wire:model.live="selected" value="{{ $c->id }}" class="rounded"></td>
            <td><button type="button" wire:click="open({{ $c->id }})" class="flex items-center gap-3 text-left">
              <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-semibold {{ $tones[$c->id % 6] }}">{{ strtoupper(mb_substr($c->label(), 0, 1)) }}</span>
              <span><span class="block font-medium text-slate-900">{{ $c->label() }}</span><span class="block text-xs text-slate-500">+{{ $c->wa_id }}@if($c->email) · {{ $c->email }}@endif</span></span></button></td>
            <td><div class="flex max-w-[14rem] flex-wrap gap-1">@foreach($c->tags->take(3) as $t)<x-badge>{{ $t->name }}</x-badge>@endforeach @if($c->tags->count() > 3)<span class="text-xs text-slate-400">+{{ $c->tags->count() - 3 }}</span>@endif</div></td>
            <td class="text-xs text-slate-500">{{ str_replace('_', ' ', $c->source ?: 'manual') }}</td>
            <td>@if($c->opted_in)<x-badge color="emerald">Opted in</x-badge>@else<x-badge color="red">Opted out</x-badge>@endif</td>
            <td class="whitespace-nowrap text-xs text-slate-500">{{ $c->last_message_at?->diffForHumans() ?? '-' }}</td>
            <td class="whitespace-nowrap text-right">
              @if($canWrite)<button type="button" wire:click="startChat({{ $c->id }})" wire:loading.attr="disabled" class="rounded-lg p-2 text-brand-700 hover:bg-brand-50" title="Open chat"><i data-lucide="message-circle" class="h-4 w-4"></i></button>@endif
              <button type="button" wire:click="open({{ $c->id }})" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100" title="Details"><i data-lucide="panel-right-open" class="h-4 w-4"></i></button>
            </td>
          </tr>
        @empty
          <tr><td colspan="7"><x-empty icon="users" title="{{ $search !== '' || $tag !== '' || $optin !== '' ? 'No contact matches these filters' : 'No contacts yet' }}" text="Contacts appear when someone messages you. You can also add or import them."></x-empty></td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
    @if($contacts->hasPages())<div class="border-t px-4 py-3">{{ $contacts->links() }}</div>@endif
  </div>

  {{-- ================= side panel ================= --}}
  @if($panel)
    <div class="fixed inset-0 z-30 bg-black/30" wire:click="closePanel"></div>
    <aside wire:key="panel-{{ $panel->id }}" class="fixed inset-y-0 right-0 z-40 flex w-full max-w-md flex-col bg-white shadow-2xl">
      <div class="flex h-16 shrink-0 items-center justify-between border-b px-5"><div class="font-semibold">Contact</div><button type="button" wire:click="closePanel" class="rounded-full p-2 text-slate-500 hover:bg-slate-100"><i data-lucide="x" class="h-5 w-5"></i></button></div>
      <div class="thin-scroll min-h-0 flex-1 space-y-5 overflow-y-auto p-5 text-sm">
        <div class="text-center">
          <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full text-3xl font-semibold {{ $tones[$panel->id % 6] }}">{{ strtoupper(mb_substr($panel->label(), 0, 1)) }}</div>
          <div class="mt-2 text-base font-semibold">{{ $panel->label() }}</div><div class="text-xs text-slate-500">+{{ $panel->wa_id }} · added {{ $panel->created_at->format('d M Y') }}</div>
        </div>

        @if($canWrite)
        <div class="flex gap-2">
          @if($accounts->count() > 1)<select wire:model="chatAccount" class="input !w-auto">@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>@endif
          <button type="button" wire:click="startChat({{ $panel->id }})" wire:loading.attr="disabled" class="btn btn-primary flex-1"><i data-lucide="message-circle" class="h-4 w-4"></i> Open chat</button>
        </div>
        @endif

        <div class="space-y-3">
          <div><label class="label">Name</label><input wire:model.blur="cName" class="input" @disabled(! $canWrite)></div>
          <div><label class="label">Email</label><input wire:model.blur="cEmail" type="email" class="input" @disabled(! $canWrite)>@error('cEmail')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
          <div><label class="label">Notes</label><textarea wire:model.blur="cNotes" rows="3" class="input" placeholder="Anything your team should remember" @disabled(! $canWrite)></textarea></div>
          <label class="flex items-center gap-2"><input type="checkbox" wire:model.live="cOptedIn" class="rounded" @disabled(! $canWrite)> Can receive marketing messages</label>
        </div>

        <div>
          <div class="label">Tags</div>
          <div class="flex flex-wrap gap-1.5">@forelse($panel->tags as $t)<span wire:key="ptag-{{ $t->id }}" class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700">{{ $t->name }}@if($canWrite)<button type="button" wire:click="removeTag({{ $t->id }})" class="text-brand-700/60 hover:text-red-600">✕</button>@endif</span>@empty<span class="text-xs text-slate-400">No tags</span>@endforelse</div>
          @if($canWrite)<input wire:model="newTag" wire:keydown.enter="addTag" placeholder="Add a tag and press Enter" class="input mt-2">@endif
        </div>

        <div>
          <div class="label">Extra details</div>
          @foreach($panel->custom_fields ?? [] as $k => $v)
            <div wire:key="pcf-{{ $k }}" class="mb-1 flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-1.5 text-xs"><span class="min-w-0 truncate"><b>{{ str_replace('_', ' ', $k) }}:</b> {{ $v }}</span>@if($canWrite)<button type="button" wire:click="removeField('{{ $k }}')" class="text-slate-400 hover:text-red-600">✕</button>@endif</div>
          @endforeach
          @if($canWrite)
            <div class="mt-2 grid grid-cols-2 gap-2"><input wire:model="fieldKey" placeholder="e.g. city" class="input"><input wire:model="fieldValue" wire:keydown.enter="addField" placeholder="value" class="input"></div>
            <button type="button" wire:click="addField" class="link mt-1 text-xs">+ Add detail</button>
          @endif
        </div>

        <div>
          <div class="label">Chats</div>
          @forelse($panel->conversations as $conv)
            <a href="/inbox/{{ $conv->id }}" class="mb-1 flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-xs hover:bg-slate-50"><span>{{ $conv->account->name ?? 'Number' }} · {{ $conv->status->label() }}</span><span class="text-slate-400">{{ ($conv->last_message_at ?? $conv->created_at)->diffForHumans() }}</span></a>
          @empty<p class="text-xs text-slate-400">No chat yet.</p>@endforelse
        </div>

        @if($canAdmin)<div class="border-t pt-4"><button type="button" wire:click="deleteContact" wire:confirm="Delete this contact and ALL their chats? This cannot be undone." class="text-xs font-semibold text-red-600 hover:underline">Delete contact</button></div>@endif
      </div>
    </aside>
  @endif

  {{-- ================= add popup ================= --}}
  @if($showAdd)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" x-data x-on:keydown.escape.window="$wire.set('showAdd', false)">
      <form wire:submit="addContact" class="card w-full max-w-md space-y-4 p-6">
        <div class="flex items-center justify-between"><h2 class="text-lg font-bold">Add a contact</h2><button type="button" wire:click="$set('showAdd', false)" class="rounded p-1 hover:bg-slate-100"><i data-lucide="x" class="h-5 w-5"></i></button></div>
        <div><label class="label">Phone number (with country code)</label><input wire:model="addPhone" required autofocus placeholder="919876543210" class="input">@error('addPhone')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror<p class="hint">A number without a country code gets your default one.</p></div>
        <div class="grid grid-cols-2 gap-3"><div><label class="label">Name</label><input wire:model="addName" class="input"></div><div><label class="label">Email</label><input wire:model="addEmail" type="email" class="input">@error('addEmail')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div></div>
        <div><label class="label">Tags (comma separated)</label><input wire:model="addTags" placeholder="vip, ahmedabad" class="input"></div>
        <button class="btn btn-primary w-full" wire:loading.attr="disabled" wire:target="addContact">Save contact</button>
      </form>
    </div>
  @endif

  {{-- ================= import popup ================= --}}
  @if($showImport)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" x-data x-on:keydown.escape.window="$wire.set('showImport', false)">
      <form wire:submit="importContacts" class="card w-full max-w-lg space-y-4 p-6">
        <div class="flex items-center justify-between"><h2 class="text-lg font-bold">Import contacts</h2><button type="button" wire:click="$set('showImport', false)" class="rounded p-1 hover:bg-slate-100"><i data-lucide="x" class="h-5 w-5"></i></button></div>
        <p class="text-slate-600">Upload a CSV file. The first row must have the column names. Only <code>phone</code> is required; <code>name</code>, <code>email</code> and <code>tags</code> (several tags separated by <code>|</code>) are optional.</p>
        <pre class="overflow-x-auto rounded-lg bg-slate-50 p-3 text-xs">phone,name,email,tags
919876543210,Ravi Patel,ravi@example.com,vip|ahmedabad
919812345678,Meena Shah,,new</pre>
        <div><input type="file" wire:model="importFile" accept=".csv,.txt" class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:font-semibold file:text-brand-700">
          <div wire:loading wire:target="importFile" class="mt-1 text-xs text-brand-700">Uploading…</div>
          @error('importFile')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
        <p class="rounded-lg bg-amber-50 p-3 text-xs text-amber-900">Only import people who agreed to hear from you. Numbers already in your list are updated, not duplicated.</p>
        <button class="btn btn-primary w-full" wire:loading.attr="disabled" wire:target="importContacts,importFile" @disabled(! $importFile)>Import</button>
      </form>
    </div>
  @endif
</div>
