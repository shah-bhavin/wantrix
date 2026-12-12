@extends('layouts.app')
@section('title', 'Templates')
@section('content')
<x-page-title title="Message templates" subtitle="WhatsApp only lets you start a chat, or write after 24 hours, with a template Meta has approved.">
  <form method="POST" action="/templates/sync">@csrf<button class="btn btn-secondary"><i data-lucide="refresh-cw" class="h-4 w-4"></i> Sync from Meta</button></form>
</x-page-title>
<div class="grid gap-6 xl:grid-cols-3">
  <div class="card overflow-hidden xl:col-span-2"><div class="overflow-x-auto"><table class="tbl">
    <thead><tr><th>Template</th><th>Number</th><th>Category</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse($templates as $t)
      <tr><td><div class="font-medium">{{ $t->name }} <span class="text-xs text-slate-400">{{ $t->language }}</span></div><div class="mt-1 max-w-md whitespace-pre-wrap text-xs text-slate-500">{{ $t->bodyText() }}</div></td>
        <td>{{ $t->account->name }}</td><td><x-badge :color="$t->category->color()">{{ $t->category->label() }}</x-badge></td>
        <td><x-badge :color="$t->status->color()">{{ $t->status->label() }}</x-badge></td>
        <td><form method="POST" action="/templates/{{ $t->id }}" onsubmit="return confirm('Remove from this list? (It stays in Meta)')">@csrf @method('DELETE')<button class="text-xs text-red-600 hover:underline">remove</button></form></td></tr>
    @empty<tr><td colspan="5"><x-empty icon="file-text" title="No templates yet" text="Create one on the right, or press Sync from Meta to import the ones you already have." /></td></tr>@endforelse
    </tbody></table></div></div>

  <form method="POST" action="/templates" class="card space-y-3 p-5 text-sm">@csrf
    <div class="font-semibold">Create a template</div>
    <select name="whatsapp_account_id" class="input">@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
    <input name="name" required value="{{ old('name') }}" placeholder="name_in_small_letters" class="input">
    <div class="grid grid-cols-2 gap-2"><input name="language" value="en_US" class="input"><select name="category" class="input">@foreach(\App\Enums\TemplateCategory::options() as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
    <input name="header" placeholder="Header (optional)" class="input">
    <textarea name="body" rows="4" required placeholder="Hello @{{1}}, your order @{{2}} has shipped." class="input">{{ old('body') }}</textarea>
    <input name="footer" placeholder="Footer (optional)" class="input">
    <div class="hint">Example values for the variables (Meta asks for them):</div>
    @foreach([1, 2, 3] as $i)<input name="example[]" placeholder="Example for variable {{ $i }}" class="input">@endforeach
    <button class="btn btn-primary w-full">Submit to Meta</button>
    <p class="hint">Needs the WhatsApp Business Account ID on the number (Settings, WhatsApp numbers). Embedded Signup fills it for you.</p>
  </form>
</div>
@endsection
