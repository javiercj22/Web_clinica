<x-admin.shell note="Las fotos visibles aparecen en «Instalaciones», «Nosotros» y el inicio, en el orden definido aquí. Usa sólo fotografías autorizadas por el centro.">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex gap-2 overflow-x-auto pb-1 scrollbar-none" role="tablist" aria-label="Filtrar por área">
            @foreach(['' => 'Todas'] + $areas->combine($areas)->all() as $k => $l)
                <button type="button" wire:click="$set('filter', @js($k))" role="tab" aria-selected="{{ $filter === $k ? 'true' : 'false' }}"
                        @class(['shrink-0 rounded-full border px-4 py-2 text-sm font-medium transition', 'border-transparent bg-navy text-white dark:bg-brand-500 dark:text-navy-950' => $filter === $k, 'border-line bg-surface text-muted hover:text-ink' => $filter !== $k])>{{ $l }}</button>
            @endforeach
        </div>
        <div class="flex shrink-0 items-center gap-3">
            <span class="text-xs text-muted">{{ $visible }} de {{ $total }} visibles</span>
            <button type="button" wire:click="create" class="btn-primary btn-sm"><x-icon name="image-plus" :size="15" /> Subir foto</button>
        </div>
    </div>

    <div class="relative mt-5">
    <div wire:loading.flex wire:target="filter,move,toggle" class="absolute inset-0 z-10 items-center justify-center rounded-3xl bg-surface/50"><span class="size-7 animate-spin rounded-full border-[3px] border-brand-200 border-t-brand-600"></span></div>
    <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4" aria-label="Fotografías">
        @forelse($items as $g)
            <li wire:key="gal-{{ $g->id }}" class="card group overflow-hidden">
                <div class="relative aspect-[4/3] overflow-hidden bg-surface-2">
                    <img src="{{ asset($g->image) }}" alt="{{ $g->title }}" loading="lazy" @class(['size-full object-cover transition duration-500 group-hover:scale-105', 'opacity-40 grayscale' => ! $g->is_active])>
                    <span class="absolute left-3 top-3 rounded-full bg-navy/80 px-2.5 py-1 text-[11px] font-semibold text-white backdrop-blur">#{{ $loop->iteration }}</span>
                    @if($g->is_demo)<x-demo-tag label="Demo" class="absolute right-3 top-3" />@endif
                    @unless($g->is_active)<span class="absolute inset-x-0 bottom-3 mx-auto w-fit rounded-full bg-navy/80 px-3 py-1 text-xs font-medium text-white">Oculta</span>@endunless
                </div>
                <div class="flex items-start justify-between gap-3 p-4">
                    <div class="min-w-0"><p class="truncate font-medium">{{ $g->title }}</p><p class="text-xs text-muted">{{ $g->area }}</p></div>
                    <x-admin.switch :id="$g->id" :on="$g->is_active" :label="'Visible: '.$g->title" />
                </div>
                <div class="flex items-center justify-between border-t border-line px-3 py-2">
                    @if($filter === '')
                        <div class="flex gap-1">
                            <button type="button" wire:click="move({{ $g->id }}, -1)" @disabled($loop->first) class="grid size-8 place-items-center rounded-lg text-muted hover:bg-surface-2 hover:text-accent disabled:opacity-30" aria-label="Mover antes: {{ $g->title }}"><x-icon name="arrow-left" :size="15" /></button>
                            <button type="button" wire:click="move({{ $g->id }}, 1)" @disabled($loop->last) class="grid size-8 place-items-center rounded-lg text-muted hover:bg-surface-2 hover:text-accent disabled:opacity-30" aria-label="Mover después: {{ $g->title }}"><x-icon name="arrow-right" :size="15" /></button>
                        </div>
                    @else
                        <span class="px-2 text-[11px] text-muted">Quita el filtro para ordenar</span>
                    @endif
                    <x-admin.row-actions :id="$g->id" :label="$g->title" />
                </div>
            </li>
        @empty
            <li class="card col-span-full grid place-items-center py-20 text-center text-sm text-muted"><x-icon name="images" :size="30" class="mb-3 opacity-50" />Aún no hay fotografías.<button type="button" wire:click="create" class="btn-primary btn-sm mt-4">Subir la primera</button></li>
        @endforelse
    </ul>
    </div>

    @if($showForm)
        <x-admin.drawer :title="$editingId ? 'Editar fotografía' : 'Subir fotografía'">
            <x-admin.image-field :photo="$photo" :current="$form['image'] ?? null" label="Fotografía" />
            <x-admin.field name="title" label="Descripción" hint="también sirve como texto alternativo" maxlength="120" placeholder="Ej.: Sala de espera principal" />
            <div>
                <x-admin.field name="area" label="Área" maxlength="60" list="gallery-areas" placeholder="Ej.: Recepción" />
                <datalist id="gallery-areas">@foreach($areas as $a)<option value="{{ $a }}">@endforeach</datalist>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form.is_active" class="size-4 accent-brand-600"> Visible en el sitio</label>
        </x-admin.drawer>
    @endif
    @if($confirmingDelete)<x-admin.confirm-delete title="¿Eliminar fotografía?" text="Se eliminará también el archivo subido. Para ocultarla sin borrarla usa el interruptor." />@endif
</x-admin.shell>
