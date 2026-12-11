<x-layouts.admin :title="$meta['label']" :meta="$meta">
    <x-slot:actions>
        <button type="button" disabled class="btn-ghost btn-sm" title="Disponible en una etapa posterior"><x-icon name="download" :size="15" /> Exportar</button>
        <button type="button" disabled class="btn-primary btn-sm" title="Disponible en una etapa posterior"><x-icon name="file-text" :size="15" /> Generar reporte</button>
    </x-slot:actions>

    @include('admin.partials.clinical-note', ['text' => 'Los indicadores, gráficos y reportes usan cifras de ejemplo que sólo ilustran el diseño. No reflejan la actividad real del centro.'])

    {{-- Filtros --}}
    <div class="card mb-6 flex flex-col gap-3 p-4 lg:flex-row lg:items-center">
        <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2"><x-icon name="calendar-clock" :size="16" class="text-muted" /><span class="sr-only">Periodo</span><select class="bg-transparent text-sm focus:outline-none"><option>Últimos 6 meses</option><option>Último mes</option><option>Trimestre actual</option><option>Año en curso</option></select></label>
        <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2"><x-icon name="stethoscope" :size="16" class="text-muted" /><span class="sr-only">Especialidad</span><select class="bg-transparent text-sm focus:outline-none"><option>Todas las especialidades</option>@foreach(\App\Support\ClinicalDemo::SPECIALTIES as $s)<option>{{ $s }}</option>@endforeach</select></label>
        <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2"><x-icon name="users-round" :size="16" class="text-muted" /><span class="sr-only">Profesional</span><select class="bg-transparent text-sm focus:outline-none"><option>Todos los profesionales</option>@foreach(array_keys($report['by_professional']) as $p)<option>{{ $p }}</option>@endforeach</select></label>
        <p class="text-xs text-muted lg:ml-auto">Filtros ilustrativos · los datos no cambian en la demostración</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($report['kpis'] as $k)
            <div class="card p-5">
                <span class="grid size-11 place-items-center rounded-2xl bg-surface-2 text-accent"><x-icon :name="$k['icon']" :size="20" /></span>
                <p class="mt-5 font-display text-3xl font-semibold">{{ $k['value'] }}</p>
                <p class="mt-1 text-sm font-medium">{{ $k['label'] }}</p>
                <p class="text-xs text-muted">{{ $k['hint'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="card p-6 xl:col-span-2">
            <div class="flex items-center justify-between"><div><h2 class="font-display font-semibold">Atenciones por periodo</h2><p class="text-xs text-muted">Mensual · primeras consultas vs. controles</p></div><x-demo-tag /></div>
            <div class="mt-6 h-72"><canvas id="chart-period" role="img" aria-label="Atenciones por mes (datos de ejemplo)"></canvas></div>
        </div>
        <div class="card p-6">
            <div class="flex items-center justify-between"><div><h2 class="font-display font-semibold">Distribución por tipo</h2><p class="text-xs text-muted">Tipo de atención</p></div><x-demo-tag /></div>
            <div class="relative mx-auto mt-4 h-52 w-52"><canvas id="chart-type" role="img" aria-label="Distribución por tipo de atención (datos de ejemplo)"></canvas>
                <div class="pointer-events-none absolute inset-0 grid place-items-center text-center"><div><p class="font-display text-3xl font-semibold">{{ array_sum($report['by_type']) }}</p><p class="text-[11px] text-muted">atenciones</p></div></div></div>
            <ul class="mt-6 space-y-2 text-sm">
                @foreach($report['by_type'] as $label => $v)
                    <li class="flex items-center justify-between"><span class="flex items-center gap-2"><span class="size-2.5 rounded-full" style="background: {{ ['#007C91', '#103C50', '#F59E0B', '#38BDF8'][$loop->index] }}"></span>{{ $label }}</span><span class="font-semibold">{{ $v }}</span></li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <div class="card p-6">
            <div class="flex items-center justify-between"><div><h2 class="font-display font-semibold">Atenciones por especialidad</h2><p class="text-xs text-muted">Periodo seleccionado</p></div><x-demo-tag /></div>
            <div class="mt-6 h-72"><canvas id="chart-specialty" role="img" aria-label="Atenciones por especialidad (datos de ejemplo)"></canvas></div>
        </div>
        <div class="card p-6">
            <div class="flex items-center justify-between"><div><h2 class="font-display font-semibold">Atenciones por profesional</h2><p class="text-xs text-muted">Profesionales de ejemplo</p></div><x-demo-tag /></div>
            <ul class="mt-6 space-y-4">
                @php($max = max($report['by_professional']))
                @foreach($report['by_professional'] as $label => $v)
                    <li><div class="flex justify-between text-sm"><span class="flex items-center gap-2"><span class="grid size-7 place-items-center rounded-lg bg-surface-2 text-[10px] font-bold text-accent">{{ substr($label, -2) }}</span>{{ $label }}</span><span class="font-semibold">{{ $v }}</span></div><div class="mt-1.5 h-2 overflow-hidden rounded-full bg-page"><div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-brand-700" style="width: {{ round($v / $max * 100) }}%"></div></div></li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-5">
        <div class="card overflow-hidden xl:col-span-2">
            <div class="flex items-center justify-between p-6 pb-4"><h2 class="font-display font-semibold">Pendientes de procesamiento</h2><span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-900 dark:bg-amber-400/15 dark:text-amber-300">{{ count($report['pending']) }}</span></div>
            <ul class="divide-y divide-line border-t border-line">
                @foreach($report['pending'] as [$code, $name, $period, $state])
                    <li class="flex items-center gap-4 px-6 py-4"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-700 dark:bg-amber-400/10 dark:text-amber-300"><x-icon name="hourglass" :size="17" /></span><div class="min-w-0 flex-1"><p class="truncate text-sm font-medium">{{ $name }}</p><p class="text-xs text-muted"><span class="font-mono">{{ $code }}</span> · {{ $period }}</p></div><span class="whitespace-nowrap text-xs text-muted">{{ $state }}</span></li>
                @endforeach
            </ul>
        </div>
        <div class="card overflow-hidden xl:col-span-3">
            <div class="p-6 pb-4"><h2 class="font-display font-semibold">Historial de reportes</h2><p class="text-xs text-muted">Reportes internos generados localmente · ejemplo</p></div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[560px] text-sm">
                    <thead class="border-y border-line bg-page text-left text-xs uppercase tracking-wider text-muted"><tr><th class="px-6 py-3 font-medium">Código</th><th class="px-6 py-3 font-medium">Reporte</th><th class="px-6 py-3 font-medium">Periodo</th><th class="px-6 py-3 font-medium">Estado</th><th></th></tr></thead>
                    <tbody class="divide-y divide-line">
                        @foreach($report['history'] as [$code, $name, $period, $state, $who])
                            <tr><td class="whitespace-nowrap px-6 py-3.5 font-mono text-xs">{{ $code }}</td><td class="px-6 py-3.5"><p class="font-medium">{{ $name }}</p><p class="text-xs text-muted">{{ $who }}</p></td><td class="px-6 py-3.5 text-muted">{{ $period }}</td><td class="px-6 py-3.5"><span class="whitespace-nowrap rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-semibold text-emerald-900 dark:bg-emerald-400/15 dark:text-emerald-300">{{ $state }}</span></td><td class="px-6 py-3.5 text-right"><button type="button" disabled class="text-muted" aria-label="Descargar (no disponible)"><x-icon name="download" :size="16" /></button></td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @push('scripts')
    <script type="module">
        const Chart = await window.loadCharts();
        const r = @js($report);
        const charts = [];
        const palette = () => {
            const dark = document.documentElement.classList.contains('dark');
            return { grid: dark ? 'rgba(156,182,193,.12)' : 'rgba(16,60,80,.07)', text: dark ? '#9cb6c1' : '#4f6b78', a: dark ? '#33bccc' : '#007C91', b: dark ? '#7dd6e0' : '#103C50', surface: dark ? '#0b2533' : '#ffffff' };
        };
        const draw = () => {
            charts.forEach(c => c.destroy()); charts.length = 0;
            const p = palette();
            Chart.defaults.font.family = 'Inter'; Chart.defaults.color = p.text;
            const axes = { x: { grid: { display: false }, stacked: true }, y: { grid: { color: p.grid }, border: { display: false }, beginAtZero: true, stacked: true } };
            charts.push(new Chart(document.getElementById('chart-period'), { type: 'bar', data: { labels: r.monthly.labels, datasets: [
                { label: 'Primeras consultas', data: r.monthly.first, backgroundColor: p.a, borderRadius: 6, maxBarThickness: 38 },
                { label: 'Controles', data: r.monthly.followup, backgroundColor: p.b, borderRadius: 6, maxBarThickness: 38 },
            ] }, options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } }, scales: axes } }));
            charts.push(new Chart(document.getElementById('chart-type'), { type: 'doughnut', data: { labels: Object.keys(r.by_type), datasets: [{ data: Object.values(r.by_type), backgroundColor: ['#007C91', '#103C50', '#F59E0B', '#38BDF8'], borderColor: p.surface, borderWidth: 4, hoverOffset: 6 }] }, options: { cutout: '74%', plugins: { legend: { display: false } } } }));
            charts.push(new Chart(document.getElementById('chart-specialty'), { type: 'bar', data: { labels: Object.keys(r.by_specialty), datasets: [{ label: 'Atenciones', data: Object.values(r.by_specialty), backgroundColor: p.a, borderRadius: 6, maxBarThickness: 22 }] }, options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { grid: { color: p.grid }, border: { display: false }, beginAtZero: true }, y: { grid: { display: false } } } } }));
        };
        draw();
        window.addEventListener('theme-changed', draw);
    </script>
    @endpush
</x-layouts.admin>
