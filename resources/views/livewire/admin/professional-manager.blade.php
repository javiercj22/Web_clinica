<x-admin.shell note="Los profesionales publicados aparecen en «Equipo médico» y en el asistente de citas de su especialidad.">
    <div class="card overflow-hidden">
        <x-admin.toolbar placeholder="Buscar profesional…" :filters="['' => 'Todas las especialidades'] + $specialties" button="Nuevo profesional" />
        <x-admin.table :head="['Profesional', 'Especialidad', 'Solicitudes', 'Publicado', '']">
            @forelse($items as $p)
                <tr wire:key="pro-{{ $p->id }}" class="transition hover:bg-page/60">
                    <td class="px-5 py-3"><div class="flex items-center gap-3"><img src="{{ asset($p->photo) }}" alt="" class="size-11 rounded-full object-cover"><div class="min-w-0"><p class="flex items-center gap-2 font-medium">{{ $p->name }} @if($p->is_demo)<x-demo-tag label="Demo" />@endif</p><p class="max-w-xs truncate text-xs text-muted">{{ $p->title ?: 'Sin título registrado' }}</p></div></div></td>
                    <td class="px-5 py-3 text-muted">{{ $p->specialty?->name ?? 'Sin especialidad' }}</td>
                    <td class="px-5 py-3 text-muted">{{ $p->appointments_count }}</td>
                    <td class="px-5 py-3"><x-admin.switch :id="$p->id" :on="$p->is_active" :label="'Publicado: '.$p->name" /></td>
                    <td class="px-5 py-3 text-right"><x-admin.row-actions :id="$p->id" :label="$p->name" :href="route('team')" /></td>
                </tr>
            @empty
                <x-admin.empty-row :cols="5" />
            @endforelse
        </x-admin.table>
        @if($items->hasPages())<div class="border-t border-line px-5 py-3">{{ $items->links() }}</div>@endif
    </div>

    @if($showForm)
        <x-admin.drawer :title="$editingId ? 'Editar profesional' : 'Nuevo profesional'">
            <x-admin.field name="name" label="Nombre completo" maxlength="120" placeholder="Ej.: Dra. Nombre Apellido" />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.field name="specialty_id" label="Especialidad" :options="['' => 'Selecciona…'] + $specialties" />
                <x-admin.field name="title" label="Título / registro" hint="opcional" maxlength="160" placeholder="Ej.: Médico general · Reg. SENESCYT" />
            </div>
            <x-admin.field name="bio" label="Reseña profesional" hint="opcional, máx. 1500" :rows="5" maxlength="1500" />
            <x-admin.image-field :photo="$photo" :current="$form['photo'] ?? null" label="Fotografía" />
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form.is_active" class="size-4 accent-brand-600"> Publicado en el sitio y disponible para citas</label>
        </x-admin.drawer>
    @endif
    @if($confirmingDelete)<x-admin.confirm-delete title="¿Eliminar profesional?" text="Las solicitudes de cita asociadas se conservarán sin profesional asignado. Para ocultarlo temporalmente usa el interruptor." />@endif
</x-admin.shell>
