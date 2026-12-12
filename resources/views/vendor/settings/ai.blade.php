@extends('layouts.app')
@section('title', 'AI assistant')
@section('content')
@include('vendor.settings._nav')
<form method="POST" action="/settings/ai" class="card max-w-2xl space-y-4 p-6 text-sm">@csrf @method('PUT')
  <p class="text-slate-600">Bring your own key (stored encrypted). The assistant answers from your <a href="/knowledge" class="link">knowledge base</a>, stops after a reply limit, and hands the chat to a person when unsure.</p>
  <div class="grid grid-cols-2 gap-3">
    <select name="provider" class="input">@foreach(\App\Enums\AiProvider::options() as $v => $l)<option value="{{ $v }}" @selected($ai->provider->value === $v)>{{ $l }}</option>@endforeach</select>
    <input name="model" value="{{ $ai->model }}" placeholder="Model (blank = default)" class="input">
  </div>
  <input name="api_key" type="password" placeholder="{{ $ai->api_key ? '•••••••• saved (leave blank to keep)' : 'API key' }}" class="input">
  <textarea name="system_prompt" rows="4" placeholder="Describe your business and the tone to use" class="input">{{ $ai->system_prompt }}</textarea>
  <div class="grid grid-cols-2 gap-3"><div><label class="label">Max bot replies per chat</label><input name="max_replies" type="number" min="1" max="50" value="{{ $ai->max_replies }}" class="input"></div></div>
  <input name="handoff_message" value="{{ $ai->handoff_message }}" placeholder="Message sent when handing over to a person (optional)" class="input">
  <label class="flex items-center gap-2"><input type="checkbox" name="auto_reply_enabled" value="1" @checked($ai->auto_reply_enabled) class="rounded"> <b>Turn on automatic AI replies</b> (team members can always use "AI draft" in the inbox)</label>
  <button class="btn btn-primary">Save</button>
</form>
@endsection
