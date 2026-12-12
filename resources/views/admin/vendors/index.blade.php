@extends('layouts.app')
@section('title', 'Businesses')
@section('content')
<x-page-title title="Businesses" subtitle="Every business using your platform." />
<form method="GET" class="mb-4 flex gap-2"><input name="q" value="{{ request('q') }}" placeholder="Search name or email" class="input !w-72"><button class="btn btn-secondary">Search</button></form>
<div class="card overflow-hidden"><div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Business</th><th>Plan</th><th>Status</th><th>Ends</th><th>Agent</th><th>Joined</th></tr></thead><tbody>
@foreach($vendors as $v)
  @php $s = $v->currentSubscription(); @endphp
  <tr><td><a href="{{ route('admin.vendors.show', $v) }}" class="link">{{ $v->name }}</a><div class="text-xs text-slate-500">{{ $v->email }} · {{ $v->users_count }} user(s)</div></td>
    <td>{{ $s?->plan->name ?? '—' }}</td>
    <td>@if($v->is_suspended)<x-badge color="red">Suspended</x-badge>@elseif($s)<x-badge :color="$s->status->color()">{{ $s->status->label() }}</x-badge>@else<x-badge color="red">No plan</x-badge>@endif</td>
    <td class="text-slate-500">{{ $s?->ends_at->format('d M Y') ?? '—' }}</td><td class="text-slate-500">{{ $v->agent?->user->name ?? '—' }}</td><td class="text-slate-500">{{ $v->created_at->format('d M Y') }}</td></tr>
@endforeach
</tbody></table></div></div>
<div class="mt-4">{{ $vendors->links() }}</div>
@endsection
