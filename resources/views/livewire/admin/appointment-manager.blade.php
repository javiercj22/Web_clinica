<div x-data="{ toast: null, t: null }" @toast.window="toast = $event.detail.message; clearTimeout(t); t = setTimeout(() => toast = null, 2800)">
    <div x-show="toast" x-cloak x-transition class="fixed bottom-6 right-6 z-[70] flex items-center gap-3 rounded-2xl bg-navy px-5 py-3.5 text-sm text-white shadow-2xl dark:bg-surface-2" role="status">
        <x-icon name="circle-check" :size="18" class="text-emerald-400" /><span x-text="toast"></span>
    </div>

    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-300/60 bg-emerald-50 px-5 py-4 text-sm text-emerald-950 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-100">
        <x-icon name="database" :size="18" class="mt-0.5" />
        <p><strong>Módulo funcional.</strong> Aquí llegan las solicitudes enviadas desde el sitio. Cada cambio de estado queda registrado con usuario y hora.</p>
    </div>

    {{-- Filtro por estado --}}
    <div class="flex gap-2 overflow-x-auto pb-1 scrollbar-none" role="tablist" aria-label="Filtrar por estado">
        @foreach(['' => 'Todas'] + array_map(fn ($s) => $s['label'], $statuses) as $key => $label)
            <button type="button" wire:click="$set('status', '{{ $key }}')" role="tab" aria-selected="{{ $status === $key ? 'true' : 'false' }}"
                    @class(['flex shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-sm font-medium transition', 'border-transparent bg-navy text-white dark:bg-brand-500 dark:text-navy-950' => $status === $key, 'border-line bg-surface text-muted hover:text-ink' => $status !== $key])>
                {{ $label }}<span class="rounded-full bg-black/10 px-1.5 text-[11px] dark:bg-white/10">{{ $key === '' ? $total : ($counts[$key] ?? 0) }}</span>
            </button>
        @endforeach
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-line p-4 sm:flex-row">
            <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2 sm:w-80"><x-icon name="search" :size="16" class="text-muted" /><span class="sr-only">Buscar</span><input wire:model.live.debounce.300ms="search" type="search" placeholder="Paciente, teléfono o código…" class="w-full bg-transparent text-sm focus:outline-none"></label>
            <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2"><x-icon name="filter" :size="16" class="text-muted" /><span class="sr-only">Especialidad</span>
                <select wire:model.live="specialty" class="bg-transparent text-sm focus:outline-none"><option value="">Todas las especialidades</option>@foreach($specialties as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></label>
        </div>
        <div class="relative overflow-x-auto">
            <div wire:loading.flex wire:target="search,status,specialty,gotoPage,nextPage,previousPage" class="absolute inset-0 z-10 items-center justify-center bg-surface/50"><span class="size-7 animate-spin rounded-full border-[3px] border-brand-200 border-t-brand-600"></span></div>
            <table class="w-full min-w-[860px] text-sm">
                <thead class="bg-page text-left text-xs uppercase tracking-wider text-muted"><tr><th class="px-5 py-3 font-medium">Código</th><th class="px-5 py-3 font-medium">Paciente</th><th class="px-5 py-3 font-medium">Especialidad / profesional</th><th class="px-5 py-3 font-medium">Preferencia</th><th class="px-5 py-3 font-medium">Estado</th><th class="px-5 py-3 font-medium">Recibida</th><th><span class="sr-only">Abrir</span></th></tr></thead>
                <tbody class="divide-y divide-line">
                    @forelse($items as $a)
                        <tr wire:key="ap-{{ $a->id }}" class="transition hover:bg-page/60">
                            <td class="px-5 py-3.5 font-mono text-xs">{{ $a->reference ?? '#'.$a->id }}</td>
                            <td class="px-5 py-3.5 font-medium">{{ $a->patient_name }}</td>
                            <td class="px-5 py-3.5"><p>{{ $a->specialty?->name ?? '—' }}</p><p class="text-xs text-muted">{{ $a->professional?->name ?? 'Sin preferencia' }}</p></td>
                            <td class="px-5 py-3.5 text-muted">{{ $a->preferred_date->isoFormat('ddd D MMM') }} · {{ $a->preferred_time }}</td>
                            <td class="px-5 py-3.5"><span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $statuses[$a->status]['class'] ?? '' }}"><span class="size-1.5 rounded-full bg-current"></span>{{ $statuses[$a->status]['label'] ?? $a->status }}</span></td>
                            <td class="px-5 py-3.5 text-xs text-muted" title="{{ $a->created_at }}">{{ $a->created_at->diffForHumans() }}</td>
                            <td class="px-5 py-3.5 text-right"><button type="button" wire:click="open({{ $a->id }})" class="btn-ghost btn-sm" aria-label="Gestionar solicitud de {{ $a->patient_name }}">Gestionar <x-icon name="chevron-right" :size="15" /></button></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-16 text-center text-muted"><x-icon name="calendar-x" :size="28" class="mx-auto mb-3 opacity-50" />No hay solicitudes con estos filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($items->hasPages())<div class="border-t border-line px-5 py-3">{{ $items->links() }}</div>@endif
    </div>

    {{-- Panel de detalle --}}
    @if($selected)
        <div class="fixed inset-0 z-[60] flex justify-end bg-navy-950/60 backdrop-blur-sm" wire:click.self="close" x-data @keydown.escape.window="$wire.close()" role="dialog" aria-modal="true" aria-labelledby="ap-title">
            <div class="flex h-full w-full max-w-md flex-col bg-surface shadow-2xl" x-trap.noscroll="true">
                <div class="flex items-center justify-between border-b border-line px-6 py-5">
                    <div><p class="font-mono text-xs text-muted">{{ $selected->reference }}</p><h2 id="ap-title" class="text-xl font-semibold">{{ $selected->patient_name }}</h2></div>
                    <button type="button" wire:click="close" class="rounded-lg p-1 text-muted hover:text-ink" aria-label="Cerrar"><x-icon name="x" :size="20" /></button>
                </div>
                <div class="flex-1 space-y-5 overflow-y-auto p-6 text-sm">
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $statuses[$selected->status]['class'] }}">{{ $statuses[$selected->status]['label'] }}</span>
                    <dl class="divide-y divide-line rounded-2xl border border-line">
                        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-muted">Especialidad</dt><dd class="text-right">{{ $selected->specialty?->name ?? '—' }}</dd></div>
                        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-muted">Profesional</dt><dd class="text-right">{{ $selected->professional?->name ?? 'Sin preferencia' }}</dd></div>
                        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-muted">Fecha y hora</dt><dd class="text-right">{{ $selected->preferred_date->isoFormat('dddd D MMM YYYY') }} · {{ $selected->preferred_time }}</dd></div>
                        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-muted">Teléfono</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $selected->patient_phone) }}" class="font-medium text-accent">{{ $selected->patient_phone }}</a></dd></div>
                        @if($selected->patient_email)<div class="flex justify-between gap-4 px-4 py-3"><dt class="text-muted">Correo</dt><dd class="truncate">{{ $selected->patient_email }}</dd></div>@endif
                        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-muted">Consentimiento</dt><dd>{{ $selected->consent_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
                    </dl>

                    {{-- Vínculo con la ficha del paciente --}}
                    @if($canLink)
                        <div class="rounded-2xl border border-line p-4">
                            <p class="flex items-center gap-2 font-medium"><x-icon name="contact-round" :size="16" /> Ficha del paciente</p>
                            @if($selected->patient)
                                <div class="mt-3 flex items-center justify-between gap-3">
                                    <a href="{{ route('admin.patients.show', $selected->patient) }}" class="min-w-0 text-sm font-medium text-accent hover:underline"><span class="font-mono text-xs">{{ $selected->patient->record_number }}</span> · {{ $selected->patient->fullName() }}</a>
                                    <button type="button" wire:click="unlinkPatient" wire:confirm="¿Quitar el vínculo con esta ficha?" class="text-xs text-muted hover:text-rose-600">Desvincular</button>
                                </div>
                            @else
                                <p class="mt-1 text-xs text-muted">Vincula la solicitud a una ficha para consolidar su historial. Si no existe, regístrala en «Pacientes».</p>
                                @if($suggested->isNotEmpty())
                                    <p class="mt-3 text-[11px] font-semibold uppercase tracking-wider text-muted">Coincidencias por teléfono o correo</p>
                                @endif
                                <label class="mt-3 block"><span class="sr-only">Buscar paciente</span><input type="search" wire:model.live.debounce.300ms="patientSearch" placeholder="Buscar por nombre, documento o HC…" class="field !py-2 text-sm" maxlength="60"></label>
                                <ul class="mt-2 space-y-1">
                                    @foreach($suggested->merge($patientMatches)->unique('id') as $m)
                                        <li class="flex items-center justify-between gap-2 rounded-xl px-3 py-2 text-sm hover:bg-surface-2"><span class="min-w-0 truncate"><span class="font-mono text-xs text-muted">{{ $m->record_number }}</span> {{ $m->fullName() }} · {{ $m->maskedId() }}</span>
                                            <button type="button" wire:click="linkPatient({{ $m->id }})" class="btn-ghost btn-sm">Vincular</button></li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif

                    @if($rescheduling)
                        <form wire:submit="reschedule" class="space-y-3 rounded-2xl border border-line p-4">
                            <p class="font-medium">Reprogramar</p>
                            <div class="grid grid-cols-2 gap-3">
                                <div><label for="r-date" class="field-label">Fecha</label><input id="r-date" type="date" wire:model.live="newDate" class="field" min="{{ now('America/Guayaquil')->toDateString() }}">@error('newDate')<p class="field-error">{{ $message }}</p>@enderror</div>
                                <div><label for="r-time" class="field-label">Horario</label><select id="r-time" wire:model="newTime" class="field">@forelse($slots as $s)<option>{{ $s }}</option>@empty<option value="">Sin horarios ese día</option>@endforelse</select>@error('newTime')<p class="field-error">{{ $message }}</p>@enderror</div>
                            </div>
                            <div class="flex justify-end gap-2"><button type="button" wire:click="$set('rescheduling', false)" class="btn-ghost btn-sm">Volver</button><button type="submit" class="btn-primary btn-sm">Guardar</button></div>
                        </form>
                    @endif

                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-muted">Historial</h3>
                        <ol class="mt-3 space-y-3 border-l border-line pl-4">
                            @forelse($selected->history as $h)
                                <li class="relative"><span class="absolute -left-[21px] top-1.5 size-2.5 rounded-full bg-brand-500 ring-4 ring-surface"></span>
                                    <p class="font-medium">{{ $statuses[$h->to_status]['label'] ?? $h->to_status }}</p>
                                    <p class="text-xs text-muted">{{ $h->created_at?->format('d/m/Y H:i') }} · {{ $h->user?->name ?? 'Sitio web' }}@if($h->detail) · {{ $h->detail }}@endif</p></li>
                            @empty
                                <li class="text-xs text-muted">Sin movimientos registrados.</li>
                            @endforelse
                        </ol>
                    </div>
                </div>
                @if($canUpdate && in_array($selected->status, ['confirmed', 'rescheduled'], true))
                    <div class="grid grid-cols-2 gap-2 border-t border-line px-4 pt-4">
                        <button type="button" wire:click="markAttended" class="btn-navy btn-sm"><x-icon name="user-check" :size="15" /> Atendida</button>
                        <button type="button" wire:click="markNoShow" wire:confirm="¿Registrar que el paciente no asistió?" class="btn-ghost btn-sm">No asistió</button>
                    </div>
                @endif
                @if($canUpdate && in_array($selected->status, \App\Models\AppointmentRequest::BLOCKING, true))
                    <div class="grid grid-cols-3 gap-2 border-t border-line p-4">
                        <button type="button" wire:click="confirm" @disabled($selected->status === 'confirmed') class="btn-primary btn-sm">Confirmar</button>
                        <button type="button" wire:click="startReschedule" class="btn-ghost btn-sm">Reprogramar</button>
                        <button type="button" wire:click="cancel" wire:confirm="¿Cancelar esta solicitud?" class="btn btn-sm border border-rose-200 text-rose-600 hover:bg-rose-50 dark:border-rose-500/30 dark:hover:bg-rose-500/10">Cancelar</button>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
