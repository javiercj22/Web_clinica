<x-admin.shell note="Una campaña aparece en el sitio sólo si está publicada y dentro de su vigencia. Retírala con el interruptor sin perder el registro.">
    <div class="card overflow-hidden">
        <x-admin.toolbar placeholder="Buscar campaña…" :filters="\App\Livewire\Admin\PromotionManager::FILTERS" button="Nueva campaña" />
        <x-admin.table :head="['Campaña', 'Especialidad', 'Precio', 'Vigencia', 'Estado', 'Publicada', '']" min="900px">
            @forelse($items as $p)
                @php([$stLabel, $stClass] = $states[\App\Livewire\Admin\PromotionManager::stateOf($p)])
                <tr wire:key="pr-{{ $p->id }}" class="transition hover:bg-page/60">
                    <td class="px-5 py-3"><div class="flex items-center gap-3"><img src="{{ asset($p->image) }}" alt="" class="size-11 rounded-xl object-cover"><div class="min-w-0"><p class="flex items-center gap-2 font-medium">{{ $p->title }} @if($p->is_demo)<x-demo-tag label="Demo" />@endif</p><p class="max-w-xs truncate text-xs text-muted">{{ $p->summary }}</p></div></div></td>
                    <td class="px-5 py-3 text-muted">{{ $p->specialty?->name ?? 'General' }}</td>
                    <td class="px-5 py-3">{{ $p->price !== null ? '$'.number_format($p->price, 2) : '—' }}</td>
                    <td class="px-5 py-3 text-xs text-muted">{{ $p->starts_at?->isoFormat('D MMM YY') ?? 'Desde ya' }} → {{ $p->ends_at?->isoFormat('D MMM YY') ?? 'sin fin' }}</td>
                    <td class="px-5 py-3"><span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $stClass }}">{{ $stLabel }}</span></td>
                    <td class="px-5 py-3"><x-admin.switch :id="$p->id" :on="$p->is_active" :label="'Publicada: '.$p->title" /></td>
                    <td class="px-5 py-3 text-right"><x-admin.row-actions :id="$p->id" :label="$p->title" :href="route('promotions')" /></td>
                </tr>
            @empty
                <x-admin.empty-row :cols="7" />
            @endforelse
        </x-admin.table>
        @if($items->hasPages())<div class="border-t border-line px-5 py-3">{{ $items->links() }}</div>@endif
    </div>

    @if($showForm)
        <x-admin.drawer :title="$editingId ? 'Editar campaña' : 'Nueva campaña'">
            <x-admin.field name="title" label="Título" maxlength="120" />
            <x-admin.field name="summary" label="Resumen" hint="máx. 280" :rows="3" maxlength="280" />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.field name="specialty_id" label="Especialidad" :options="$specialties" />
                <x-admin.field name="price" label="Precio (USD)" hint="vacío = sin precio" type="number" step="0.01" min="0" inputmode="decimal" />
                <x-admin.field name="starts_at" label="Inicio" type="date" />
                <x-admin.field name="ends_at" label="Fin" hint="opcional" type="date" />
            </div>
            <x-admin.image-field :photo="$photo" :current="$form['image'] ?? null" />
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form.is_active" class="size-4 accent-brand-600"> Publicada (visible durante su vigencia)</label>
            <p class="rounded-2xl bg-surface-2 p-4 text-xs text-muted"><x-icon name="info" :size="14" class="mr-1 text-accent" /> Publica precios sólo cuando estén autorizados por el centro.</p>
        </x-admin.drawer>
    @endif
    @if($confirmingDelete)<x-admin.confirm-delete title="¿Eliminar campaña?" text="Si sólo quieres ocultarla, usa el interruptor «Publicada». Eliminar no se puede deshacer." />@endif
</x-admin.shell>
