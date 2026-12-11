<x-layouts.admin :title="$meta['label']" :meta="$meta">
    <x-slot:actions>
        <button type="button" disabled class="btn-ghost btn-sm" title="Requiere autorización y configuración oficial"><x-icon name="plug-zap" :size="15" /> Probar conexión</button>
        <button type="button" disabled class="btn-primary btn-sm" title="Requiere autorización y configuración oficial"><x-icon name="send" :size="15" /> Sincronizar</button>
    </x-slot:actions>

    {{-- Estado de integración --}}
    <section class="relative overflow-hidden rounded-3xl bg-navy p-6 text-white sm:p-8 dark:bg-navy-950 dark:ring-1 dark:ring-line" aria-labelledby="pras-status">
        <div class="pointer-events-none absolute -right-20 -top-24 size-72 rounded-full bg-brand-500/20 blur-3xl"></div>
        <div class="relative grid gap-8 lg:grid-cols-[1fr_auto] lg:items-center">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-brand-300">Interoperabilidad sanitaria · PRAS</p>
                <h2 id="pras-status" class="mt-2 font-display text-2xl font-semibold text-white sm:text-3xl">Plataforma de Registro de Atenciones en Salud</h2>
                <p class="mt-1 text-sm text-white/60">Ministerio de Salud Pública del Ecuador</p>
                <div class="mt-6 inline-flex items-center gap-3 rounded-2xl border border-amber-300/30 bg-amber-400/10 px-4 py-3">
                    <span class="relative flex size-3"><span class="absolute inline-flex size-full animate-ping rounded-full bg-amber-400 opacity-60 motion-reduce:animate-none"></span><span class="relative inline-flex size-3 rounded-full bg-amber-400"></span></span>
                    <div><p class="text-[11px] uppercase tracking-wider text-amber-200/80">Estado de integración</p><p class="font-semibold text-amber-100">{{ $config['status_label'] }}</p></div>
                </div>
            </div>
            <dl class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4 lg:grid-cols-2">
                @foreach([['Conexión', 'Inactiva', 'cloud-off'], ['Conector', $gateway->isConfigured() ? 'Configurado' : 'Bloqueado', 'lock-keyhole'], ['En cola local', count($pras['queue']), 'hourglass'], ['Enviados', '0', 'send']] as [$l, $v, $i])
                    <div class="rounded-2xl bg-white/5 p-4 ring-1 ring-white/10"><dt class="flex items-center gap-2 text-[11px] text-white/50"><x-icon :name="$i" :size="13" /> {{ $l }}</dt><dd class="mt-1 font-display text-lg font-semibold">{{ $v }}</dd></div>
                @endforeach
            </dl>
        </div>
    </section>

    <div class="mt-4 flex items-start gap-3 rounded-2xl border border-line bg-surface px-5 py-4 text-sm text-muted">
        <x-icon name="info" :size="18" class="mt-0.5 shrink-0 text-accent" />
        <p>Esta sección es una <strong class="text-ink">propuesta de interfaz</strong>. No existe conexión con el PRAS, no se envía información y el sistema no está certificado, homologado ni autorizado por el MSP. La integración real sólo podrá desarrollarse con documentación técnica oficial, autorización expresa y los requerimientos confirmados del establecimiento.</p>
    </div>

    <div x-data="{ tab: 'resumen' }" class="mt-6">
        <div class="flex gap-1 overflow-x-auto border-b border-line scrollbar-none" role="tablist" aria-label="Secciones PRAS">
            @foreach(['resumen' => ['Resumen', 'layout-dashboard'], 'configuracion' => ['Configuración', 'server-cog'], 'registros' => ['Registros', 'clipboard-list'], 'sincronizacion' => ['Sincronización', 'arrow-right-left'], 'actividad' => ['Actividad', 'scroll-text'], 'seguridad' => ['Seguridad y privacidad', 'shield-check']] as $k => [$l, $i])
                <button type="button" role="tab" @click="tab = '{{ $k }}'" :aria-selected="tab === '{{ $k }}'" :class="tab === '{{ $k }}' ? 'border-accent text-ink' : 'border-transparent text-muted hover:text-ink'" class="flex shrink-0 items-center gap-2 border-b-2 px-4 pb-3 text-sm font-medium transition"><x-icon :name="$i" :size="15" /> {{ $l }}</button>
            @endforeach
        </div>

        {{-- Resumen --}}
        <div x-show="tab === 'resumen'" class="mt-6 grid gap-6 xl:grid-cols-5">
            <div class="card p-6 xl:col-span-2">
                <h3 class="font-display font-semibold">¿Qué es el PRAS?</h3>
                <p class="mt-3 text-sm leading-relaxed text-muted">El PRAS es la plataforma del Ministerio de Salud Pública del Ecuador destinada al registro de las atenciones en salud.</p>
                <p class="mt-3 text-sm leading-relaxed text-muted">El alcance, la obligatoriedad, los datos requeridos y el mecanismo de intercambio aplicables a este establecimiento <strong class="text-ink">deberán confirmarse con el MSP</strong> y su documentación oficial. Esta interfaz no asume ninguno de esos detalles.</p>
                <div class="mt-5 rounded-2xl bg-surface-2 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-muted">Flujo previsto (conceptual)</p>
                    <ol class="mt-3 space-y-3 text-sm">
                        @foreach(['Atención registrada y cerrada por el profesional', 'Validación local de campos obligatorios', 'Cola de envío revisada por el responsable', 'Envío oficial (cuando exista autorización)', 'Acuse y trazabilidad del resultado'] as $step)
                            <li class="flex items-center gap-3"><span class="grid size-6 shrink-0 place-items-center rounded-full {{ $loop->index < 3 ? 'bg-brand-600 text-white' : 'border border-dashed border-line text-muted' }} text-[11px] font-semibold">{{ $loop->iteration }}</span><span class="{{ $loop->index < 3 ? '' : 'text-muted' }}">{{ $step }}</span></li>
                        @endforeach
                    </ol>
                    <p class="mt-3 text-[11px] text-muted">Los pasos 4 y 5 no están implementados.</p>
                </div>
            </div>
            <div class="card overflow-hidden xl:col-span-3">
                <div class="p-6 pb-4"><h3 class="font-display font-semibold">Requisitos para habilitar la integración</h3><p class="text-xs text-muted">0 de {{ count($pras['checks']) }} completados</p>
                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-page"><div class="h-full w-0 rounded-full bg-accent"></div></div></div>
                <ul class="divide-y divide-line border-t border-line">
                    @foreach($pras['checks'] as [$title, $state, $hint])
                        <li class="flex items-start gap-4 px-6 py-4"><span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full border-2 border-dashed border-amber-400/70"></span><div class="flex-1"><p class="text-sm font-medium">{{ $title }}</p><p class="text-xs text-muted">{{ $hint }}</p></div><span class="rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-semibold text-amber-900 dark:bg-amber-400/15 dark:text-amber-300">{{ $state }}</span></li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- Configuración futura --}}
        <div x-show="tab === 'configuracion'" x-cloak class="mt-6 grid gap-6 xl:grid-cols-3">
            <div class="card p-6 xl:col-span-2">
                <div class="flex items-start justify-between gap-4"><div><h3 class="font-display font-semibold">Configuración futura de la conexión</h3><p class="text-xs text-muted">Campos bloqueados hasta contar con información oficial</p></div><span class="inline-flex items-center gap-1.5 rounded-full bg-surface-2 px-2.5 py-1 text-[11px] font-semibold text-muted"><x-icon name="lock-keyhole" :size="12" /> Bloqueado</span></div>
                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    @foreach([['Entorno', 'Por definir (pruebas / producción)'], ['Código del establecimiento', 'Proporcionado por el centro / MSP'], ['Destino oficial (endpoint)', 'Definido en la documentación oficial'], ['Método de autenticación', 'Definido exclusivamente por el MSP'], ['Formato de intercambio', 'Por confirmar en la especificación'], ['Frecuencia de envío', 'Por definir con el establecimiento']] as [$l, $p])
                        <div><label class="field-label">{{ $l }}</label><input class="field cursor-not-allowed opacity-70" placeholder="{{ $p }}" disabled></div>
                    @endforeach
                </div>
                <div class="mt-6 flex items-center justify-between gap-4 rounded-2xl border border-line p-4">
                    <div><p class="text-sm font-medium">Habilitar integración</p><p class="text-xs text-muted">No puede activarse desde esta versión del prototipo.</p></div>
                    <span class="relative inline-flex h-6 w-11 cursor-not-allowed items-center rounded-full bg-line" role="switch" aria-checked="false" aria-disabled="true"><span class="ml-1 size-4 rounded-full bg-surface shadow"></span></span>
                </div>
            </div>
            <div class="space-y-4">
                <div class="card p-6">
                    <h3 class="font-display font-semibold">Credenciales</h3>
                    <p class="mt-2 text-sm text-muted">Cuando existan, se guardarán sólo como variables de entorno del servidor, nunca en la base de datos ni en el código, y no se mostrarán en pantalla.</p>
                    <div class="mt-4 rounded-2xl bg-page p-4 font-mono text-xs text-muted">PRAS_ENDPOINT=<span class="italic">(vacío)</span><br>PRAS_CLIENT_ID=<span class="italic">(vacío)</span><br>PRAS_SECRET=<span class="italic">(vacío)</span></div>
                    <p class="mt-2 text-[11px] text-muted">Nombres de variables ilustrativos.</p>
                </div>
                <div class="card p-6"><h3 class="font-display font-semibold">Conector activo</h3><p class="mt-2 font-mono text-xs text-accent">{{ class_basename($gateway) }}</p><p class="mt-2 text-sm text-muted">{{ $gateway->name() }}. Rechaza cualquier envío sin hacer conexiones de red.</p></div>
            </div>
        </div>

        {{-- Registro demostrativo de atenciones --}}
        <div x-show="tab === 'registros'" x-cloak class="mt-6">
            <div class="grid gap-4 sm:grid-cols-3">
                @foreach([['Pendientes de envío', count($pras['queue']), 'hourglass', 'text-amber-600 dark:text-amber-300'], ['Procesados', 0, 'circle-check', 'text-emerald-600 dark:text-emerald-300'], ['Con observaciones', count($pras['errors']), 'octagon-exclamation-point', 'text-rose-600 dark:text-rose-300']] as [$l, $v, $i, $c])
                    <div class="card flex items-center gap-4 p-5"><span class="grid size-11 place-items-center rounded-2xl bg-surface-2 {{ $c }}"><x-icon :name="$i" :size="20" /></span><div><p class="font-display text-2xl font-semibold">{{ $v }}</p><p class="text-xs text-muted">{{ $l }}</p></div></div>
                @endforeach
            </div>
            <div class="card mt-6 overflow-hidden">
                <div class="flex items-center justify-between p-6 pb-4"><div><h3 class="font-display font-semibold">Registros pendientes de envío</h3><p class="text-xs text-muted">Atenciones de ejemplo cerradas que serían candidatas a un envío futuro</p></div><x-demo-tag /></div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] text-sm">
                        <thead class="border-y border-line bg-page text-left text-xs uppercase tracking-wider text-muted"><tr><th class="px-6 py-3 font-medium">Atención</th><th class="px-6 py-3 font-medium">Referencia paciente</th><th class="px-6 py-3 font-medium">Especialidad</th><th class="px-6 py-3 font-medium">Fecha</th><th class="px-6 py-3 font-medium">CIE-10</th><th class="px-6 py-3 font-medium">Estado</th></tr></thead>
                        <tbody class="divide-y divide-line">
                            @foreach($pras['queue'] as $q)
                                <tr><td class="whitespace-nowrap px-6 py-3.5 font-mono text-xs">{{ $q['code'] }}</td><td class="px-6 py-3.5 font-mono text-xs text-muted">{{ $q['patient_code'] }}</td><td class="px-6 py-3.5">{{ $q['specialty'] }}</td><td class="px-6 py-3.5 text-muted">{{ $q['date'] }}</td><td class="px-6 py-3.5"><span class="rounded-lg bg-surface-2 px-2 py-1 font-mono text-xs font-semibold text-accent">{{ $q['icd10'] }}</span></td><td class="px-6 py-3.5"><span class="whitespace-nowrap rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-semibold text-amber-900 dark:bg-amber-400/15 dark:text-amber-300">En cola local · no enviado</span></td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card mt-6 grid place-items-center p-10 text-center">
                <span class="grid size-14 place-items-center rounded-2xl bg-surface-2 text-muted"><x-icon name="circle-check" :size="24" /></span>
                <h3 class="mt-4 font-display font-semibold">Registros procesados</h3>
                <p class="mt-1 max-w-md text-sm text-muted">No hay registros procesados. Ningún dato ha sido enviado al PRAS porque la integración no está autorizada ni configurada.</p>
            </div>
        </div>

        {{-- Sincronización --}}
        <div x-show="tab === 'sincronizacion'" x-cloak class="mt-6 grid gap-6 xl:grid-cols-2">
            <div class="card p-6">
                <h3 class="font-display font-semibold">Historial de sincronización</h3>
                <div class="mt-6 grid place-items-center rounded-2xl border border-dashed border-line p-10 text-center">
                    <span class="grid size-14 place-items-center rounded-2xl bg-surface-2 text-muted"><x-icon name="clock-fading" :size="24" /></span>
                    <p class="mt-4 font-medium">Sin sincronizaciones</p>
                    <p class="mt-1 max-w-sm text-sm text-muted">Aquí aparecerá cada intento de envío oficial con su fecha, lote, resultado y acuse. No se ha realizado ninguno.</p>
                </div>
                <p class="mt-4 text-xs text-muted">Columnas previstas: fecha y hora · lote · cantidad de registros · resultado · acuse oficial · usuario responsable.</p>
            </div>
            <div class="card overflow-hidden">
                <div class="p-6 pb-4"><h3 class="font-display font-semibold">Errores y observaciones</h3><p class="text-xs text-muted">Bloqueos de configuración y ejemplos de validación local</p></div>
                <ul class="divide-y divide-line border-t border-line">
                    @foreach($pras['errors'] as [$code, $title, $text, $kind])
                        <li class="flex items-start gap-4 px-6 py-4"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"><x-icon :name="str_starts_with($code, 'CFG') ? 'lock-keyhole' : 'triangle-exclamation-point'" :size="17" /></span><div class="flex-1"><p class="text-sm font-medium">{{ $title }} <span class="ml-1 font-mono text-[11px] text-muted">{{ $code }}</span></p><p class="text-xs text-muted">{{ $text }}</p></div><span class="hidden whitespace-nowrap rounded-full bg-surface-2 px-2.5 py-1 text-[11px] text-muted sm:inline">{{ $kind }}</span></li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- Actividad --}}
        <div x-show="tab === 'actividad'" x-cloak class="card mt-6 p-6">
            <div class="flex items-center justify-between"><div><h3 class="font-display font-semibold">Registro de actividad</h3><p class="text-xs text-muted">Trazabilidad de operaciones del módulo · eventos de ejemplo</p></div><x-demo-tag /></div>
            <ol class="relative mt-6 space-y-6 border-l border-line pl-8">
                @foreach($pras['activity'] as $a)
                    <li class="relative"><span class="absolute -left-[49px] grid size-8 place-items-center rounded-full bg-surface-2 text-accent ring-4 ring-surface"><x-icon :name="$a['icon']" :size="15" /></span><p class="text-sm">{{ $a['text'] }}</p><p class="text-xs text-muted">{{ $a['who'] }} · {{ $a['when'] }}</p></li>
                @endforeach
            </ol>
        </div>

        {{-- Seguridad y privacidad --}}
        <div x-show="tab === 'seguridad'" x-cloak class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach([
                ['key-round', 'Acceso restringido', 'Sólo personal autorizado con el rol "Responsable de interoperabilidad" podrá revisar la cola y aprobar envíos.'],
                ['layers', 'Separación de información', 'Datos administrativos (agenda, contacto) y clínicos (diagnósticos, signos vitales) en ámbitos separados y con permisos distintos.'],
                ['fingerprint-pattern', 'Minimización de datos', 'Al exterior sólo saldrían los campos exigidos por la especificación oficial, usando referencias en lugar de datos identificativos cuando sea posible.'],
                ['scroll-text', 'Trazabilidad completa', 'Cada consulta, cambio, aprobación o intento de envío quedará registrado con usuario, fecha, acción y resultado.'],
                ['lock-keyhole', 'Confidencialidad', 'Cifrado en tránsito y en reposo para datos sensibles. Credenciales sólo en variables de entorno del servidor.'],
                ['landmark', 'Marco normativo', 'Diseño alineado con la Ley Orgánica de Protección de Datos Personales del Ecuador y la normativa del MSP aplicable, a validar con asesoría especializada.'],
            ] as [$icon, $title, $text])
                <div class="card p-6"><span class="grid size-11 place-items-center rounded-2xl bg-surface-2 text-accent"><x-icon :name="$icon" :size="20" /></span><h3 class="mt-4 font-display font-semibold">{{ $title }}</h3><p class="mt-2 text-sm text-muted">{{ $text }}</p></div>
            @endforeach
        </div>
    </div>
</x-layouts.admin>
