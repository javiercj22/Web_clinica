<x-layouts.admin :title="$meta['label']" :meta="$meta">
    @include('admin.partials.demo-note', ['text' => 'Ejemplo de agenda semanal. Los bloques son ilustrativos: los horarios reales se definirán con el centro.'])
    @php
        $days = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
        $hours = range(8, 18);
        $colors = ['bg-brand-100 text-brand-800 border-brand-300 dark:bg-brand-500/15 dark:text-brand-200 dark:border-brand-700', 'bg-sky-100 text-sky-800 border-sky-300 dark:bg-sky-500/15 dark:text-sky-200 dark:border-sky-700', 'bg-violet-100 text-violet-800 border-violet-300 dark:bg-violet-500/15 dark:text-violet-200 dark:border-violet-700', 'bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-500/15 dark:text-amber-200 dark:border-amber-700'];
        $blocks = [[0, 8, 4, 0], [0, 14, 3, 1], [1, 9, 3, 2], [2, 8, 4, 0], [2, 15, 3, 3], [3, 10, 4, 1], [4, 8, 3, 2], [4, 14, 4, 0], [5, 9, 3, 3]];
    @endphp
    <div class="grid gap-6 xl:grid-cols-[1fr_280px]">
        <div class="card overflow-x-auto p-4">
            <div class="grid min-w-[720px] grid-cols-[60px_repeat(6,1fr)]">
                <div></div>@foreach($days as $d)<div class="pb-3 text-center text-xs font-semibold uppercase tracking-wider text-muted">{{ $d }}</div>@endforeach
                <div class="relative col-span-7 grid grid-cols-[60px_repeat(6,1fr)]" style="grid-template-rows: repeat({{ count($hours) }}, 48px)">
                    @foreach($hours as $i => $h)
                        <div class="-mt-2 pr-3 text-right text-[11px] text-muted" style="grid-row: {{ $i + 1 }}; grid-column: 1">{{ sprintf('%02d:00', $h) }}</div>
                        <div class="border-t border-line" style="grid-row: {{ $i + 1 }}; grid-column: 2 / span 6"></div>
                    @endforeach
                    @foreach($blocks as [$d, $start, $len, $pi])
                        @php($p = $professionals[$pi] ?? null)
                        <div class="m-1 rounded-xl border-l-4 p-2 text-xs {{ $colors[$pi] }}" style="grid-column: {{ $d + 2 }}; grid-row: {{ $start - 7 }} / span {{ $len }}">
                            <p class="font-semibold">{{ $p?->name }}</p><p class="opacity-75">{{ $p?->specialty?->name }}</p><p class="mt-1 opacity-75">{{ sprintf('%02d:00–%02d:00', $start, $start + $len) }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="card p-5">
            <h2 class="font-display font-semibold">Profesionales</h2>
            <ul class="mt-4 space-y-3">
                @foreach($professionals->take(4) as $i => $p)
                    <li class="flex items-center gap-3"><img src="{{ asset($p->photo) }}" class="size-10 rounded-xl object-cover" alt=""><div class="min-w-0 flex-1"><p class="text-sm font-medium">{{ $p->name }}</p><p class="truncate text-xs text-muted">{{ $p->specialty?->name }}</p></div><span class="size-3 rounded-full border-2 {{ explode(' ', $colors[$i])[2] }} {{ explode(' ', $colors[$i])[0] }}"></span></li>
                @endforeach
            </ul>
            <div class="mt-6 rounded-2xl bg-surface-2 p-4 text-xs text-muted">Etapa 6: horarios por profesional, duración de consulta, bloqueos y feriados, y validación de conflictos de agenda.</div>
        </div>
    </div>
</x-layouts.admin>
