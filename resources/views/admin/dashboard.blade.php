<x-layouts.admin title="Dashboard">
    <x-slot:actions>
        @if($canAppointments)<a href="{{ route('admin.module','citas') }}" class="btn-ghost btn-sm">Ver solicitudes</a>@endif
        @if(auth()->user()->hasPermission('reportes'))<a href="{{ route('admin.module','reportes') }}" class="btn-primary btn-sm">Ver reportes</a>@endif
        @if(auth()->user()->hasPermission('especialidades','create'))<a href="{{ route('admin.module','especialidades') }}" class="btn-ghost btn-sm">Nueva especialidad</a>@endif
    </x-slot:actions>

    @if($doctor)
        @include('admin.partials.doctor-home', $doctor)
    @endif

    @if($activity['metrics'])
        @include('admin.partials.activity', $activity)
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($stats['kpis'] as $k)
            @continue($k['value']==='—')
            <a @isset($k['href']) href="{{ $k['href'] }}" @endisset @class(['card block p-5', 'transition hover:-translate-y-0.5 hover:shadow-lg' => isset($k['href'])])>
                <div class="flex items-start justify-between">
                    <span class="grid size-11 place-items-center rounded-2xl bg-surface-2 text-accent"><x-icon :name="$k['icon']" :size="20" /></span>
                    @isset($k['trend'])<span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-300"><x-icon name="trending-up" :size="12" /> {{ $k['trend'] }}</span>@endisset
                </div>
                <p class="mt-5 font-display text-3xl font-semibold">{{ $k['value'] }}</p>
                <p class="mt-1 text-sm font-medium">{{ $k['label'] }}</p>
                <p class="text-xs text-muted">{{ $k['hint'] }}</p>
            </a>
        @endforeach
    </div>

    @if($canAppointments)
    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="card min-w-0 p-6 xl:col-span-2">
            <div class="flex items-center justify-between"><div><h2 class="font-display font-semibold">Solicitudes de cita</h2><p class="text-xs text-muted">Últimas 8 semanas · por fecha de recepción</p></div></div>
            <div class="mt-6 h-72"><canvas id="chart-weekly" aria-label="Gráfico de solicitudes recibidas y confirmadas por semana" role="img"></canvas></div>
        </div>
        <div class="card p-6">
            <div class="flex items-center justify-between"><div><h2 class="font-display font-semibold">Estado de solicitudes</h2><p class="text-xs text-muted">Distribución total</p></div></div>
            <div class="relative mx-auto mt-4 h-52 w-52"><canvas id="chart-status" role="img" aria-label="Distribución de solicitudes por estado"></canvas>
                <div class="pointer-events-none absolute inset-0 grid place-items-center text-center"><div><p class="font-display text-3xl font-semibold">{{ array_sum($stats['status']) }}</p><p class="text-[11px] text-muted">solicitudes</p></div></div></div>
            <ul class="mt-6 space-y-2 text-sm">
                @foreach($stats['status'] as $label => $v)
                    <li class="flex items-center justify-between"><span class="flex items-center gap-2"><span class="size-2.5 rounded-full" style="background: {{ ['#F59E0B', '#007C91', '#38BDF8', '#F43F5E', '#6366F1', '#94A3B8'][$loop->index] }}"></span>{{ $label }}</span><span class="font-semibold">{{ $v }}</span></li>
                @endforeach
            </ul>
        </div>
    </div>

    @endif
    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        @if($canAppointments)
        <div class="card overflow-hidden xl:col-span-2">
            <div class="flex items-center justify-between p-6 pb-4"><h2 class="font-display font-semibold">Solicitudes recientes</h2>@if($canAppointments)<a href="{{ route('admin.module', 'citas') }}" class="text-sm font-medium text-accent">Ver todas</a>@endif</div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[620px] text-sm">
                    <thead class="border-y border-line bg-page text-left text-xs uppercase tracking-wider text-muted"><tr><th class="px-6 py-3 font-medium">Paciente</th><th class="px-6 py-3 font-medium">Especialidad</th><th class="px-6 py-3 font-medium">Fecha</th><th class="px-6 py-3 font-medium">Estado</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        @forelse($requests as $r)
                            <tr class="transition hover:bg-page/60"><td class="px-6 py-3.5"><p class="font-medium">{{ $r->patient_name }}</p><p class="font-mono text-xs text-muted">{{ $r->reference }}</p></td><td class="px-6 py-3.5 text-muted">{{ $r->specialty?->name ?? '—' }}</td><td class="px-6 py-3.5 text-muted">{{ $r->preferred_date->isoFormat('D MMM') }} · {{ $r->preferred_time }}</td><td class="px-6 py-3.5">@include('admin.partials.status', ['status' => $r->status])</td></tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-12 text-center text-muted">{{ $canAppointments ? 'Aún no se han recibido solicitudes desde el sitio.' : 'Tu rol no tiene acceso a las solicitudes de cita.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif
        <div class="space-y-6">
            <div class="card p-6">
                <h2 class="font-display font-semibold">Contenido publicado</h2><p class="text-xs text-muted">Datos reales de la base de datos</p>
                <ul class="mt-4 grid grid-cols-2 gap-3 break-words">
                    @foreach($content as $label => $v)<li class="rounded-2xl bg-page p-4"><p class="font-display text-2xl font-semibold">{{ $v }}</p><p class="text-xs text-muted">{{ $label }}</p></li>@endforeach
                </ul>
            </div>
            @if($canAppointments)
            <div class="card p-6">
                <h2 class="font-display font-semibold">Especialidades más solicitadas</h2><p class="text-xs text-muted">Últimos 90 días</p>
                <ul class="mt-4 space-y-3">
                    @php($max = max($stats['top'] ?: [1]))
                    @forelse($stats['top'] as $label => $v)
                        <li><div class="flex justify-between text-sm"><span>{{ $label }}</span><span class="font-semibold">{{ $v }}</span></div><div class="mt-1.5 h-2 overflow-hidden rounded-full bg-page"><div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-brand-700" style="width: {{ round($v / $max * 100) }}%"></div></div></li>
                    @empty
                        <li class="text-sm text-muted">Sin solicitudes en este periodo.</li>
                    @endforelse
                </ul>
            </div>
            @endif
        </div>
    </div>

    @if($canAppointments)
    @push('scripts')
    <script type="module">
        const Chart = await window.loadCharts();
        const weekly = @js($stats['weekly']);
        const status = @js($stats['status']);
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
            charts.push(new Chart(document.getElementById('chart-status'), { type: 'doughnut', data: { labels: Object.keys(status), datasets: [{ data: Object.values(status), backgroundColor: ['#F59E0B', '#007C91', '#38BDF8', '#F43F5E', '#6366F1', '#94A3B8'], borderColor: p.surface, borderWidth: 4, hoverOffset: 6 }] }, options: { cutout: '74%', plugins: { legend: { display: false } } } }));
        };
        draw();
        window.addEventListener('theme-changed', draw);
    </script>
    @endpush
    @endif
</x-layouts.admin>
