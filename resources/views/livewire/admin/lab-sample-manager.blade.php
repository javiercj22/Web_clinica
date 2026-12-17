<x-admin.shell note="La recepción y el rechazo de muestras se registran desde el detalle de cada orden; aquí tienes la cola de pendientes y el registro completo.">
    <div class="grid gap-6 xl:grid-cols-[340px_minmax(0,1fr)]">
        <section class="card self-start p-5" aria-labelledby="h-await">
            <h2 id="h-await" class="font-display font-semibold">Pendientes de muestra</h2>
            <ul class="mt-4 space-y-2">
                @forelse($awaiting as $o)
                    <li><a href="{{ route('admin.lab.orders.show', $o) }}" class="block rounded-xl border border-line p-3 text-sm transition hover:border-brand-400">
                        <div class="flex items-center justify-between"><span class="font-mono text-xs font-semibold">{{ $o->code }}</span>@if($o->priority === 'urgent')<span class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-semibold text-rose-800 dark:bg-rose-500/15 dark:text-rose-300">Urgente</span>@endif</div>
                        <p class="mt-1 truncate">{{ $o->patient->fullName() }}</p>
                        <p class="text-xs text-muted">{{ $o->pending_count }} examen(es) · {{ $o->requested_at->diffForHumans() }}</p></a></li>
                @empty
                    <li class="py-6 text-center text-sm text-muted">No hay órdenes esperando muestra.</li>
                @endforelse
            </ul>
        </section>
        <div class="card overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-line p-4 sm:flex-row">
                <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2 sm:w-72"><x-icon name="search" :size="16" class="text-muted" /><span class="sr-only">Buscar</span><input wire:model.live.debounce.300ms="search" type="search" placeholder="Muestra, orden o paciente…" class="w-full bg-transparent text-sm focus:outline-none"></label>
                <label class="rounded-xl border border-line bg-page px-3 py-2"><span class="sr-only">Estado</span><select wire:model.live="status" class="bg-transparent text-sm focus:outline-none"><option value="">Todas</option>@foreach(\App\Models\LabSample::STATUSES as $k => $l)<option value="{{ $k }}">{{ $l }}s</option>@endforeach</select></label>
            </div>
            <x-admin.table :head="['Muestra', 'Orden', 'Paciente', 'Tipo', 'Recepción', 'Estado']" min="820px" target="search,status,gotoPage,nextPage,previousPage">
                @forelse($samples as $s)
                    <tr class="hover:bg-page/60">
                        <td class="px-5 py-3 font-mono text-xs font-semibold">{{ $s->code }}<span class="block font-sans font-normal text-muted">{{ $s->items_count }} examen(es)</span></td>
                        <td class="px-5 py-3"><a href="{{ route('admin.lab.orders.show', $s->order) }}" class="font-mono text-xs text-accent hover:underline">{{ $s->order->code }}</a></td>
                        <td class="px-5 py-3">{{ $s->order->patient->fullName() }}</td>
                        <td class="px-5 py-3 text-muted">{{ \App\Models\LabExam::SAMPLE_TYPES[$s->sample_type] ?? $s->sample_type }}</td>
                        <td class="px-5 py-3 text-xs text-muted">{{ $s->received_at->format('d/m/Y H:i') }}<br>{{ $s->receiver?->name }}</td>
                        <td class="px-5 py-3"><span @class(['rounded-full px-2.5 py-1 text-[11px] font-semibold', 'bg-cyan-100 text-cyan-900 dark:bg-cyan-400/15 dark:text-cyan-300' => $s->status === 'received', 'bg-rose-100 text-rose-800 dark:bg-rose-500/15 dark:text-rose-300' => $s->status === 'rejected'])>{{ \App\Models\LabSample::STATUSES[$s->status] }}</span>
                            @if($s->rejection_reason)<p class="mt-1 max-w-[16rem] truncate text-xs text-muted" title="{{ $s->rejection_reason }}">{{ $s->rejection_reason }}</p>@endif</td>
                    </tr>
                @empty
                    <x-admin.empty-row :cols="6" text="Aún no hay muestras registradas." />
                @endforelse
            </x-admin.table>
            @if($samples->hasPages())<div class="border-t border-line px-5 py-3">{{ $samples->links() }}</div>@endif
        </div>
    </div>
</x-admin.shell>
