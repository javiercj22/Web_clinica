@props(['title' => 'Panel', 'meta' => null])
<!DOCTYPE html>
<html lang="es-EC">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · Panel · {{ config('clinic.short_name') }}</title>
    <link rel="icon" href="{{ asset('favicon-32.png') }}" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <script>(() => { const t = localStorage.getItem('theme'); if (t === 'dark' || (!t && matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark'); })();</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-dvh bg-page" x-data="{ collapsed: $persist(false).as('sidebar-collapsed'), mobile: false }" @keydown.escape.window="mobile = false">
    @php($groups = collect(config('admin.modules'))->filter(fn ($m, $k) => auth()->user()->canAccessModule($k))->map(fn ($m, $k) => $m + ['key' => $k])->groupBy('group'))

    {{-- Sidebar --}}
    <div x-show="mobile" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-navy-950/60 backdrop-blur-sm lg:hidden" @click="mobile = false"></div>
    <aside :class="[collapsed ? 'lg:w-[84px]' : 'lg:w-72', mobile ? 'translate-x-0' : '-translate-x-full lg:translate-x-0']"
           class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col bg-navy text-white/70 transition-all duration-300 ease-soft dark:bg-navy-950 dark:border-r dark:border-line">
        <div class="flex h-[68px] items-center justify-between px-5">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 overflow-hidden">
                <x-logo light compact />
                <span x-show="!collapsed" class="whitespace-nowrap leading-tight"><span class="block font-display text-sm font-semibold text-white">Prado Gómez</span><span class="block text-[11px] text-white/50">Panel administrativo</span></span>
            </a>
            <button type="button" class="lg:hidden" @click="mobile = false" aria-label="Cerrar menú"><x-icon name="x" :size="20" /></button>
        </div>
        <nav class="flex-1 overflow-y-auto px-3 pb-6 scrollbar-none" aria-label="Panel">
            <a href="{{ route('admin.dashboard') }}" @class(['mt-2 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition', 'bg-white/10 text-white' => request()->routeIs('admin.dashboard'), 'hover:bg-white/5 hover:text-white' => ! request()->routeIs('admin.dashboard')]) :title="collapsed ? 'Dashboard' : null">
                <x-icon name="layout-dashboard" :size="19" /><span x-show="!collapsed" class="whitespace-nowrap">Dashboard</span>
            </a>
            @foreach($groups as $group => $items)
                <p x-show="!collapsed" class="mb-1 mt-6 px-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-white/35">{{ $group }}</p>
                <div x-show="collapsed" class="mx-3 my-4 h-px bg-white/10"></div>
                @foreach($items as $m)
                    @php($active = request()->route('module') === $m['key'])
                    <a href="{{ route('admin.module', $m['key']) }}" :title="collapsed ? @js($m['label']) : null"
                       @class(['group relative flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition', 'bg-white/10 text-white' => $active, 'hover:bg-white/5 hover:text-white' => ! $active])>
                        @if($active)<span class="absolute -left-3 top-2 bottom-2 w-1 rounded-r-full bg-brand-400"></span>@endif
                        <x-icon :name="$m['icon']" :size="19" />
                        <span x-show="!collapsed" class="flex-1 whitespace-nowrap">{{ $m['label'] }}</span>
                        @if($m['status'] === 'live')<span x-show="!collapsed" class="rounded-full bg-emerald-400/15 px-1.5 text-[10px] font-semibold text-emerald-300">Activo</span>@endif
                    </a>
                @endforeach
            @endforeach
        </nav>
        <div class="border-t border-white/10 p-3">
            <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm hover:bg-white/5 hover:text-white"><x-icon name="external-link" :size="19" /><span x-show="!collapsed">Ver sitio público</span></a>
        </div>
    </aside>

    {{-- Contenido --}}
    <div :class="collapsed ? 'lg:pl-[84px]' : 'lg:pl-72'" class="transition-all duration-300 ease-soft">
        <header class="sticky top-0 z-30 flex h-[68px] items-center gap-3 border-b border-line bg-surface/85 px-4 backdrop-blur-xl sm:px-6">
            <button type="button" @click="mobile = true" class="grid size-10 place-items-center rounded-xl border border-line text-muted lg:hidden" aria-label="Abrir menú"><x-icon name="menu" :size="19" /></button>
            <button type="button" @click="collapsed = !collapsed" class="hidden size-10 place-items-center rounded-xl border border-line text-muted transition hover:text-accent lg:grid" aria-label="Contraer menú lateral"><x-icon name="panel-left" :size="19" /></button>
            <label class="hidden flex-1 items-center gap-2 rounded-xl border border-line bg-page px-3 py-2 md:flex md:max-w-sm">
                <x-icon name="search" :size="16" class="text-muted" /><span class="sr-only">Buscar en el panel</span>
                <input type="search" placeholder="Buscar en el panel… (demo)" class="w-full bg-transparent text-sm focus:outline-none">
            </label>
            <div class="ml-auto flex items-center gap-2">
                <span class="hidden rounded-full bg-amber-100 px-3 py-1 text-[11px] font-semibold text-amber-900 sm:inline dark:bg-amber-400/15 dark:text-amber-300">{{ config('clinic.version') }}</span>
                <button type="button" onclick="toggleTheme()" class="grid size-10 place-items-center rounded-xl border border-line text-muted hover:text-accent" aria-label="Cambiar tema"><span class="dark:hidden"><x-icon name="moon" :size="18" /></span><span class="hidden dark:inline"><x-icon name="sun" :size="18" /></span></button>
                <button type="button" class="relative grid size-10 place-items-center rounded-xl border border-line text-muted hover:text-accent" aria-label="Notificaciones (demo)"><x-icon name="bell" :size="18" /><span class="absolute right-2.5 top-2.5 size-2 rounded-full bg-rose-500 ring-2 ring-surface"></span></button>
                <div x-data="{ open: false }" class="relative">
                    <button type="button" @click="open = !open" @click.outside="open = false" class="flex items-center gap-2 rounded-xl border border-line py-1 pl-1 pr-3">
                        <span class="grid size-8 place-items-center rounded-lg bg-brand-600 text-xs font-bold text-white">{{ Str::of(auth()->user()->name)->substr(0, 1)->upper() }}</span>
                        <span class="hidden text-left text-xs sm:block"><span class="block font-semibold text-ink">{{ auth()->user()->name }}</span><span class="text-muted">{{ auth()->user()->roleLabel() }}</span></span>
                        <x-icon name="chevron-down" :size="14" class="text-muted" />
                    </button>
                    <div x-show="open" x-cloak x-transition class="absolute right-0 mt-2 w-56 rounded-2xl border border-line bg-surface p-2 shadow-xl">
                        <p class="truncate px-3 py-2 text-xs text-muted">{{ auth()->user()->email }}</p>
                        <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10"><x-icon name="log-out" :size="16" /> Cerrar sesión</button></form>
                    </div>
                </div>
            </div>
        </header>

        <main class="p-4 sm:p-6 lg:p-8">
            <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <p class="text-xs font-medium text-muted">Panel · {{ $meta['group'] ?? 'Inicio' }}</p>
                    <h1 class="mt-1 flex items-center gap-3 text-2xl font-semibold sm:text-3xl">{{ $title }}
                        @if($meta)
                            @if($meta['status'] === 'live')<span class="rounded-full bg-emerald-100 px-2.5 py-0.5 font-sans text-[11px] font-semibold text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-300">Funcional</span>
                            @else<x-demo-tag label="Vista previa" />@endif
                        @endif
                    </h1>
                </div>
                @isset($actions)<div class="flex flex-wrap gap-2">{{ $actions }}</div>@endisset
            </div>
            {{ $slot }}
        </main>
    </div>
    @livewireScripts
    @stack('scripts')
</body>
</html>
