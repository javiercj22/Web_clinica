<div class="space-y-4">
    <div class="flex items-center justify-between gap-3">
        <p class="text-sm text-muted">{{ $canResults ? 'Órdenes, estado de cada examen e informes publicados o en revisión.' : 'Estado de las órdenes. Los informes sólo los ven el laboratorio y los médicos tratantes.' }}</p>
        @if($canOrder)<a href="{{ route('admin.module', ['module' => 'ordenes', 'paciente' => $p->id]) }}" class="btn-primary btn-sm"><x-icon name="plus" :size="15" /> Nueva orden</a>@endif
    </div>
    @forelse($labOrders as $o)
        <article class="card p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <a href="{{ route('admin.lab.orders.show', $o) }}" class="font-mono text-sm font-semibold text-accent hover:underline">{{ $o->code }}</a>
                <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ \App\Models\LabOrder::STATUSES[$o->status][1] }}">{{ \App\Models\LabOrder::STATUSES[$o->status][0] }}</span>
            </div>
            <p class="text-xs text-muted">{{ $o->requested_at->format('d/m/Y H:i') }} · {{ $o->professional?->name ?? 'Particular' }}</p>
            <ul class="mt-3 divide-y divide-line text-sm">
                @foreach($o->items as $it)
                    <li class="flex flex-wrap items-center gap-3 py-2">
                        <span class="min-w-0 flex-1">{{ $it->exam->name }}</span>
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ \App\Models\LabOrderItem::STATUSES[$it->status][1] }}">{{ $it->label() }}</span>
                        @if($canResults && $it->currentDocument)
                            <a href="{{ route('admin.documents.lab', [$it->currentDocument, 'ver']) }}" target="_blank" rel="noopener" class="text-xs font-medium text-accent hover:underline">Informe v{{ $it->currentDocument->version }}</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </article>
    @empty
        <div class="card px-6 py-12 text-center text-sm text-muted">Sin órdenes de laboratorio.</div>
    @endforelse
</div>
