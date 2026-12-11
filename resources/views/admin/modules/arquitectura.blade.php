<x-layouts.admin :title="$meta['label']" :meta="$meta">
    @include('admin.partials.demo-note', ['text' => 'Estructura técnica preparatoria para evaluar futuras integraciones. No hay conexiones externas, APIs ni envíos implementados. Los estándares listados son referencias para análisis, no compromisos de cumplimiento.'])

    {{-- Diagrama de capas --}}
    <section class="card p-6 sm:p-8" aria-labelledby="arch-title">
        <h2 id="arch-title" class="font-display text-lg font-semibold">Arquitectura modular propuesta</h2>
        <p class="mt-1 text-sm text-muted">Cada capa puede evolucionar de forma independiente. El conector externo se sustituye sin tocar los módulos clínicos.</p>
        <div class="mt-8 grid gap-3 lg:grid-cols-[1fr_auto_1fr_auto_1fr_auto_1fr] lg:items-stretch">
            @foreach([
                ['Módulos del panel', 'Pacientes · Atenciones · Reportes', 'layout-dashboard', 'Interfaz (prototipo)', 'ok'],
                ['Dominio clínico', 'Modelos y reglas de validación', 'database', 'Por desarrollar', 'next'],
                ['Mapeo de intercambio', 'EncounterMapper (borrador)', 'arrow-right-left', 'Esqueleto', 'ok'],
                ['Conector externo', 'HealthRecordGateway → DisabledGateway', 'lock-keyhole', 'Bloqueado', 'blocked'],
            ] as [$title, $sub, $icon, $state, $kind])
                <div class="flex flex-col rounded-2xl border p-5 {{ $kind === 'blocked' ? 'border-dashed border-amber-400/60 bg-amber-50/50 dark:bg-amber-400/5' : 'border-line bg-page' }}">
                    <span class="grid size-10 place-items-center rounded-xl {{ $kind === 'blocked' ? 'bg-amber-100 text-amber-700 dark:bg-amber-400/15 dark:text-amber-300' : 'bg-surface-2 text-accent' }}"><x-icon :name="$icon" :size="18" /></span>
                    <p class="mt-4 font-display font-semibold">{{ $title }}</p>
                    <p class="mt-1 flex-1 font-mono text-[11px] text-muted">{{ $sub }}</p>
                    <p class="mt-4 text-[11px] font-semibold uppercase tracking-wider {{ $kind === 'blocked' ? 'text-amber-700 dark:text-amber-300' : 'text-muted' }}">{{ $state }}</p>
                </div>
                @unless($loop->last)<div class="hidden items-center text-muted lg:flex"><x-icon name="chevron-right" :size="18" /></div>@endunless
            @endforeach
        </div>
        <div class="mt-4 flex items-center gap-3 rounded-2xl border border-dashed border-line p-4 text-sm text-muted">
            <x-icon name="cloud-off" :size="18" class="shrink-0" />
            <p><strong class="text-ink">Destino oficial (PRAS / MSP):</strong> sin conexión. Sólo se implementará con documentación técnica oficial y autorización.</p>
        </div>
    </section>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        {{-- Estándares de referencia --}}
        <section class="card overflow-hidden">
            <div class="p-6 pb-4"><h2 class="font-display font-semibold">Referencias técnicas a evaluar</h2><p class="text-xs text-muted">Ninguna está implementada ni certificada</p></div>
            <ul class="divide-y divide-line border-t border-line">
                @foreach([
                    ['HL7', 'Familia de estándares para el intercambio de información clínica entre sistemas.', 'Referencia'],
                    ['FHIR', 'Estándar HL7 basado en recursos (Patient, Encounter, Condition…) e interfaces web.', 'Inspira el borrador de mapeo'],
                    ['CIE-10', 'Clasificación internacional de enfermedades para codificar diagnósticos.', 'Campo previsto en atenciones'],
                    ['Historia clínica electrónica', 'Registro clínico completo del paciente. Fuera del alcance de esta etapa.', 'No implementado'],
                    ['Normativa del MSP', 'Lineamientos y formatos oficiales del Ministerio de Salud Pública.', 'Por confirmar'],
                    ['LOPDP · Ecuador', 'Ley Orgánica de Protección de Datos Personales: datos de salud como categoría sensible.', 'Principio de diseño'],
                ] as [$name, $desc, $state])
                    <li class="flex items-start gap-4 px-6 py-4"><span class="grid h-10 min-w-14 place-items-center rounded-xl bg-surface-2 px-2 font-mono text-[11px] font-bold text-accent">{{ Str::limit($name, 6, '') }}</span><div class="flex-1"><p class="text-sm font-medium">{{ $name }}</p><p class="text-xs text-muted">{{ $desc }}</p></div><span class="hidden whitespace-nowrap rounded-full bg-surface-2 px-2.5 py-1 text-[11px] text-muted sm:inline">{{ $state }}</span></li>
                @endforeach
            </ul>
        </section>

        {{-- Borrador de mapeo --}}
        <section class="card flex flex-col p-6">
            <div class="flex items-start justify-between gap-4"><div><h2 class="font-display font-semibold">Vista previa de mapeo</h2><p class="text-xs text-muted">Atención de ejemplo convertida por <span class="font-mono">EncounterMapper</span></p></div><x-demo-tag label="Borrador" /></div>
            <pre class="mt-5 flex-1 overflow-auto rounded-2xl bg-navy-950 p-5 font-mono text-xs leading-relaxed text-brand-100"><code>{{ json_encode($draft, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</code></pre>
            <p class="mt-3 text-xs text-muted">Estructura provisional generada localmente. No corresponde al formato oficial del PRAS y nunca se transmite.</p>
        </section>
    </div>

    {{-- Hoja de ruta --}}
    <section class="card mt-6 p-6 sm:p-8">
        <h2 class="font-display font-semibold">Hoja de ruta hacia la integración</h2>
        <ol class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            @foreach([
                ['Etapa actual', 'Prototipo visual', 'Interfaces de pacientes, atenciones, reportes y PRAS con datos ficticios.', true],
                ['Siguiente', 'Validación', 'Revisión de campos con profesionales médicos y asesoría legal en protección de datos.', false],
                ['Requisito', 'Información oficial', 'Documentación técnica, autorización del MSP y datos del establecimiento.', false],
                ['Posterior', 'Desarrollo real', 'Modelo clínico, roles y permisos efectivos, bitácora persistente y conector oficial.', false],
            ] as [$tag, $title, $text, $current])
                <li class="rounded-2xl border p-5 {{ $current ? 'border-accent bg-surface-2' : 'border-line' }}"><p class="text-[11px] font-semibold uppercase tracking-wider {{ $current ? 'text-accent' : 'text-muted' }}">{{ $tag }}</p><p class="mt-2 font-display font-semibold">{{ $title }}</p><p class="mt-1 text-sm text-muted">{{ $text }}</p></li>
            @endforeach
        </ol>
    </section>
</x-layouts.admin>
