@extends('layouts.app')
@section('title', 'My customers')
@section('content')
<x-page-title title="My customers" subtitle="Businesses that signed up through your link. You can see their plan, not their data." />
<div class="card overflow-hidden"><div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Business</th><th>Plan</th><th>Status</th><th>Plan ends</th><th>Joined</th></tr></thead><tbody>
@forelse($vendors as $v)
  @php $s = $v->currentSubscription(); @endphp
  <tr><td class="font-medium">{{ $v->name }}</td><td>{{ $s?->plan->name ?? '—' }}</td>
    <td>@if($s)<x-badge :color="$s->status->color()">{{ $s->status->label() }}</x-badge>@else<x-badge color="red">No plan</x-badge>@endif</td>
    <td class="text-slate-500">{{ $s?->ends_at->format('d M Y') ?? '—' }}</td><td class="text-slate-500">{{ $v->created_at->format('d M Y') }}</td></tr>
@empty<tr><td colspan="5"><x-empty icon="building-2" title="No customers yet" text="Share your referral link to get started." /></td></tr>@endforelse
</tbody></table></div></div>
@endsection
