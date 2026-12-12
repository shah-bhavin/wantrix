@php
  $items = [['business','Business','building-2'], ['accounts','WhatsApp numbers','smartphone'], ['webhook-logs','Webhook logs','activity'], ['ai','AI assistant','bot'], ['team','Team','users'], ['api-keys','API keys','key-round'], ['webhooks','Webhooks','webhook'], ['audit','Audit log','scroll-text']];
@endphp
<x-page-title title="Settings" />
<div class="-mt-3 mb-6 flex flex-wrap gap-2">
  @foreach($items as [$slug, $label, $icon])
    <a href="/settings/{{ $slug }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium {{ request()->is('settings/'.$slug) ? 'bg-brand-600 text-white shadow' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}"><i data-lucide="{{ $icon }}" class="h-4 w-4"></i>{{ $label }}</a>
  @endforeach
</div>
