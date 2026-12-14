<!DOCTYPE html>
<html lang="es-EC">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
    <title>Acceso al panel · {{ config('clinic.short_name') }}</title>
    <link rel="icon" href="{{ asset('favicon-32.png') }}" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <script>(() => { const t = localStorage.getItem('theme'); if (t === 'dark' || (!t && matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark'); })();</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-dvh lg:grid-cols-2">
    <div class="relative hidden overflow-hidden bg-navy lg:block">
        <img src="{{ asset('images/demo/recepcion.jpg') }}" alt="" class="absolute inset-0 size-full object-cover opacity-30 mix-blend-luminosity">
        <div class="absolute inset-0 bg-gradient-to-br from-navy via-navy/80 to-brand-700/60"></div>
        <x-site.ecg class="absolute bottom-24 left-0 w-full text-brand-300/40" />
        <div class="relative flex h-full flex-col justify-between p-12 text-white">
            <x-logo light />
            <div><h1 class="max-w-md text-4xl font-semibold leading-tight text-white">Gestiona tu centro médico desde un solo lugar.</h1><p class="mt-4 max-w-md text-white/70">Especialidades, profesionales, citas, campañas y contenidos, siempre actualizados.</p></div>
            <p class="text-xs text-white/50">{{ config('clinic.version') }} · Acceso restringido al personal autorizado</p>
        </div>
    </div>
    <div class="flex items-center justify-center p-6 sm:p-12">
        <div class="w-full max-w-sm">
            <div class="lg:hidden"><x-logo /></div>
            <h2 class="mt-10 text-3xl font-semibold lg:mt-0">Iniciar sesión</h2>
            <p class="mt-2 text-sm text-muted">Ingresa con tu cuenta administrativa.</p>
            <form method="POST" action="{{ route('admin.login.store') }}" class="mt-8 space-y-5" x-data="{ show: false, loading: false }" @submit="loading = true">
                @csrf
                <div><label for="email" class="field-label">Correo electrónico</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="field">@error('email')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div><label for="password" class="field-label">Contraseña</label>
                    <div class="relative"><input id="password" name="password" :type="show ? 'text' : 'password'" required autocomplete="current-password" class="field pr-12">
                        <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 grid w-12 place-items-center text-muted" :aria-label="show ? 'Ocultar contraseña' : 'Mostrar contraseña'"><span x-show="!show"><x-icon name="eye" :size="18" /></span><span x-show="show" x-cloak><x-icon name="eye-off" :size="18" /></span></button></div>
                </div>
                <label class="flex items-center gap-2 text-sm text-muted"><input type="checkbox" name="remember" class="size-4 accent-brand-600"> Mantener sesión iniciada</label>
                <button class="btn-primary w-full py-3.5" :disabled="loading"><span x-show="!loading">Ingresar</span><span x-show="loading" x-cloak class="inline-flex items-center gap-2"><span class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span> Verificando…</span></button>
            </form>
            <a href="{{ route('home') }}" class="mt-8 inline-flex items-center gap-1 text-sm text-muted hover:text-accent"><x-icon name="arrow-left" :size="15" /> Volver al sitio</a>
        </div>
    </div>
    @livewireScripts
</body>
</html>
