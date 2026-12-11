<x-layouts.admin :title="$meta['label']" :meta="$meta">
    @php($statuses = \App\Support\ClinicalDemo::ENCOUNTER_STATUSES)
    <x-slot:actions>
        <button type="button" @click="$dispatch('open-encounter-form')" class="btn-primary btn-sm"><x-icon name="plus" :size="15" /> Nueva atención (propuesta)</button>
    </x-slot:actions>

    @include('admin.partials.clinical-note', ['text' => 'Propuesta visual para registrar atenciones. Los campos son preliminares: deberán validarse con los profesionales médicos y con las especificaciones oficiales. No es una historia clínica electrónica definitiva.'])

    <div x-data="{ q: '', status: 'all', spec: '', type: '', selected: null, rows: @js($encounters), statuses: @js($statuses),
                   get filtered() { return this.rows.filter(r => (this.status === 'all' || r.status === this.status) && (!this.spec || r.specialty === this.spec) && (!this.type || r.type === this.type) && (r.patient + r.code + r.icd10).toLowerCase().includes(this.q.toLowerCase())) },
                   count(s) { return s === 'all' ? this.rows.length : this.rows.filter(r => r.status === s).length } }">

        <div class="flex gap-2 overflow-x-auto pb-1 scrollbar-none">
            <template x-for="s in ['all', ...Object.keys(statuses)]" :key="s">
                <button type="button" @click="status = s" :class="status === s ? 'border-transparent bg-navy text-white dark:bg-brand-500 dark:text-navy-950' : 'border-line bg-surface text-muted hover:text-ink'" class="flex shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-sm font-medium transition">
                    <span x-text="s === 'all' ? 'Todas' : statuses[s].label"></span><span class="rounded-full bg-black/10 px-1.5 text-[11px] dark:bg-white/10" x-text="count(s)"></span>
                </button>
            </template>
        </div>

        <div class="card mt-4 overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-line p-4 lg:flex-row">
                <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2 lg:w-80"><x-icon name="search" :size="16" class="text-muted" /><span class="sr-only">Buscar</span><input x-model="q" type="search" placeholder="Código, paciente o CIE-10…" class="w-full bg-transparent text-sm focus:outline-none"></label>
                <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2"><x-icon name="stethoscope" :size="16" class="text-muted" /><span class="sr-only">Especialidad</span><select x-model="spec" class="bg-transparent text-sm focus:outline-none"><option value="">Todas las especialidades</option>@foreach(\App\Support\ClinicalDemo::SPECIALTIES as $s)<option>{{ $s }}</option>@endforeach</select></label>
                <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2"><x-icon name="clipboard-list" :size="16" class="text-muted" /><span class="sr-only">Tipo de atención</span><select x-model="type" class="bg-transparent text-sm focus:outline-none"><option value="">Todos los tipos</option>@foreach(\App\Support\ClinicalDemo::ENCOUNTER_TYPES as $t)<option>{{ $t }}</option>@endforeach</select></label>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[960px] text-sm">
                    <thead class="bg-page text-left text-xs uppercase tracking-wider text-muted"><tr><th class="px-5 py-3 font-medium">Código</th><th class="px-5 py-3 font-medium">Paciente</th><th class="px-5 py-3 font-medium">Profesional / especialidad</th><th class="px-5 py-3 font-medium">Fecha y hora</th><th class="px-5 py-3 font-medium">Tipo</th><th class="px-5 py-3 font-medium">CIE-10</th><th class="px-5 py-3 font-medium">Estado</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        <template x-for="r in filtered" :key="r.code">
                            <tr class="cursor-pointer transition hover:bg-page/60" @click="selected = r" @keydown.enter="selected = r" tabindex="0">
                                <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs" x-text="r.code"></td>
                                <td class="px-5 py-3.5"><p class="font-medium" x-text="r.patient"></p><p class="font-mono text-[11px] text-muted" x-text="r.patient_code"></p></td>
                                <td class="px-5 py-3.5"><p x-text="r.professional"></p><p class="text-xs text-muted" x-text="r.specialty"></p></td>
                                <td class="px-5 py-3.5 text-muted" x-text="r.datetime"></td>
                                <td class="px-5 py-3.5 text-muted" x-text="r.type"></td>
                                <td class="px-5 py-3.5"><span class="rounded-lg bg-surface-2 px-2 py-1 font-mono text-xs font-semibold text-accent" x-text="r.icd10"></span></td>
                                <td class="px-5 py-3.5"><span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-semibold" :class="statuses[r.status].class"><span class="size-1.5 rounded-full bg-current"></span><span x-text="statuses[r.status].label"></span></span></td>
                            </tr>
                        </template>
                        <tr x-show="!filtered.length"><td colspan="7" class="px-5 py-16 text-center text-muted">No hay atenciones de ejemplo con estos filtros.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Detalle de atención --}}
        <div x-show="selected" x-cloak class="fixed inset-0 z-[60] flex justify-end bg-navy-950/60 backdrop-blur-sm" @click.self="selected = null" @keydown.escape.window="selected = null" role="dialog" aria-modal="true" aria-label="Detalle de la atención">
            <div x-show="selected" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-x-full" class="flex h-full w-full max-w-xl flex-col bg-surface shadow-2xl">
                <template x-if="selected">
                    <div class="flex h-full flex-col">
                        <div class="flex items-start justify-between border-b border-line px-6 py-5">
                            <div><p class="font-mono text-xs text-muted" x-text="selected.code"></p><h2 class="text-xl font-semibold" x-text="selected.type"></h2><p class="text-xs text-muted" x-text="selected.datetime"></p></div>
                            <button type="button" @click="selected = null" class="text-muted hover:text-ink" aria-label="Cerrar"><x-icon name="x" :size="20" /></button>
                        </div>
                        <div class="flex-1 space-y-5 overflow-y-auto p-6 text-sm">
                            <div class="flex flex-wrap items-center gap-2"><span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold" :class="statuses[selected.status].class" x-text="statuses[selected.status].label"></span><x-demo-tag /></div>
                            <dl class="divide-y divide-line rounded-2xl border border-line">
                                <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-muted">Paciente</dt><dd class="text-right"><span x-text="selected.patient"></span> <span class="font-mono text-[11px] text-muted" x-text="'· ' + selected.patient_code"></span></dd></div>
                                <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-muted">Profesional responsable</dt><dd x-text="selected.professional"></dd></div>
                                <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-muted">Especialidad</dt><dd x-text="selected.specialty"></dd></div>
                                <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-muted">Motivo de consulta</dt><dd class="text-right" x-text="selected.reason"></dd></div>
                            </dl>
                            <div>
                                <h3 class="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-muted"><x-icon name="heart-pulse" :size="14" /> Signos vitales</h3>
                                <div class="grid grid-cols-3 gap-2">
                                    <template x-for="(v, k) in selected.vitals" :key="k"><div class="rounded-2xl bg-page p-3"><p class="text-[11px] text-muted" x-text="k"></p><p class="font-semibold" x-text="v"></p></div></template>
                                </div>
                            </div>
                            <div class="rounded-2xl border border-line p-4">
                                <h3 class="text-xs font-semibold uppercase tracking-wider text-muted">Diagnóstico · CIE-10</h3>
                                <p class="mt-2 flex items-start gap-3"><span class="rounded-lg bg-brand-600 px-2 py-1 font-mono text-xs font-semibold text-white" x-text="selected.icd10"></span><span x-text="selected.diagnosis"></span></p>
                            </div>
                            <div><h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-muted">Observaciones</h3><p class="rounded-2xl bg-page p-4 text-muted" x-text="selected.notes"></p></div>
                            <p class="flex gap-2 text-xs text-muted"><x-icon name="scroll-text" :size="14" class="shrink-0 text-accent" /> Cada apertura y cambio de esta atención quedará en el registro de actividad (usuario, fecha y acción).</p>
                        </div>
                        <div class="grid grid-cols-2 gap-2 border-t border-line p-4">
                            <button type="button" disabled class="btn-ghost btn-sm">Editar</button>
                            <button type="button" disabled class="btn-primary btn-sm">Cerrar atención</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- Formulario conceptual de nueva atención --}}
    <div x-data="{ open: false, step: 1, icdQ: '', icd: null, codes: @js(\App\Support\ClinicalDemo::ICD10),
                   get icdResults() { const q = this.icdQ.toLowerCase(); return q ? this.codes.filter(c => (c[0] + c[1]).toLowerCase().includes(q)).slice(0, 5) : [] } }"
         @open-encounter-form.window="open = true; step = 1" @keydown.escape.window="open = false">
        <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-[60] flex justify-end bg-navy-950/60 backdrop-blur-sm" @click.self="open = false" role="dialog" aria-modal="true" aria-labelledby="enc-form-title">
            <form x-show="open" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-x-full" @submit.prevent class="flex h-full w-full max-w-2xl flex-col bg-surface shadow-2xl">
                <div class="border-b border-line px-6 py-5">
                    <div class="flex items-start justify-between">
                        <div><h2 id="enc-form-title" class="text-xl font-semibold">Nueva atención médica</h2><p class="text-xs text-muted">Propuesta de campos · no se guarda información</p></div>
                        <button type="button" @click="open = false" class="text-muted hover:text-ink" aria-label="Cerrar"><x-icon name="x" :size="20" /></button>
                    </div>
                    <ol class="mt-5 grid grid-cols-3 gap-2 text-xs">
                        @foreach([1 => 'Datos de la atención', 2 => 'Evaluación clínica', 3 => 'Diagnóstico y cierre'] as $n => $label)
                            <li><button type="button" @click="step = {{ $n }}" class="w-full text-left"><span class="mb-2 block h-1 rounded-full transition" :class="step >= {{ $n }} ? 'bg-accent' : 'bg-line'"></span><span :class="step === {{ $n }} ? 'text-ink font-semibold' : 'text-muted'">{{ $n }}. {{ $label }}</span></button></li>
                        @endforeach
                    </ol>
                </div>

                <div class="flex-1 overflow-y-auto p-6">
                    <div x-show="step === 1" class="grid gap-4 sm:grid-cols-2">
                        <div><label class="field-label">Código de atención</label><input class="field font-mono" value="AT-DEMO-00213" readonly><p class="mt-1 text-[11px] text-muted">Generado automáticamente</p></div>
                        <div><label class="field-label">Fecha y hora</label><input type="datetime-local" class="field" value="{{ now('America/Guayaquil')->format('Y-m-d\TH:i') }}"></div>
                        <div><label class="field-label">Paciente</label><select class="field">@foreach(range(1, 6) as $i)<option>Paciente demo {{ str_pad($i, 2, '0', STR_PAD_LEFT) }}</option>@endforeach</select></div>
                        <div><label class="field-label">Profesional responsable</label><select class="field">@foreach(range(1, 6) as $i)<option>Profesional {{ str_pad($i, 2, '0', STR_PAD_LEFT) }}</option>@endforeach</select></div>
                        <div><label class="field-label">Especialidad</label><select class="field">@foreach(\App\Support\ClinicalDemo::SPECIALTIES as $s)<option>{{ $s }}</option>@endforeach</select></div>
                        <div><label class="field-label">Tipo de atención</label><select class="field">@foreach(\App\Support\ClinicalDemo::ENCOUNTER_TYPES as $t)<option>{{ $t }}</option>@endforeach</select></div>
                        <div class="sm:col-span-2"><label class="field-label">Motivo de consulta</label><textarea rows="3" class="field resize-none" placeholder="Descripción breve del motivo…"></textarea></div>
                    </div>

                    <div x-show="step === 2" x-cloak>
                        <h3 class="mb-3 flex items-center gap-2 text-sm font-semibold"><x-icon name="heart-pulse" :size="16" class="text-accent" /> Signos vitales</h3>
                        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                            @foreach([['Presión arterial', 'mmHg', '120/80'], ['Frec. cardiaca', 'lpm', '72'], ['Frec. respiratoria', 'rpm', '16'], ['Temperatura', '°C', '36.5'], ['Saturación O₂', '%', '98'], ['Peso', 'kg', '—'], ['Talla', 'cm', '—'], ['IMC', 'kg/m²', 'Calculado']] as [$l, $u, $p])
                                <div><label class="field-label">{{ $l }}</label><div class="relative"><input class="field pr-14" placeholder="{{ $p }}"><span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs text-muted">{{ $u }}</span></div></div>
                            @endforeach
                        </div>
                        <p class="mt-4 rounded-2xl bg-surface-2 p-3 text-xs text-muted">Los signos vitales requeridos y sus rangos se definirán con los profesionales del centro.</p>
                    </div>

                    <div x-show="step === 3" x-cloak class="grid gap-4">
                        <div><label class="field-label">Diagnóstico</label><textarea rows="2" class="field resize-none" placeholder="Impresión diagnóstica…"></textarea></div>
                        <div class="relative">
                            <label class="field-label">Clasificación CIE-10</label>
                            <div x-show="icd" class="mb-2 flex items-center gap-3 rounded-2xl border border-accent/40 bg-surface-2 p-3 text-sm"><span class="rounded-lg bg-brand-600 px-2 py-1 font-mono text-xs font-semibold text-white" x-text="icd && icd[0]"></span><span class="flex-1" x-text="icd && icd[1]"></span><button type="button" @click="icd = null" class="text-muted" aria-label="Quitar código"><x-icon name="x" :size="16" /></button></div>
                            <input x-model="icdQ" class="field" placeholder="Buscar código o descripción (catálogo de ejemplo)…" autocomplete="off">
                            <ul x-show="icdResults.length" class="absolute inset-x-0 z-10 mt-1 overflow-hidden rounded-2xl border border-line bg-surface shadow-xl">
                                <template x-for="c in icdResults" :key="c[0]"><li><button type="button" @click="icd = c; icdQ = ''" class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm hover:bg-page"><span class="font-mono text-xs font-semibold text-accent" x-text="c[0]"></span><span x-text="c[1]"></span></button></li></template>
                            </ul>
                            <p class="mt-1 text-[11px] text-muted">Catálogo reducido de ejemplo. La versión final usará el catálogo CIE-10 oficial vigente.</p>
                        </div>
                        <div><label class="field-label">Observaciones</label><textarea rows="3" class="field resize-none"></textarea></div>
                        <div><label class="field-label">Estado de atención</label><select class="field">@foreach($statuses as $s)<option>{{ $s['label'] }}</option>@endforeach</select></div>
                    </div>
                </div>

                <div class="border-t border-line p-4">
                    <p class="mb-3 flex items-center gap-2 rounded-2xl bg-amber-50 p-3 text-xs text-amber-900 dark:bg-amber-400/10 dark:text-amber-200"><x-icon name="info" :size="14" class="shrink-0" /> Formulario conceptual: el guardado está deshabilitado y no se registra ningún dato clínico.</p>
                    <div class="flex justify-between gap-2">
                        <button type="button" @click="step > 1 ? step-- : open = false" class="btn-ghost btn-sm" x-text="step > 1 ? 'Anterior' : 'Cancelar'"></button>
                        <button type="button" x-show="step < 3" @click="step++" class="btn-primary btn-sm">Siguiente <x-icon name="arrow-right" :size="15" /></button>
                        <button type="button" x-show="step === 3" disabled class="btn-primary btn-sm">Guardar atención</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-layouts.admin>
