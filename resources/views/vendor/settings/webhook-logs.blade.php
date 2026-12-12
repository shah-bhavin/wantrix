@extends('layouts.app')
@section('title', 'Webhook logs')
@section('content')
@include('vendor.settings._nav')
<div class="card mb-6 p-5 text-sm">
  <div class="mb-2 font-semibold">Chat not arriving? Check in this order</div>
  <ol class="list-decimal space-y-1 pl-5 text-slate-600">
    <li>Is there a row below when a customer writes? <b>No rows</b> = Meta is not reaching us: check the Callback URL, the Verify token and that <b>messages</b> is subscribed in Meta.</li>
    <li>Row says <b>failed</b>? Read the error in that row.</li>
    <li>Row says <b>processed</b> but no chat? Open <b>Inbox, All</b> and search the number. Make sure you chose the right number (top filter).</li>
    <li>Background worker: <b class="{{ $queueRunning ? 'text-emerald-700' : 'text-red-600' }}">{{ $queueRunning ? 'running' : 'NOT running' }}</b>. Incoming chats are saved even then, but bot and automations need it.</li>
  </ol>
</div>
<div class="card overflow-hidden"><div class="overflow-x-auto"><table class="tbl"><thead><tr><th>When</th><th>Number</th><th>What</th><th>Status</th><th>Error</th></tr></thead><tbody>
@forelse($logs as $l)
  <tr><td class="whitespace-nowrap">{{ $l->created_at->format('d M H:i:s') }}</td><td>{{ $accounts->firstWhere('id', $l->whatsapp_account_id)?->name }}</td><td>{{ $l->event }}</td>
    <td><x-badge :color="['processed' => 'emerald', 'failed' => 'red'][$l->status] ?? 'amber'">{{ $l->status }}</x-badge></td><td class="text-xs text-red-600">{{ $l->error }}</td></tr>
@empty<tr><td colspan="5"><x-empty icon="activity" title="Nothing received from Meta yet" text="When a customer writes to your number, a row appears here." /></td></tr>@endforelse
</tbody></table></div></div>
@endsection
