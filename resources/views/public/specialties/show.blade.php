<x-layouts.public :title="$specialty->name" :description="$specialty->summary" :image="$specialty->image">
    <section class="relative overflow-hidden bg-surface">
        <div class="container-x grid items-center gap-12 py-14 lg:grid-cols-2 lg:py-20">
            <div>
                <nav aria-label="Ruta de navegación" class="mb-6 flex items-center gap-2 text-xs text-muted">
                    <a href="{{ route('home') }}" class="hover:text-accent">Inicio</a><x-icon name="chevron-right" :size="12" />
                    <a href="{{ route('specialties.index') }}" class="hover:text-accent">Especialidades</a><x-icon name="chevron-right" :size="12" />
                    <span class="text-ink">{{ $specialty->name }}</span>
                </nav>
                <span class="grid size-14 place-items-center rounded-2xl bg-surface-2 text-accent"><x-icon :name="$specialty->icon" :size="26" /></span>
                <h1 class="mt-6 text-4xl font-semibold sm:text-5xl">{{ $specialty->name }}</h1>
                <p class="lead mt-4">{{ $specialty->summary }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('appointment', ['especialidad' => $specialty->slug]) }}" class="btn-primary"><x-icon name="calendar-plus" :size="16" /> Solicitar cita</a>
                    <a href="{{ route('contact') }}" class="btn-ghost">Hacer una consulta</a>
                </div>
            </div>
            <div class="relative aspect-[4/3] overflow-hidden rounded-[2.5rem]">
                <img src="{{ asset($specialty->image) }}" alt="" class="size-full object-cover"><span class="photo-credit">Imagen ilustrativa</span>
            </div>
        </div>
    </section>

    <section class="container-x grid gap-12 py-16 lg:grid-cols-[1.6fr_1fr]">
        <article>
            @if($specialty->is_demo)<x-demo-tag label="Contenido demostrativo" />@endif
            <h2 class="mt-4 text-2xl font-semibold">Sobre el servicio</h2>
            <p class="mt-4 leading-relaxed text-muted">{{ $specialty->description }}</p>
            @if($specialty->highlights)
                <ul class="mt-8 grid gap-3 sm:grid-cols-2">
                    @foreach($specialty->highlights as $h)
                        <li class="flex items-center gap-3 rounded-2xl border border-line bg-surface p-4 text-sm"><x-icon name="circle-check" :size="18" class="text-accent" />{{ $h }}</li>
                    @endforeach
                </ul>
            @endif

            @if($specialty->professionals->isNotEmpty())
                <h2 class="mt-14 text-2xl font-semibold">Profesionales</h2>
                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    @foreach($specialty->professionals as $p)
                        <div class="card flex items-center gap-4 p-4">
                            <img loading="lazy" src="{{ asset($p->photo) }}" alt="" class="size-16 rounded-2xl object-cover">
                            <div class="min-w-0 flex-1"><p class="font-display font-semibold">{{ $p->name }}</p><p class="truncate text-xs text-muted">{{ $p->title }}</p></div>
                            <a href="{{ route('appointment', ['especialidad' => $specialty->slug, 'profesional' => $p->id]) }}" class="grid size-10 place-items-center rounded-full bg-surface-2 text-accent" aria-label="Solicitar cita con {{ $p->name }}"><x-icon name="calendar-plus" :size="18" /></a>
                        </div>
                    @endforeach
                </div>
            @endif
        </article>
        <aside class="space-y-6">
            <div class="card sticky top-28 p-6">
                <h2 class="font-display font-semibold">¿Listo para tu consulta?</h2>
                <p class="mt-2 text-sm text-muted">Envía tu solicitud y el centro te contactará para confirmar la disponibilidad.</p>
                <a href="{{ route('appointment', ['especialidad' => $specialty->slug]) }}" class="btn-primary mt-5 w-full">Solicitar cita</a>
                @if($related->isNotEmpty())
                    <h3 class="mt-8 text-xs font-semibold uppercase tracking-wider text-muted">Relacionadas</h3>
                    <ul class="mt-3 divide-y divide-line">
                        @foreach($related as $r)
                            <li><a href="{{ route('specialties.show', $r) }}" class="flex items-center justify-between py-3 text-sm hover:text-accent"><span class="flex items-center gap-3"><x-icon :name="$r->icon" :size="16" class="text-accent" />{{ $r->name }}</span><x-icon name="chevron-right" :size="16" /></a></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </aside>
    </section>
</x-layouts.public>
