@props(['label', 'value', 'hint' => null, 'icon' => 'activity', 'tone' => 'brand'])
<div class="card p-5">
  <div class="flex items-start justify-between">
    <div>
      <div class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</div>
      <div class="mt-2 text-2xl font-bold text-slate-900">{{ $value }}</div>
      @if($hint)<div class="mt-1 text-xs text-slate-500">{{ $hint }}</div>@endif
    </div>
    <div class="rounded-xl bg-{{ $tone }}-50 p-2.5 text-{{ $tone }}-600"><i data-lucide="{{ $icon }}" class="h-5 w-5"></i></div>
  </div>
</div>
