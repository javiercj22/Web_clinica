<section class="mb-6 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div><h2 class="font-display text-xl font-semibold">Actividad del centro</h2>
            <p class="text-sm text-muted">Incluye el mes actual. Citas por fecha agendada y laboratorio por fecha de solicitud.</p></div>
        <form class="flex items-center gap-2">
            <select class="field" aria-label="Período de actividad" name="meses">
                @foreach([1,3,6,12] as $n)<option value="{{ $n }}" @selected($months===$n)>{{ $n === 1 ? 'Mes actual' : 'Últimos '.$n.' meses' }}</option>@endforeach
            </select>
            <button class="btn-ghost btn-sm">Aplicar</button>
        </form>
    </div>
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        @foreach($metrics as $label=>$value)
            <div class="card p-4"><p class="text-2xl font-semibold text-accent">{{ $value }}</p><p class="text-sm">{{ $label }}</p></div>
        @endforeach
    </div>
    <div class="grid gap-4 xl:grid-cols-3">
        <div class="card min-w-0 p-5 {{ $specialties->count() ? 'xl:col-span-2' : 'xl:col-span-3' }}">
            <h3 class="font-display font-semibold">Evolución mensual</h3>
            <div class="mt-3 space-y-3 overflow-x-auto">
                @php($peak = max(1,collect($series)->max(fn($values)=>$values->max())))
                @foreach($series as $label=>$values)
                    <p class="text-xs font-medium">{{ $label }}</p>
                    <div class="flex items-end gap-1 text-center text-xs" style="min-width:{{ $months*42 }}px">
                        @foreach($values as $month=>$total)
                            <div class="min-w-0 flex-1"><strong>{{ $total }}</strong>
                                <div class="mx-auto my-1 max-w-12 rounded-t bg-accent" style="height:{{ max(1,round($total*54/$peak)) }}px"></div>
                                <span class="inline-block text-[10px] text-muted">{{ $month }}</span>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
        @if($specialties->count())
            <div class="card p-5">
                <h3 class="font-display font-semibold">Atenciones por especialidad</h3>
                @foreach($specialties as $name=>$total)
                    <div class="mt-4 flex justify-between gap-3 text-sm"><span>{{ $name ?: 'Sin asignar' }}</span><strong>{{ $total }}</strong></div>
                    <div class="mt-1 h-2 rounded-full bg-page"><div class="h-full rounded-full bg-accent" style="width:{{ round(100*$total/$specialties->max()) }}%"></div></div>
                @endforeach
            </div>
        @endif
    </div>
</section>
