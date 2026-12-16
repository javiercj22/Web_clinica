<x-layouts.public>
@push('head')
@php
    $c = config('clinic');
    $ld = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'MedicalClinic',
        'name' => $c['name'],
        'slogan' => $c['tagline'],
        'url' => route('home'),
        'logo' => asset('images/brand/icono-512.png'),
        'image' => asset('images/brand/logo.png'),
        'telephone' => $c['contact']['phone'],
        'email' => $c['contact']['email'],
        'address' => $c['contact']['address'] ? array_filter(['@type' => 'PostalAddress', 'streetAddress' => $c['contact']['address'], 'addressLocality' => $c['contact']['city'], 'addressCountry' => 'EC']) : null,
        'availableService' => $specialtyNames->map(fn ($n) => ['@type' => 'MedicalSpecialty', 'name' => $n])->values()->all() ?: null,
        'sameAs' => array_values(array_filter($c['social'])) ?: null,
    ]);
@endphp
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

    {{-- ============ HERO ============ --}}
    <section class="relative overflow-hidden bg-surface">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute -right-40 -top-40 size-[44rem] rounded-full bg-brand-100 blur-3xl dark:bg-brand-500/10"></div>
            <div class="absolute inset-0 bg-[radial-gradient(var(--color-line)_1px,transparent_1px)] [background-size:22px_22px] [mask-image:linear-gradient(to_bottom,black,transparent_75%)] opacity-70"></div>
        </div>

        <div class="container-x relative grid items-center gap-14 pb-28 pt-12 sm:pt-16 lg:grid-cols-[1.05fr_1fr] lg:gap-10 lg:pb-36 lg:pt-20">
            {{-- Texto --}}
            <div class="relative z-10">
                <p class="inline-flex items-center gap-2 rounded-full border border-line bg-surface/80 py-1.5 pl-1.5 pr-4 text-xs font-medium text-muted backdrop-blur">
                    <span class="rounded-full bg-brand-600 px-2.5 py-0.5 text-[11px] font-semibold text-white dark:bg-brand-500 dark:text-navy-950">Nuevo</span>
                    {{ config('clinic.home.badge') }}
                </p>
                <h1 class="mt-7 text-balance text-[2.6rem] font-semibold leading-[1.04] sm:text-6xl lg:text-[4.1rem]">
                    {{ config('clinic.home.title') }}
                    <span class="relative whitespace-nowrap text-accent">
                        {{ config('clinic.home.highlight') }}
                        <svg aria-hidden="true" viewBox="0 0 300 18" class="absolute -bottom-2 left-0 w-full text-brand-300 dark:text-brand-600" preserveAspectRatio="none"><path d="M3 13 C 80 3, 200 3, 297 11" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" class="ecg-line" pathLength="1000"/></svg>
                    </span>
                </h1>
                <p class="lead mt-7 max-w-xl">{{ config('clinic.home.lead') }}</p>

                <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('appointment') }}" class="btn-primary px-7 py-4 text-base"><x-icon name="calendar-plus" :size="18" /> Agendar una cita</a>
                    <a href="{{ route('specialties.index') }}" class="btn-ghost px-7 py-4 text-base">Ver especialidades <x-icon name="arrow-right" :size="18" /></a>
                </div>

                {{-- Buscador rápido de especialidades --}}
                <div x-data="{ q: '', items: @js($specialtyNames), get results() { const s = this.q.trim().toLowerCase(); return s ? this.items.filter(i => i.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'').includes(s.normalize('NFD').replace(/[̀-ͯ]/g,''))).slice(0,5) : [] } }"
                     class="relative mt-10 max-w-md">
                    <label for="hero-search" class="sr-only">Buscar una especialidad</label>
                    <div class="flex items-center gap-3 rounded-2xl border border-line bg-surface px-4 py-3 shadow-[0_12px_32px_-20px_rgba(16,60,80,.4)] focus-within:border-brand-500 focus-within:ring-4 focus-within:ring-brand-500/15">
                        <x-icon name="search" :size="18" class="text-muted" />
                        <input id="hero-search" x-model="q" type="search" autocomplete="off" placeholder="¿Qué especialidad buscas? Ej.: pediatría" class="w-full bg-transparent text-sm text-ink placeholder:text-muted/80 focus:outline-none">
                    </div>
                    <ul x-show="results.length" x-cloak x-transition class="absolute inset-x-0 top-full z-20 mt-2 overflow-hidden rounded-2xl border border-line bg-surface shadow-xl">
                        <template x-for="r in results" :key="r">
                            <li><a :href="'{{ url('especialidades') }}/' + r.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'').replace(/[^a-z0-9]+/g,'-')" class="flex items-center justify-between px-4 py-3 text-sm hover:bg-surface-2"><span x-text="r"></span><span class="text-xs text-accent">Ver</span></a></li>
                        </template>
                    </ul>
                </div>
            </div>

            {{-- Composición visual --}}
            <div class="relative mx-auto w-full max-w-[560px] lg:mr-0">
                <div aria-hidden="true" class="absolute -left-6 top-10 size-24 rounded-[1.75rem] border-2 border-dashed border-brand-300/70 dark:border-brand-600/60"></div>
                <svg aria-hidden="true" class="absolute -right-4 -top-6 size-28 text-brand-500/15" viewBox="0 0 24 24" fill="currentColor"><path d="M9 2h6v7h7v6h-7v7H9v-7H2V9h7z"/></svg>

                <div class="relative ml-auto aspect-[4/5] w-[82%] overflow-hidden rounded-t-[999px] rounded-b-[3rem] bg-surface-2 shadow-[0_40px_80px_-40px_rgba(16,60,80,.55)]">
                    <img src="{{ asset('images/demo/profesional-01.jpg') }}" fetchpriority="high" alt="Profesional de la salud (imagen ilustrativa)" class="size-full object-cover object-top" fetchpriority="high">
                    <div class="absolute inset-0 bg-gradient-to-t from-navy/35 via-transparent to-transparent"></div>
                    <span class="photo-credit">Imagen ilustrativa</span>
                </div>

                <div class="absolute bottom-[18%] left-0 aspect-square w-[38%] overflow-hidden rounded-full border-[6px] border-surface shadow-2xl animate-float">
                    <img loading="lazy" src="{{ asset('images/demo/odontologia-consultorio.jpg') }}" alt="" class="size-full object-cover">
                </div>

                {{-- Tarjeta flotante: proceso de cita --}}
                <div class="absolute -bottom-10 right-2 w-64 rounded-3xl border border-line bg-surface/95 p-5 shadow-[0_24px_60px_-24px_rgba(16,60,80,.5)] backdrop-blur sm:right-6">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 place-items-center rounded-2xl bg-brand-100 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300"><x-icon name="calendar-check" :size="20" /></span>
                        <div><p class="text-sm font-semibold">Tu cita, en 3 pasos</p><p class="text-xs text-muted">Sin crear una cuenta</p></div>
                    </div>
                    <ol class="mt-4 space-y-2 text-xs text-muted">
                        @foreach(['Elige la especialidad', 'Selecciona fecha y hora', 'Te contactamos para confirmar'] as $step)
                            <li class="flex items-center gap-2"><span class="grid size-5 place-items-center rounded-full bg-brand-600 text-[10px] font-bold text-white dark:bg-brand-500 dark:text-navy-950">{{ $loop->iteration }}</span>{{ $step }}</li>
                        @endforeach
                    </ol>
                </div>

                {{-- Tarjeta flotante: pulso --}}
                <div class="absolute left-[8%] top-[6%] hidden items-center gap-3 rounded-2xl border border-line bg-surface/95 px-4 py-3 shadow-xl backdrop-blur sm:flex">
                    <span class="grid size-9 place-items-center rounded-xl bg-rose-50 text-rose-500 dark:bg-rose-500/15"><x-icon name="heart-pulse" :size="18" /></span>
                    <div><p class="text-xs font-semibold">Cuidado integral</p><p class="text-[11px] text-muted">Para toda la familia</p></div>
                </div>
            </div>
        </div>

        {{-- Cinta de especialidades --}}
        <div class="relative border-y border-line bg-page/70 py-4 backdrop-blur">
            <div class="flex overflow-hidden [mask-image:linear-gradient(to_right,transparent,black_10%,black_90%,transparent)]">
                <div class="flex shrink-0 animate-marquee gap-10 pr-10 hover:[animation-play-state:paused]">
                    @foreach([...$specialtyNames, ...$specialtyNames] as $name)
                        <span class="inline-flex items-center gap-3 whitespace-nowrap font-display text-sm font-medium text-muted"><svg class="size-3 text-brand-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M9 2h6v7h7v6h-7v7H9v-7H2V9h7z"/></svg>{{ $name }}</span>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ============ ACCESOS RÁPIDOS ============ --}}
    <section class="container-x relative z-10 -mt-px py-16">
        @php
            $quick = [
                ['Especialidades', 'Conoce nuestras áreas de atención', 'stethoscope', route('specialties.index')],
                ['Profesionales', 'Equipo médico y de salud', 'users-round', route('team')],
                ['Agendar cita', 'Solicitud en línea, sin registro', 'calendar-plus', route('appointment')],
                ['Contacto', 'Ubicación, horarios y canales', 'map-pin', route('contact')],
            ];
            if (config('clinic.emergency_24h')) { $quick[] = ['Emergencias', 'Atención 24 horas', 'siren', route('contact')]; }
        @endphp
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-{{ count($quick) }}">
            @foreach($quick as [$t, $d, $i, $href])
                <a href="{{ $href }}" class="reveal card card-hover group flex items-center gap-4 p-5" style="transition-delay: {{ $loop->index * 70 }}ms">
                    <span class="grid size-12 place-items-center rounded-2xl bg-surface-2 text-accent transition duration-500 group-hover:rotate-[-6deg] group-hover:bg-brand-600 group-hover:text-white"><x-icon :name="$i" :size="22" /></span>
                    <span class="flex-1"><span class="block font-display font-semibold">{{ $t }}</span><span class="block text-xs text-muted">{{ $d }}</span></span>
                    <x-icon name="arrow-up-right" :size="18" class="text-muted transition group-hover:text-accent" />
                </a>
            @endforeach
        </div>
    </section>

    {{-- ============ ESPECIALIDADES ============ --}}
    <section class="py-16 sm:py-24">
        <div class="container-x">
            <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                <x-section-heading eyebrow="Especialidades" title="Atención médica integral, <span class='text-accent'>en un solo lugar.</span>" lead="Un catálogo de servicios pensado para acompañarte en cada etapa de la vida." />
                <a href="{{ route('specialties.index') }}" class="btn-ghost reveal shrink-0">Ver todas las especialidades <x-icon name="arrow-right" :size="16" /></a>
            </div>
            <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($featured as $s)
                    <div class="reveal" style="transition-delay: {{ ($loop->index % 3) * 90 }}ms"><x-site.specialty-card :specialty="$s" /></div>
                @endforeach
            </div>
            <p class="mt-6 flex items-center gap-2 text-xs text-muted"><x-icon name="info" :size="14" /> Catálogo preliminar basado en publicaciones del centro; pendiente de confirmación oficial.</p>
        </div>
    </section>

    {{-- ============ INSTITUCIONAL ============ --}}
    <section class="relative overflow-hidden bg-surface py-20 sm:py-28">
        <div class="container-x grid items-center gap-14 lg:grid-cols-2">
            <div class="reveal relative order-2 grid grid-cols-5 grid-rows-6 gap-4 lg:order-1 lg:h-[560px]">
                <div class="relative col-span-3 row-span-6 overflow-hidden rounded-[2rem] max-lg:aspect-[3/4]"><img src="{{ asset('images/demo/recepcion.jpg') }}" alt="" loading="lazy" class="size-full object-cover"><span class="photo-credit">Imagen ilustrativa</span></div>
                <div class="relative col-span-2 row-span-3 overflow-hidden rounded-[2rem]"><img src="{{ asset('images/demo/laboratorio.jpg') }}" alt="" loading="lazy" class="size-full object-cover"></div>
                <div class="col-span-2 row-span-3 flex flex-col justify-between rounded-[2rem] bg-navy p-5 text-white dark:bg-surface-2">
                    <x-icon name="shield-check" :size="28" class="text-brand-300" />
                    <p class="font-display text-lg font-medium leading-snug">Confianza, cercanía y profesionalismo.</p>
                </div>
            </div>
            <div class="order-1 lg:order-2">
                <x-section-heading eyebrow="Nosotros" title="Un centro médico pensado para las personas." lead="En el Centro de Especialidades Médicas Prado Gómez reunimos distintas especialidades para que cada paciente reciba una atención coordinada, humana y oportuna." />
                <div class="mt-10 grid gap-6 sm:grid-cols-2">
                    @foreach([
                        ['hand-heart', 'Atención humana', 'Escuchamos y explicamos con claridad cada paso.'],
                        ['layers', 'Especialidades integradas', 'Distintas áreas trabajando en coordinación.'],
                        ['microscope', 'Apoyo diagnóstico', 'Laboratorio y estudios para decisiones informadas.'],
                        ['users-round', 'Para toda la familia', 'Desde la infancia hasta el adulto mayor.'],
                    ] as [$icon, $t, $d])
                        <div class="reveal flex gap-4" style="transition-delay: {{ $loop->index * 80 }}ms">
                            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-surface-2 text-accent"><x-icon :name="$icon" :size="20" /></span>
                            <div><h3 class="font-display font-semibold">{{ $t }}</h3><p class="mt-1 text-sm text-muted">{{ $d }}</p></div>
                        </div>
                    @endforeach
                </div>
                <a href="{{ route('about') }}" class="btn-navy reveal mt-10">Conocer el centro <x-icon name="arrow-right" :size="16" /></a>
            </div>
        </div>
    </section>

    {{-- ============ CÓMO SOLICITAR UNA CITA ============ --}}
    <section class="py-20 sm:py-28">
        <div class="container-x">
            <x-section-heading center eyebrow="Agenda en línea" title="Solicitar tu cita es simple." lead="Sin registros ni contraseñas. Tú eliges, nosotros confirmamos." />
            <div class="relative mt-16">
                <x-site.ecg class="absolute left-0 top-7 hidden w-full text-brand-300 lg:block dark:text-brand-700" />
                <ol class="relative grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach([
                        ['stethoscope', 'Elige la especialidad', 'Selecciona el servicio que necesitas.'],
                        ['user-round', 'Escoge al profesional', 'Conoce quién te atenderá.'],
                        ['calendar-days', 'Fecha y horario', 'Indica cuándo prefieres asistir.'],
                        ['circle-check', 'Confirmación', 'El centro valida y te contacta.'],
                    ] as [$icon, $t, $d])
                        <li class="reveal text-center" style="transition-delay: {{ $loop->index * 110 }}ms">
                            <span class="relative mx-auto grid size-14 place-items-center rounded-2xl border border-line bg-surface text-accent shadow-lg">
                                <x-icon :name="$icon" :size="24" />
                                <span class="absolute -right-2 -top-2 grid size-6 place-items-center rounded-full bg-navy text-[11px] font-bold text-white dark:bg-brand-500 dark:text-navy-950">{{ $loop->iteration }}</span>
                            </span>
                            <h3 class="mt-5 font-display font-semibold">{{ $t }}</h3>
                            <p class="mt-1 text-sm text-muted">{{ $d }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
            <div class="mt-14 text-center"><a href="{{ route('appointment') }}" class="btn-primary px-8 py-4 text-base">Comenzar solicitud <x-icon name="arrow-right" :size="18" /></a></div>
        </div>
    </section>

    {{-- ============ EQUIPO MÉDICO ============ --}}
    <section class="bg-surface py-20 sm:py-28">
        <div class="container-x">
            <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                <x-section-heading eyebrow="Equipo médico" title="Profesionales que te acompañan." lead="Conoce a quienes cuidan de tu salud. Perfiles, especialidades y disponibilidad en un solo lugar." />
                <a href="{{ route('team') }}" class="btn-ghost reveal shrink-0">Ver todo el equipo <x-icon name="arrow-right" :size="16" /></a>
            </div>
            <div class="mt-12 flex snap-x snap-mandatory gap-5 overflow-x-auto pb-4 scrollbar-none sm:grid sm:grid-cols-2 sm:overflow-visible lg:grid-cols-4">
                @foreach($professionals as $p)
                    <div class="w-[78%] shrink-0 snap-start sm:w-auto"><x-site.professional-card :professional="$p" /></div>
                @endforeach
            </div>
            <p class="mt-6 flex items-center gap-2 text-xs text-muted"><x-icon name="info" :size="14" /> Perfiles y fotografías de demostración. Se reemplazarán por los profesionales reales del centro.</p>
        </div>
    </section>

    {{-- ============ INSTALACIONES ============ --}}
    <section class="py-20 sm:py-28">
        <div class="container-x">
            <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                <x-section-heading eyebrow="Instalaciones" title="Espacios diseñados para tu tranquilidad." />
                <a href="{{ route('facilities') }}" class="btn-ghost reveal shrink-0">Recorrer la galería <x-icon name="arrow-right" :size="16" /></a>
            </div>
            <div class="mt-12 grid auto-rows-[180px] grid-cols-2 gap-4 sm:auto-rows-[220px] lg:grid-cols-4">
                @foreach($gallery as $g)
                    <figure @class(['reveal group relative overflow-hidden rounded-[1.75rem]', 'col-span-2 row-span-2' => $loop->first])>
                        <img src="{{ asset($g->image) }}" alt="{{ $g->title }} (imagen ilustrativa)" loading="lazy" class="size-full object-cover transition duration-700 ease-soft group-hover:scale-105">
                        <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-navy/80 to-transparent p-4 pt-10 text-white">
                            <span class="text-[11px] uppercase tracking-widest text-white/70">{{ $g->area }}</span>
                            <span class="block font-display font-medium">{{ $g->title }}</span>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
            <p class="mt-6 flex items-center gap-2 text-xs text-muted"><x-icon name="info" :size="14" /> Fotografías ilustrativas: no corresponden a las instalaciones reales del centro.</p>
        </div>
    </section>

    {{-- ============ PROMOCIONES ============ --}}
    @if(config('clinic.home.show_promotions') && $promotions->isNotEmpty())
    <section class="bg-surface py-20 sm:py-28">
        <div class="container-x">
            <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                <x-section-heading eyebrow="Promociones y campañas" title="Jornadas y campañas de salud." lead="Iniciativas de prevención y beneficios vigentes para nuestros pacientes." />
                <a href="{{ route('promotions') }}" class="btn-ghost reveal shrink-0">Ver todas <x-icon name="arrow-right" :size="16" /></a>
            </div>
            <div class="mt-12 grid gap-6 lg:grid-cols-2">
                @foreach($promotions->take(2) as $promo)
                    <div class="reveal"><x-site.promo-card :promotion="$promo" /></div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- ============ BLOG ============ --}}
    @if(config('clinic.home.show_blog') && $posts->isNotEmpty())
    <section class="py-20 sm:py-28">
        <div class="container-x">
            <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                <x-section-heading eyebrow="Blog de salud" title="Información para cuidarte mejor." />
                <a href="{{ route('blog.index') }}" class="btn-ghost reveal shrink-0">Ir al blog <x-icon name="arrow-right" :size="16" /></a>
            </div>
            <div class="mt-12 grid gap-10 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($posts as $post)
                    <div class="reveal" style="transition-delay: {{ $loop->index * 90 }}ms"><x-site.post-card :post="$post" /></div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- ============ FAQ ============ --}}
    <section class="bg-surface py-20 sm:py-28">
        <div class="container-x grid gap-12 lg:grid-cols-[1fr_1.5fr]">
            <x-section-heading eyebrow="Preguntas frecuentes" title="Resolvemos tus dudas." lead="Si no encuentras lo que buscas, escríbenos y te ayudaremos.">
                <a href="{{ route('contact') }}" class="btn-ghost mt-8">Contactar al centro</a>
            </x-section-heading>
            <div class="reveal"><x-site.faq :faqs="$faqs" /></div>
        </div>
    </section>

    <x-site.cta />

    {{-- ============ UBICACIÓN ============ --}}
    @include('public.partials.location')

</x-layouts.public>
