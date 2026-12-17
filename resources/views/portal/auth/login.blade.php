<x-portal.auth-card title="Ingresa a tu portal" lead="Usa el correo y la contraseña que creaste al activar tu cuenta.">
    <form method="POST" action="{{ route('portal.login.store') }}" class="space-y-5" x-data="{ loading: false, show: false }" @submit="loading = true">
        @csrf
        <div><label for="email" class="field-label">Correo electrónico</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="field" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')<p id="email-error" class="field-error" role="alert">{{ $message }}</p>@enderror</div>
        <div><label for="password" class="field-label">Contraseña</label>
            <div class="relative"><input id="password" name="password" :type="show ? 'text' : 'password'" type="password" required autocomplete="current-password" class="field pr-12">
                <button type="button" @click="show = !show" class="absolute right-3 top-1/2 -translate-y-1/2 text-muted" :aria-label="show ? 'Ocultar contraseña' : 'Mostrar contraseña'"><x-icon name="eye" :size="18" /></button></div></div>
        <div class="flex items-center justify-between text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" name="remember" class="size-4 accent-brand-600"> Recordarme</label>
            <a href="{{ route('portal.password.request') }}" class="font-medium text-accent hover:underline">¿Olvidaste tu contraseña?</a>
        </div>
        <button class="btn-primary w-full" :disabled="loading"><span x-show="!loading">Ingresar</span><span x-show="loading" x-cloak>Verificando…</span></button>
    </form>
    <div class="mt-8 rounded-2xl bg-page p-4 text-sm text-muted">
        <p class="font-medium text-ink">¿Aún no tienes cuenta?</p>
        <p class="mt-1">Por tu seguridad, el acceso se habilita en el centro: presenta tu documento de identidad en recepción y te enviaremos una invitación a tu correo.</p>
    </div>
</x-portal.auth-card>
