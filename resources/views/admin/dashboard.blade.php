<x-layouts.admin title="Dashboard">
    <x-slot:actions>
        <a href="{{ route('admin.module', 'citas') }}" class="btn-ghost btn-sm"><x-icon name="calendar-check" :size="15" /> Ver solicitudes</a>
        <a href="{{ route('admin.module', 'especialidades') }}" class="btn-primary btn-sm"><x-icon name="plus" :size="15" /> Nueva especialidad</a>
    </x-slot:actions>

    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-amber-300/60 bg-amber-50 px-5 py-4 text-sm text-amber-950 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-100">
        <x-icon name="flask-round" :size="18" class="mt-0.5" />
        <p><strong>Indicadores demostrativos.</strong> Las métricas de citas, visitas y mensajes son datos de ejemplo que ilustran cómo se verán en producción. La sección "Contenido publicado" sí refleja la base de datos real.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($demo['kpis'] as $k)
            <div class="card p-5">
                <div class="flex items-start justify-between">
                    <span class="grid size-11 place-items-center rounded-2xl bg-surface-2 text-accent"><x-icon :name="$k['icon']" :size="20" /></span>
                    @isset($k['trend'])<span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-300"><x-icon name="trending-up" :size="12" /> {{ $k['trend'] }}</span>@endisset
                </div>
                <p class="mt-5 font-display text-3xl font-semibold">{{ $k['value'] }}</p>
                <p class="mt-1 text-sm font-medium">{{ $k['label'] }}</p>
                <p class="text-xs text-muted">{{ $k['hint'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="card p-6 xl:col-span-2">
            <div class="flex items-center justify-between"><div><h2 class="font-display font-semibold">Solicitudes de cita</h2><p class="text-xs text-muted">Últimas 8 semanas · datos de ejemplo</p></div><x-demo-tag /></div>
            <div class="mt-6 h-72"><canvas id="chart-weekly" aria-label="Gráfico de solicitudes semanales (demo)" role="img"></canvas></div>
        </div>
        <div class="card p-6">
            <div class="flex items-center justify-between"><div><h2 class="font-display font-semibold">Estado de solicitudes</h2><p class="text-xs text-muted">Distribución · ejemplo</p></div></div>
            <div class="relative mx-auto mt-4 h-52 w-52"><canvas id="chart-status" role="img" aria-label="Distribución por estado (demo)"></canvas>
                <div class="pointer-events-none absolute inset-0 grid place-items-center text-center"><div><p class="font-display text-3xl font-semibold">{{ array_sum($demo['status']) }}</p><p class="text-[11px] text-muted">solicitudes</p></div></div></div>
            <ul class="mt-6 space-y-2 text-sm">
                @foreach($demo['status'] as $label => $v)
                    <li class="flex items-center justify-between"><span class="flex items-center gap-2"><span class="size-2.5 rounded-full" style="background: {{ ['#007C91', '#F59E0B', '#38BDF8', '#F43F5E'][$loop->index] }}"></span>{{ $label }}</span><span class="font-semibold">{{ $v }}</span></li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="card overflow-hidden xl:col-span-2">
            <div class="flex items-center justify-between p-6 pb-4"><h2 class="font-display font-semibold">Solicitudes recientes</h2><a href="{{ route('admin.module', 'citas') }}" class="text-sm font-medium text-accent">Ver todas</a></div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[620px] text-sm">
                    <thead class="border-y border-line bg-page text-left text-xs uppercase tracking-wider text-muted"><tr><th class="px-6 py-3 font-medium">Paciente</th><th class="px-6 py-3 font-medium">Especialidad</th><th class="px-6 py-3 font-medium">Fecha</th><th class="px-6 py-3 font-medium">Estado</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        @foreach($requests as $r)
                            <tr class="transition hover:bg-page/60"><td class="px-6 py-3.5"><p class="font-medium">{{ $r['patient'] }}</p><p class="text-xs text-muted">{{ $r['code'] }}</p></td><td class="px-6 py-3.5 text-muted">{{ $r['specialty'] }}</td><td class="px-6 py-3.5 text-muted">{{ $r['date'] }} · {{ $r['time'] }}</td><td class="px-6 py-3.5">@include('admin.partials.status', ['status' => $r['status']])</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="space-y-6">
            <div class="card p-6">
                <h2 class="font-display font-semibold">Contenido publicado</h2><p class="text-xs text-muted">Datos reales de la base de datos</p>
                <ul class="mt-4 grid grid-cols-2 gap-3">
                    @foreach($content as $label => $v)<li class="rounded-2xl bg-page p-4"><p class="font-display text-2xl font-semibold">{{ $v }}</p><p class="text-xs text-muted">{{ $label }}</p></li>@endforeach
                </ul>
            </div>
            <div class="card p-6">
                <h2 class="font-display font-semibold">Especialidades más solicitadas</h2><p class="text-xs text-muted">Ejemplo</p>
                <ul class="mt-4 space-y-3">
                    @php($max = max($demo['top']))
                    @foreach($demo['top'] as $label => $v)
                        <li><div class="flex justify-between text-sm"><span>{{ $label }}</span><span class="font-semibold">{{ $v }}</span></div><div class="mt-1.5 h-2 overflow-hidden rounded-full bg-page"><div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-brand-700" style="width: {{ round($v / $max * 100) }}%"></div></div></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    @push('scripts')
    <script type="module">
        const Chart = await window.loadCharts();
        const weekly = @js($demo['weekly']);
        const status = @js($demo['status']);
        const charts = [];
        const palette = () => {
            const dark = document.documentElement.classList.contains('dark');
            return { grid: dark ? 'rgba(156,182,193,.12)' : 'rgba(16,60,80,.07)', text: dark ? '#9cb6c1' : '#4f6b78', a: dark ? '#33bccc' : '#007C91', b: dark ? '#7dd6e0' : '#103C50', surface: dark ? '#0b2533' : '#ffffff' };
        };
        const draw = () => {
            charts.forEach(c => c.destroy()); charts.length = 0;
            const p = palette();
            Chart.defaults.font.family = 'Inter'; Chart.defaults.color = p.text;
            const ctx = document.getElementById('chart-weekly').getContext('2d');
            const grad = ctx.createLinearGradient(0, 0, 0, 280); grad.addColorStop(0, p.a + '55'); grad.addColorStop(1, p.a + '00');
            charts.push(new Chart(ctx, { type: 'line', data: { labels: weekly.labels, datasets: [
                { label: 'Solicitudes', data: weekly.requests, borderColor: p.a, backgroundColor: grad, fill: true, tension: .4, borderWidth: 2.5, pointRadius: 0, pointHoverRadius: 5 },
                { label: 'Confirmadas', data: weekly.confirmed, borderColor: p.b, borderDash: [5, 5], tension: .4, borderWidth: 2, pointRadius: 0, pointHoverRadius: 5 },
            ] }, options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } }, scales: { x: { grid: { display: false } }, y: { grid: { color: p.grid }, border: { display: false }, beginAtZero: true } } } }));
            charts.push(new Chart(document.getElementById('chart-status'), { type: 'doughnut', data: { labels: Object.keys(status), datasets: [{ data: Object.values(status), backgroundColor: ['#007C91', '#F59E0B', '#38BDF8', '#F43F5E'], borderColor: p.surface, borderWidth: 4, hoverOffset: 6 }] }, options: { cutout: '74%', plugins: { legend: { display: false } } } }));
        };
        draw();
        window.addEventListener('theme-changed', draw);
    </script>
    @endpush
</x-layouts.admin>
