@php $tabs = [['/ads', 'Results', 'ads'], ['/ads/rules', 'Rules', 'ads/rules*'], ['/ads/connect', 'Connect', 'ads/connect*']]; @endphp
<div class="mb-6 flex gap-1 border-b border-slate-200 text-sm">
  @foreach($tabs as [$url, $label, $pattern])
    <a href="{{ $url }}" class="-mb-px border-b-2 px-4 py-2.5 font-semibold {{ request()->is($pattern) ? 'border-brand-600 text-brand-700' : 'border-transparent text-slate-500 hover:text-slate-800' }}">{{ $label }}</a>
  @endforeach
</div>
