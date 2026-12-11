<x-layouts.admin :title="$meta['label']" :meta="$meta">
    <x-slot:actions>
        <button type="button" disabled class="btn-ghost btn-sm" title="Disponible en una etapa posterior"><x-icon name="download" :size="15" /> Exportar</button>
        <button type="button" disabled class="btn-primary btn-sm" title="Disponible en una etapa posterior"><x-icon name="plus" :size="15" /> Nuevo paciente</button>
    </x-slot:actions>

    @include('admin.partials.clinical-note', ['text' => 'Así podría verse la futura gestión de pacientes. Todos los registros son de prueba ("Paciente demo NN") y los datos identificativos se muestran ocultos.'])

    @php($statuses = \App\Support\ClinicalDemo::PATIENT_STATUSES)
    <div x-data="{ q: '', status: 'all', spec: '', age: '', selected: null, tab: 'resumen', rows: @js($patients), statuses: @js($statuses),
                   get filtered() { return this.rows.filter(r => (this.status === 'all' || r.status === this.status) && (!this.spec || r.specialty === this.spec) && (!this.age || r.age_group === this.age) && (r.name + r.code).toLowerCase().includes(this.q.toLowerCase())) },
                   count(s) { return s === 'all' ? this.rows.length : this.rows.filter(r => r.status === s).length },
                   open(r) { this.selected = r; this.tab = 'resumen' } }">

        {{-- Indicadores --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach([['Pacientes de prueba', count($patients), 'contact-round'], ['Registros completos', collect($patients)->where('status', 'active')->count(), 'circle-check'], ['Datos incompletos', collect($patients)->where('status', 'incomplete')->count(), 'clock-fading'], ['Inactivos', collect($patients)->where('status', 'inactive')->count(), 'eye-off']] as [$label, $value, $icon])
                <div class="card flex items-center gap-4 p-5">
                    <span class="grid size-11 place-items-center rounded-2xl bg-surface-2 text-accent"><x-icon :name="$icon" :size="20" /></span>
                    <div><p class="font-display text-2xl font-semibold">{{ $value }}</p><p class="text-xs text-muted">{{ $label }}</p></div>
                </div>
            @endforeach
        </div>

        <div class="mt-6 flex gap-2 overflow-x-auto pb-1 scrollbar-none">
            <template x-for="s in ['all', ...Object.keys(statuses)]" :key="s">
                <button type="button" @click="status = s" :class="status === s ? 'border-transparent bg-navy text-white dark:bg-brand-500 dark:text-navy-950' : 'border-line bg-surface text-muted hover:text-ink'" class="flex shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-sm font-medium transition">
                    <span x-text="s === 'all' ? 'Todos' : statuses[s].label"></span><span class="rounded-full bg-black/10 px-1.5 text-[11px] dark:bg-white/10" x-text="count(s)"></span>
                </button>
            </template>
        </div>

        <div class="card mt-4 overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-line p-4 lg:flex-row">
                <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2 lg:w-80"><x-icon name="search" :size="16" class="text-muted" /><span class="sr-only">Buscar paciente</span><input x-model="q" type="search" placeholder="Buscar por nombre o código…" class="w-full bg-transparent text-sm focus:outline-none"></label>
                <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2"><x-icon name="stethoscope" :size="16" class="text-muted" /><span class="sr-only">Especialidad</span><select x-model="spec" class="bg-transparent text-sm focus:outline-none"><option value="">Todas las especialidades</option>@foreach(\App\Support\ClinicalDemo::SPECIALTIES as $s)<option>{{ $s }}</option>@endforeach</select></label>
                <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2"><x-icon name="users" :size="16" class="text-muted" /><span class="sr-only">Grupo de edad</span><select x-model="age" class="bg-transparent text-sm focus:outline-none"><option value="">Todas las edades</option>@foreach(['0–11 años', '12–17 años', '18–39 años', '40–64 años', '65+ años'] as $a)<option>{{ $a }}</option>@endforeach</select></label>
                <p class="flex items-center text-xs text-muted lg:ml-auto"><span x-text="filtered.length"></span>&nbsp;resultados</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[880px] text-sm">
                    <thead class="bg-page text-left text-xs uppercase tracking-wider text-muted"><tr><th class="px-5 py-3 font-medium">Paciente</th><th class="px-5 py-3 font-medium">Identificación</th><th class="px-5 py-3 font-medium">Grupo de edad</th><th class="px-5 py-3 font-medium">Última atención</th><th class="px-5 py-3 font-medium">Atenciones</th><th class="px-5 py-3 font-medium">Estado del registro</th><th></th></tr></thead>
                    <tbody class="divide-y divide-line">
                        <template x-for="r in filtered" :key="r.code">
                            <tr class="cursor-pointer transition hover:bg-page/60" @click="open(r)" @keydown.enter="open(r)" tabindex="0">
                                <td class="px-5 py-3.5"><div class="flex items-center gap-3"><span class="grid size-9 place-items-center rounded-xl bg-surface-2 text-xs font-bold text-accent" x-text="r.initials"></span><div><p class="font-medium" x-text="r.name"></p><p class="font-mono text-[11px] text-muted" x-text="r.code"></p></div></div></td>
                                <td class="px-5 py-3.5"><span class="inline-flex items-center gap-1.5 text-xs italic text-muted"><x-icon name="lock-keyhole" :size="13" /> Oculta (demo)</span></td>
                                <td class="px-5 py-3.5 text-muted" x-text="r.age_group"></td>
                                <td class="px-5 py-3.5"><p x-text="r.last_visit"></p><p class="text-xs text-muted" x-text="r.specialty"></p></td>
                                <td class="px-5 py-3.5 font-semibold" x-text="r.encounters"></td>
                                <td class="px-5 py-3.5"><span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-semibold" :class="statuses[r.status].class"><span class="size-1.5 rounded-full bg-current"></span><span x-text="statuses[r.status].label"></span></span></td>
                                <td class="px-5 py-3.5 text-right text-muted"><x-icon name="chevron-right" :size="16" /></td>
                            </tr>
                        </template>
                        <tr x-show="!filtered.length"><td colspan="7" class="px-5 py-16 text-center text-muted">No hay pacientes de prueba con estos filtros.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Ficha del paciente --}}
        <div x-show="selected" x-cloak class="fixed inset-0 z-[60] flex justify-end bg-navy-950/60 backdrop-blur-sm" @click.self="selected = null" @keydown.escape.window="selected = null" role="dialog" aria-modal="true" aria-label="Ficha del paciente">
            <div x-show="selected" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-x-full" class="flex h-full w-full max-w-xl flex-col bg-surface shadow-2xl">
                <template x-if="selected">
                    <div class="flex h-full flex-col">
                        <div class="border-b border-line px-6 pt-5">
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex items-center gap-4">
                                    <span class="grid size-14 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 font-display text-lg font-semibold text-white" x-text="selected.initials"></span>
                                    <div><p class="font-mono text-xs text-muted" x-text="selected.code"></p><h2 class="text-xl font-semibold" x-text="selected.name"></h2>
                                        <div class="mt-1 flex items-center gap-2"><span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold" :class="statuses[selected.status].class" x-text="statuses[selected.status].label"></span><x-demo-tag /></div></div>
                                </div>
                                <button type="button" @click="selected = null" class="text-muted hover:text-ink" aria-label="Cerrar"><x-icon name="x" :size="20" /></button>
                            </div>
                            <div class="mt-5 flex gap-1 overflow-x-auto scrollbar-none" role="tablist">
                                @foreach(['resumen' => 'Resumen', 'atenciones' => 'Atenciones', 'citas' => 'Citas', 'privacidad' => 'Acceso y privacidad'] as $k => $l)
                                    <button type="button" role="tab" @click="tab = '{{ $k }}'" :aria-selected="tab === '{{ $k }}'" :class="tab === '{{ $k }}' ? 'border-accent text-ink' : 'border-transparent text-muted hover:text-ink'" class="shrink-0 border-b-2 px-3 pb-3 text-sm font-medium transition">{{ $l }}</button>
                                @endforeach
                            </div>
                        </div>
                        <div class="flex-1 overflow-y-auto p-6 text-sm">
                            <div x-show="tab === 'resumen'" class="space-y-5">
                                <div>
                                    <h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-muted">Datos administrativos</h3>
                                    <dl class="divide-y divide-line rounded-2xl border border-line">
                                        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-muted">Documento de identidad</dt><dd class="italic text-muted">Oculto en demostración</dd></div>
                                        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-muted">Sexo</dt><dd x-text="selected.sex"></dd></div>
                                        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-muted">Grupo de edad</dt><dd x-text="selected.age_group"></dd></div>
                                        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-muted">Contacto</dt><dd class="italic text-muted">Oculto en demostración</dd></div>
                                    </dl>
                                </div>
                                <div class="grid grid-cols-3 gap-3">
                                    <div class="rounded-2xl bg-page p-4"><p class="font-display text-2xl font-semibold" x-text="selected.encounters"></p><p class="text-xs text-muted">Atenciones</p></div>
                                    <div class="rounded-2xl bg-page p-4"><p class="font-display text-2xl font-semibold" x-text="selected.appointments"></p><p class="text-xs text-muted">Citas</p></div>
                                    <div class="rounded-2xl bg-page p-4"><p class="text-sm font-semibold" x-text="selected.last_visit"></p><p class="text-xs text-muted">Última atención</p></div>
                                </div>
                                <div class="flex gap-3 rounded-2xl border border-dashed border-line p-4 text-xs text-muted"><x-icon name="shield-check" :size="16" class="shrink-0 text-accent" /><p>La información clínica (diagnósticos, signos vitales, observaciones) se mantiene separada de los datos administrativos y sólo será visible para profesionales autorizados.</p></div>
                            </div>
                            <div x-show="tab === 'atenciones'">
                                <ol class="relative space-y-5 border-l border-line pl-6">
                                    @foreach(collect($timeline)->where('type', 'encounter') as $t)
                                        <li class="relative"><span class="absolute -left-[33px] grid size-4 place-items-center rounded-full bg-brand-500 ring-4 ring-surface"></span><p class="font-medium">{{ $t['title'] }}</p><p class="text-xs text-muted">{{ $t['meta'] }} · {{ $t['date'] }}</p><p class="mt-2 rounded-xl bg-page px-3 py-2 text-xs italic text-muted">Detalle clínico restringido · visible sólo para el profesional tratante.</p></li>
                                    @endforeach
                                </ol>
                            </div>
                            <div x-show="tab === 'citas'">
                                <ol class="relative space-y-5 border-l border-line pl-6">
                                    @foreach(collect($timeline)->where('type', 'appointment') as $t)
                                        <li class="relative"><span class="absolute -left-[33px] grid size-4 place-items-center rounded-full bg-navy ring-4 ring-surface dark:bg-brand-300"></span><p class="font-medium">{{ $t['title'] }}</p><p class="text-xs text-muted">{{ $t['meta'] }} · {{ $t['date'] }}</p></li>
                                    @endforeach
                                </ol>
                            </div>
                            <div x-show="tab === 'privacidad'" class="space-y-3">
                                @foreach([['key-round', 'Acceso por rol', 'Recepción ve datos administrativos; sólo profesionales autorizados ven información clínica.'], ['scroll-text', 'Trazabilidad', 'Cada consulta o modificación de la ficha quedará registrada (usuario, fecha y acción).'], ['lock-keyhole', 'Confidencialidad', 'Datos sensibles cifrados y nunca expuestos en listados ni exportaciones no autorizadas.'], ['file-lock', 'Consentimiento', 'Tratamiento de datos conforme a la Ley Orgánica de Protección de Datos Personales del Ecuador.']] as [$icon, $title, $text])
                                    <div class="flex gap-3 rounded-2xl border border-line p-4"><span class="grid size-9 shrink-0 place-items-center rounded-xl bg-surface-2 text-accent"><x-icon :name="$icon" :size="17" /></span><div><p class="font-medium">{{ $title }}</p><p class="text-xs text-muted">{{ $text }}</p></div></div>
                                @endforeach
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2 border-t border-line p-4">
                            <button type="button" disabled class="btn-ghost btn-sm">Editar datos</button>
                            <a href="{{ route('admin.module', 'atenciones') }}" class="btn-primary btn-sm">Ver atenciones</a>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</x-layouts.admin>
