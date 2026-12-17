<x-layouts.auth title="Verificación en dos pasos">
    <span class="grid size-12 place-items-center rounded-2xl bg-brand-50 text-accent dark:bg-brand-400/10"><x-icon name="shield-check" :size="24" /></span>
    <h1 class="mt-5 text-2xl font-semibold">Verificación en dos pasos</h1>
    <p class="mt-2 text-sm text-muted">Escribe el código de 6 dígitos que muestra tu aplicación de autenticación. Si perdiste el teléfono, usa uno de tus códigos de recuperación.</p>
    <form method="POST" action="{{ route('admin.two-factor.verify') }}" class="mt-6 space-y-4" x-data="{ loading: false }" @submit="loading = true">
        @csrf
        <div>
            <label for="code" class="field-label">Código</label>
            <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" required autofocus maxlength="20"
                   class="field text-center font-mono text-xl tracking-[0.4em]" @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
            @error('code')<p id="code-error" class="field-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <button class="btn-primary w-full" :disabled="loading"><span x-show="!loading">Verificar e ingresar</span><span x-show="loading" x-cloak>Verificando…</span></button>
    </form>
    <a href="{{ route('admin.login') }}" class="mt-6 inline-flex items-center gap-1 text-sm text-muted hover:text-accent"><x-icon name="arrow-left" :size="14" /> Volver al inicio de sesión</a>
</x-layouts.auth>
