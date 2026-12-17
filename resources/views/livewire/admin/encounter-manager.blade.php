<x-admin.shell note="Registra las atenciones de tus pacientes. Los borradores sólo los ves tú; al cerrarlas quedan firmadas y cualquier corrección conserva la versión anterior.">
    @unless($linked)
        <div class="mb-6 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 dark:bg-amber-400/10 dark:text-amber-100">Tu usuario no está vinculado a una ficha de profesional. Pide a un administrador que la asigne en «Usuarios».</div>
    @endunless

    <div class="grid gap-6 xl:grid-cols-[360px_minmax(0,1fr)]">
        <section class="card self-start p-5" aria-labelledby="h-today">
            <div class="flex items-center justify-between"><h2 id="h-today" class="font-display font-semibold">Agenda de hoy</h2><span class="text-xs text-muted">{{ now('America/Guayaquil')->isoFormat('ddd D MMM') }}</span></div>
            <ul class="mt-4 space-y-2">
                @forelse($agenda as $a)
                    <li class="rounded-xl border border-line p-3 text-sm">
                        <div class="flex items-center justify-between gap-2"><span class="font-semibold">{{ $a->preferred_time }}</span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ \App\Models\AppointmentRequest::STATUSES[$a->status]['class'] }}">{{ \App\Models\AppointmentRequest::STATUSES[$a->status]['label'] }}</span></div>
                        <p class="mt-1 truncate">{{ $a->patient?->fullName() ?? $a->patient_name }}</p>
                        @if($a->patient && $a->status !== 'attended')
                            <a href="{{ route('admin.encounters.create', ['patient' => $a->patient_id, 'cita' => $a->id]) }}" class="btn-primary btn-sm mt-2 w-full"><x-icon name="stethoscope" :size="14" /> Iniciar atención</a>
                        @elseif(! $a->patient)
                            <p class="mt-1 text-[11px] text-muted">Sin ficha vinculada: recepción debe vincularla.</p>
                        @endif
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-muted">Sin citas para hoy.</li>
                @endforelse
            </ul>
        </section>

        <div class="card overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-line p-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-col gap-3 sm:flex-row">
                    <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2 sm:w-72"><x-icon name="search" :size="16" class="text-muted" /><span class="sr-only">Buscar</span><input wire:model.live.debounce.300ms="search" type="search" placeholder="Paciente o N.º de historia…" class="w-full bg-transparent text-sm focus:outline-none"></label>
                    <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2"><span class="sr-only">Estado</span><select wire:model.live="status" class="bg-transparent text-sm focus:outline-none"><option value="">Todas</option><option value="draft">Borradores ({{ $drafts }})</option><option value="closed">Cerradas</option></select></label>
                </div>
                @if($linked)<button type="button" wire:click="$set('picking', true)" class="btn-primary btn-sm"><x-icon name="plus" :size="15" /> Nueva atención</button>@endif
            </div>
            <x-admin.table :head="['Código', 'Fecha', 'Paciente', 'Especialidad', 'Estado', '']" min="720px" target="search,status,gotoPage,nextPage,previousPage">
                @forelse($encounters as $e)
                    <tr wire:key="enc-{{ $e->id }}" class="hover:bg-page/60">
                        <td class="px-5 py-3 font-mono text-xs">{{ $e->code }}</td>
                        <td class="px-5 py-3">{{ $e->attended_at->timezone('America/Guayaquil')->format('d/m/Y H:i') }}</td>
                        <td class="px-5 py-3"><span class="block">{{ $e->patient->fullName() }}</span><span class="font-mono text-xs text-muted">{{ $e->patient->record_number }}</span></td>
                        <td class="px-5 py-3 text-muted">{{ $e->specialty?->name ?? '—' }}</td>
                        <td class="px-5 py-3"><span @class(['rounded-full px-2.5 py-1 text-[11px] font-semibold', 'bg-amber-100 text-amber-800 dark:bg-amber-400/15 dark:text-amber-300' => ! $e->isClosed(), 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-300' => $e->isClosed()])>{{ $e->isClosed() ? 'Cerrada' : 'Borrador' }}@if($e->version > 1) · v{{ $e->version }}@endif</span></td>
                        <td class="px-5 py-3 text-right"><a href="{{ route('admin.encounters.show', $e) }}" class="btn-ghost btn-sm">Abrir</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-16 text-center"><x-icon name="clipboard-plus" :size="28" class="mx-auto text-muted" /><p class="mt-3 font-medium">Sin atenciones</p><p class="text-sm text-muted">Inicia una desde la agenda de hoy o con «Nueva atención».</p></td></tr>
                @endforelse
            </x-admin.table>
            @if($encounters->hasPages())<div class="border-t border-line px-5 py-3">{{ $encounters->links() }}</div>@endif
        </div>
    </div>

    @if($picking)
        <div class="fixed inset-0 z-[60] grid place-items-start justify-center overflow-y-auto bg-navy-950/60 p-4 pt-[12vh] backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="pick-title" wire:click.self="$set('picking', false)" x-data x-on:keydown.escape.window="$wire.set('picking', false)">
            <div class="w-full max-w-lg rounded-3xl bg-surface p-6 shadow-2xl" x-trap="true">
                <h2 id="pick-title" class="text-lg font-semibold">¿A qué paciente atiendes?</h2>
                <label class="mt-4 block"><span class="sr-only">Buscar paciente</span><input type="search" wire:model.live.debounce.300ms="patientSearch" placeholder="Nombre, documento o N.º de historia…" class="field" autofocus maxlength="60"></label>
                <ul class="mt-3 max-h-80 space-y-1 overflow-y-auto">
                    @forelse($matches as $m)
                        <li><a href="{{ route('admin.encounters.create', $m) }}" class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm hover:bg-surface-2"><span><span class="font-mono text-xs text-muted">{{ $m->record_number }}</span> {{ $m->fullName() }}</span><span class="text-xs text-muted">{{ $m->age() }} años</span></a></li>
                    @empty
                        <li class="px-3 py-6 text-center text-sm text-muted">{{ mb_strlen(trim($patientSearch)) >= 2 ? 'Sin coincidencias. El paciente debe estar registrado en «Pacientes».' : 'Escribe al menos 2 caracteres.' }}</li>
                    @endforelse
                </ul>
                <div class="mt-4 flex justify-end"><button type="button" wire:click="$set('picking', false)" class="btn-ghost btn-sm">Cancelar</button></div>
            </div>
        </div>
    @endif
</x-admin.shell>
