<x-portal.shell title="Mi perfil" :account="$account" :patient="$patient" :people="$people" :unread="$unread">
    @php($me = $account->patient)
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card p-6" aria-labelledby="h-data">
            <h2 id="h-data" class="font-display font-semibold">Mis datos</h2>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-muted">Nombre</dt><dd class="font-medium">{{ $me->fullName() }}</dd></div>
                <div><dt class="text-xs text-muted">Documento</dt><dd class="font-medium">{{ $me->maskedId() }}</dd></div>
                <div><dt class="text-xs text-muted">Fecha de nacimiento</dt><dd class="font-medium">{{ $me->birth_date->format('d/m/Y') }}</dd></div>
                <div><dt class="text-xs text-muted">Teléfono</dt><dd class="font-medium">{{ $me->phone ?? '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs text-muted">Correo de acceso</dt><dd class="font-medium">{{ $account->email }} @if($account->email_verified_at)<span class="ml-1 text-xs text-emerald-600">verificado</span>@endif</dd></div>
            </dl>
            <p class="mt-4 text-xs text-muted">Para corregir tus datos personales acércate a recepción con tu documento.</p>
        </section>

        <section class="card p-6" aria-labelledby="h-pass">
            <h2 id="h-pass" class="font-display font-semibold">Cambiar contraseña</h2>
            <form method="POST" action="{{ route('portal.password.change') }}" class="mt-4 space-y-3">@csrf @method('PUT')
                <div><label for="current_password" class="field-label">Contraseña actual</label><input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="field">@error('current_password')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div><label for="np" class="field-label">Contraseña nueva <span class="font-normal text-muted">(mín. 10, letras y números)</span></label><input id="np" name="password" type="password" required autocomplete="new-password" class="field">@error('password')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div><label for="npc" class="field-label">Repite la contraseña nueva</label><input id="npc" name="password_confirmation" type="password" required autocomplete="new-password" class="field"></div>
                <button class="btn-primary btn-sm">Actualizar contraseña</button>
            </form>
        </section>

        <section class="card p-6" aria-labelledby="h-mail">
            <h2 id="h-mail" class="font-display font-semibold">Cambiar correo</h2>
            <p class="mt-1 text-xs text-muted">Enviaremos un enlace al correo nuevo; el cambio se aplica al confirmarlo.</p>
            @if($account->pending_email)<p class="mt-2 text-xs text-amber-700 dark:text-amber-300">Pendiente de confirmar: {{ $account->pending_email }}</p>@endif
            <form method="POST" action="{{ route('portal.email.change') }}" class="mt-4 space-y-3">@csrf
                <div><label for="ne" class="field-label">Correo nuevo</label><input id="ne" name="email" type="email" required class="field">@error('email')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div><label for="ep" class="field-label">Contraseña</label><input id="ep" name="password" type="password" required autocomplete="current-password" class="field">@error('password')<p class="field-error">{{ $message }}</p>@enderror</div>
                <button class="btn-ghost btn-sm">Enviar confirmación</button>
            </form>
        </section>

        <section class="card p-6" aria-labelledby="h-ses">
            <h2 id="h-ses" class="font-display font-semibold">Sesiones</h2>
            <p class="mt-1 text-sm text-muted">Último ingreso: {{ $account->last_login_at?->format('d/m/Y H:i') ?? '—' }}. Si usaste el portal en otro equipo, puedes cerrar esas sesiones.</p>
            <form method="POST" action="{{ route('portal.sessions.logout') }}" class="mt-4 flex flex-wrap items-end gap-3">@csrf
                <div><label for="sp" class="field-label">Contraseña</label><input id="sp" name="password" type="password" required autocomplete="current-password" class="field"></div>
                <button class="btn-ghost btn-sm">Cerrar otras sesiones</button>
            </form>
        </section>
    </div>
</x-portal.shell>
