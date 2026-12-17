<x-portal.auth-card title="Recupera tu contraseña" lead="Te enviaremos un enlace al correo de tu cuenta.">
    <form method="POST" action="{{ route('portal.password.email') }}" class="space-y-5">
        @csrf
        <div><label for="email" class="field-label">Correo electrónico</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="field">@error('email')<p class="field-error">{{ $message }}</p>@enderror</div>
        <button class="btn-primary w-full">Enviar enlace</button>
    </form>
    <a href="{{ route('portal.login') }}" class="mt-6 inline-flex items-center gap-1 text-sm text-muted hover:text-accent"><x-icon name="arrow-left" :size="14" /> Volver</a>
</x-portal.auth-card>
