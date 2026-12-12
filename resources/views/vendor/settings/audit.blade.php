@extends('layouts.app')
@section('title', 'Audit log')
@section('content')
@include('vendor.settings._nav')
<div class="card overflow-hidden"><div class="overflow-x-auto"><table class="tbl"><thead><tr><th>When</th><th>Who</th><th>Action</th><th>Subject</th><th>IP</th></tr></thead><tbody>
@forelse($logs as $l)<tr><td class="whitespace-nowrap">{{ $l->created_at->format('d M H:i') }}</td><td>{{ $l->user?->name ?? ($l->api_key_id ? 'API key #'.$l->api_key_id : 'system') }}</td><td>{{ $l->action }}</td><td class="break-all">{{ $l->subject }}</td><td>{{ $l->ip }}</td></tr>
@empty<tr><td colspan="5"><x-empty icon="scroll-text" title="No events yet" /></td></tr>@endforelse</tbody></table></div></div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
