@php($P = \App\Models\Patient::class)
<div x-data="{ toast: null, t: null }" @toast.window="toast = $event.detail.message; clearTimeout(t); t = setTimeout(() => toast = null, 3000)">
    <div x-show="toast" x-cloak x-transition class="fixed bottom-6 right-6 z-[70] flex items-center gap-3 rounded-2xl bg-navy px-5 py-3.5 text-sm text-white shadow-2xl dark:bg-surface-2" role="status" aria-live="polite"><x-icon name="circle-check" :size="18" class="text-emerald-400" /><span x-text="toast"></span></div>
    {{-- Cabecera de la ficha --}}
    <div class="card mb-6 flex flex-col gap-5 p-6 sm:flex-row sm:items-center">
        <span class="grid size-16 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-xl font-semibold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($p->first_name, 0, 1).mb_substr($p->last_name, 0, 1)) }}</span>
        <div class="min-w-0 flex-1">
            <p class="font-mono text-xs text-muted">{{ $p->record_number }}</p>
            <h2 class="font-display text-xl font-semibold">{{ $p->last_name }}, {{ $p->first_name }}</h2>
            <p class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted">
                <span>{{ $P::ID_TYPES[$p->id_type] }} {{ $p->id_number }}</span>
                <span>{{ $p->age() }} años · {{ $P::SEXES[$p->sex] ?? '' }}</span>
                <span>Nac. {{ $p->birth_date->format('d/m/Y') }}</span>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <span @class(['rounded-full px-3 py-1 text-xs font-semibold', 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-300' => $p->status === 'active', 'bg-surface-2 text-muted' => $p->status !== 'active'])>{{ $P::STATUSES[$p->status] }}</span>
            @if($p->identity_verified_at)
                <span class="inline-flex items-center gap-1 rounded-full bg-sky-100 px-3 py-1 text-xs font-semibold text-sky-800 dark:bg-sky-400/15 dark:text-sky-300"><x-icon name="badge-check" :size="13" /> Identidad verificada</span>
            @else
                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800 dark:bg-amber-400/15 dark:text-amber-300">Identidad sin verificar</span>
            @endif
        </div>
    </div>

    {{-- Pestañas --}}
    <div class="mb-6 flex gap-1 overflow-x-auto border-b border-line" role="tablist" aria-label="Secciones de la ficha">
        @foreach($tabs as $key => [$label, $icon])
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    @class(['-mb-px inline-flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition', 'border-brand-600 text-accent' => $tab === $key, 'border-transparent text-muted hover:text-ink' => $tab !== $key])>
                <x-icon :name="$icon" :size="16" /> {{ $label }}
            </button>
        @endforeach
    </div>

    <div wire:loading.class="opacity-60" wire:target="tab" role="tabpanel">
        @if($tab === 'resumen')
            <div class="grid gap-6 lg:grid-cols-3">
                <section class="card p-6 lg:col-span-2" aria-labelledby="h-contact">
                    <h3 id="h-contact" class="font-display font-semibold">Datos de contacto</h3>
                    <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                        <div><dt class="text-xs text-muted">Teléfono</dt><dd class="font-medium">{{ $p->phone ?? '—' }}</dd></div>
                        <div><dt class="text-xs text-muted">Correo</dt><dd class="font-medium break-all">{{ $p->email ?? '—' }}</dd></div>
                        <div class="sm:col-span-2"><dt class="text-xs text-muted">Dirección</dt><dd class="font-medium">{{ collect([$p->address, $p->city])->filter()->implode(', ') ?: '—' }}</dd></div>
                        <div><dt class="text-xs text-muted">Contacto de emergencia</dt><dd class="font-medium">{{ $p->emergency_name ?? '—' }}</dd></div>
                        <div><dt class="text-xs text-muted">Teléfono de emergencia</dt><dd class="font-medium">{{ $p->emergency_phone ?? '—' }}</dd></div>
                    </dl>
                    @if($p->admin_notes)<div class="mt-5 rounded-xl bg-page p-4 text-sm"><p class="text-xs text-muted">Notas administrativas</p><p class="mt-1 whitespace-pre-line">{{ $p->admin_notes }}</p></div>@endif
                </section>
                <section class="card p-6" aria-labelledby="h-reg">
                    <h3 id="h-reg" class="font-display font-semibold">Registro</h3>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div><dt class="text-xs text-muted">Registrado</dt><dd>{{ $p->created_at->format('d/m/Y H:i') }}</dd></div>
                        <div><dt class="text-xs text-muted">Identidad verificada</dt><dd>{{ $p->identity_verified_at ? $p->identity_verified_at->format('d/m/Y').' · '.($p->verifier?->name ?? '—') : 'Pendiente' }}</dd></div>
                    </dl>
                    @isset($portalSlot){{ $portalSlot }}@endisset
                </section>
            </div>
        @elseif($tab === 'citas')
            <div class="card overflow-hidden">
                <x-admin.table :head="['Código', 'Fecha', 'Especialidad', 'Profesional', 'Estado']" min="640px" target="tab">
                    @forelse($appointments as $a)
                        <tr><td class="px-5 py-3 font-mono text-xs">{{ $a->reference }}</td><td class="px-5 py-3">{{ $a->preferred_date->format('d/m/Y') }} · {{ $a->preferred_time }}</td><td class="px-5 py-3 text-muted">{{ $a->specialty?->name }}</td><td class="px-5 py-3 text-muted">{{ $a->professional?->name ?? 'Sin preferencia' }}</td>
                            <td class="px-5 py-3"><span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ \App\Models\AppointmentRequest::STATUSES[$a->status]['class'] }}">{{ \App\Models\AppointmentRequest::STATUSES[$a->status]['label'] }}</span></td></tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center text-sm text-muted">Sin citas vinculadas. Desde «Citas médicas» puedes vincular una solicitud a esta ficha.</td></tr>
                    @endforelse
                </x-admin.table>
            </div>
        @elseif($tab === 'clinico')
            @includeIf('livewire.admin.partials.patient-clinical')
        @elseif($tab === 'laboratorio')
            @includeIf('livewire.admin.partials.patient-lab')
        @elseif($tab === 'portal')
            @include('livewire.admin.partials.patient-portal')
        @elseif($tab === 'actividad')
            <div class="card overflow-hidden">
                <ul class="divide-y divide-line">
                    @forelse($activity as $log)
                        <li class="flex flex-wrap items-center gap-x-4 gap-y-1 px-6 py-3 text-sm">
                            <span class="rounded-full bg-surface-2 px-2.5 py-0.5 text-[11px] font-semibold">{{ \App\Support\AuditLabels::action($log->action) }}</span>
                            <span class="min-w-0 flex-1 truncate">{{ \App\Support\AuditLabels::subject($log->subject_type) }} · {{ $log->description }}</span>
                            <span class="text-xs text-muted">{{ $log->user?->name ?? 'Portal / sistema' }} · {{ $log->created_at?->format('d/m/Y H:i') }}</span>
                        </li>
                    @empty
                        <li class="px-6 py-12 text-center text-sm text-muted">Sin actividad registrada.</li>
                    @endforelse
                </ul>
            </div>
        @endif
    </div>
</div>
