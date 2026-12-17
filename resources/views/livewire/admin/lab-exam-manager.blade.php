<x-admin.shell note="Catálogo de exámenes que pueden solicitarse en las órdenes. Las indicaciones de preparación se muestran al paciente en su portal.">
    <div class="card overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-line p-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-col gap-3 sm:flex-row">
                <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2 sm:w-72"><x-icon name="search" :size="16" class="text-muted" /><span class="sr-only">Buscar</span><input wire:model.live.debounce.300ms="search" type="search" placeholder="Nombre o código…" class="w-full bg-transparent text-sm focus:outline-none"></label>
                <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2"><x-icon name="filter" :size="16" class="text-muted" /><span class="sr-only">Categoría</span>
                    <select wire:model.live="filter" class="bg-transparent text-sm focus:outline-none"><option value="">Todas las categorías</option>@foreach(\App\Models\LabExam::CATEGORIES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
            </div>
            @if($canCreate)<button type="button" wire:click="create" class="btn-primary btn-sm"><x-icon name="plus" :size="15" /> Nuevo examen</button>@endif
        </div>
        <x-admin.table :head="['Código', 'Examen', 'Categoría', 'Muestra', 'Entrega', 'Precio', 'Activo', '']" min="900px">
            @forelse($items as $x)
                <tr wire:key="ex-{{ $x->id }}" class="hover:bg-page/60">
                    <td class="px-5 py-3 font-mono text-xs">{{ $x->code }}</td>
                    <td class="px-5 py-3"><p class="font-medium">{{ $x->name }}</p>@if($x->preparation)<p class="max-w-xs truncate text-xs text-muted">{{ $x->preparation }}</p>@endif</td>
                    <td class="px-5 py-3 text-muted">{{ \App\Models\LabExam::CATEGORIES[$x->category] ?? $x->category }}</td>
                    <td class="px-5 py-3 text-muted">{{ $x->sampleLabel() }}</td>
                    <td class="px-5 py-3 text-muted">{{ $x->turnaround_hours }} h</td>
                    <td class="px-5 py-3">{{ $x->price !== null ? '$'.number_format($x->price, 2) : '—' }}</td>
                    <td class="px-5 py-3">@if($canEdit)<x-admin.switch :id="$x->id" :on="$x->is_active" :label="'Activo: '.$x->name" />@else{{ $x->is_active ? 'Sí' : 'No' }}@endif</td>
                    <td class="px-5 py-3 text-right">
                        @if($canEdit)<button type="button" wire:click="edit({{ $x->id }})" class="grid size-8 place-items-center rounded-lg text-muted hover:bg-surface-2 hover:text-accent" aria-label="Editar {{ $x->name }}"><x-icon name="pencil" :size="15" /></button>@endif
                        @if($canDelete)<button type="button" wire:click="$set('confirmingDelete', {{ $x->id }})" class="grid size-8 place-items-center rounded-lg text-muted hover:text-rose-600" aria-label="Eliminar {{ $x->name }}"><x-icon name="trash-2" :size="15" /></button>@endif
                    </td>
                </tr>
            @empty
                <x-admin.empty-row :cols="8" text="Registra el primer examen del catálogo." />
            @endforelse
        </x-admin.table>
        @if($items->hasPages())<div class="border-t border-line px-5 py-3">{{ $items->links() }}</div>@endif
    </div>

    @if($showForm)
        <x-admin.drawer :title="$editingId ? 'Editar examen' : 'Nuevo examen'">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-admin.field name="code" label="Código interno" maxlength="20" placeholder="HEM-001" />
                <x-admin.field name="name" label="Nombre" class="sm:col-span-2" maxlength="160" />
                <x-admin.field name="category" label="Categoría" :options="\App\Models\LabExam::CATEGORIES" />
                <x-admin.field name="sample_type" label="Tipo de muestra" :options="\App\Models\LabExam::SAMPLE_TYPES" />
                <x-admin.field name="turnaround_hours" label="Entrega estimada (horas)" type="number" min="1" max="720" />
            </div>
            <x-admin.field name="description" label="Descripción" hint="opcional" :rows="2" maxlength="1000" />
            <x-admin.field name="preparation" label="Indicaciones de preparación" hint="p. ej. ayuno de 8 horas" :rows="3" maxlength="1000" />
            <div class="grid gap-4 sm:grid-cols-2"><x-admin.field name="price" label="Precio (USD)" hint="vacío = no publicar" type="number" step="0.01" min="0" /></div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form.is_active" class="size-4 accent-brand-600"> Disponible para nuevas órdenes</label>
        </x-admin.drawer>
    @endif
    @if($confirmingDelete)<x-admin.confirm-delete title="¿Eliminar examen?" text="Sólo es posible si nunca se usó en una orden." />@endif
</x-admin.shell>
