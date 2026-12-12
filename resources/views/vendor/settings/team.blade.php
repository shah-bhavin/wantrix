@extends('layouts.app')
@section('title', 'Team')
@section('content')
@include('vendor.settings._nav')
<div class="grid gap-6 lg:grid-cols-2">
  <div class="card divide-y text-sm">
    @foreach($members as $m)
    <div class="flex items-center justify-between gap-2 p-4"><div><div class="font-medium">{{ $m->name }}</div><div class="text-xs text-slate-500">{{ $m->email }}</div></div>
      @if($m->id !== auth()->id())
        <div class="flex items-center gap-2"><form method="POST" action="/settings/team/{{ $m->id }}">@csrf @method('PUT')
          <select name="role" onchange="this.form.submit()" class="input !w-auto !py-1 text-xs">@foreach($roles as $v => $l)<option value="{{ $v }}" @selected($m->role->value === $v)>{{ $l }}</option>@endforeach</select></form>
          @if($m->role->value !== 'owner')<form method="POST" action="/settings/team/{{ $m->id }}" onsubmit="return confirm('Remove this member?')">@csrf @method('DELETE')<button class="text-xs text-red-600">remove</button></form>@endif</div>
      @else<x-badge :color="$m->role->color()">you · {{ $m->role->label() }}</x-badge>@endif</div>
    @endforeach
  </div>
  <div class="space-y-4">
    <form method="POST" action="/settings/team/invite" class="card space-y-3 p-5 text-sm">@csrf
      <div class="font-semibold">Invite a teammate</div>
      <input name="email" type="email" required placeholder="Email" class="input">
      <select name="role" class="input"><option value="staff">Staff: inbox, contacts, pipeline</option><option value="admin">Admin: everything including settings</option><option value="viewer">Viewer: read only</option></select>
      <button class="btn btn-primary">Create invite link</button>
    </form>
    @foreach($invitations as $i)<div class="card flex items-center justify-between p-3 text-xs"><span>{{ $i->email }} ({{ $i->role->label() }}) · expires {{ $i->expires_at->diffForHumans() }}</span>
      <form method="POST" action="/settings/team/invitations/{{ $i->id }}">@csrf @method('DELETE')<button class="text-red-600">revoke</button></form></div>@endforeach
  </div>
</div>
@endsection
