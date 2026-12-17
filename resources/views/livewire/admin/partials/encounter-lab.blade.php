<section class="card p-6" aria-labelledby="s-lab">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 id="s-lab" class="font-display font-semibold">Exámenes solicitados</h2>
        @if(auth()->user()->hasPermission('ordenes', 'create') && auth()->user()->professional_id === $e->professional_id)
            <a href="{{ route('admin.module', ['module' => 'ordenes', 'paciente' => $e->patient_id, 'atencion' => $e->id]) }}" class="btn-ghost btn-sm"><x-icon name="flask-conical" :size="15" /> Solicitar exámenes</a>
        @endif
    </div>
    <ul class="mt-3 space-y-2 text-sm">
        @forelse($e->labOrders()->with('items.exam:id,name')->get() as $o)
            <li class="flex flex-wrap items-center gap-2 rounded-xl bg-page px-3 py-2">
                <a href="{{ route('admin.lab.orders.show', $o) }}" class="font-mono text-xs font-semibold text-accent hover:underline">{{ $o->code }}</a>
                <span class="text-muted">{{ $o->items->pluck('exam.name')->implode(', ') }}</span>
                <span class="ml-auto rounded-full px-2 py-0.5 text-[10px] font-semibold {{ \App\Models\LabOrder::STATUSES[$o->status][1] }}">{{ \App\Models\LabOrder::STATUSES[$o->status][0] }}</span>
            </li>
        @empty
            <li class="text-muted">Sin exámenes solicitados en esta atención.</li>
        @endforelse
    </ul>
</section>
