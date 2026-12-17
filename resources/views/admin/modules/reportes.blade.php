<x-layouts.admin :title="$meta['label']" :meta="$meta">
    <form class="mb-4 flex items-end gap-2 md:hidden">
        <label class="min-w-0 flex-1"><span class="field-label">Tipo de reporte</span>
            <select name="tipo" class="field">
                @foreach($types as $key=>$label)<option value="{{ $key }}" @selected($key===$type)>{{ $label }}</option>@endforeach
            </select>
        </label>
        <input type="hidden" name="desde" value="{{ $from }}">
        <input type="hidden" name="hasta" value="{{ $to }}">
        <button class="btn-ghost">Ver</button>
    </form>
    <nav aria-label="Tipo de reporte" class="mb-6 hidden flex-wrap gap-2 md:flex">
        @foreach($types as $key=>$label)
            <a href="{{ route('admin.module',['module'=>'reportes','tipo'=>$key,'desde'=>$from,'hasta'=>$to]) }}"
               @if($key===$type) aria-current="page" @endif class="{{ $key===$type ? 'btn-primary' : 'btn-ghost' }} btn-sm">{{ $label }}</a>
        @endforeach
    </nav>
    <form method="get" class="card mb-6 grid gap-4 p-5 sm:grid-cols-2 xl:grid-cols-3">
        <input type="hidden" name="tipo" value="{{ $type }}">
        @if($errors->any())<p class="field-error col-span-full" role="alert">{{ $errors->first() }}</p>@endif
        <label class="min-w-0"><span class="field-label">Desde</span><input class="field" type="date" name="desde" required value="{{ $from }}"></label>
        <label class="min-w-0"><span class="field-label">Hasta</span><input class="field" type="date" name="hasta" required value="{{ $to }}"></label>
        @foreach(['estado'=>['Estado',$states],'especialidad'=>['Especialidad',$specialties],'profesional'=>['Profesional',$professionals]] as $key=>[$label,$options])
            @if(count($options))
                <label class="min-w-0"><span class="field-label">{{ $label }}</span>
                    <select class="field" name="{{ $key }}">
                        <option value="">Sin filtro</option>
                        @foreach($options as $id=>$name)<option value="{{ $id }}" @selected(($filters[$key] ?? null)==$id)>{{ $name }}</option>@endforeach
                    </select>
                </label>
            @endif
        @endforeach
        <div class="flex flex-wrap items-end gap-2">
            <button class="btn-primary">Aplicar filtros</button>
            <a class="btn-ghost" href="?tipo={{ $type }}">Restablecer</a>
        </div>
    </form>
    <section class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-4 p-5">
            <div><h2 class="font-display text-lg font-semibold">{{ $title }} · {{ $rows->sum(3) }}</h2>
            <p class="text-sm text-muted">{{ $summary }}</p></div>
            @if($rows->isNotEmpty() && auth()->user()->hasPermission('reportes','download'))
                <div class="flex gap-2">
                    @foreach(['pdf'=>'PDF','xlsx'=>'Excel'] as $format=>$label)
                        <a class="btn-ghost btn-sm" href="{{ route('admin.reports.export',['format'=>$format,'tipo'=>$type]+$filters) }}"><x-icon name="download" :size="15"/> {{ $label }}</a>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-page text-xs uppercase text-muted"><tr>@foreach($headers as $label)<th class="px-5 py-3 last:text-right">{{ $label }}</th>@endforeach</tr></thead>
                <tbody class="divide-y divide-line">
                    @forelse($rows as $row)
                        <tr>@foreach($row as $cell)<td class="px-5 py-3 last:text-right last:font-semibold">{{ $cell }}</td>@endforeach</tr>
                    @empty
                        <tr><td class="p-10 text-center text-muted" colspan="4">No hay registros con estos filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.admin>
