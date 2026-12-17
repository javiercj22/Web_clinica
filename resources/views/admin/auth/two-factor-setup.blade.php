<x-layouts.admin title="Verificación en dos pasos">
    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <div class="card p-6 sm:p-8">
            @if(session('status'))<div class="mb-6 rounded-2xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:bg-emerald-400/10 dark:text-emerald-200" role="status">{{ session('status') }}</div>@endif

            @if($recovery)
                <h2 class="font-display text-lg font-semibold">Guarda tus códigos de recuperación</h2>
                <p class="mt-1 text-sm text-muted">Cada código sirve una sola vez si pierdes el teléfono. <strong>No volverán a mostrarse.</strong> Guárdalos en un lugar seguro (gestor de contraseñas o impresos).</p>
                <ul class="mt-4 grid grid-cols-2 gap-2 rounded-2xl bg-page p-4 font-mono text-sm">@foreach($recovery as $c)<li>{{ $c }}</li>@endforeach</ul>
                <a href="{{ route('admin.dashboard') }}" class="btn-primary mt-6">Ya los guardé, ir al panel</a>
            @elseif($enabled)
                <div class="flex items-start gap-4">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-emerald-100 text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300"><x-icon name="shield-check" :size="24" /></span>
                    <div><h2 class="font-display text-lg font-semibold">Verificación en dos pasos activa</h2>
                        <p class="mt-1 text-sm text-muted">Cada inicio de sesión pide un código de tu aplicación de autenticación.</p></div>
                </div>
                @unless($required)
                    <form method="POST" action="{{ route('admin.two-factor.disable') }}" class="mt-6 flex flex-wrap items-end gap-3">
                        @csrf @method('DELETE')
                        <div><label for="password" class="field-label">Contraseña actual</label><input id="password" type="password" name="password" required class="field" autocomplete="current-password">@error('password')<p class="field-error">{{ $message }}</p>@enderror</div>
                        <button class="btn btn-sm border border-rose-200 text-rose-600 hover:bg-rose-50">Desactivar</button>
                    </form>
                @else
                    <p class="mt-6 text-xs text-muted">Tu rol exige esta protección: no puede desactivarse.</p>
                @endunless
            @else
                <h2 class="font-display text-lg font-semibold">Activa la verificación en dos pasos</h2>
                @if($required)<p class="mt-2 rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-900 dark:bg-amber-400/10 dark:text-amber-200">Tu rol accede a información sensible: debes activarla para continuar.</p>@endif
                <ol class="mt-5 space-y-4 text-sm">
                    <li><strong>1.</strong> Instala una aplicación de autenticación en tu teléfono (Google Authenticator, Microsoft Authenticator, Authy…).</li>
                    <li><strong>2.</strong> Agrega una cuenta con «Ingresar clave de configuración» y escribe esta clave:
                        <div class="mt-2 flex items-center gap-2 rounded-xl border border-line bg-page px-4 py-3" x-data="{ copied: false }">
                            <code class="flex-1 break-all font-mono text-base tracking-wider">{{ trim(chunk_split($secret, 4, ' ')) }}</code>
                            <button type="button" class="btn-ghost btn-sm" @click="navigator.clipboard.writeText(@js($secret)); copied = true; setTimeout(() => copied = false, 1500)"><span x-show="!copied">Copiar</span><span x-show="copied" x-cloak>Copiada</span></button>
                        </div>
                        <p class="mt-2 text-xs text-muted">Desde el teléfono también puedes <a href="{{ $uri }}" class="font-medium text-accent underline">abrir la aplicación directamente</a>. Tipo: basada en tiempo.</p>
                    </li>
                    <li><strong>3.</strong> Escribe el código de 6 dígitos que muestra la aplicación:</li>
                </ol>
                <form method="POST" action="{{ route('admin.two-factor.enable') }}" class="mt-3 flex flex-wrap items-start gap-3">
                    @csrf
                    <div><label for="code" class="sr-only">Código</label><input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required class="field w-40 text-center font-mono text-lg tracking-[0.3em]" @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
                        @error('code')<p id="code-error" class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                    <button class="btn-primary">Activar</button>
                </form>
            @endif
        </div>
        <aside class="card self-start p-6 text-sm text-muted">
            <h2 class="font-display font-semibold text-ink">¿Por qué?</h2>
            <p class="mt-2">Aunque alguien obtenga tu contraseña, no podrá entrar sin el código que sólo genera tu teléfono. Es obligatoria para los perfiles con acceso a información clínica o a la administración del sistema.</p>
        </aside>
    </div>
</x-layouts.admin>
