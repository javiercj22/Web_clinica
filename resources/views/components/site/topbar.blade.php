@php($c = config('clinic'))
<div class="hidden bg-navy text-white/80 md:block dark:bg-navy-950">
    <div class="container-x flex h-10 items-center justify-between text-xs">
        <div class="flex items-center gap-6">
            <span class="inline-flex items-center gap-2"><x-icon name="phone" :size="14" class="text-brand-300" />
                @if($c['contact']['phone'])<a href="tel:{{ preg_replace('/\s+/', '', $c['contact']['phone']) }}" class="hover:text-white">{{ $c['contact']['phone'] }}</a>@else<span class="italic text-white/55">Teléfono por confirmar</span>@endif
            </span>
            <span class="inline-flex items-center gap-2"><x-icon name="clock" :size="14" class="text-brand-300" />
                @forelse($c['hours'] as $h){{ $h['days'] }} · {{ $h['hours'] }}@if(! $loop->last) &nbsp;|&nbsp; @endif @empty<span class="italic text-white/55">Horarios por confirmar</span>@endforelse
            </span>
        </div>
        <div class="flex items-center gap-5">
            @if($c['emergency_24h'])
                <span class="inline-flex items-center gap-2 font-semibold text-white"><span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-rose-400 opacity-75"></span><span class="relative inline-flex size-2 rounded-full bg-rose-500"></span></span>Emergencias 24 horas</span>
            @endif
            <a href="{{ route('portal.results') }}" class="inline-flex items-center gap-1.5 font-medium text-white transition hover:text-brand-200"><x-icon name="file-check-2" :size="14" class="text-brand-300" /> Resultados en línea</a>
            <div class="flex items-center gap-3">
                @foreach(['instagram', 'facebook'] as $net)
                    @if($c['social'][$net])
                        <a href="{{ $c['social'][$net] }}" target="_blank" rel="noopener" class="transition hover:text-white" aria-label="{{ ucfirst($net) }} del centro"><x-brand-icon :name="$net" :size="15" /></a>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
</div>
