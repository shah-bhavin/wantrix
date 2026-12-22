@extends('layouts.guest')
@section('title', config('wantrix.name'))
@section('body')
<div class="min-h-screen bg-white">
  <header class="border-b"><div class="mx-auto flex h-16 max-w-4xl items-center justify-between px-4">
    <a href="/" class="flex items-center gap-2 font-extrabold text-wa-dark"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-wa-green"><i data-lucide="message-square-text" class="h-4 w-4"></i></span>{{ config('wantrix.name') }}</a>
    <a href="/login" class="text-sm font-semibold text-brand-700">Sign in</a></div></header>
  <article class="mx-auto max-w-4xl px-4 py-12 text-slate-700 [&_h1]:mb-2 [&_h1]:text-3xl [&_h1]:font-extrabold [&_h1]:text-wa-dark [&_h2]:mb-2 [&_h2]:mt-8 [&_h2]:text-xl [&_h2]:font-bold [&_h2]:text-wa-dark [&_li]:ml-5 [&_li]:list-disc [&_p]:my-3 [&_p]:leading-relaxed">
    @yield('legal')
    <p class="mt-10 text-xs text-slate-400">Last updated: {{ date('d F Y') }}. This page is a general template. Have it reviewed by a lawyer before you rely on it.</p>
  </article>
</div>
@endsection
