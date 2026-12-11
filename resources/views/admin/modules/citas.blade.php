<x-layouts.admin :title="$meta['label']" :meta="$meta">
    @include('admin.partials.demo-note', ['text' => 'Solicitudes de ejemplo (pacientes ficticios). En la Etapa 6 aquí llegarán las solicitudes reales del sitio para confirmarlas, reprogramarlas o cancelarlas.'])

    <div x-data="{ status: 'all', q: '', spec: '', selected: null, rows: @js($appointments), statuses: @js(\App\Support\DemoData::STATUSES),
                   get filtered() { return this.rows.filter(r => (this.status === 'all' || r.status === this.status) && (!this.spec || r.specialty === this.spec) && (r.patient + r.code).toLowerCase().includes(this.q.toLowerCase())) },
                   count(s) { return s === 'all' ? this.rows.length : this.rows.filter(r => r.status === s).length } }">
        <div class="flex gap-2 overflow-x-auto pb-1 scrollbar-none">
            <template x-for="s in ['all', ...Object.keys(statuses)]" :key="s">
                <button type="button" @click="status = s" :class="status === s ? 'border-transparent bg-navy text-white dark:bg-brand-500 dark:text-navy-950' : 'border-line bg-surface text-muted hover:text-ink'" class="flex shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-sm font-medium transition">
                    <span x-text="s === 'all' ? 'Todas' : statuses[s].label"></span><span class="rounded-full bg-black/10 px-1.5 text-[11px] dark:bg-white/10" x-text="count(s)"></span>
                </button>
            </template>
        </div>

        <div class="card mt-4 overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-line p-4 sm:flex-row">
                <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2 sm:w-72"><x-icon name="search" :size="16" class="text-muted" /><span class="sr-only">Buscar</span><input x-model="q" type="search" placeholder="Buscar paciente o código…" class="w-full bg-transparent text-sm focus:outline-none"></label>
                <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2"><x-icon name="filter" :size="16" class="text-muted" /><span class="sr-only">Especialidad</span><select x-model="spec" class="bg-transparent text-sm focus:outline-none"><option value="">Todas las especialidades</option>@foreach($specialties as $s)<option>{{ $s }}</option>@endforeach</select></label>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[860px] text-sm">
                    <thead class="bg-page text-left text-xs uppercase tracking-wider text-muted"><tr><th class="px-5 py-3 font-medium">Código</th><th class="px-5 py-3 font-medium">Paciente</th><th class="px-5 py-3 font-medium">Especialidad / profesional</th><th class="px-5 py-3 font-medium">Preferencia</th><th class="px-5 py-3 font-medium">Estado</th><th class="px-5 py-3 font-medium">Recibida</th><th></th></tr></thead>
                    <tbody class="divide-y divide-line">
                        <template x-for="r in filtered" :key="r.code">
                            <tr class="cursor-pointer transition hover:bg-page/60" @click="selected = r">
                                <td class="px-5 py-3.5 font-mono text-xs" x-text="r.code"></td>
                                <td class="px-5 py-3.5 font-medium" x-text="r.patient"></td>
                                <td class="px-5 py-3.5"><p x-text="r.specialty"></p><p class="text-xs text-muted" x-text="r.professional"></p></td>
                                <td class="px-5 py-3.5 text-muted"><span x-text="r.date"></span> · <span x-text="r.time"></span></td>
                                <td class="px-5 py-3.5"><span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold" :class="statuses[r.status].class"><span class="size-1.5 rounded-full bg-current"></span><span x-text="statuses[r.status].label"></span></span></td>
                                <td class="px-5 py-3.5 text-xs text-muted" x-text="r.created"></td>
                                <td class="px-5 py-3.5 text-right text-muted"><x-icon name="chevron-right" :size="16" /></td>
                            </tr>
                        </template>
                        <tr x-show="!filtered.length"><td colspan="7" class="px-5 py-16 text-center text-muted">No hay solicitudes con estos filtros.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Panel de detalle --}}
        <div x-show="selected" x-cloak class="fixed inset-0 z-[60] flex justify-end bg-navy-950/60 backdrop-blur-sm" @click.self="selected = null" @keydown.escape.window="selected = null" role="dialog" aria-modal="true">
            <div x-show="selected" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-x-full" class="flex h-full w-full max-w-md flex-col bg-surface shadow-2xl">
                <template x-if="selected">
                    <div class="flex h-full flex-col">
                        <div class="flex items-center justify-between border-b border-line px-6 py-5"><div><p class="font-mono text-xs text-muted" x-text="selected.code"></p><h2 class="text-xl font-semibold" x-text="selected.patient"></h2></div><button type="button" @click="selected = null" class="text-muted" aria-label="Cerrar"><x-icon name="x" :size="20" /></button></div>
                        <div class="flex-1 space-y-4 overflow-y-auto p-6 text-sm">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold" :class="statuses[selected.status].class"><span x-text="statuses[selected.status].label"></span></span>
                            <dl class="divide-y divide-line rounded-2xl border border-line">
                                <div class="flex justify-between px-4 py-3"><dt class="text-muted">Especialidad</dt><dd x-text="selected.specialty"></dd></div>
                                <div class="flex justify-between px-4 py-3"><dt class="text-muted">Profesional</dt><dd x-text="selected.professional"></dd></div>
                                <div class="flex justify-between px-4 py-3"><dt class="text-muted">Fecha preferida</dt><dd x-text="selected.date + ' · ' + selected.time"></dd></div>
                                <div class="flex justify-between px-4 py-3"><dt class="text-muted">Teléfono</dt><dd class="italic text-muted">Oculto en demostración</dd></div>
                            </dl>
                            <div class="rounded-2xl bg-surface-2 p-4 text-xs text-muted"><x-icon name="info" :size="14" class="mr-1 text-accent" /> Flujo previsto: el personal verifica la agenda y confirma la cita con el paciente por el canal definido por el centro.</div>
                        </div>
                        <div class="grid grid-cols-3 gap-2 border-t border-line p-4">
                            <button type="button" disabled class="btn-primary btn-sm">Confirmar</button>
                            <button type="button" disabled class="btn-ghost btn-sm">Reprogramar</button>
                            <button type="button" disabled class="btn btn-sm border border-rose-200 text-rose-600 dark:border-rose-500/30">Cancelar</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</x-layouts.admin>
