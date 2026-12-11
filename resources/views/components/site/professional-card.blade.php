@props(['professional'])
<article class="group reveal">
    <div class="relative aspect-[4/5] overflow-hidden rounded-[2rem] bg-surface-2">
        <img src="{{ asset($professional->photo) }}" alt="Fotografía ilustrativa" loading="lazy" class="size-full object-cover transition duration-700 ease-soft group-hover:scale-105">
        <div class="absolute inset-x-3 bottom-3 translate-y-2 rounded-2xl bg-surface/95 p-4 opacity-0 shadow-xl backdrop-blur transition duration-500 ease-soft group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:translate-y-0 group-focus-within:opacity-100">
            <p class="line-clamp-3 text-xs leading-relaxed text-muted">{{ $professional->bio }}</p>
            <div class="mt-3 flex gap-2">
                <a href="{{ route('team') }}#p{{ $professional->id }}" class="btn-ghost btn-sm flex-1">Ver perfil</a>
                <a href="{{ route('appointment', ['especialidad' => $professional->specialty?->slug, 'profesional' => $professional->id]) }}" class="btn-primary btn-sm flex-1">Solicitar cita</a>
            </div>
        </div>
        @if($professional->is_demo)<x-demo-tag label="Perfil demo" class="absolute left-3 top-3" />@endif
    </div>
    <div class="mt-4 px-1">
        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-accent">{{ $professional->specialty?->name }}</p>
        <h3 class="mt-1 text-lg font-semibold">{{ $professional->name }}</h3>
        <p class="text-sm text-muted">{{ $professional->title }}</p>
    </div>
</article>
