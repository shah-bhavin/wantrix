@extends('layouts.app')
@section('title', $campaign->name)
@section('content')
<a href="/campaigns" class="mb-2 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-800"><i data-lucide="arrow-left" class="h-4 w-4"></i> Campaigns</a>
<x-page-title :title="$campaign->name" :subtitle="'Template: '.$campaign->template->name">
  <x-badge :color="$campaign->status->color()">{{ $campaign->status->label() }}</x-badge>
  @if(in_array($campaign->status->value, ['draft', 'scheduled']))
    <form method="POST" action="/campaigns/{{ $campaign->id }}/launch" onsubmit="return confirm('Send to {{ $audience }} contact(s) now?')">@csrf<button class="btn btn-primary"><i data-lucide="send" class="h-4 w-4"></i> Send now to {{ $audience }}</button></form>
  @endif
</x-page-title>
<div class="card mb-4 p-5 text-sm"><div class="mb-1 text-xs font-semibold uppercase text-slate-500">Message preview</div><div class="whitespace-pre-wrap">{{ $campaign->template->render($campaign->variables ?? []) }}</div></div>
<div class="mb-4 grid grid-cols-2 gap-3 md:grid-cols-6">
  @foreach([['Recipients', $stats['total']], ['Pending', $stats['pending']], ['Sent', $stats['sent']], ['Delivered', $stats['delivered']], ['Read', $stats['read']], ['Failed / skipped', $stats['failed'] + $stats['skipped']]] as [$l, $v])
    <div class="card p-4"><div class="text-xs text-slate-500">{{ $l }}</div><div class="text-2xl font-bold">{{ $v }}</div></div>
  @endforeach
</div>
<div class="card overflow-hidden"><table class="tbl"><thead><tr><th>Contact</th><th>Status</th><th>Detail</th></tr></thead><tbody>
@foreach($recipients as $r)<tr><td>{{ $r->contact->label() }}</td><td><x-badge :color="$r->status->color()">{{ $r->status->label() }}</x-badge></td><td class="text-xs text-red-600">{{ $r->error }}</td></tr>@endforeach
</tbody></table></div>
<p class="mt-2 text-xs text-slate-500">Refresh the page to update delivery and read counts. Showing the latest 100 recipients.</p>
@endsection
