<x-portal.shell title="Mis citas" :account="$account" :patient="$patient" :people="$people" :unread="$unread">
    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-line p-5"><h2 class="font-display font-semibold">Historial de citas</h2><a href="{{ route('appointment') }}" class="btn-primary btn-sm"><x-icon name="plus" :size="15" /> Solicitar cita</a></div>
        <ul class="divide-y divide-line">
            @forelse($appointments as $a)
                <li class="flex flex-wrap items-center gap-4 px-5 py-4 text-sm">
                    <span class="w-40 font-medium">{{ $a->preferred_date->isoFormat('D MMM YYYY') }} · {{ $a->preferred_time }}</span>
                    <span class="min-w-0 flex-1">{{ $a->specialty?->name }} <span class="text-muted">· {{ $a->professional?->name ?? 'Profesional por asignar' }}</span></span>
                    <span class="font-mono text-xs text-muted">{{ $a->reference }}</span>
                    <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ \App\Models\AppointmentRequest::STATUSES[$a->status]['class'] }}">{{ \App\Models\AppointmentRequest::STATUSES[$a->status]['label'] }}</span>
                </li>
            @empty
                <li class="px-5 py-12 text-center text-sm text-muted">No hay citas registradas en tu ficha.</li>
            @endforelse
        </ul>
        @if($appointments->hasPages())<div class="border-t border-line px-5 py-3">{{ $appointments->links() }}</div>@endif
    </div>
    <p class="mt-4 text-xs text-muted">¿Necesitas cambiar o cancelar una cita? Comunícate con el centro.</p>
</x-portal.shell>
