@php($c = config('clinic'))
<section class="container-x pb-24" id="ubicacion">
    <div class="grid overflow-hidden rounded-[2.5rem] border border-line bg-surface lg:grid-cols-[1fr_1.3fr]">
        <div class="p-8 sm:p-12">
            <p class="eyebrow">Ubicación y contacto</p>
            <h2 class="h-section mt-4 !text-3xl">Visítanos o escríbenos.</h2>
            <dl class="mt-8 space-y-5">
                @foreach([
                    ['map-pin', 'Dirección', $c['contact']['address']],
                    ['phone', 'Teléfono', $c['contact']['phone']],
                    ['mail', 'Correo electrónico', $c['contact']['email']],
                    ['clock', 'Horarios', collect($c['hours'])->map(fn ($h) => $h['days'].' · '.$h['hours'])->implode(' / ') ?: null],
                ] as [$icon, $label, $value])
                    <div class="flex gap-4">
                        <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-surface-2 text-accent"><x-icon :name="$icon" :size="20" /></span>
                        <div><dt class="text-xs font-medium uppercase tracking-wider text-muted">{{ $label }}</dt><dd class="mt-0.5 font-medium"><x-pending :value="$value" /></dd></div>
                    </div>
                @endforeach
                <div class="flex gap-4">
                    <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-[#25D366]/12 text-[#1a9e4b]"><x-brand-icon name="whatsapp" :size="20" /></span>
                    <div><dt class="text-xs font-medium uppercase tracking-wider text-muted">WhatsApp</dt><dd class="mt-0.5 font-medium">
                        @if($c['contact']['whatsapp'])<a class="text-accent hover:underline" href="https://wa.me/{{ $c['contact']['whatsapp'] }}" target="_blank" rel="noopener">Escribir ahora</a>@else<x-pending />@endif
                    </dd></div>
                </div>
            </dl>
            @if($c['social']['instagram'])
                <a href="{{ $c['social']['instagram'] }}" target="_blank" rel="noopener" class="btn-ghost mt-8"><x-brand-icon name="instagram" :size="16" /> Síguenos en Instagram</a>
            @endif
        </div>
        <div class="relative min-h-80 bg-surface-2">
            @if($c['contact']['maps_embed_url'])
                <iframe src="{{ $c['contact']['maps_embed_url'] }}" class="absolute inset-0 size-full border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Ubicación del centro en Google Maps"></iframe>
            @else
                <div class="absolute inset-0 bg-[linear-gradient(var(--color-line)_1px,transparent_1px),linear-gradient(90deg,var(--color-line)_1px,transparent_1px)] [background-size:40px_40px] opacity-60"></div>
                <svg aria-hidden="true" class="absolute inset-0 size-full text-brand-300/50 dark:text-brand-700/50" preserveAspectRatio="none" viewBox="0 0 400 300" fill="none" stroke="currentColor" stroke-width="10"><path d="M-10 220 C 90 180, 140 260, 220 190 S 340 90, 420 120"/><path d="M120 -10 C 140 90, 90 160, 160 320" stroke-width="6"/></svg>
                <div class="absolute inset-0 grid place-items-center p-6">
                    <div class="flex flex-col items-center text-center">
                        <span class="relative grid size-16 place-items-center rounded-full bg-brand-600 text-white shadow-2xl dark:bg-brand-500 dark:text-navy-950"><span class="absolute inset-0 animate-ping rounded-full bg-brand-500/40"></span><x-icon name="map-pin" :size="28" class="relative" /></span>
                        <p class="mt-4 rounded-full bg-surface px-4 py-2 text-xs font-medium text-muted shadow">Mapa de Google se activará con la ubicación oficial</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>
