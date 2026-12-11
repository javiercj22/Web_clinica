@props(['eyebrow', 'title', 'lead' => null, 'image' => null])
<section class="relative overflow-hidden border-b border-line bg-surface">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-[radial-gradient(60%_80%_at_85%_0%,var(--color-brand-100),transparent_60%)] dark:bg-[radial-gradient(60%_80%_at_85%_0%,rgba(0,156,175,.18),transparent_60%)]"></div>
    <x-site.ecg class="absolute -bottom-2 left-0 w-full text-brand-500/25" />
    <div class="container-x relative grid items-center gap-10 py-14 sm:py-20 lg:grid-cols-[1.2fr_1fr]">
        <div>
            <nav aria-label="Ruta de navegación" class="mb-6 flex items-center gap-2 text-xs text-muted">
                <a href="{{ route('home') }}" class="hover:text-accent">Inicio</a>
                <x-icon name="chevron-right" :size="12" />
                <span class="text-ink">{{ $eyebrow }}</span>
            </nav>
            <h1 class="text-4xl font-semibold leading-[1.05] sm:text-5xl lg:text-6xl">{!! $title !!}</h1>
            @if($lead)<p class="lead mt-5 max-w-xl">{{ $lead }}</p>@endif
            {{ $slot }}
        </div>
        @if($image)
            <div class="relative hidden lg:block">
                <div class="relative aspect-[5/4] overflow-hidden rounded-t-[999px] rounded-b-[2.5rem]">
                    <img src="{{ asset($image) }}" alt="" class="size-full object-cover">
                    <span class="photo-credit">Imagen ilustrativa</span>
                </div>
            </div>
        @endif
    </div>
</section>
