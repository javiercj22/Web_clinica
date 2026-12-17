<x-portal.auth-card title="Activa tu cuenta" lead="Confirma tus datos de identidad y crea tu contraseña.">
    @if(! $valid)
        <div class="rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 dark:bg-amber-400/10 dark:text-amber-100" role="alert">
            La invitación no es válida, ya se usó o venció. Solicita una nueva en la recepción del centro.
        </div>
        <a href="{{ route('portal.login') }}" class="btn-ghost mt-6 w-full">Ir al inicio de sesión</a>
    @else
        <form method="POST" action="{{ route('portal.activate.store', $token) }}" class="space-y-4" x-data="{ loading: false }" @submit="loading = true">
            @csrf
            <div><label for="id_number" class="field-label">Número de documento</label><input id="id_number" name="id_number" value="{{ old('id_number') }}" required class="field" autocomplete="off" inputmode="text" maxlength="20" @error('id_number') aria-invalid="true" aria-describedby="id-error" @enderror>
                @error('id_number')<p id="id-error" class="field-error" role="alert">{{ $message }}</p>@enderror</div>
            <div><label for="birth_date" class="field-label">Fecha de nacimiento</label><input id="birth_date" name="birth_date" type="date" value="{{ old('birth_date') }}" required class="field" max="{{ now()->toDateString() }}">@error('birth_date')<p class="field-error">{{ $message }}</p>@enderror</div>
            <div><label for="password" class="field-label">Crea tu contraseña <span class="font-normal text-muted">(mín. 10, letras y números)</span></label><input id="password" name="password" type="password" required autocomplete="new-password" class="field">@error('password')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
            <div><label for="password_confirmation" class="field-label">Repite la contraseña</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="field"></div>
            <label class="flex items-start gap-2 text-sm text-muted"><input type="checkbox" name="terms" value="1" class="mt-0.5 size-4 accent-brand-600" required> <span>Acepto el <a href="{{ route('privacy') }}" target="_blank" class="font-medium text-accent underline">aviso de privacidad</a> y el uso del portal para consultar mi información.</span></label>
            @error('terms')<p class="field-error">{{ $message }}</p>@enderror
            <button class="btn-primary w-full" :disabled="loading">Activar mi cuenta</button>
        </form>
    @endif
</x-portal.auth-card>
