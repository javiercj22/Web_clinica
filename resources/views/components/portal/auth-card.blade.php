@props(['title', 'lead' => null])
<x-layouts.public :title="$title">
    <section class="relative overflow-hidden bg-page py-16 sm:py-24">
        <div class="container-x grid items-center gap-12 lg:grid-cols-2">
            <div class="hidden lg:block">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-accent">Portal del paciente</p>
                <h1 class="mt-4 font-display text-4xl font-semibold leading-tight">Tus citas y resultados, en un solo lugar seguro.</h1>
                <ul class="mt-8 space-y-4 text-sm text-muted">
                    <li class="flex gap-3"><x-icon name="shield-check" :size="20" class="text-accent" /> Acceso protegido con tu contraseña personal. Tu información nunca viaja por correo.</li>
                    <li class="flex gap-3"><x-icon name="file-check-2" :size="20" class="text-accent" /> Descarga tus resultados de laboratorio en cuanto el profesional los valide.</li>
                    <li class="flex gap-3"><x-icon name="calendar-check" :size="20" class="text-accent" /> Consulta tus próximas citas y su historial.</li>
                </ul>
            </div>
            <div class="card mx-auto w-full max-w-md p-8">
                <h2 class="font-display text-2xl font-semibold">{{ $title }}</h2>
                @if($lead)<p class="mt-2 text-sm text-muted">{{ $lead }}</p>@endif
                @if(session('status'))<div class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:bg-emerald-400/10 dark:text-emerald-200" role="status">{{ session('status') }}</div>@endif
                <div class="mt-6">{{ $slot }}</div>
            </div>
        </div>
    </section>
</x-layouts.public>
