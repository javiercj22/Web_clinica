{{-- Plantilla autónoma para errores: no depende de la base de datos ni de Livewire, para funcionar incluso si fallan. --}}
<!DOCTYPE html>
<html lang="es-EC">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ config('clinic.short_name', 'Centro Médico Prado Gómez') }}</title>
    <link rel="icon" href="{{ asset('favicon-32.png') }}" type="image/png">
    <script>(() => { const t = localStorage.getItem('theme'); if (t === 'dark' || (!t && matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark'); })();</script>
    @if(file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="grid min-h-dvh place-items-center bg-page px-6 py-16 text-ink">
    <main class="w-full max-w-lg text-center">
        <a href="{{ url('/') }}" class="inline-block" aria-label="Ir al inicio">
            <img src="{{ asset('images/brand/logo.png') }}" alt="{{ config('clinic.name') }}" class="mx-auto h-16 w-auto dark:hidden">
            <img src="{{ asset('images/brand/logo-blanco.png') }}" alt="{{ config('clinic.name') }}" class="mx-auto hidden h-16 w-auto dark:block">
        </a>
        <p class="mt-12 font-display text-7xl font-semibold text-accent">@yield('code')</p>
        <h1 class="mt-4 font-display text-2xl font-semibold sm:text-3xl">@yield('title')</h1>
        <p class="mx-auto mt-3 max-w-md text-muted">@yield('message')</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            @section('actions')
                <a href="{{ url('/') }}" class="btn-primary">Volver al inicio</a>
                <a href="{{ url('/agendar-cita') }}" class="btn-ghost">Agendar una cita</a>
            @show
        </div>
        <p class="mt-12 text-xs text-muted">¿Es una emergencia? Llama al <a href="tel:911" class="font-semibold text-accent">911</a>.</p>
    </main>
</body>
</html>
