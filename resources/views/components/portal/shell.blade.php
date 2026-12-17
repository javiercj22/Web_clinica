@props(['title', 'account', 'patient', 'people', 'unread' => 0])
@php
    $tabs = [
        'portal.dashboard' => ['Inicio', 'layout-dashboard'],
        'portal.appointments' => ['Mis citas', 'calendar-check'],
        'portal.results' => ['Resultados', 'file-check-2'],
        'portal.documents' => ['Documentos', 'folder-open'],
        'portal.notifications' => ['Avisos', 'bell'],
        'portal.profile' => ['Mi perfil', 'user-round'],
    ];
@endphp
<x-layouts.public :title="$title.' · Portal del paciente'">
    <section class="border-b border-line bg-surface">
        <div class="container-x py-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <span class="grid size-12 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-lg font-semibold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($patient->first_name, 0, 1)) }}</span>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-accent">Portal del paciente</p>
                        <h1 class="font-display text-2xl font-semibold">{{ $patient->first_name }} {{ $patient->last_name }}</h1>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if($people->count() > 1)
                        <form method="POST" action="{{ route('portal.subject') }}" class="flex items-center gap-2">@csrf
                            <label for="subject" class="text-xs text-muted">Consultando a</label>
                            <select id="subject" name="patient" class="field !w-auto !py-2 text-sm" onchange="this.form.submit()">
                                @foreach($people as $person)<option value="{{ $person->id }}" @selected($person->id === $patient->id)>{{ $person->first_name }} {{ $person->last_name }}{{ $person->id === $account->patient_id ? ' (yo)' : '' }}</option>@endforeach
                            </select>
                            <noscript><button class="btn-ghost btn-sm">Cambiar</button></noscript>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('portal.logout') }}">@csrf<button class="btn-ghost btn-sm"><x-icon name="log-out" :size="15" /> Salir</button></form>
                </div>
            </div>
            <nav class="mt-6 flex gap-1 overflow-x-auto" aria-label="Secciones del portal">
                @foreach($tabs as $route => [$label, $icon])
                    <a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif
                       @class(['inline-flex items-center gap-2 whitespace-nowrap rounded-full px-4 py-2 text-sm font-medium transition', 'bg-navy text-white dark:bg-brand-500 dark:text-navy-950' => request()->routeIs($route), 'text-muted hover:bg-surface-2 hover:text-ink' => ! request()->routeIs($route)])>
                        <x-icon :name="$icon" :size="16" /> {{ $label }}
                        @if($route === 'portal.notifications' && $unread)<span class="rounded-full bg-rose-500 px-1.5 text-[10px] font-bold text-white">{{ $unread }}</span>@endif
                    </a>
                @endforeach
            </nav>
        </div>
    </section>
    <section class="container-x py-10">
        @if(session('status'))<div class="mb-6 rounded-2xl bg-emerald-50 px-5 py-3 text-sm text-emerald-900 dark:bg-emerald-400/10 dark:text-emerald-200" role="status">{{ session('status') }}</div>@endif
        {{ $slot }}
    </section>
</x-layouts.public>
