<x-admin.shell note="Los artículos publicados aparecen en el blog. El contenido se limpia automáticamente: sólo se conservan párrafos, títulos, listas, énfasis y enlaces.">
    <div class="card overflow-hidden">
        <x-admin.toolbar placeholder="Buscar artículo…" :filters="\App\Livewire\Admin\PostManager::FILTERS" button="Nuevo artículo" />
        <x-admin.table :head="['Artículo', 'Categoría', 'Lectura', 'Estado', '']">
            @forelse($items as $p)
                @php($state = $p->published_at === null ? ['Borrador', 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300'] : ($p->published_at->isFuture() ? ['Programado · '.$p->published_at->isoFormat('D MMM'), 'bg-sky-100 text-sky-900 dark:bg-sky-400/15 dark:text-sky-300'] : ['Publicado · '.$p->published_at->isoFormat('D MMM YY'), 'bg-emerald-100 text-emerald-900 dark:bg-emerald-400/15 dark:text-emerald-300']))
                <tr wire:key="post-{{ $p->id }}" class="transition hover:bg-page/60">
                    <td class="px-5 py-3"><div class="flex items-center gap-3"><img src="{{ asset($p->image) }}" alt="" class="size-11 rounded-xl object-cover"><div class="min-w-0"><p class="flex items-center gap-2 font-medium">{{ $p->title }} @if($p->is_demo)<x-demo-tag label="Demo" />@endif</p><p class="max-w-sm truncate text-xs text-muted">{{ $p->excerpt }}</p></div></div></td>
                    <td class="px-5 py-3 text-muted">{{ $p->category }}</td>
                    <td class="px-5 py-3 text-muted">{{ $p->reading_minutes }} min</td>
                    <td class="px-5 py-3"><span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $state[1] }}">{{ $state[0] }}</span></td>
                    <td class="px-5 py-3 text-right"><x-admin.row-actions :id="$p->id" :label="$p->title" :href="$p->published_at?->isPast() ? route('blog.show', $p) : null" /></td>
                </tr>
            @empty
                <x-admin.empty-row :cols="5" />
            @endforelse
        </x-admin.table>
        @if($items->hasPages())<div class="border-t border-line px-5 py-3">{{ $items->links() }}</div>@endif
    </div>

    @if($showForm)
        <x-admin.drawer :title="$editingId ? 'Editar artículo' : 'Nuevo artículo'" wide>
            <x-admin.field name="title" label="Título" maxlength="160" />
            <div class="grid gap-4 sm:grid-cols-[1fr_160px]">
                <div>
                    <x-admin.field name="category" label="Categoría" maxlength="60" list="post-categories" placeholder="Ej.: Prevención" />
                    <datalist id="post-categories">@foreach($categories as $c)<option value="{{ $c }}">@endforeach</datalist>
                </div>
                <x-admin.field name="reading_minutes" label="Lectura (min)" type="number" min="1" max="60" />
            </div>
            <x-admin.field name="excerpt" label="Extracto" hint="se muestra en el listado, máx. 300" :rows="2" maxlength="300" />
            <div x-data="{ preview: false }">
                <div class="flex items-center justify-between">
                    <label for="f-body" class="field-label">Contenido</label>
                    <div class="mb-1.5 inline-flex rounded-lg border border-line p-0.5 text-xs" role="tablist">
                        <button type="button" @click="preview = false" :class="!preview && 'bg-surface-2 font-semibold'" class="rounded-md px-2.5 py-1" role="tab" :aria-selected="!preview">Editar</button>
                        <button type="button" @click="preview = true" :class="preview && 'bg-surface-2 font-semibold'" class="rounded-md px-2.5 py-1" role="tab" :aria-selected="preview">Vista previa</button>
                    </div>
                </div>
                <div x-show="!preview">
                    <div class="mb-2 flex flex-wrap gap-1" aria-label="Formato">
                        @foreach(['p' => 'Párrafo', 'h2' => 'Título', 'h3' => 'Subtítulo', 'strong' => 'Negrita', 'em' => 'Cursiva', 'li' => 'Elemento de lista'] as $tag => $lbl)
                            <button type="button" class="rounded-md border border-line px-2 py-1 font-mono text-[11px] text-muted hover:border-brand-500 hover:text-accent" title="{{ $lbl }}"
                                    @click="const t = $refs.body, s = t.selectionStart, e = t.selectionEnd, sel = t.value.slice(s, e) || '{{ $lbl }}'; t.setRangeText('<{{ $tag }}>' + sel + '</{{ $tag }}>', s, e, 'end'); t.dispatchEvent(new Event('input')); t.focus()">&lt;{{ $tag }}&gt;</button>
                        @endforeach
                    </div>
                    <textarea id="f-body" x-ref="body" wire:model="form.body" rows="14" class="field font-mono text-[13px] leading-relaxed" maxlength="60000"></textarea>
                    @error('form.body')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div x-show="preview" x-cloak class="prose-content max-h-[28rem] overflow-y-auto rounded-2xl border border-line p-5 text-sm">{!! \App\Support\HtmlSanitizer::clean($form['body'] ?? '') !!}</div>
            </div>
            <x-admin.image-field :photo="$photo" :current="$form['image'] ?? null" label="Imagen de portada" />
            <div class="rounded-2xl border border-line p-4">
                <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" wire:model.live="form.publish" class="size-4 accent-brand-600"> Publicar</label>
                @if($form['publish'] ?? false)
                    <x-admin.field name="published_at" label="Fecha de publicación" hint="una fecha futura lo programa" type="date" class="mt-3 sm:w-60" />
                @else
                    <p class="mt-1 text-xs text-muted">Se guardará como borrador y no será visible en el sitio.</p>
                @endif
            </div>
            <p class="rounded-2xl bg-surface-2 p-4 text-xs text-muted"><x-icon name="info" :size="14" class="mr-1 text-accent" /> El contenido de salud debe ser revisado por un profesional del centro antes de publicarse.</p>
        </x-admin.drawer>
    @endif
    @if($confirmingDelete)<x-admin.confirm-delete title="¿Eliminar artículo?" text="Si sólo quieres ocultarlo, desmarca «Publicar» para pasarlo a borrador." />@endif
</x-admin.shell>
