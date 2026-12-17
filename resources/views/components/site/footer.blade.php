@php($c = config('clinic'))
<footer class="relative overflow-hidden bg-navy text-white/70 dark:bg-navy-950">
    <x-site.ecg class="absolute bottom-16 left-0 w-full text-white/[.05]" />
    <div class="container-x relative py-16">
        <div class="grid gap-12 lg:grid-cols-[1.3fr_1fr_1fr_1.2fr]">
            <div>
                <x-logo light size="lg" />
                <p class="mt-5 max-w-xs text-sm leading-relaxed">Atención médica especializada, cercana y profesional para cada etapa de la vida de tu familia.</p>
                <div class="mt-6 flex gap-2">
                    @foreach(['instagram', 'facebook'] as $net)
                        @if($c['social'][$net])
                            <a href="{{ $c['social'][$net] }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($net) }}" class="grid size-10 place-items-center rounded-full border border-white/15 transition hover:border-brand-400 hover:text-white"><x-brand-icon :name="$net" :size="16" /></a>
                        @endif
                    @endforeach
                </div>
            </div>
            <div>
                <h3 class="font-display text-sm font-semibold text-white">Navegación</h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    @foreach(array_slice($c['nav'], 1) as $item)
                        <li><a href="{{ route($item['route']) }}" class="transition hover:text-white">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h3 class="font-display text-sm font-semibold text-white">Pacientes</h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('appointment') }}" class="hover:text-white">Solicitar una cita</a></li>
                    <li><a href="{{ route('portal.dashboard') }}" class="hover:text-white">Portal del paciente</a></li>
                    <li><a href="{{ route('portal.results') }}" class="hover:text-white">Resultados en línea</a></li>
                    <li><a href="{{ route('contact') }}#preguntas" class="hover:text-white">Preguntas frecuentes</a></li>
                    <li><a href="{{ route('privacy') }}" class="hover:text-white">Aviso de privacidad</a></li>
                </ul>
            </div>
            <div>
                <h3 class="font-display text-sm font-semibold text-white">Contacto</h3>
                <ul class="mt-4 space-y-3 text-sm">
                    <li class="flex gap-3"><x-icon name="map-pin" :size="16" class="mt-0.5 text-brand-300" /><span>@if($c['contact']['address']){{ $c['contact']['address'] }}@else<em class="text-white/70">Dirección por confirmar</em>@endif</span></li>
                    <li class="flex gap-3"><x-icon name="phone" :size="16" class="mt-0.5 text-brand-300" /><span>@if($c['contact']['phone']){{ $c['contact']['phone'] }}@else<em class="text-white/70">Teléfono por confirmar</em>@endif</span></li>
                    <li class="flex gap-3"><x-icon name="mail" :size="16" class="mt-0.5 text-brand-300" /><span>@if($c['contact']['email']){{ $c['contact']['email'] }}@else<em class="text-white/70">Correo por confirmar</em>@endif</span></li>
                    <li class="flex gap-3"><x-icon name="clock" :size="16" class="mt-0.5 text-brand-300" /><span><em class="text-white/70">Horarios por confirmar</em></span></li>
                </ul>
            </div>
        </div>
        <div class="mt-14 flex flex-col gap-4 border-t border-white/10 pt-6 text-xs sm:flex-row sm:items-center sm:justify-between">
            <p>© {{ now()->year }} {{ $c['name'] }}. {{ $c['version'] }} · Contenido e imágenes demostrativas.</p>
            <p>Ante una emergencia, llame al <strong class="text-white">911</strong>.</p>
        </div>
    </div>
</footer>
