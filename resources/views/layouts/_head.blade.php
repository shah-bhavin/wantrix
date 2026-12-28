@php
  $spa = $spa ?? false;      // true on the logged-in app: Livewire brings its own Alpine and handles page changes
  // WhatsApp colours: teal-green brand, soft grey app background, pale green chat bubble.
  $brand = ['50' => '#e7f7f1', '100' => '#c8eddf', '200' => '#9ddcc5', '500' => '#00a884', '600' => '#008069', '700' => '#00695a', '800' => '#0b4f45', '900' => '#0b3b33'];
@endphp
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = { theme: { extend: {
    fontFamily: { sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
    colors: { brand: @json($brand), wa: { green: '#25d366', teal: '#008069', dark: '#111b21', panel: '#202c33', bg: '#f0f2f5', out: '#d9fdd3', wall: '#efeae2' } },
  } } };
</script>
@unless($spa)
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
@endunless
<script src="https://cdn.jsdelivr.net/npm/lucide@0.469.0/dist/umd/lucide.min.js" data-navigate-once></script>
<style>
  [x-cloak]{display:none!important}
  html{scroll-behavior:smooth}
  /* WhatsApp Web style chat wallpaper and bubble tails */
  .wa-wallpaper{background-color:#efeae2;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='80' height='80' viewBox='0 0 80 80'%3E%3Cg fill='%23000' fill-opacity='.045'%3E%3Ccircle cx='10' cy='12' r='2'/%3E%3Ccircle cx='50' cy='30' r='1.6'/%3E%3Ccircle cx='28' cy='58' r='2.2'/%3E%3Ccircle cx='68' cy='64' r='1.6'/%3E%3Cpath d='M38 8l3 5-5 1z'/%3E%3Cpath d='M64 40l4 3-3 4z'/%3E%3C/g%3E%3C/svg%3E")}
  .bubble-out::before{content:"";position:absolute;top:0;right:-7px;border-left:8px solid #d9fdd3;border-bottom:8px solid transparent}
  .bubble-in::before{content:"";position:absolute;top:0;left:-7px;border-right:8px solid #fff;border-bottom:8px solid transparent}
  .thin-scroll::-webkit-scrollbar{width:6px;height:6px}.thin-scroll::-webkit-scrollbar-thumb{background:#c5ccd0;border-radius:9px}
</style>
<style type="text/tailwindcss">
  @layer components {
    .card   { @apply rounded-xl border border-slate-200/80 bg-white shadow-[0_1px_2px_rgba(16,24,40,.05)]; }
    .btn    { @apply inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-brand-500/40 disabled:cursor-not-allowed disabled:opacity-50; }
    .btn-primary   { @apply bg-brand-600 text-white shadow-sm hover:bg-brand-700; }
    .btn-secondary { @apply border border-slate-300 bg-white text-slate-700 hover:bg-slate-50; }
    .btn-danger    { @apply bg-red-600 text-white hover:bg-red-700; }
    .btn-ghost     { @apply text-slate-600 hover:bg-slate-100; }
    .btn-sm { @apply px-3 py-1.5 text-xs; }
    .input  { @apply block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 transition focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20; }
    .label  { @apply mb-1 block text-xs font-semibold text-slate-600; }
    .hint   { @apply mt-1 text-xs text-slate-500; }
    .badge  { @apply inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium; }
    .badge-slate { @apply bg-slate-100 text-slate-700; } .badge-emerald { @apply bg-emerald-100 text-emerald-800; }
    .badge-amber { @apply bg-amber-100 text-amber-800; } .badge-red { @apply bg-red-100 text-red-700; }
    .badge-blue { @apply bg-blue-100 text-blue-800; }   .badge-violet { @apply bg-violet-100 text-violet-800; }
    .tbl { @apply w-full text-sm; }
    .tbl th { @apply bg-slate-50 px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500; }
    .tbl td { @apply border-t border-slate-100 px-4 py-3 align-top; }
    .tbl tr:hover td { @apply bg-slate-50/60; }
    .link { @apply font-semibold text-brand-700 hover:underline; }
  }
</style>

@if($spa)
{{-- ===== Single-page behaviour (Livewire "wire:navigate") ===== --}}
<style>#nprogress .bar{background:#25d366!important;height:3px!important}#nprogress .peg{box-shadow:0 0 10px #25d366,0 0 5px #25d366!important}</style>
<script>
  // Sidebar state lives in one shared place, so it survives page changes.
  document.addEventListener('alpine:init', () => {
    Alpine.store('ui', {
      collapsed: JSON.parse(localStorage.getItem('wxSidebar') ?? 'false'), mobile: false,
      toggle() { this.collapsed = ! this.collapsed; localStorage.setItem('wxSidebar', JSON.stringify(this.collapsed)); },
    });
  });

  (function () {
    // 1) Draw the icons again whenever new <i data-lucide> elements appear (page change, live updates, popups).
    let queued = false;
    const draw = () => { queued = false; if (window.lucide) lucide.createIcons(); };
    const schedule = () => { if (! queued) { queued = true; requestAnimationFrame(draw); } };
    const hasNewIcons = (list) => list.some(m => [...m.addedNodes].some(n => n.nodeType === 1 && (n.matches('i[data-lucide]') || n.querySelector('i[data-lucide]'))));
    new MutationObserver((list) => { if (hasNewIcons(list)) schedule(); }).observe(document.documentElement, { childList: true, subtree: true });
    document.addEventListener('livewire:navigated', () => { schedule(); window.dispatchEvent(new CustomEvent('wx-nav')); });
    document.addEventListener('DOMContentLoaded', schedule);

    // 2) Every normal link inside the app opens without reloading the page.
    //    Add  data-no-spa  to a link to make it a normal link.
    const normalLinks = /^\/(logout|login|register|invite|r\/|partner|privacy|terms|data-deletion|media|livewire|api|up$|contacts\/export|billing\/payments)/;
    document.addEventListener('click', (e) => {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || ! window.Livewire) return;
      const a = e.target.closest('a[href]');
      if (! a || a.target || a.hasAttribute('download') || a.hasAttribute('data-no-spa') || a.hasAttribute('wire:navigate')) return;
      const url = new URL(a.href, location.href);
      if (url.origin !== location.origin || url.pathname === '/' || normalLinks.test(url.pathname)) return;
      if (url.pathname === location.pathname && url.search === location.search) return;
      e.preventDefault();
      Livewire.navigate(url.pathname + url.search + url.hash);
    });
  })();
</script>
@endif
