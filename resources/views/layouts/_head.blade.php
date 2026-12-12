@php
  $palettes = [
    'emerald' => ['50'=>'#ecfdf5','100'=>'#d1fae5','200'=>'#a7f3d0','500'=>'#10b981','600'=>'#059669','700'=>'#047857','900'=>'#064e3b'],
    'indigo'  => ['50'=>'#eef2ff','100'=>'#e0e7ff','200'=>'#c7d2fe','500'=>'#6366f1','600'=>'#4f46e5','700'=>'#4338ca','900'=>'#312e81'],
    'blue'    => ['50'=>'#eff6ff','100'=>'#dbeafe','200'=>'#bfdbfe','500'=>'#3b82f6','600'=>'#2563eb','700'=>'#1d4ed8','900'=>'#1e3a8a'],
  ];
  $palette = $palettes[$theme ?? 'emerald'];
@endphp
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = { theme: { extend: {
    fontFamily: { sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
    colors: { brand: @json($palette), emerald: @json($palettes['emerald']), indigo: @json($palettes['indigo']), blue: @json($palettes['blue']) },
  } } };
</script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lucide@0.469.0/dist/umd/lucide.min.js"></script>
<style>[x-cloak]{display:none!important}</style>
<style type="text/tailwindcss">
  @layer components {
    .card   { @apply rounded-2xl border border-slate-200 bg-white shadow-sm; }
    .btn    { @apply inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-brand-500/40 disabled:cursor-not-allowed disabled:opacity-50; }
    .btn-primary   { @apply bg-brand-600 text-white shadow-sm hover:bg-brand-700; }
    .btn-secondary { @apply border border-slate-300 bg-white text-slate-700 hover:bg-slate-50; }
    .btn-danger    { @apply bg-red-600 text-white hover:bg-red-700; }
    .btn-ghost     { @apply text-slate-600 hover:bg-slate-100; }
    .btn-sm { @apply px-3 py-1.5 text-xs; }
    .input  { @apply block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20; }
    .label  { @apply mb-1 block text-xs font-medium text-slate-600; }
    .hint   { @apply mt-1 text-xs text-slate-500; }
    .badge  { @apply inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium; }
    .badge-slate { @apply bg-slate-100 text-slate-700; } .badge-emerald { @apply bg-emerald-100 text-emerald-800; }
    .badge-amber { @apply bg-amber-100 text-amber-800; } .badge-red { @apply bg-red-100 text-red-700; }
    .badge-blue { @apply bg-blue-100 text-blue-800; }   .badge-violet { @apply bg-violet-100 text-violet-800; }
    .tbl { @apply w-full text-sm; }
    .tbl th { @apply bg-slate-50 px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500; }
    .tbl td { @apply border-t border-slate-100 px-4 py-3 align-top; }
    .tbl tr:hover td { @apply bg-slate-50/60; }
    .link { @apply font-medium text-brand-700 hover:underline; }
  }
</style>
