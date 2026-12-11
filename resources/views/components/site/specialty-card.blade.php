@props(['specialty', 'variant' => 'photo'])
@if($variant === 'photo')
<article class="card card-hover group relative flex flex-col overflow-hidden">
    <div class="relative aspect-[4/3] overflow-hidden">
        <img src="{{ asset($specialty->image) }}" alt="" loading="lazy" class="size-full object-cover transition duration-700 ease-soft group-hover:scale-105">
        <div class="absolute inset-0 bg-gradient-to-t from-navy/60 via-transparent"></div>
        <span class="absolute left-4 top-4 grid size-11 place-items-center rounded-2xl bg-surface/95 text-accent shadow-lg backdrop-blur"><x-icon :name="$specialty->icon" :size="20" /></span>
        <span class="photo-credit">Imagen ilustrativa</span>
    </div>
    <div class="flex flex-1 flex-col p-6">
        <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-muted">{{ $specialty->categoryLabel() }}</p>
        <h3 class="mt-2 text-xl font-semibold">{{ $specialty->name }}</h3>
        <p class="mt-2 flex-1 text-sm leading-relaxed text-muted">{{ $specialty->summary }}</p>
        <div class="mt-6 flex items-center justify-between gap-3">
            <a href="{{ route('specialties.show', $specialty) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-accent after:absolute after:inset-0">
                Conocer más <x-icon name="arrow-right" :size="16" class="transition group-hover:translate-x-1" />
            </a>
            <a href="{{ route('appointment', ['especialidad' => $specialty->slug]) }}" class="relative z-10 btn-ghost btn-sm">Agendar</a>
        </div>
    </div>
</article>
@else
<a href="{{ route('specialties.show', $specialty) }}" class="card card-hover group flex items-start gap-4 p-5">
    <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-surface-2 text-accent transition group-hover:bg-brand-600 group-hover:text-white"><x-icon :name="$specialty->icon" :size="22" /></span>
    <span class="min-w-0">
        <span class="flex items-center gap-2 font-display font-semibold text-ink">{{ $specialty->name }} <x-icon name="arrow-up-right" :size="15" class="text-muted opacity-0 transition group-hover:opacity-100" /></span>
        <span class="mt-1 block text-sm leading-relaxed text-muted">{{ $specialty->summary }}</span>
    </span>
</a>
@endif
