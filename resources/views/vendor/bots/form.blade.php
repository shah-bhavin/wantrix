@extends('layouts.app')
@section('title', 'Chatbot')
@section('content')
@php
  $init = ['trigger' => $flow->trigger->value,
    'nodes' => collect($flow->nodes ?? [])->map(fn ($n) => $n + [
      'varsText' => implode("\n", $n['vars'] ?? []),
      'mapText' => collect($n['map'] ?? [])->map(fn ($r) => $r['var'].' = '.$r['path'])->implode("\n"),
    ])->values()];
  $set = $flow->settings ?? [];
@endphp
<x-page-title :title="($flow->exists ? 'Edit' : 'New').' chatbot'" subtitle="The first step starts the chatbot. Every step says where to go next. Use the preview on the right to try it." />

<form method="POST" action="{{ $flow->exists ? '/bots/'.$flow->id : '/bots' }}" x-data="botBuilder(@js($init))" class="text-sm">
  @csrf @if($flow->exists) @method('PUT') @endif
  <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">

  <div class="space-y-6">
    <div class="card space-y-4 p-6">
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
      <div x-show="trigger === 'outside_hours'" class="grid gap-4 sm:grid-cols-3">
        <div><label class="label">We open at</label><input type="time" name="start" value="{{ $set['start'] ?? '09:00' }}" class="input"></div>
        <div><label class="label">We close at</label><input type="time" name="end" value="{{ $set['end'] ?? '18:00' }}" class="input"></div>
        <p class="hint self-end">Runs when a message arrives outside these hours, once every 6 hours per chat.</p>
      </div>
      <p x-show="trigger === 'default'" class="hint">Runs when nothing else matched, at most once every 12 hours per chat.</p>
      <details class="rounded-lg bg-slate-50 p-3"><summary class="cursor-pointer text-xs font-semibold text-slate-600">Advanced: if the customer stops answering</summary>
        <div class="mt-3 grid gap-4 sm:grid-cols-3">
          <div><label class="label">After how many minutes? (0 = never)</label><input type="number" min="0" max="1440" name="timeout_minutes" value="{{ $set['timeout_minutes'] ?? 0 }}" class="input"></div>
          <div class="sm:col-span-2"><label class="label">Then send this message (optional)</label><input name="timeout_text" value="{{ $set['timeout_text'] ?? '' }}" placeholder="No problem. Message us any time to continue." class="input"></div>
        </div></details>
    </div>

    <div class="space-y-3">
      <div class="flex items-center justify-between"><div class="text-base font-semibold">Steps</div><div class="text-xs text-slate-500" x-text="nodes.length + ' step(s)'"></div></div>

      <template x-for="(n, i) in nodes" :key="n.id">
        <div class="card overflow-hidden">
          <div class="flex items-center justify-between gap-2 border-b bg-slate-50 px-4 py-2.5">
            <div class="flex items-center gap-2">
              <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-600 text-xs font-bold text-white" x-text="i + 1"></span>
              <span class="font-mono text-xs text-slate-400" x-text="n.id"></span>
              <span x-show="i === 0" class="badge badge-emerald">Start</span>
              <select x-model="n.type" @change="reshape(n)" class="input !w-auto !py-1 text-xs"><template x-for="(label, key) in TYPES" :key="key"><option :value="key" x-text="label"></option></template></select>
            </div>
            <div class="flex items-center gap-1">
              <button type="button" @click="move(i, -1)" class="rounded p-1.5 text-slate-500 hover:bg-slate-200" title="Move up"><i data-lucide="arrow-up" class="h-4 w-4"></i></button>
              <button type="button" @click="move(i, 1)" class="rounded p-1.5 text-slate-500 hover:bg-slate-200" title="Move down"><i data-lucide="arrow-down" class="h-4 w-4"></i></button>
              <button type="button" @click="remove(i)" class="rounded p-1.5 text-red-500 hover:bg-red-50" title="Delete step"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
            </div>
          </div>

          <div class="space-y-3 p-4">
            <div x-show="['message','buttons','list','question','handoff'].includes(n.type)">
              <label class="label" x-text="n.type === 'question' ? 'Question to ask' : 'Message'"></label>
              <textarea x-model="n.text" rows="2" class="input" placeholder="Use {{ '{{' }}first_name}}, {{ '{{' }}phone}} or any saved answer like {{ '{{' }}city}}"></textarea>
            </div>

            {{-- image / video / document --}}
            <div x-show="n.type === 'media'" class="grid gap-3 sm:grid-cols-4">
              <div><label class="label">Type</label><select x-model="n.media_type" class="input"><option value="image">Image</option><option value="video">Video</option><option value="document">Document (PDF...)</option><option value="audio">Audio</option></select></div>
              <div class="sm:col-span-3"><label class="label">Public link to the file (https://)</label><input x-model="n.url" placeholder="https://example.com/brochure.pdf" class="input"></div>
              <div class="sm:col-span-3"><label class="label">Caption (optional)</label><input x-model="n.caption" class="input"></div>
              <div x-show="n.media_type === 'document'"><label class="label">File name</label><input x-model="n.filename" placeholder="brochure.pdf" class="input"></div>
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
              <div><label class="label">Accept</label><select x-model="n.validate" class="input"><option value="text">any text</option><option value="number">a number</option><option value="email">an email</option><option value="phone">a phone number</option><option value="date">a date</option></select></div>
              <div><label class="label">Also save on contact</label><select x-model="n.save_to" class="input"><option value="">no</option><option value="name">as name</option><option value="email">as email</option><option value="custom">as custom field</option></select></div>
              <div><label class="label">If the answer is wrong, say</label><input x-model="n.error_text" placeholder="Please enter a valid number" class="input"></div>
            </div>

            {{-- set a value --}}
            <div x-show="n.type === 'set'" class="grid gap-3 sm:grid-cols-3">
              <div><label class="label">Variable name</label><input x-model="n.var" placeholder="summary" class="input font-mono"></div>
              <div class="sm:col-span-2"><label class="label">Value</label><input x-model="n.value" placeholder="{{ '{{' }}last_choice}} on {{ '{{' }}date}}" class="input"></div>
              <div><label class="label">Also save on contact</label><select x-model="n.save_to" class="input"><option value="">no</option><option value="name">as name</option><option value="email">as email</option><option value="custom">as custom field</option></select></div>
            </div>

            {{-- API call --}}
            <div x-show="n.type === 'api'" class="space-y-3">
              <div class="grid gap-3 sm:grid-cols-4">
                <div><label class="label">Method</label><select x-model="n.method" class="input"><option>GET</option><option>POST</option></select></div>
                <div class="sm:col-span-3"><label class="label">URL (you can use saved answers)</label><input x-model="n.url" placeholder="https://example.com/api/orders/{{ '{{' }}order_id}}" class="input"></div>
                <div><label class="label">Header name (optional)</label><input x-model="n.header_name" placeholder="Authorization" class="input"></div>
                <div class="sm:col-span-3"><label class="label">Header value</label><input x-model="n.header_value" placeholder="Bearer YOUR_KEY" class="input"></div>
              </div>
              <div x-show="n.method === 'POST'"><label class="label">JSON body</label><textarea x-model="n.body" rows="2" class="input font-mono text-xs" placeholder='{"order": "{{ '{{' }}order_id}}"}'></textarea></div>
              <div><label class="label">Save parts of the answer (one per line:  variable = path.in.the.answer)</label>
                <textarea x-model="n.mapText" rows="2" class="input font-mono text-xs" placeholder="order_status = data.status&#10;eta = data.eta"></textarea>
                <p class="hint">Then use them in later messages, for example {{ '{{' }}order_status}}.</p></div>
              <div><label class="label">If the call fails, go to</label><select x-model="n.error_next" class="input sm:max-w-xs"><option value="">end the chatbot</option><template x-for="t in nodes" :key="t.id"><option :value="t.id" x-text="label(t)"></option></template></select></div>
            </div>

            <div x-show="n.type === 'delay'" class="flex items-center gap-2">Wait <input type="number" min="1" max="1440" x-model.number="n.minutes" class="input !w-24"> minutes, then continue <span class="text-xs text-slate-500">(free text only works while the 24-hour window is open)</span></div>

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
            <div x-show="n.type === 'goto'"><label class="label">Continue in this chatbot</label><select x-model.number="n.flow_id" class="input sm:max-w-xs"><option value="">Choose…</option><template x-for="f in FLOWS" :key="f.id"><option :value="f.id" x-text="f.name"></option></template></select></div>

            <div x-show="['message','media','question','set','api','delay','tag','assign','template','webhook'].includes(n.type)">
              <label class="label" x-text="n.type === 'api' ? 'If it works, go to' : 'Then go to'"></label>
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
  </div>

  {{-- ================= PREVIEW: try the chatbot here, nothing is sent to WhatsApp ================= --}}
  <aside class="xl:sticky xl:top-2 self-start">
    <div class="overflow-hidden rounded-[1.6rem] border-[6px] border-slate-800 bg-white shadow-xl">
      <div class="flex items-center justify-between bg-[#008069] px-4 py-3 text-white"><div class="flex items-center gap-2"><span class="flex h-8 w-8 items-center justify-center rounded-full bg-white/20"><i data-lucide="bot" class="h-4 w-4"></i></span><div class="text-sm font-semibold leading-tight">Preview<div class="text-[10px] font-normal opacity-80">nothing is sent</div></div></div>
        <button type="button" @click="simStart()" class="rounded-lg bg-white/20 px-3 py-1 text-xs font-semibold hover:bg-white/30" x-text="sim.on ? 'Restart' : 'Start'"></button></div>
      <div x-ref="simBox" class="wa-wallpaper h-[26rem] space-y-2 overflow-y-auto p-3 text-[13px]">
        <p x-show="! sim.on" class="mt-16 text-center text-xs text-slate-500">Press Start and chat with your chatbot as a customer.</p>
        <template x-for="(m, i) in sim.log" :key="i">
          <div>
            <div x-show="m.kind === 'bot'" class="flex"><div class="max-w-[85%] whitespace-pre-wrap rounded-lg rounded-tl-none bg-white px-3 py-2 shadow-sm" x-text="m.text"></div></div>
            <div x-show="m.kind === 'user'" class="flex justify-end"><div class="max-w-[85%] rounded-lg rounded-tr-none bg-[#d9fdd3] px-3 py-2 shadow-sm" x-text="m.text"></div></div>
            <div x-show="m.kind === 'note'" class="text-center text-[11px] italic text-slate-500" x-text="m.text"></div>
            <div x-show="m.extra && m.extra.length" class="mt-1 flex flex-wrap gap-1.5">
              <template x-for="o in (m.extra || [])" :key="o.title"><button type="button" @click="simChoose(o)" class="rounded-full border border-[#00a884] bg-white px-3 py-1 text-xs font-semibold text-[#00a884] hover:bg-[#e7f7f1]" x-text="o.title"></button></template>
            </div>
          </div>
        </template>
      </div>
      <div class="flex gap-2 bg-[#f0f2f5] p-2"><input x-model="sim.input" @keydown.enter.prevent="simSend()" placeholder="Type like a customer" class="input !py-2"><button type="button" @click="simSend()" class="rounded-full bg-[#00a884] px-3 text-white"><i data-lucide="send-horizontal" class="h-4 w-4"></i></button></div>
    </div>
    <p class="hint mt-2 text-center">API calls, templates and webhooks are skipped in the preview.</p>
  </aside>
  </div>
</form>

<script>
  // "var" (not "const") so the page can be opened again without a full reload
  var TYPES = @js($nodeTypes), TPL = @js($templates), TEAM = @js($team), FLOWS = @js($otherFlows);

  function botBuilder(init) {
    const fix = (n) => ({...n, next: n.next ?? '', yes: n.yes ?? '', no: n.no ?? '', error_next: n.error_next ?? '', footer: n.footer ?? '', button: n.button ?? 'Choose',
      method: n.method ?? 'GET', media_type: n.media_type ?? 'image', minutes: n.minutes ?? 5, flow_id: n.flow_id ?? '',
      options: (n.options || []).map(o => ({...o, goto: o.goto ?? '', description: o.description ?? ''}))});
    return {
      trigger: init.trigger, nodes: init.nodes.map(fix), newType: 'message',
      sim: {on: false, log: [], waiting: null, vars: {}, input: ''},

      nextId() { let m = 0; this.nodes.forEach(n => { m = Math.max(m, parseInt(String(n.id).replace(/\D/g, '')) || 0); }); return 'n' + (m + 1); },
      blank(type) {
        const n = fix({id: this.nextId(), type, text: '', var: '', validate: 'text', save_to: '', error_text: '', op: 'equals', value: '', tag: '', user_id: '', template_id: '', varsText: '', url: '', mapText: '', body: '', header_name: '', header_value: '', caption: '', filename: ''});
        if (type === 'buttons') n.options = [{title: '', goto: ''}];
        if (type === 'list') n.options = [{title: '', description: '', goto: ''}];
        return n;
      },
      add() {
        const n = this.blank(this.newType); const prev = this.nodes[this.nodes.length - 1]; this.nodes.push(n);
        if (prev && ['message','media','question','set','api','delay','tag','assign','template','webhook'].includes(prev.type) && !prev.next) prev.next = n.id;   // link the previous step to this one
      },
      reshape(n) { if (['buttons','list'].includes(n.type) && !n.options.length) n.options = [{title: '', description: '', goto: ''}]; },
      remove(i) { this.nodes.splice(i, 1); },
      move(i, d) { const j = i + d; if (j < 0 || j >= this.nodes.length) return; [this.nodes[i], this.nodes[j]] = [this.nodes[j], this.nodes[i]]; },
      label(n) { return n.id + ' · ' + (TYPES[n.type] || n.type).split(' ').slice(0, 3).join(' ') + (n.text ? ': ' + n.text.slice(0, 22) : ''); },
      out() { return JSON.stringify(this.nodes); },

      // ---------- preview (runs only in your browser) ----------
      simStart() { this.sim = {on: true, log: [], waiting: null, vars: {name: 'Ravi Patel', first_name: 'Ravi', phone: '919876543210'}, input: ''}; this.simRun(this.nodes[0] ? this.nodes[0].id : null); },
      simFill(t) { return String(t || '').replace(/\{\{\s*(\w+)\s*\}\}/g, (m, k) => this.sim.vars[k] !== undefined ? this.sim.vars[k] : m); },
      simSay(kind, text, extra) { this.sim.log.push({kind, text, extra}); this.$nextTick(() => { const b = this.$refs.simBox; if (b) b.scrollTop = b.scrollHeight; }); },
      simRun(id) {
        let guard = 0; this.sim.waiting = null;
        while (id && guard++ < 40) {
          const n = this.nodes.find(x => x.id === id); if (!n) break;
          if (n.type === 'message') { this.simSay('bot', this.simFill(n.text)); id = n.next || null; }
          else if (n.type === 'media') { this.simSay('bot', '[' + n.media_type + '] ' + (n.caption ? this.simFill(n.caption) : n.url)); id = n.next || null; }
          else if (n.type === 'buttons' || n.type === 'list') { this.simSay('bot', this.simFill(n.text), n.options.filter(o => o.title)); this.sim.waiting = n; return; }
          else if (n.type === 'question') { this.simSay('bot', this.simFill(n.text)); this.sim.waiting = n; return; }
          else if (n.type === 'condition') { id = this.simCond(n) ? (n.yes || null) : (n.no || null); }
          else if (n.type === 'set') { this.sim.vars[n.var] = this.simFill(n.value); id = n.next || null; }
          else if (n.type === 'api') { this.simSay('note', 'API call skipped in the preview. Saved values stay empty.'); id = n.next || null; }
          else if (n.type === 'delay') { this.simSay('note', 'Waits ' + (n.minutes || 1) + ' minute(s) in real life. Skipped here.'); id = n.next || null; }
          else if (n.type === 'tag') { this.simSay('note', 'Tag added: ' + n.tag); id = n.next || null; }
          else if (['assign', 'template', 'webhook'].includes(n.type)) { this.simSay('note', n.type + ' step (not run in the preview)'); id = n.next || null; }
          else if (n.type === 'goto') { this.simSay('note', 'Jumps to another chatbot.'); return; }
          else if (n.type === 'handoff') { if (n.text) this.simSay('bot', this.simFill(n.text)); this.simSay('note', 'Handed over to a person.'); return; }
          else { this.simSay('note', 'End of the chatbot.'); return; }
        }
      },
      simCond(n) {
        const a = String(this.sim.vars[n.var] ?? ''), b = String(n.value || '');
        switch (n.op) {
          case 'not_equals': return a.toLowerCase() !== b.toLowerCase();
          case 'contains': return a.toLowerCase().includes(b.toLowerCase());
          case 'greater': return parseFloat(a) > parseFloat(b);
          case 'less': return parseFloat(a) < parseFloat(b);
          case 'filled': return a !== '';
          case 'empty': return a === '';
          default: return a.toLowerCase() === b.toLowerCase();
        }
      },
      simValid(rule, v) {
        if (rule === 'number') return v !== '' && !isNaN(v);
        if (rule === 'email') return /^\S+@\S+\.\S+$/.test(v);
        if (rule === 'phone') return v.replace(/\D/g, '').length >= 8;
        if (rule === 'date') return !isNaN(Date.parse(v));
        return v !== '';
      },
      simChoose(o) { if (!this.sim.waiting) return; this.simSay('user', o.title); this.sim.vars.last_choice = o.title; this.sim.waiting = null; this.simRun(o.goto || null); },
      simSend() {
        const t = this.sim.input.trim(); if (!t || !this.sim.on) return; this.sim.input = ''; this.simSay('user', t);
        const n = this.sim.waiting; if (!n) return;
        if (n.type === 'question') {
          if (!this.simValid(n.validate, t)) { this.simSay('bot', n.error_text || "That doesn't look right. Please try again."); return; }
          this.sim.vars[n.var] = t; this.sim.waiting = null; this.simRun(n.next || null);
        } else {
          const idx = parseInt(t) - 1, o = n.options.find((x, i) => x.title.toLowerCase() === t.toLowerCase() || i === idx);
          if (o) { this.sim.waiting = null; this.sim.vars.last_choice = o.title; this.simRun(o.goto || null); } else this.simSay('bot', 'Sorry, please choose one of the options below.');
        }
      },
    };
  }
</script>
@endsection
