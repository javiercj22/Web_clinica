<div x-data="{ toast: null, t: null }" @toast.window="toast = $event.detail.message; clearTimeout(t); t = setTimeout(() => toast = null, 2800)">
    {{-- Toast --}}
    <div x-show="toast" x-cloak x-transition class="fixed bottom-6 right-6 z-[70] flex items-center gap-3 rounded-2xl bg-navy px-5 py-3.5 text-sm text-white shadow-2xl dark:bg-surface-2" role="status">
        <x-icon name="circle-check" :size="18" class="text-emerald-400" /><span x-text="toast"></span>
    </div>

    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-300/60 bg-emerald-50 px-5 py-4 text-sm text-emerald-950 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-100">
        <x-icon name="database" :size="18" class="mt-0.5" />
        <p><strong>Módulo funcional.</strong> Los cambios se guardan en la base de datos y se reflejan de inmediato en el sitio público.</p>
    </div>

    <div class="card overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-line p-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-col gap-3 sm:flex-row">
                <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2 sm:w-72"><x-icon name="search" :size="16" class="text-muted" /><span class="sr-only">Buscar</span><input wire:model.live.debounce.300ms="search" type="search" placeholder="Buscar especialidad…" class="w-full bg-transparent text-sm focus:outline-none"></label>
                <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2"><x-icon name="filter" :size="16" class="text-muted" /><span class="sr-only">Categoría</span>
                    <select wire:model.live="category" class="bg-transparent text-sm focus:outline-none"><option value="">Todas las categorías</option>@foreach($categories as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
            </div>
            <button type="button" wire:click="create" class="btn-primary btn-sm"><x-icon name="plus" :size="15" /> Nueva especialidad</button>
        </div>

        <div class="relative overflow-x-auto">
            <div wire:loading.flex wire:target="search,category,toggle,gotoPage,nextPage,previousPage" class="absolute inset-0 z-10 items-center justify-center bg-surface/50"><span class="size-7 animate-spin rounded-full border-[3px] border-brand-200 border-t-brand-600"></span></div>
            <table class="w-full min-w-[820px] text-sm">
                <thead class="bg-page text-left text-xs uppercase tracking-wider text-muted"><tr><th class="px-5 py-3 font-medium">Especialidad</th><th class="px-5 py-3 font-medium">Categoría</th><th class="px-5 py-3 font-medium">Profesionales</th><th class="px-5 py-3 font-medium">Destacada</th><th class="px-5 py-3 font-medium">Publicada</th><th class="px-5 py-3"><span class="sr-only">Acciones</span></th></tr></thead>
                <tbody class="divide-y divide-line">
                    @forelse($items as $s)
                        <tr wire:key="sp-{{ $s->id }}" class="transition hover:bg-page/60">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <img src="{{ asset($s->image) }}" alt="" class="size-11 rounded-xl object-cover">
                                    <div class="min-w-0"><p class="flex items-center gap-2 font-medium"><x-icon :name="$s->icon" :size="15" class="text-accent" />{{ $s->name }} @if($s->is_demo)<x-demo-tag label="Demo" />@endif</p><p class="max-w-xs truncate text-xs text-muted">{{ $s->summary }}</p></div>
                                </div>
                            </td>
                            <td class="px-5 py-3 text-muted">{{ $s->categoryLabel() }}</td>
                            <td class="px-5 py-3 text-muted">{{ $s->professionals_count }}</td>
                            @foreach(['is_featured', 'is_active'] as $f)
                                <td class="px-5 py-3">
                                    <button type="button" wire:click="toggle({{ $s->id }}, '{{ $f }}')" role="switch" aria-checked="{{ $s->$f ? 'true' : 'false' }}" aria-label="{{ $f === 'is_active' ? 'Publicada' : 'Destacada' }}: {{ $s->name }}"
                                            @class(['relative inline-flex h-6 w-11 items-center rounded-full transition', 'bg-brand-600 dark:bg-brand-500' => $s->$f, 'bg-line' => ! $s->$f])>
                                        <span @class(['inline-block size-4 rounded-full bg-white shadow transition', 'translate-x-6' => $s->$f, 'translate-x-1' => ! $s->$f])></span>
                                    </button>
                                </td>
                            @endforeach
                            <td class="px-5 py-3 text-right">
                                <div class="inline-flex gap-1">
                                    <a href="{{ route('specialties.show', $s) }}" target="_blank" class="grid size-8 place-items-center rounded-lg text-muted hover:bg-surface-2 hover:text-accent" aria-label="Ver en el sitio"><x-icon name="external-link" :size="15" /></a>
                                    <button type="button" wire:click="edit({{ $s->id }})" class="grid size-8 place-items-center rounded-lg text-muted hover:bg-surface-2 hover:text-accent" aria-label="Editar {{ $s->name }}"><x-icon name="pencil" :size="15" /></button>
                                    <button type="button" wire:click="$set('confirmingDelete', {{ $s->id }})" class="grid size-8 place-items-center rounded-lg text-muted hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10" aria-label="Eliminar {{ $s->name }}"><x-icon name="trash-2" :size="15" /></button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-16 text-center"><x-icon name="search-x" :size="28" class="mx-auto text-muted" /><p class="mt-3 font-medium">Sin resultados</p><p class="text-sm text-muted">Prueba con otro término o categoría.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($items->hasPages())<div class="border-t border-line px-5 py-3">{{ $items->links() }}</div>@endif
    </div>

    {{-- Modal: crear / editar --}}
    @if($showForm)
        <div class="fixed inset-0 z-[60] flex justify-end bg-navy-950/60 backdrop-blur-sm" wire:click.self="$set('showForm', false)" role="dialog" aria-modal="true" aria-labelledby="sf-title" x-data x-on:keydown.escape.window="$wire.set('showForm', false)">
            <form wire:submit="save" class="flex h-full w-full max-w-xl flex-col bg-surface shadow-2xl" x-data x-init="$el.querySelector('input')?.focus()">
                <div class="flex items-center justify-between border-b border-line px-6 py-5"><h2 id="sf-title" class="text-xl font-semibold">{{ $editingId ? 'Editar especialidad' : 'Nueva especialidad' }}</h2><button type="button" wire:click="$set('showForm', false)" class="text-muted" aria-label="Cerrar"><x-icon name="x" :size="20" /></button></div>
                <div class="flex-1 space-y-5 overflow-y-auto p-6">
                    <div><label for="f-name" class="field-label">Nombre</label><input id="f-name" wire:model="form.name" class="field">@error('form.name')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div><label for="f-cat" class="field-label">Categoría</label><select id="f-cat" wire:model="form.category" class="field">@foreach($categories as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>@error('form.category')<p class="field-error">{{ $message }}</p>@enderror</div>
                        <div>
                            <span class="field-label">Icono</span>
                            <div class="grid grid-cols-5 gap-1.5 rounded-2xl border border-line p-2">
                                @foreach($icons as $ic)
                                    <button type="button" wire:click="$set('form.icon', '{{ $ic }}')" @class(['grid aspect-square place-items-center rounded-lg transition', 'bg-brand-600 text-white' => ($form['icon'] ?? '') === $ic, 'text-muted hover:bg-surface-2' => ($form['icon'] ?? '') !== $ic]) aria-label="Icono {{ $ic }}"><x-icon :name="$ic" :size="16" /></button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div><label for="f-sum" class="field-label">Resumen <span class="font-normal text-muted">(máx. 280)</span></label><textarea id="f-sum" wire:model="form.summary" rows="2" class="field resize-none"></textarea>@error('form.summary')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label for="f-desc" class="field-label">Descripción</label><textarea id="f-desc" wire:model="form.description" rows="5" class="field resize-none"></textarea>@error('form.description')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div>
                        <span class="field-label">Imagen</span>
                        <label class="flex cursor-pointer items-center gap-4 rounded-2xl border border-dashed border-line p-4 transition hover:border-brand-500">
                            @if($photo && method_exists($photo, 'temporaryUrl') && $photo->isPreviewable())<img src="{{ $photo->temporaryUrl() }}" class="size-16 rounded-xl object-cover" alt="">
                            @elseif($form['image'] ?? null)<img src="{{ asset($form['image']) }}" class="size-16 rounded-xl object-cover" alt="">
                            @else<span class="grid size-16 place-items-center rounded-xl bg-surface-2 text-muted"><x-icon name="image-plus" :size="22" /></span>@endif
                            <span class="text-sm"><span class="font-medium text-accent">Seleccionar imagen</span><span class="block text-xs text-muted">JPG, PNG o WEBP · máx. 2 MB</span></span>
                            <input type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="sr-only">
                        </label>
                        <div wire:loading wire:target="photo" class="mt-2 text-xs text-muted">Cargando imagen…</div>
                        @error('photo')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex flex-wrap gap-6">
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form.is_active" class="size-4 accent-brand-600"> Publicada en el sitio</label>
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form.is_featured" class="size-4 accent-brand-600"> Destacar en inicio</label>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-line px-6 py-4">
                    <button type="button" wire:click="$set('showForm', false)" class="btn-ghost btn-sm">Cancelar</button>
                    <button type="submit" class="btn-primary btn-sm" wire:loading.attr="disabled" wire:target="save,photo"><span wire:loading.remove wire:target="save">Guardar</span><span wire:loading wire:target="save">Guardando…</span></button>
                </div>
            </form>
        </div>
    @endif

    {{-- Confirmación de eliminación --}}
    @if($confirmingDelete)
        <div class="fixed inset-0 z-[60] grid place-items-center bg-navy-950/60 p-4 backdrop-blur-sm" role="alertdialog" aria-modal="true" aria-labelledby="del-title" wire:click.self="$set('confirmingDelete', null)">
            <div class="w-full max-w-sm rounded-3xl bg-surface p-6 text-center shadow-2xl">
                <span class="mx-auto grid size-14 place-items-center rounded-full bg-rose-100 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400"><x-icon name="trash-2" :size="24" /></span>
                <h2 id="del-title" class="mt-4 text-lg font-semibold">¿Eliminar especialidad?</h2>
                <p class="mt-2 text-sm text-muted">Esta acción no se puede deshacer. Los profesionales asociados quedarán sin especialidad.</p>
                <div class="mt-6 flex justify-center gap-2"><button type="button" wire:click="$set('confirmingDelete', null)" class="btn-ghost btn-sm">Cancelar</button><button type="button" wire:click="delete" class="btn btn-sm bg-rose-600 text-white hover:bg-rose-700">Eliminar</button></div>
            </div>
        </div>
    @endif
</div>
