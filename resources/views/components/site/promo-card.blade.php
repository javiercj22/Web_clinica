@props(['promotion'])
<article class="card card-hover group relative grid overflow-hidden sm:grid-cols-[1fr_1.1fr]">
    <div class="relative min-h-52 overflow-hidden">
        <img src="{{ asset($promotion->image) }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover transition duration-700 group-hover:scale-105">
        <span class="photo-credit">Imagen ilustrativa</span>
    </div>
    <div class="flex flex-col p-6">
        <div class="flex flex-wrap items-center gap-2">
            @if($promotion->is_demo)<x-demo-tag label="Campaña demo" />@endif
            @if($promotion->specialty)<span class="chip">{{ $promotion->specialty->name }}</span>@endif
        </div>
        <h3 class="mt-4 text-xl font-semibold">{{ $promotion->title }}</h3>
        <p class="mt-2 flex-1 text-sm leading-relaxed text-muted">{{ $promotion->summary }}</p>
        <dl class="mt-5 grid grid-cols-2 gap-3 border-t border-line pt-4 text-xs">
            <div><dt class="text-muted">Precio</dt><dd class="mt-0.5 font-semibold">@if($promotion->price) ${{ number_format($promotion->price, 2) }} @else <span class="pending font-normal">Por confirmar</span> @endif</dd></div>
            <div><dt class="text-muted">Vigencia</dt><dd class="mt-0.5 font-semibold">@if($promotion->ends_at) Hasta {{ $promotion->ends_at->isoFormat('D [de] MMMM') }} @else <span class="pending font-normal">Por confirmar</span> @endif</dd></div>
        </dl>
        <a href="{{ route('appointment', ['especialidad' => $promotion->specialty?->slug]) }}" class="btn-navy btn-sm mt-5 self-start">Me interesa <x-icon name="arrow-right" :size="15" /></a>
    </div>
</article>
