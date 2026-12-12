@props(['icon' => 'inbox', 'title', 'text' => null])
<div class="flex flex-col items-center justify-center px-6 py-12 text-center">
  <div class="mb-3 rounded-full bg-slate-100 p-3 text-slate-400"><i data-lucide="{{ $icon }}" class="h-6 w-6"></i></div>
  <div class="font-medium text-slate-700">{{ $title }}</div>
  @if($text)<p class="mt-1 max-w-sm text-sm text-slate-500">{{ $text }}</p>@endif
  <div class="mt-4">{{ $slot }}</div>
</div>
