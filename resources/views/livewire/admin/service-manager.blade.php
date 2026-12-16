<x-admin.shell note="Los servicios activos se ofrecen como opción en el asistente de citas de su especialidad. Publica precios sólo si están autorizados.">
    <div class="card overflow-hidden">
        <x-admin.toolbar placeholder="Buscar servicio…" :filters="['' => 'Todas las especialidades'] + $specialties" button="Nuevo servicio" />
        <x-admin.table :head="['Servicio', 'Especialidad', 'Duración', 'Precio', 'Activo', '']">
            @forelse($items as $s)
                <tr wire:key="svc-{{ $s->id }}" class="transition hover:bg-page/60">
                    <td class="px-5 py-3"><p class="font-medium">{{ $s->name }}</p>@if($s->description)<p class="max-w-md truncate text-xs text-muted">{{ $s->description }}</p>@endif</td>
                    <td class="px-5 py-3 text-muted">{{ $s->specialty?->name }}</td>
                    <td class="px-5 py-3 text-muted">{{ $s->duration_minutes }} min</td>
                    <td class="px-5 py-3">{{ $s->price !== null ? '$'.number_format($s->price, 2) : '—' }}</td>
                    <td class="px-5 py-3"><x-admin.switch :id="$s->id" :on="$s->is_active" :label="'Activo: '.$s->name" /></td>
                    <td class="px-5 py-3 text-right"><x-admin.row-actions :id="$s->id" :label="$s->name" /></td>
                </tr>
            @empty
                <x-admin.empty-row :cols="6" text="Crea el primer servicio de una especialidad." />
            @endforelse
        </x-admin.table>
        @if($items->hasPages())<div class="border-t border-line px-5 py-3">{{ $items->links() }}</div>@endif
    </div>

    @if($showForm)
        <x-admin.drawer :title="$editingId ? 'Editar servicio' : 'Nuevo servicio'">
            <x-admin.field name="specialty_id" label="Especialidad" :options="['' => 'Selecciona…'] + $specialties" />
            <x-admin.field name="name" label="Nombre del servicio" maxlength="120" placeholder="Ej.: Control prenatal" />
            <x-admin.field name="description" label="Descripción" hint="opcional, máx. 500" :rows="3" maxlength="500" />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.field name="duration_minutes" label="Duración (min)" type="number" min="10" max="240" step="5" />
                <x-admin.field name="price" label="Precio (USD)" hint="vacío = sin precio" type="number" min="0" step="0.01" inputmode="decimal" />
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form.is_active" class="size-4 accent-brand-600"> Activo (se ofrece en el asistente de citas)</label>
        </x-admin.drawer>
    @endif
    @if($confirmingDelete)<x-admin.confirm-delete title="¿Eliminar servicio?" text="Las solicitudes que lo usaban se conservan sin servicio asociado." />@endif
</x-admin.shell>
