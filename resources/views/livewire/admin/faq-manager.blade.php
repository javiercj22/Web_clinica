<x-admin.shell note="Las preguntas publicadas aparecen en el inicio y en contacto, en el orden definido aquí.">
    <div class="card overflow-hidden">
        <x-admin.toolbar placeholder="Buscar pregunta…" button="Nueva pregunta" />
        <x-admin.table :head="['Orden', 'Pregunta', 'Publicada', '']" target="search,toggle,move,gotoPage,nextPage,previousPage">
            @forelse($items as $f)
                <tr wire:key="faq-{{ $f->id }}" class="transition hover:bg-page/60">
                    <td class="w-24 px-5 py-3">
                        @if($canReorder)
                            <div class="inline-flex flex-col">
                                <button type="button" wire:click="move({{ $f->id }}, -1)" @disabled($loop->first && $items->onFirstPage()) class="rounded p-0.5 text-muted hover:text-accent disabled:opacity-30" aria-label="Subir: {{ $f->question }}"><x-icon name="chevron-up" :size="16" /></button>
                                <button type="button" wire:click="move({{ $f->id }}, 1)" @disabled($loop->last && ! $items->hasMorePages()) class="rounded p-0.5 text-muted hover:text-accent disabled:opacity-30" aria-label="Bajar: {{ $f->question }}"><x-icon name="chevron-down" :size="16" /></button>
                            </div>
                        @else
                            <span class="text-xs text-muted">{{ $f->sort + 1 }}</span>
                        @endif
                    </td>
                    <td class="px-5 py-3"><p class="font-medium">{{ $f->question }}</p><p class="max-w-xl truncate text-xs text-muted">{{ $f->answer }}</p></td>
                    <td class="px-5 py-3"><x-admin.switch :id="$f->id" :on="$f->is_active" :label="'Publicada: '.$f->question" /></td>
                    <td class="px-5 py-3 text-right"><x-admin.row-actions :id="$f->id" :label="$f->question" /></td>
                </tr>
            @empty
                <x-admin.empty-row :cols="4" />
            @endforelse
        </x-admin.table>
        @if($items->hasPages())<div class="border-t border-line px-5 py-3">{{ $items->links() }}</div>@endif
    </div>

    @if($showForm)
        <x-admin.drawer :title="$editingId ? 'Editar pregunta' : 'Nueva pregunta'">
            <x-admin.field name="question" label="Pregunta" maxlength="255" />
            <x-admin.field name="answer" label="Respuesta" hint="máx. 2000" :rows="7" maxlength="2000" />
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form.is_active" class="size-4 accent-brand-600"> Publicada en el sitio</label>
        </x-admin.drawer>
    @endif
    @if($confirmingDelete)<x-admin.confirm-delete title="¿Eliminar pregunta?" />@endif
</x-admin.shell>
