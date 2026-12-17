<x-admin.shell note="Un resultado sólo llega al paciente después de ser validado por un profesional autorizado y publicado. Abre la orden para revisar el informe y actuar.">
    <div class="mb-4 flex gap-1 overflow-x-auto border-b border-line" role="tablist" aria-label="Colas de resultados">
        @foreach(\App\Livewire\Admin\LabResultQueue::QUEUES as $k => $l)
            <button type="button" role="tab" aria-selected="{{ $queue === $k ? 'true' : 'false' }}" wire:click="$set('queue', '{{ $k }}')"
                    @class(['-mb-px inline-flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium', 'border-brand-600 text-accent' => $queue === $k, 'border-transparent text-muted hover:text-ink' => $queue !== $k])>
                {{ $l }} <span class="rounded-full bg-surface-2 px-2 text-[11px]">{{ $counts[$k] ?? 0 }}</span></button>
        @endforeach
    </div>
    <div class="card overflow-hidden">
        <div class="border-b border-line p-4"><label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2 sm:w-72"><x-icon name="search" :size="16" class="text-muted" /><span class="sr-only">Buscar</span><input wire:model.live.debounce.300ms="search" type="search" placeholder="Orden o paciente…" class="w-full bg-transparent text-sm focus:outline-none"></label></div>
        <x-admin.table :head="['Examen', 'Orden', 'Paciente', $queue === 'published' ? 'Publicado' : 'Entrega estimada', 'Informe', '']" min="860px" target="queue,search,gotoPage,nextPage,previousPage">
            @forelse($items as $it)
                @php($late = $queue !== 'published' && $it->due_at?->isPast())
                <tr class="hover:bg-page/60">
                    <td class="px-5 py-3"><span class="font-medium">{{ $it->exam->name }}</span> <span class="font-mono text-xs text-muted">{{ $it->exam->code }}</span></td>
                    <td class="px-5 py-3 font-mono text-xs">{{ $it->order->code }}</td>
                    <td class="px-5 py-3">{{ $it->order->patient->fullName() }}</td>
                    <td @class(['px-5 py-3 text-xs', 'font-semibold text-rose-600' => $late, 'text-muted' => ! $late])>{{ $queue === 'published' ? $it->published_at?->format('d/m/Y H:i') : $it->due_at?->format('d/m/Y H:i') }}@if($late) · vencido @endif</td>
                    <td class="px-5 py-3 text-xs text-muted">@if($it->currentDocument)v{{ $it->currentDocument->version }} · {{ $it->currentDocument->uploader?->name }}@else—@endif</td>
                    <td class="px-5 py-3 text-right"><a href="{{ route('admin.lab.orders.show', $it->order) }}" class="btn-ghost btn-sm">Abrir orden</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-5 py-16 text-center"><x-icon name="circle-check" :size="28" class="mx-auto text-emerald-600" /><p class="mt-3 font-medium">Cola vacía</p><p class="text-sm text-muted">No hay exámenes en «{{ \App\Livewire\Admin\LabResultQueue::QUEUES[$queue] }}».</p></td></tr>
            @endforelse
        </x-admin.table>
        @if($items->hasPages())<div class="border-t border-line px-5 py-3">{{ $items->links() }}</div>@endif
    </div>
</x-admin.shell>
