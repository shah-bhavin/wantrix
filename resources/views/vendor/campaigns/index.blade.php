@extends('layouts.app')
@section('title', 'Campaigns')
@section('content')
<x-page-title title="Broadcast campaigns" subtitle="Send one approved template to many contacts, with delivery and read stats.">
  <a href="/campaigns/create" class="btn btn-primary"><i data-lucide="plus" class="h-4 w-4"></i> New campaign</a>
</x-page-title>
<div class="card overflow-hidden"><table class="tbl"><thead><tr><th>Name</th><th>Template</th><th>Status</th><th>Created</th></tr></thead><tbody>
@forelse($campaigns as $c)
  <tr><td><a class="link" href="/campaigns/{{ $c->id }}">{{ $c->name }}</a></td><td>{{ $c->template->name }}</td>
    <td><x-badge :color="$c->status->color()">{{ $c->status->label() }}</x-badge>@if($c->status->value === 'scheduled') <span class="text-xs text-slate-500">{{ $c->scheduled_at->format('d M, H:i') }}</span>@endif</td>
    <td class="text-slate-500">{{ $c->created_at->diffForHumans() }}</td></tr>
@empty<tr><td colspan="4"><x-empty icon="megaphone" title="No campaigns yet" text="Create your first broadcast to reach many customers at once." /></td></tr>@endforelse
</tbody></table></div>
@endsection
