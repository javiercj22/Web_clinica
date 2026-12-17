<x-portal.auth-card title="Crea una contraseña nueva">
    <form method="POST" action="{{ route('portal.password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div><label for="email" class="field-label">Correo electrónico</label><input id="email" name="email" type="email" value="{{ old('email', $email) }}" required class="field">@error('email')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
        <div><label for="password" class="field-label">Contraseña nueva <span class="font-normal text-muted">(mín. 10, letras y números)</span></label><input id="password" name="password" type="password" required autocomplete="new-password" class="field">@error('password')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div><label for="password_confirmation" class="field-label">Repite la contraseña</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="field"></div>
        <button class="btn-primary w-full">Guardar contraseña</button>
    </form>
</x-portal.auth-card>
