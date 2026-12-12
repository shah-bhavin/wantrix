@extends('layouts.app')
@section('title', 'Agents')
@section('content')
<x-page-title title="Agents" subtitle="Resellers who bring you businesses and earn a commission on every payment.">
  <a href="{{ route('admin.agents.create') }}" class="btn btn-primary"><i data-lucide="plus" class="h-4 w-4"></i> New agent</a>
</x-page-title>
<div class="card overflow-hidden"><div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Agent</th><th>Commission</th><th>Businesses</th><th>Earned</th><th>Ready to pay</th><th>Payment details</th><th></th></tr></thead><tbody>
@forelse($agents as $a)
  <tr><td><b>{{ $a->user->name }}</b> @unless($a->is_active)<x-badge color="red">Off</x-badge>@endunless<div class="text-xs text-slate-500">{{ $a->user->email }}</div></td>
    <td>{{ $a->commission_percent }}%<div class="text-xs text-slate-500">{{ $a->commission_rule->label() }}</div></td><td>{{ $a->vendors_count }}</td>
    <td>@money($a->earned ?? 0)</td><td>@money($a->payable ?? 0)</td>
    <td class="text-xs">{!! $a->hasPayoutDetails() ? '<span class="badge badge-emerald">Added</span>' : '<span class="badge badge-amber">Missing</span>' !!}</td>
    <td class="text-right"><a href="{{ route('admin.agents.edit', $a) }}" class="link">Manage</a></td></tr>
@empty<tr><td colspan="7"><x-empty icon="handshake" title="No agents yet" text="Create an agent, then share their referral link." /></td></tr>@endforelse
</tbody></table></div></div>
@endsection
