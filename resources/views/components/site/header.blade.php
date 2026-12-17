<header x-data="{ open: false, scrolled: false }" x-init="scrolled = window.scrollY > 8"
        @scroll.window="scrolled = window.scrollY > 8" @keydown.escape.window="open = false"
        class="sticky top-0 z-50">
    <div :class="scrolled ? 'bg-surface/85 shadow-[0_8px_30px_-18px_rgba(16,60,80,.35)] backdrop-blur-xl border-line' : 'bg-surface border-transparent'"
         class="border-b transition-all duration-500">
        <div class="container-x flex h-[76px] items-center justify-between gap-6 xl:h-[84px]">
            <a href="{{ route('home') }}" class="shrink-0" aria-label="Centro Médico Prado Gómez, inicio"><x-logo /></a>

            <nav class="hidden items-center gap-0.5 xl:flex 2xl:gap-1" aria-label="Principal">
                @foreach(config('clinic.nav') as $item)
                    @php($active = request()->routeIs($item['route']) || request()->routeIs(str($item['route'])->before('.')->append('.*')))
                    <a href="{{ route($item['route']) }}" @if($active) aria-current="page" @endif
                       @class(['relative whitespace-nowrap rounded-full px-2.5 py-2 text-[13.5px] font-medium transition 2xl:px-3', 'text-accent' => $active, 'text-muted hover:text-ink' => ! $active])>
                        {{ $item['label'] }}
                        @if($active)<span class="absolute inset-x-3 -bottom-[1px] h-0.5 rounded-full bg-brand-500"></span>@endif
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2">
                <button type="button" onclick="toggleTheme()" class="grid size-10 place-items-center rounded-full border border-line text-muted transition hover:border-brand-500 hover:text-accent" aria-label="Cambiar entre modo claro y oscuro">
                    <span class="dark:hidden"><x-icon name="moon" :size="18" /></span><span class="hidden dark:inline"><x-icon name="sun" :size="18" /></span>
                </button>
                <a href="{{ route('portal.dashboard') }}" class="btn-ghost hidden md:inline-flex" title="Portal del paciente y resultados en línea"><x-icon name="circle-user-round" :size="16" /> <span class="hidden 2xl:inline">Portal del paciente</span><span class="2xl:hidden">Portal</span></a>
                <a href="{{ route('appointment') }}" class="btn-primary hidden sm:inline-flex"><x-icon name="calendar-plus" :size="16" /> Agendar cita</a>
                <button type="button" @click="open = !open" class="grid size-10 place-items-center rounded-full bg-navy text-white xl:hidden dark:bg-surface-2" :aria-expanded="open" aria-controls="mobile-menu" aria-label="Abrir menú">
                    <span x-show="!open" class="grid"><x-icon name="menu" :size="20" /></span><span x-show="open" x-cloak class="grid"><x-icon name="x" :size="20" /></span>
                </button>
            </div>
        </div>
    </div>

    {{-- Menú móvil: panel a pantalla completa con accesos grandes para el pulgar --}}
    <div id="mobile-menu" x-show="open" x-cloak x-transition.opacity.duration.300ms class="fixed inset-x-0 top-[76px] bottom-0 z-40 overflow-y-auto bg-page xl:hidden">
        <nav class="container-x py-6" aria-label="Menú móvil">
            <ul class="divide-y divide-line">
                @foreach(config('clinic.nav') as $item)
                    <li x-show="open" x-transition:enter="transition duration-500 ease-out" x-transition:enter-start="opacity-0 translate-y-3" style="transition-delay: {{ $loop->index * 35 }}ms">
                        <a href="{{ route($item['route']) }}" class="flex items-center justify-between py-4 font-display text-2xl font-medium {{ request()->routeIs($item['route']) ? 'text-accent' : 'text-ink' }}">
                            {{ $item['label'] }} <x-icon name="arrow-up-right" :size="20" class="text-muted" />
                        </a>
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('appointment') }}" class="btn-primary mt-8 w-full py-4 text-base"><x-icon name="calendar-plus" :size="18" /> Agendar cita</a>
            <div class="mt-3 grid grid-cols-2 gap-3">
                <a href="{{ route('portal.dashboard') }}" class="btn-ghost py-3"><x-icon name="circle-user-round" :size="17" /> Portal del paciente</a>
                <a href="{{ route('portal.results') }}" class="btn-ghost py-3"><x-icon name="file-check-2" :size="17" /> Resultados en línea</a>
            </div>
            <p class="mt-6 text-center text-xs text-muted">{{ config('clinic.name') }}</p>
        </nav>
    </div>
</header>
