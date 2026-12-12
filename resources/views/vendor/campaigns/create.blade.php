@extends('layouts.app')
@section('title', 'New campaign')
@section('content')
<x-page-title title="New campaign" />
<form method="POST" action="/campaigns" class="card max-w-2xl space-y-4 p-6 text-sm">@csrf
  <div><label class="label">Campaign name</label><input name="name" required value="{{ old('name') }}" class="input"></div>
  <div><label class="label">Approved template</label>
    <select name="template_id" required class="input">@foreach($templates as $t)<option value="{{ $t->id }}">{{ $t->name }} ({{ $t->account->name }}) — {{ \Illuminate\Support\Str::limit($t->bodyText(), 60) }}</option>@endforeach</select>
    @if($templates->isEmpty())<p class="mt-1 text-xs text-amber-700">No approved templates yet. Create or sync one first.</p>@endif</div>
  <div><label class="label">Template variables, one per line, in order</label>
    <textarea name="variables" rows="3" class="input font-mono text-xs">{{ old('variables') }}</textarea>
    <p class="hint">Use @{{first_name}}, @{{name}}, @{{phone}} or fixed text. Each customer gets their own name.</p></div>
  <div><div class="label">Audience: contacts with ANY of these tags (leave empty for all opted-in contacts)</div>
    <div class="flex flex-wrap gap-2">@foreach($tags as $t)<label class="flex items-center gap-1.5 rounded-lg border px-3 py-1.5"><input type="checkbox" name="tag_ids[]" value="{{ $t->id }}" class="rounded"> {{ $t->name }}</label>@endforeach</div></div>
  <div class="grid grid-cols-2 gap-3">
    <div><label class="label">Seconds between messages</label><input name="delay_seconds" type="number" min="1" value="2" class="input"></div>
    <div><label class="label">Schedule (optional)</label><input name="scheduled_at" type="datetime-local" class="input"></div>
  </div>
  <p class="hint">Only contacts who opted in are messaged. People who reply STOP are skipped automatically.</p>
  <button class="btn btn-primary">Create campaign</button>
</form>
@endsection
