<x-admin.shell note="Cada orden agrupa uno o varios exámenes; el avance de cada examen se controla individualmente desde el detalle de la orden.">
    <div class="card overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-line p-4 xl:flex-row xl:items-center xl:justify-between">
            <div class="flex flex-wrap gap-3">
                <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2 sm:w-64"><x-icon name="search" :size="16" class="text-muted" /><span class="sr-only">Buscar</span><input wire:model.live.debounce.300ms="search" type="search" placeholder="Código o paciente…" class="w-full bg-transparent text-sm focus:outline-none"></label>
                <label class="rounded-xl border border-line bg-page px-3 py-2"><span class="sr-only">Estado</span><select wire:model.live="status" class="bg-transparent text-sm focus:outline-none"><option value="">Todos los estados</option>@foreach(\App\Models\LabOrder::STATUSES as $k => [$l])<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
                <label class="rounded-xl border border-line bg-page px-3 py-2"><span class="sr-only">Prioridad</span><select wire:model.live="priority" class="bg-transparent text-sm focus:outline-none"><option value="">Toda prioridad</option>@foreach(\App\Models\LabOrder::PRIORITIES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
                <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-1.5 text-xs text-muted">Desde <input type="date" wire:model.live="from" class="bg-transparent text-sm text-ink focus:outline-none"></label>
                <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-1.5 text-xs text-muted">Hasta <input type="date" wire:model.live="to" class="bg-transparent text-sm text-ink focus:outline-none"></label>
            </div>
            @if($canCreate)<button type="button" wire:click="openForm" class="btn-primary btn-sm"><x-icon name="plus" :size="15" /> Nueva orden</button>@endif
        </div>
        <x-admin.table :head="['Orden', 'Paciente', 'Solicitante', 'Exámenes', 'Prioridad', 'Entrega estimada', 'Estado', '']" min="980px" target="search,status,priority,from,to,gotoPage,nextPage,previousPage">
            @forelse($orders as $o)
                <tr wire:key="ord-{{ $o->id }}" class="hover:bg-page/60">
                    <td class="px-5 py-3"><a href="{{ route('admin.lab.orders.show', $o) }}" class="font-mono text-xs font-semibold text-accent hover:underline">{{ $o->code }}</a><p class="text-xs text-muted">{{ $o->requested_at->format('d/m/Y H:i') }}</p></td>
                    <td class="px-5 py-3"><span class="block">{{ $o->patient->fullName() }}</span><span class="font-mono text-xs text-muted">{{ $o->patient->record_number }}</span></td>
                    <td class="px-5 py-3 text-muted">{{ $o->professional?->name ?? '—' }}</td>
                    <td class="px-5 py-3 text-muted">{{ $o->items_count }}</td>
                    <td class="px-5 py-3">@if($o->priority === 'urgent')<span class="rounded-full bg-rose-100 px-2.5 py-1 text-[11px] font-semibold text-rose-800 dark:bg-rose-500/15 dark:text-rose-300">Urgente</span>@else<span class="text-xs text-muted">Normal</span>@endif</td>
                    <td class="px-5 py-3 text-muted">{{ $o->due_at?->format('d/m/Y H:i') }}</td>
                    <td class="px-5 py-3"><span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ \App\Models\LabOrder::STATUSES[$o->status][1] }}">{{ \App\Models\LabOrder::STATUSES[$o->status][0] }}</span></td>
                    <td class="px-5 py-3 text-right"><a href="{{ route('admin.lab.orders.show', $o) }}" class="btn-ghost btn-sm">Abrir</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-5 py-16 text-center"><x-icon name="flask-conical" :size="28" class="mx-auto text-muted" /><p class="mt-3 font-medium">Sin órdenes</p><p class="text-sm text-muted">Ajusta los filtros o registra una nueva orden.</p></td></tr>
            @endforelse
        </x-admin.table>
        @if($orders->hasPages())<div class="border-t border-line px-5 py-3">{{ $orders->links() }}</div>@endif
    </div>

    @if($showForm)
        <div class="fixed inset-0 z-[60] flex justify-end bg-navy-950/60 backdrop-blur-sm" wire:click.self="$set('showForm', false)" role="dialog" aria-modal="true" aria-labelledby="ord-title" x-data x-on:keydown.escape.window="$wire.set('showForm', false)">
            <form wire:submit="save" class="flex h-full w-full max-w-3xl flex-col bg-surface shadow-2xl" x-trap.noscroll="true">
                <div class="flex items-center justify-between border-b border-line px-6 py-5"><h2 id="ord-title" class="text-xl font-semibold">Nueva orden de laboratorio</h2><button type="button" wire:click="$set('showForm', false)" class="rounded-lg p-1 text-muted hover:text-ink" aria-label="Cerrar"><x-icon name="x" :size="20" /></button></div>
                <div class="flex-1 space-y-6 overflow-y-auto p-6">
                    <fieldset><legend class="field-label">Paciente</legend>
                        @if($patient)
                            <div class="flex items-center justify-between rounded-2xl border border-line p-3 text-sm"><span><span class="font-mono text-xs text-muted">{{ $patient->record_number }}</span> {{ $patient->fullName() }} · {{ $patient->age() }} años</span><button type="button" wire:click="$set('patientId', null)" class="text-xs text-accent">Cambiar</button></div>
                        @else
                            <input type="search" wire:model.live.debounce.300ms="patientSearch" placeholder="Nombre, documento o N.º de historia…" class="field" maxlength="60" aria-label="Buscar paciente">
                            <ul class="mt-2 space-y-1">@foreach($patientMatches as $m)<li><button type="button" wire:click="selectPatient({{ $m->id }})" class="w-full rounded-xl px-3 py-2 text-left text-sm hover:bg-surface-2"><span class="font-mono text-xs text-muted">{{ $m->record_number }}</span> {{ $m->fullName() }}</button></li>@endforeach</ul>
                        @endif
                        @error('patientId')<p class="field-error">{{ $message }}</p>@enderror
                    </fieldset>

                    <fieldset><legend class="field-label">Exámenes</legend>
                        @if($selectedExams->isNotEmpty())
                            <div class="mb-3 flex flex-wrap gap-2">@foreach($selectedExams as $x)<span class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-3 py-1 text-xs font-medium text-accent dark:bg-brand-400/10">{{ $x->code }} · {{ $x->name }}</span>@endforeach</div>
                        @endif
                        <input type="search" wire:model.live.debounce.250ms="examSearch" placeholder="Filtrar catálogo…" class="field !py-2" aria-label="Filtrar exámenes">
                        <div class="mt-3 max-h-72 space-y-4 overflow-y-auto rounded-2xl border border-line p-3">
                            @forelse($catalog as $cat => $list)
                                <div><p class="mb-1 text-[11px] font-semibold uppercase tracking-wider text-muted">{{ \App\Models\LabExam::CATEGORIES[$cat] ?? $cat }}</p>
                                    @foreach($list as $x)
                                        <label class="flex cursor-pointer items-start gap-3 rounded-xl px-2 py-1.5 text-sm hover:bg-surface-2"><input type="checkbox" wire:model.live="exams" value="{{ $x->id }}" class="mt-0.5 size-4 accent-brand-600">
                                            <span><span class="font-medium">{{ $x->name }}</span> <span class="font-mono text-xs text-muted">{{ $x->code }}</span><span class="block text-xs text-muted">{{ $x->sampleLabel() }} · {{ $x->turnaround_hours }} h</span></span></label>
                                    @endforeach
                                </div>
                            @empty
                                <p class="py-4 text-center text-sm text-muted">No hay exámenes activos que coincidan.</p>
                            @endforelse
                        </div>
                        @error('exams')<p class="field-error">{{ $message }}</p>@enderror
                    </fieldset>

                    <div class="grid gap-4 sm:grid-cols-2">
                        @unless($isDoctor)
                            <div><label for="o-pro" class="field-label">Profesional solicitante <span class="font-normal text-muted">(opcional)</span></label><select id="o-pro" wire:model="professionalId" class="field"><option value="">Sin solicitante / particular</option>@foreach($professionals as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
                        @endunless
                        <div><label for="o-pri" class="field-label">Prioridad</label><select id="o-pri" wire:model="orderPriority" class="field">@foreach(\App\Models\LabOrder::PRIORITIES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    </div>
                    <div><label for="o-notes" class="field-label">Observaciones <span class="font-normal text-muted">(opcional)</span></label><textarea id="o-notes" wire:model="notes" rows="2" maxlength="1000" class="field"></textarea></div>
                </div>
                <div class="flex justify-end gap-2 border-t border-line px-6 py-4"><button type="button" wire:click="$set('showForm', false)" class="btn-ghost btn-sm">Cancelar</button><button type="submit" class="btn-primary btn-sm" wire:loading.attr="disabled"><x-icon name="check" :size="15" /> Registrar orden</button></div>
            </form>
        </div>
    @endif
</x-admin.shell>
