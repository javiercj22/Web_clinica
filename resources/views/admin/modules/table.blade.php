<x-layouts.admin :title="$meta['label']" :meta="$meta">
    <x-slot:actions>
        <button type="button" class="btn-ghost btn-sm" disabled title="Disponible en próximas versiones"><x-icon name="download" :size="15" /> Exportar</button>
        <button type="button" class="btn-primary btn-sm" x-data @click="$dispatch('open-preview-modal')"><x-icon name="plus" :size="15" /> Nuevo registro</button>
    </x-slot:actions>

    @include('admin.partials.demo-note', ['text' => ($demo ?? false) ? 'Vista previa con datos de ejemplo. Las acciones aún no están conectadas.' : 'Los registros provienen de la base de datos; la edición desde este módulo se habilitará en la siguiente etapa.'])

    <div class="card overflow-hidden" x-data="{ q: '' }">
        <div class="flex flex-col gap-3 border-b border-line p-4 sm:flex-row sm:items-center sm:justify-between">
            <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2 sm:w-80"><x-icon name="search" :size="16" class="text-muted" /><span class="sr-only">Buscar</span><input x-model="q" type="search" placeholder="Buscar…" class="w-full bg-transparent text-sm focus:outline-none"></label>
            <p class="text-xs text-muted">{{ count($rows) }} registros</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-sm">
                <thead class="bg-page text-left text-xs uppercase tracking-wider text-muted"><tr>@foreach($columns as $c)<th class="px-5 py-3 font-medium">{{ $c }}</th>@endforeach<th class="px-5 py-3"><span class="sr-only">Acciones</span></th></tr></thead>
                <tbody class="divide-y divide-line">
                    @forelse($rows as $row)
                        <tr class="transition hover:bg-page/60" x-show="@js(Str::lower(implode(' ', array_map('strval', $row)))).includes(q.toLowerCase())">
                            @foreach($row as $i => $cell)
                                <td class="px-5 py-3.5 {{ $i === 0 ? 'font-medium' : 'text-muted' }}">
                                    @if($loop->last && in_array($cell, ['Publicada', 'Publicado', 'Activo', 'Nuevo', 'Respondido', 'Borrador', 'Invitado', 'Retirada', 'Oculta', 'Archivado']))
                                        <span @class(['rounded-full px-2.5 py-1 text-[11px] font-semibold', 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-300' => in_array($cell, ['Publicada', 'Publicado', 'Activo', 'Respondido']), 'bg-sky-100 text-sky-800 dark:bg-sky-400/15 dark:text-sky-300' => in_array($cell, ['Nuevo', 'Invitado']), 'bg-surface-2 text-muted' => in_array($cell, ['Borrador', 'Retirada', 'Oculta', 'Archivado'])])>{{ $cell }}</span>
                                    @else{{ $cell }}@endif
                                </td>
                            @endforeach
                            <td class="px-5 py-3.5 text-right"><div class="inline-flex gap-1"><button type="button" class="grid size-8 place-items-center rounded-lg text-muted hover:bg-surface-2 hover:text-accent" aria-label="Editar" x-data @click="$dispatch('open-preview-modal')"><x-icon name="pencil" :size="15" /></button><button type="button" class="grid size-8 place-items-center rounded-lg text-muted hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10" aria-label="Eliminar (no disponible)" disabled><x-icon name="trash-2" :size="15" /></button></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($columns) + 1 }}" class="px-5 py-16 text-center text-muted">Sin registros todavía.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @include('admin.partials.preview-modal')
</x-layouts.admin>
