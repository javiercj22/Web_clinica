{{-- Inicio personalizado del médico: saludo, agenda de hoy y pendientes propios. --}}
@php($S = \App\Models\AppointmentRequest::STATUSES)
<section class="mb-8 space-y-6" aria-labelledby="doc-hello">
    {{-- Bienvenida --}}
    <div class="relative overflow-hidden rounded-3xl bg-navy p-6 text-white sm:p-8 dark:bg-navy-950 dark:ring-1 dark:ring-line">
        <x-site.ecg class="pointer-events-none absolute bottom-3 left-0 w-full text-brand-300/25" />
        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-sm text-white/70">{{ \Illuminate\Support\Str::ucfirst($date) }}</p>
                <h2 id="doc-hello" class="mt-1 font-display text-2xl font-semibold !text-white sm:text-3xl">{{ $greeting }}, {{ $name }}</h2>
                <p class="mt-2 max-w-xl text-white/80">
                    @if($stats['today'] === 0)
                        Hoy no tienes citas programadas.
                    @elseif($next)
                        Hoy tienes {{ $stats['today'] }} {{ $stats['today'] === 1 ? 'cita' : 'citas' }}. La próxima es a las <strong class="text-white">{{ $next->preferred_time }}</strong> con {{ $next->patient?->fullName() ?? $next->patient_name }}.
                    @else
                        Hoy tienes {{ $stats['today'] }} {{ $stats['today'] === 1 ? 'cita' : 'citas' }}; ya no quedan citas pendientes por atender.
                    @endif
                    @if($specialty)<span class="block text-sm text-white/60">{{ $specialty }}</span>@endif
                </p>
            </div>
            <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach([['Citas hoy', $stats['today'], 'calendar-check'], ['Atendidas', $stats['attended'], 'user-check'], ['Borradores', $stats['drafts'], 'file-pen-line'], ['Controles 7 días', $stats['followUps'], 'calendar-clock']] as [$label, $value, $icon])
                    <div class="rounded-2xl bg-white/10 px-4 py-3 backdrop-blur">
                        <dt class="flex items-center gap-1.5 text-[11px] text-white/70"><x-icon :name="$icon" :size="13" /> {{ $label }}</dt>
                        <dd class="mt-1 font-display text-2xl font-semibold">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        {{-- Agenda de hoy --}}
        <div class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-line px-6 py-4">
                <h3 class="font-display font-semibold">Mi agenda de hoy</h3>
                <a href="{{ route('admin.module', 'atenciones') }}" class="text-sm font-medium text-accent hover:underline">Ir a atenciones</a>
            </div>
            <ol class="divide-y divide-line">
                @forelse($agenda as $a)
                    @php($enc = $encounters->get($a->id))
                    @php($isNext = $next && $next->id === $a->id)
                    <li @class(['flex flex-wrap items-center gap-4 px-6 py-4', 'bg-brand-50/60 dark:bg-brand-400/5' => $isNext])>
                        <div class="w-16 text-center">
                            <p class="font-display text-lg font-semibold">{{ $a->preferred_time }}</p>
                            @if($isNext)<p class="text-[10px] font-semibold uppercase tracking-wider text-accent">Próxima</p>@endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium">{{ $a->patient?->fullName() ?? $a->patient_name }}</p>
                            <p class="text-xs text-muted">
                                @if($a->patient){{ $a->patient->record_number }} · {{ $a->patient->age() }} años @else Sin ficha vinculada @endif
                                @if($a->service) · {{ $a->service->name }} @endif
                            </p>
                        </div>
                        <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $S[$a->status]['class'] }}">{{ $S[$a->status]['label'] }}</span>
                        <div class="w-full sm:w-auto">
                            @if($enc)
                                <a href="{{ route('admin.encounters.show', $enc->id) }}" class="btn-ghost btn-sm w-full sm:w-auto"><x-icon name="file-text" :size="14" /> {{ $enc->status === 'draft' ? 'Continuar atención' : 'Ver atención' }}</a>
                            @elseif($a->patient && in_array($a->status, ['confirmed', 'rescheduled', 'pending'], true))
                                <a href="{{ route('admin.encounters.create', ['patient' => $a->patient_id, 'cita' => $a->id]) }}" class="btn-primary btn-sm w-full sm:w-auto"><x-icon name="stethoscope" :size="14" /> Iniciar atención</a>
                            @elseif(! $a->patient)
                                <span class="text-xs text-muted">Recepción debe vincular la ficha</span>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="px-6 py-14 text-center"><x-icon name="calendar-check" :size="28" class="mx-auto text-muted" /><p class="mt-3 font-medium">Sin citas para hoy</p><p class="text-sm text-muted">Las citas confirmadas de tu agenda aparecerán aquí.</p></li>
                @endforelse
            </ol>
        </div>

        <div class="space-y-6">
            {{-- Resultados recientes --}}
            <div class="card p-6">
                <h3 class="font-display font-semibold">Resultados recientes de mis pacientes</h3>
                <p class="text-xs text-muted">Publicados en los últimos 14 días</p>
                <ul class="mt-4 space-y-2">
                    @forelse($results as $r)
                        <li><a href="{{ route('admin.lab.orders.show', $r->lab_order_id) }}" class="flex items-center gap-3 rounded-xl px-2 py-2 text-sm hover:bg-surface-2">
                            <x-icon name="file-check-2" :size="16" class="text-emerald-600" />
                            <span class="min-w-0 flex-1"><span class="block truncate font-medium">{{ $r->exam->name }}</span><span class="block truncate text-xs text-muted">{{ $r->order->patient->fullName() }} · {{ $r->published_at->diffForHumans() }}</span></span>
                        </a></li>
                    @empty
                        <li class="text-sm text-muted">Sin resultados nuevos.</li>
                    @endforelse
                </ul>
            </div>

            {{-- Controles próximos --}}
            <div class="card p-6">
                <h3 class="font-display font-semibold">Controles programados</h3>
                <p class="text-xs text-muted">Próximos 7 días, según tus atenciones</p>
                <ul class="mt-4 space-y-2">
                    @forelse($followUps as $f)
                        <li class="flex items-center justify-between gap-3 rounded-xl bg-page px-3 py-2 text-sm">
                            <a href="{{ route('admin.patients.show', ['patient' => $f->patient_id, 'pestana' => 'clinico']) }}" class="min-w-0 truncate font-medium hover:text-accent">{{ $f->patient->fullName() }}</a>
                            <span class="shrink-0 text-xs text-muted">{{ $f->follow_up_date->isoFormat('ddd D MMM') }}</span>
                        </li>
                    @empty
                        <li class="text-sm text-muted">No hay controles próximos.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</section>
