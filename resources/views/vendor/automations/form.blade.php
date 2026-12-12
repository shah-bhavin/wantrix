@extends('layouts.app')
@section('title', 'Automation')
@section('content')
@php
  $init = ['trigger' => $automation->trigger->value, 'conditions' => $automation->conditions ?? [],
    'actions' => collect($automation->actions ?? [])->map(fn($a) => $a + ['varsText' => implode("\n", $a['vars'] ?? [])])->values()];
@endphp
<x-page-title :title="($automation->exists ? 'Edit' : 'New').' automation'" />
<form method="POST" action="{{ $automation->exists ? '/automations/'.$automation->id : '/automations' }}" x-data="autoForm(@js($init))" class="card max-w-3xl space-y-6 p-6 text-sm">
  @csrf @if($automation->exists) @method('PUT') @endif
  <div><label class="label">Name</label><input name="name" required value="{{ old('name', $automation->name) }}" placeholder="e.g. Price auto-reply" class="input"></div>

  <div class="space-y-2"><div class="font-semibold">1. When…</div>
    <select name="trigger" x-model="trigger" class="input">@foreach(\App\Enums\AutomationTrigger::options() as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
    <div x-show="trigger === 'keyword'" class="space-y-2">
      <textarea name="keywords" rows="2" placeholder="One keyword per line, e.g. price" class="input">{{ old('keywords', implode("\n", $automation->trigger_config['keywords'] ?? [])) }}</textarea>
      <select name="match" class="input !w-auto">@foreach(['contains' => 'contains', 'exact' => 'is exactly', 'starts_with' => 'starts with'] as $k => $l)<option value="{{ $k }}" @selected(($automation->trigger_config['match'] ?? 'contains') === $k)>{{ $l }}</option>@endforeach</select>
    </div>
    <label class="flex items-center gap-2"><input type="checkbox" name="stop_bot" value="1" @checked($automation->trigger_config['stop_bot'] ?? false) class="rounded"> Do not let the AI bot answer this message too</label>
  </div>

  <div class="space-y-2"><div class="font-semibold">2. Only if… <span class="font-normal text-slate-400">(optional)</span></div>
    <template x-for="(c, i) in conditions" :key="i"><div class="flex flex-wrap items-center gap-2">
      <select x-model="c.type" class="input !w-auto">@foreach(\App\Enums\AutomationCondition::options() as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
      <input x-show="c.type.includes('tag')" x-model="c.value" placeholder="tag name" class="input !w-40">
      <template x-if="c.type.includes('hours')"><span class="flex gap-1"><input type="time" x-model="c.start" class="input !w-32"><input type="time" x-model="c.end" class="input !w-32"></span></template>
      <button type="button" @click="conditions.splice(i, 1)" class="text-red-600">✕</button></div></template>
    <button type="button" @click="conditions.push({type: 'has_tag', value: '', start: '09:00', end: '18:00'})" class="link text-xs">+ Add condition</button></div>

  <div class="space-y-2"><div class="font-semibold">3. Do…</div>
    <template x-for="(a, i) in actions" :key="i"><div class="space-y-2 rounded-xl border bg-slate-50 p-3">
      <div class="flex gap-2"><select x-model="a.type" class="input">@foreach(\App\Enums\AutomationAction::options() as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
        <button type="button" @click="actions.splice(i, 1)" class="px-2 text-red-600">✕</button></div>
      <textarea x-show="a.type === 'send_text'" x-model="a.text" rows="2" placeholder="Message. You can use @{{name}}, @{{first_name}}, @{{phone}}" class="input"></textarea>
      <div x-show="a.type === 'send_template'" class="space-y-2"><select x-model.number="a.template_id" class="input"><option value="">Template…</option><template x-for="t in TPL" :key="t.id"><option :value="t.id" x-text="t.name"></option></template></select>
        <textarea x-model="a.varsText" rows="2" placeholder="Variables, one per line" class="input"></textarea></div>
      <input x-show="a.type === 'add_tag' || a.type === 'remove_tag'" x-model="a.tag" placeholder="Tag name" class="input">
      <select x-show="a.type === 'assign'" x-model.number="a.user_id" class="input"><option value="">Nobody</option><template x-for="u in TEAM" :key="u.id"><option :value="u.id" x-text="u.name"></option></template></select>
      <div x-show="a.type === 'wait'" class="flex items-center gap-2">Wait <input type="number" min="1" x-model.number="a.minutes" class="input !w-24"> minutes, then continue <span class="text-xs text-slate-500">(free text only works within 24h)</span></div>
      <div x-show="a.type === 'create_deal'" class="grid grid-cols-3 gap-2"><select x-model.number="a.pipeline_id" class="input"><option value="">Default pipeline</option><template x-for="p in PIPES" :key="p.id"><option :value="p.id" x-text="p.name"></option></template></select>
        <input x-model="a.title" placeholder="Title" class="input"><input type="number" x-model.number="a.value" placeholder="Value" class="input"></div>
      <input x-show="a.type === 'webhook'" x-model="a.url" placeholder="https://…" class="input">
    </div></template>
    <button type="button" @click="actions.push({type: 'send_text', text: ''})" class="link text-xs">+ Add action</button></div>

  <input type="hidden" name="actions" :value="out()"><input type="hidden" name="conditions" :value="JSON.stringify(conditions)">
  <button class="btn btn-primary">Save automation</button>
</form>
<script>
  const TPL = @js($templates), TEAM = @js($team), PIPES = @js($pipelines);
  function autoForm(init) { return { trigger: init.trigger, conditions: init.conditions, actions: init.actions,
    out() { return JSON.stringify(this.actions.map(a => { const c = {...a}; if (c.type === 'send_template') c.vars = (c.varsText || '').split(/\n/).map(s => s.trim()).filter(Boolean); delete c.varsText; return c; })); } }; }
</script>
@endsection
