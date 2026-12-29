@extends('layouts.app')
@section('title', 'Meta Ads rule')
@section('content')
@php
  $v = fn ($k, $default = null) => old($k, $default);
  $state = [
    'applies' => $v('applies_to', $rule->applies_to->value), 'match' => $v('match_type', $rule->match_type->value), 'action' => $v('customer_action', $rule->customer_action->value),
    'team' => (bool) $v('team_alert', $rule->team_alert), 'assign' => $v('assign_mode', $rule->assign_mode->value), 'deal' => (bool) $v('create_deal', $rule->create_deal),
  ];
@endphp
<x-page-title :title="($rule->exists ? 'Edit' : 'New').' rule'" subtitle="When someone comes from a Meta ad, do this." />
@include('vendor.ads._tabs')

<form method="POST" action="{{ $rule->exists ? '/ads/rules/'.$rule->id : '/ads/rules' }}" x-data='@json($state)' class="max-w-4xl space-y-6 text-sm">
  @csrf @if($rule->exists) @method('PUT') @endif
  @if($errors->any())<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-700">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

  {{-- 1. WHEN --}}
  <div class="card space-y-4 p-6">
    <div class="flex items-center gap-2 font-semibold"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-600 text-xs text-white">1</span> When does this rule run?</div>
    <div class="grid gap-4 sm:grid-cols-3">
      <div class="sm:col-span-2"><label class="label">Rule name</label><input name="name" required value="{{ $v('name', $rule->name) }}" class="input"></div>
      <div><label class="label">Priority (smaller runs first)</label><input type="number" name="priority" min="1" value="{{ $v('priority', $rule->priority) }}" class="input"></div>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
      <div><label class="label">Ad type</label><select name="applies_to" x-model="applies" class="input">@foreach(\App\Enums\AdAppliesTo::cases() as $c)<option value="{{ $c->value }}">{{ $c->label() }}</option>@endforeach</select></div>
      <div><label class="label">Which ads?</label>
        <select name="match_type" x-model="match" class="input">
          @foreach(\App\Enums\AdMatchType::cases() as $c)<option value="{{ $c->value }}">{{ $c->label() }}</option>@endforeach
        </select></div>
    </div>
    <div x-show="match !== 'all'"><label class="label">Values (one per line or comma separated)</label><textarea name="match_value" rows="2" class="input" placeholder="120210000000000&#10;diwali offer">{{ $v('match_value', $rule->match_value) }}</textarea>
      <p class="hint">Ad IDs are in Meta Ads Manager. Words are matched anywhere in the ad headline/text, or in the customer's first message.</p></div>
    <div class="grid gap-4 sm:grid-cols-4">
      <div><label class="label">Only between (optional)</label><input type="time" name="active_from" value="{{ $v('active_from', $rule->active_from) }}" class="input"></div>
      <div><label class="label">and</label><input type="time" name="active_to" value="{{ $v('active_to', $rule->active_to) }}" class="input"></div>
      <div><label class="label">Same person again after (hours)</label><input type="number" name="cooldown_hours" min="0" value="{{ $v('cooldown_hours', $rule->cooldown_hours) }}" class="input"></div>
      <label class="flex items-end gap-2 pb-2"><input type="checkbox" name="only_new_contacts" value="1" @checked($v('only_new_contacts', $rule->only_new_contacts)) class="rounded"> New customers only</label>
    </div>
    <p class="hint">Working hours use the server time zone. Set <code>APP_TIMEZONE=Asia/Kolkata</code> in your .env file. Use two rules (one for office hours, one for night) to send different messages.</p>
  </div>

  {{-- 2. CUSTOMER --}}
  <div class="card space-y-4 p-6">
    <div class="flex items-center gap-2 font-semibold"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-600 text-xs text-white">2</span> What does the customer get?</div>
    <div class="grid gap-2 sm:grid-cols-4">
      @foreach(\App\Enums\AdCustomerAction::cases() as $c)
        <label class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2.5" :class="action === '{{ $c->value }}' ? 'border-brand-600 bg-brand-50' : 'border-slate-200'"
               x-show="! (applies === 'lead_form' && ['text','bot'].includes('{{ $c->value }}'))">
          <input type="radio" name="customer_action" value="{{ $c->value }}" x-model="action" class="text-brand-600"> {{ $c->label() }}</label>
      @endforeach
    </div>
    <p x-show="applies === 'lead_form'" class="rounded-lg bg-amber-50 p-3 text-xs text-amber-900">A person who filled a lead form has not messaged you yet, so WhatsApp only lets you start the chat with an <b>approved template</b>. They must also have agreed to WhatsApp messages in your form.</p>

    <div x-show="action === 'text'"><label class="label">Message</label>
      <textarea name="customer_text" rows="4" class="input" placeholder="Hi {{ '{{' }}first_name}}! Thanks for clicking our ad about {{ '{{' }}ad_headline}}.">{{ $v('customer_text', $rule->customer_text) }}</textarea>
      <p class="hint">You can use {{ '{{' }}name}}, {{ '{{' }}first_name}}, {{ '{{' }}phone}}, {{ '{{' }}ad_headline}}, {{ '{{' }}campaign}} and any lead-form answer like {{ '{{' }}city}}.</p></div>
    <div x-show="action === 'bot'"><label class="label">Chatbot to start</label>
      <select name="bot_flow_id" class="input sm:max-w-sm"><option value="">Choose…</option>@foreach($flows as $f)<option value="{{ $f->id }}" @selected($v('bot_flow_id', $rule->bot_flow_id) == $f->id)>{{ $f->name }}</option>@endforeach</select>
      @if($flows->isEmpty())<p class="hint">No active chatbot yet. <a href="/bots" class="link">Create one</a>.</p>@endif</div>
    <div x-show="action === 'template'" class="space-y-2"><label class="label">Approved template</label>
      <select name="template_id" class="input sm:max-w-sm"><option value="">Choose…</option>@foreach($templates as $t)<option value="{{ $t->id }}" @selected($v('template_id', $rule->template_id) == $t->id)>{{ $t->name }}</option>@endforeach</select>
      <textarea name="template_vars" rows="2" class="input font-mono text-xs" placeholder="Template variables, one per line&#10;{{ '{{' }}first_name}}&#10;{{ '{{' }}ad_headline}}">{{ $v('template_vars', implode("\n", $rule->template_vars ?? [])) }}</textarea></div>
    <div x-show="action !== 'none'" class="sm:max-w-xs"><label class="label">Wait before sending (seconds)</label><input type="number" name="delay_seconds" min="0" max="600" value="{{ $v('delay_seconds', $rule->delay_seconds) }}" class="input"><p class="hint">0 = immediately. A short wait can feel more human.</p></div>
  </div>

  {{-- 3. TEAM --}}
  <div class="card space-y-4 p-6">
    <div class="flex items-center gap-2 font-semibold"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-600 text-xs text-white">3</span> Tell your team</div>
    <label class="flex items-center gap-2"><input type="checkbox" name="team_alert" value="1" x-model="team" class="rounded"> <b>Alert my team</b> when a lead arrives from an ad</label>
    <div x-show="team" class="space-y-3 rounded-lg bg-slate-50 p-4">
      <div class="flex gap-4">@foreach(['whatsapp' => 'WhatsApp message', 'email' => 'Email'] as $k => $l)<label class="flex items-center gap-2"><input type="checkbox" name="team_channels[]" value="{{ $k }}" @checked(in_array($k, $v('team_channels', $rule->team_channels ?? []))) class="rounded"> {{ $l }}</label>@endforeach</div>
      <div class="grid gap-3 sm:grid-cols-2">
        <div><label class="label">Team WhatsApp numbers (one per line)</label><textarea name="team_numbers" rows="2" class="input" placeholder="919876543210">{{ $v('team_numbers', implode("\n", $rule->team_numbers ?? [])) }}</textarea></div>
        <div><label class="label">Team emails (empty = the owner)</label><textarea name="team_emails" rows="2" class="input" placeholder="sales@yourcompany.com">{{ $v('team_emails', implode("\n", $rule->team_emails ?? [])) }}</textarea></div>
      </div>
      <div><label class="label">WhatsApp alert template (recommended)</label>
        <select name="team_template_id" class="input sm:max-w-sm"><option value="">None (plain text, only works if they messaged you in the last 24 hours)</option>@foreach($templates as $t)<option value="{{ $t->id }}" @selected($v('team_template_id', $rule->team_template_id) == $t->id)>{{ $t->name }}</option>@endforeach</select>
        <p class="hint">It gets up to 4 values in this order: customer name, phone, ad headline, link to the chat. A template with fewer variables is fine.</p></div>
    </div>
  </div>

  {{-- 4. CRM --}}
  <div class="card space-y-4 p-6">
    <div class="flex items-center gap-2 font-semibold"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-600 text-xs text-white">4</span> Organise the lead</div>
    <div class="grid gap-4 sm:grid-cols-3">
      <div><label class="label">Assign the chat</label><select name="assign_mode" x-model="assign" class="input">@foreach(\App\Enums\AdAssignMode::cases() as $c)<option value="{{ $c->value }}">{{ $c->label() }}</option>@endforeach</select></div>
      <div x-show="assign === 'user'"><label class="label">Assign to</label><select name="assign_user_id" class="input"><option value="">Choose…</option>@foreach($team as $u)<option value="{{ $u->id }}" @selected($v('assign_user_id', $rule->assign_user_id) == $u->id)>{{ $u->name }}</option>@endforeach</select></div>
      <div><label class="label">Add a tag (optional)</label><input name="tag" value="{{ $v('tag', $rule->tag) }}" placeholder="diwali-offer" class="input"></div>
    </div>
    <div x-show="assign === 'round_robin'"><label class="label">Share leads equally between</label><div class="flex flex-wrap gap-3">@foreach($team as $u)<label class="flex items-center gap-2"><input type="checkbox" name="assign_pool[]" value="{{ $u->id }}" @checked(in_array($u->id, $v('assign_pool', $rule->assign_pool ?? []))) class="rounded"> {{ $u->name }}</label>@endforeach</div></div>
    <div class="grid gap-4 sm:grid-cols-3">
      <label class="flex items-center gap-2 sm:col-span-1"><input type="checkbox" name="create_deal" value="1" x-model="deal" class="rounded"> Add a deal to my pipeline</label>
      <div x-show="deal"><select name="pipeline_id" class="input"><option value="">Choose pipeline…</option>@foreach($pipelines as $p)<option value="{{ $p->id }}" @selected($v('pipeline_id', $rule->pipeline_id) == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
    </div>
  </div>

  {{-- 5. META --}}
  <div class="card space-y-3 p-6" x-show="applies === 'click_to_whatsapp'">
    <div class="flex items-center gap-2 font-semibold"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-600 text-xs text-white">5</span> Tell Meta (optional)</div>
    <div class="grid gap-3 sm:grid-cols-2"><div><label class="label">When this rule runs, send Meta the event</label>
      <select name="capi_event" class="input"><option value="">Nothing</option>@foreach(\App\Services\Ads\MetaConversionsService::EVENTS as $k => $l)<option value="{{ $k }}" @selected($v('capi_event', $rule->capi_event) === $k)>{{ $l }}</option>@endforeach</select></div></div>
    <p class="hint">Meta uses these events to find more people like your real customers. Needs the Conversions API on the Connect page.</p>
  </div>

  <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked($v('is_active', $rule->is_active)) class="rounded"> Rule is switched on</label>
  <div class="flex gap-2"><button class="btn btn-primary">Save rule</button><a href="/ads/rules" class="btn btn-secondary">Cancel</a></div>
</form>
@endsection
