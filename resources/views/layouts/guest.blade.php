<!doctype html>
<html lang="en" class="h-full">
@php $theme = 'emerald'; @endphp
<head><title>@yield('title', config('wantrix.name'))</title>@include('layouts._head')</head>
<body class="min-h-full bg-gradient-to-br from-slate-900 via-slate-900 to-brand-900 font-sans text-slate-800 antialiased">
  @yield('body')
<script>lucide.createIcons();</script>
</body>
</html>
