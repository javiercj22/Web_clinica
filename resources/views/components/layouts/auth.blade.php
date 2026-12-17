@props(['title'])
<!DOCTYPE html>
<html lang="es-EC">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · {{ config('clinic.short_name') }}</title>
    <link rel="icon" href="{{ asset('favicon-32.png') }}" type="image/png" sizes="32x32">
    <script>(() => { const t = localStorage.getItem('theme'); if (t === 'dark' || (!t && matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark'); })();</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-dvh place-items-center bg-page px-4 py-12">
    <main class="w-full max-w-md">
        <div class="mb-8 flex justify-center"><x-logo /></div>
        <div class="card p-8">{{ $slot }}</div>
        <p class="mt-6 text-center text-xs text-muted">Acceso restringido al personal autorizado.</p>
    </main>
</body>
</html>
