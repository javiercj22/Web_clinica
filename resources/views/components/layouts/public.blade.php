@props(['title' => null, 'description' => null])
<!DOCTYPE html>
<html lang="es-EC" class="scroll-pt-24">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">{{-- Prototipo: no indexar hasta su publicación oficial --}}
    <title>{{ $title ? $title.' · ' : '' }}{{ config('clinic.name') }}</title>
    <meta name="description" content="{{ $description ?? config('clinic.site.description') }}">
    <meta name="theme-color" content="#103C50">
    <link rel="icon" href="{{ asset('favicon-32.png') }}" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <script>
        (() => { const t = localStorage.getItem('theme'); if (t === 'dark' || (!t && matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark'); })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-dvh">
    <a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-full focus:bg-brand-600 focus:px-4 focus:py-2 focus:text-white">Saltar al contenido</a>
    @if(filled(config('clinic.site.announcement')))<div class="bg-brand-600 px-4 py-2 text-center text-sm font-medium text-white" role="region" aria-label="Aviso">{{ config('clinic.site.announcement') }}</div>@endif
    <x-site.topbar />
    <x-site.header />
    <main id="contenido">{{ $slot }}</main>
    <x-site.footer />
    <x-site.whatsapp />
    @livewireScripts
</body>
</html>
