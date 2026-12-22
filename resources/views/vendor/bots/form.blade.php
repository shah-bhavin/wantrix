@extends('layouts.app')
@section('title', 'Chatbot')
@section('content')
@php
  $init = ['trigger' => $flow->trigger->value, 'nodes' => collect($flow->nodes ?? [])->map(fn ($n) => $n + ['varsText' => implode("\n", $n['vars'] ?? [])])->values()];
@endphp
<x-page-title :title="($flow->exists ? 'Edit' : 'New').' chatbot'" subtitle="The first step starts the chatbot. Every step says where to go next." />

<form method="POST" action="{{ $flow->exists ? '/bots/'.$flow->id : '/bots' }}" x-data="botBuilder(@js($init))" class="space-y-6 text-sm">
  @csrf @if($flow->exists) @method('PUT') @endif

  <div class="card max-w-4xl space-y-4 p-6">
    <div class="font-semibold">When does it start?</div>
    <div class="grid gap-4 sm:grid-cols-2">
      <div><label class="label">Name</label><input name="name" required value="{{ old('name', $flow->name) }}" class="input"></div>
      <div><label class="label">Starts when…</label>
        <select name="trigger" x-model="trigger" class="input">@foreach(\App\Enums\BotTrigger::cases() as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach</select></div>
    </div>
    <div x-show="trigger === 'keyword'" class="grid gap-4 sm:grid-cols-3">
      <div class="sm:col-span-2"><label class="label">Keywords (one per line)</label><textarea name="keywords" rows="3" class="input" placeholder="hi&#10;hello&#10;menu">{{ old('keywords', implode("\n", $flow->keywords ?? [])) }}</textarea></div>
      <div><label class="label">Match</label><select name="match" class="input">@foreach(['contains' => 'contains the keyword', 'exact' => 'is exactly the keyword', 'starts_with' => 'starts with the keyword'] as $k => $l)<option value="{{ $k }}" @selected(($flow->match ?? 'contains') === $k)>{{ $l }}</option>@endforeach</select></div>
    </div>
    <p x-show="trigger === 'default'" class="hint">Runs when nothing else matched, at most once every 12 hours per chat.</p>
  </div>

  <div class="max-w-4xl space-y-3">
    <div class="flex items-center justify-between"><div class="text-base font-semibold">Steps</div><div class="text-xs text-slate-500" x-text="nodes.length + ' step(s)'"></div></div>

    <template x-for="(n, i) in nodes" :key="n.id">
      <div class="card overflow-hidden">
        <div class="flex items-center justify-between gap-2 border-b bg-slate-50 px-4 py-2.5">
          <div class="flex items-center gap-2">
            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-600 text-xs font-bold text-white" x-text="i + 1"></span>
            <span class="font-mono text-xs text-slate-400" x-text="n.id"></span>
            <span x-show="i === 0" class="badge badge-emerald">Start</span>
            <select x-model="n.type" @change="reshape(n)" class="input !w-auto !py-1 text-xs">
              <template x-for="(label, key) in TYPES" :key="key"><option :value="key" x-text="label"></option></template>
            </select>
          </div>
          <div class="flex items-center gap-1">
            <button type="button" @click="move(i, -1)" class="rounded p-1.5 text-slate-500 hover:bg-slate-200" title="Move up"><i data-lucide="arrow-up" class="h-4 w-4"></i></button>
            <button type="button" @click="move(i, 1)" class="rounded p-1.5 text-slate-500 hover:bg-slate-200" title="Move down"><i data-lucide="arrow-down" class="h-4 w-4"></i></button>
            <button type="button" @click="remove(i)" class="rounded p-1.5 text-red-500 hover:bg-red-50" title="Delete step"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
          </div>
        </div>

        <div class="space-y-3 p-4">
          {{-- message text (most steps) --}}
          <div x-show="['message','buttons','list','question','handoff'].includes(n.type)">
            <label class="label" x-text="n.type === 'question' ? 'Question to ask' : 'Message'"></label>
            <textarea x-model="n.text" rows="2" class="input" placeholder="Use {{ '{{' }}first_name}}, {{ '{{' }}phone}} or any saved answer like {{ '{{' }}city}}"></textarea>
          </div>

          {{-- buttons --}}
          <div x-show="n.type === 'buttons'" class="space-y-2">
            <input x-model="n.footer" placeholder="Small footer text (optional)" class="input">
            <div class="label">Buttons (max 3, title up to 20 characters)</div>
            <template x-for="(o, k) in n.options" :key="k">
              <div class="flex gap-2"><input x-model="o.title" maxlength="20" placeholder="Button title" class="input">
                <select x-model="o.goto" class="input !w-56"><option value="">then end the chatbot</option><template x-for="t in nodes" :key="t.id"><option :value="t.id" x-text="label(t)"></option></template></select>
                <button type="button" @click="n.options.splice(k, 1)" class="px-2 text-red-500">✕</button></div>
            </template>
            <button type="button" x-show="n.options.length < 3" @click="n.options.push({title: '', goto: ''})" class="link text-xs">+ Add button</button>
          </div>

          {{-- list --}}
          <div x-show="n.type === 'list'" class="space-y-2">
            <input x-model="n.button" maxlength="20" placeholder="Menu button label, e.g. View options" class="input">
            <div class="label">Rows (max 10, title up to 24 characters)</div>
            <template x-for="(o, k) in n.options" :key="k">
              <div class="grid gap-2 sm:grid-cols-[1fr_1fr_14rem_auto]"><input x-model="o.title" maxlength="24" placeholder="Row title" class="input"><input x-model="o.description" maxlength="72" placeholder="Short description (optional)" class="input">
                <select x-model="o.goto" class="input"><option value="">then end the chatbot</option><template x-for="t in nodes" :key="t.id"><option :value="t.id" x-text="label(t)"></option></template></select>
                <button type="button" @click="n.options.splice(k, 1)" class="px-2 text-red-500">✕</button></div>
            </template>
            <button type="button" x-show="n.options.length < 10" @click="n.options.push({title: '', description: '', goto: ''})" class="link text-xs">+ Add row</button>
          </div>

          {{-- question --}}
          <div x-show="n.type === 'question'" class="grid gap-3 sm:grid-cols-4">
            <div><label class="label">Save answer as</label><input x-model="n.var" placeholder="city" class="input font-mono"><p class="hint">small letters, no spaces</p></div>
            <div><label class="label">Accept</label><select x-model="n.validate" class="input"><option value="text">any text</option><option value="number">a number</option><option value="email">an email</option><option value="phone">a phone number</option></select></div>
            <div><label class="label">Also save on contact</label><select x-model="n.save_to" class="input"><option value="">no</option><option value="name">as name</option><option value="email">as email</option><option value="custom">as custom field</option></select></div>
            <div><label class="label">If the answer is wrong, say</label><input x-model="n.error_text" placeholder="Please enter a valid number" class="input"></div>
          </div>

          {{-- condition --}}
          <div x-show="n.type === 'condition'" class="grid gap-3 sm:grid-cols-4">
            <div><label class="label">Saved answer / name / phone</label><input x-model="n.var" placeholder="city" class="input font-mono"></div>
            <div><label class="label">Is</label><select x-model="n.op" class="input"><option value="equals">equal to</option><option value="not_equals">not equal to</option><option value="contains">containing</option><option value="greater">greater than</option><option value="less">less than</option><option value="filled">filled</option><option value="empty">empty</option></select></div>
            <div><label class="label">Value</label><input x-model="n.value" class="input"></div>
            <div></div>
            <div class="sm:col-span-2"><label class="label">If yes, go to</label><select x-model="n.yes" class="input"><option value="">end the chatbot</option><template x-for="t in nodes" :key="t.id"><option :value="t.id" x-text="label(t)"></option></template></select></div>
            <div class="sm:col-span-2"><label class="label">If no, go to</label><select x-model="n.no" class="input"><option value="">end the chatbot</option><template x-for="t in nodes" :key="t.id"><option :value="t.id" x-text="label(t)"></option></template></select></div>
          </div>

          <div x-show="n.type === 'tag'"><label class="label">Tag name</label><input x-model="n.tag" class="input"></div>
          <div x-show="n.type === 'assign'"><label class="label">Assign the chat to</label><select x-model.number="n.user_id" class="input"><option value="">Nobody</option><template x-for="u in TEAM" :key="u.id"><option :value="u.id" x-text="u.name"></option></template></select></div>
          <div x-show="n.type === 'template'" class="space-y-2"><label class="label">Approved template</label>
            <select x-model.number="n.template_id" class="input"><option value="">Choose…</option><template x-for="t in TPL" :key="t.id"><option :value="t.id" x-text="t.name"></option></template></select>
            <textarea x-model="n.varsText" rows="2" placeholder="Variables, one per line" class="input font-mono text-xs"></textarea></div>
          <div x-show="n.type === 'webhook'"><label class="label">URL that receives the customer's answers</label><input x-model="n.url" placeholder="https://" class="input"></div>

          {{-- next step --}}
          <div x-show="['message','question','tag','assign','template','webhook'].includes(n.type)">
            <label class="label">Then go to</label>
            <select x-model="n.next" class="input sm:max-w-xs"><option value="">end the chatbot</option><template x-for="t in nodes" :key="t.id"><option :value="t.id" x-text="label(t)"></option></template></select>
          </div>
          <p x-show="n.type === 'handoff'" class="hint">The chat is marked "Needs a person" and the bot stops for this customer.</p>
        </div>
      </div>
    </template>

    <div class="flex flex-wrap items-center gap-2">
      <select x-model="newType" class="input !w-auto"><template x-for="(label, key) in TYPES" :key="key"><option :value="key" x-text="label"></option></template></select>
      <button type="button" @click="add()" class="btn btn-secondary"><i data-lucide="plus" class="h-4 w-4"></i> Add step</button>
    </div>
  </div>

  <input type="hidden" name="nodes" :value="out()">
  <div class="flex gap-2"><button class="btn btn-primary">Save chatbot</button><a href="/bots" class="btn btn-secondary">Cancel</a></div>
</form>

<script>
  const TYPES = @js($nodeTypes), TPL = @js($templates), TEAM = @js($team);

  function botBuilder(init) {
    const fix = (n) => ({...n, next: n.next ?? '', yes: n.yes ?? '', no: n.no ?? '', footer: n.footer ?? '', button: n.button ?? 'Choose',
      options: (n.options || []).map(o => ({...o, goto: o.goto ?? '', description: o.description ?? ''}))});
    return {
      trigger: init.trigger, nodes: init.nodes.map(fix), newType: 'message',
      nextId() { let m = 0; this.nodes.forEach(n => { m = Math.max(m, parseInt(String(n.id).replace(/\D/g, '')) || 0); }); return 'n' + (m + 1); },
      blank(type) {
        const n = {id: this.nextId(), type, text: '', next: '', yes: '', no: '', footer: '', button: 'Choose', options: [], var: '', validate: 'text', save_to: '', error_text: '', op: 'equals', value: '', tag: '', user_id: '', template_id: '', varsText: '', url: ''};
        if (type === 'buttons') n.options = [{title: '', goto: ''}];
        if (type === 'list') n.options = [{title: '', description: '', goto: ''}];
        return n;
      },
      add() { const n = this.blank(this.newType); const prev = this.nodes[this.nodes.length - 1]; this.nodes.push(n);
        if (prev && ['message','question','tag','assign','template','webhook'].includes(prev.type) && !prev.next) prev.next = n.id;   // link the previous step to this one
        this.$nextTick(() => lucide.createIcons()); },
      reshape(n) { if (['buttons','list'].includes(n.type) && !n.options.length) n.options = [{title: '', description: '', goto: ''}]; },
      remove(i) { this.nodes.splice(i, 1); },
      move(i, d) { const j = i + d; if (j < 0 || j >= this.nodes.length) return; [this.nodes[i], this.nodes[j]] = [this.nodes[j], this.nodes[i]]; },
      label(n) { return n.id + ' · ' + (TYPES[n.type] || n.type).split(' ').slice(0, 3).join(' ') + (n.text ? ': ' + n.text.slice(0, 22) : ''); },
      out() { return JSON.stringify(this.nodes); },
    };
  }
</script>
@endsection
