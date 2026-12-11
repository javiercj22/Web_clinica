<x-layouts.public title="Blog de salud" description="Artículos de prevención, bienestar y cuidado de la salud.">
    <x-page-hero eyebrow="Blog" title="Blog de <span class='text-accent'>salud y bienestar.</span>" lead="Consejos de prevención y orientación general para el cuidado de tu salud y la de tu familia." image="images/demo/estetoscopio.jpg" />
    <section class="container-x py-16">
        @if($first = $posts->first())
            <article class="reveal group relative grid overflow-hidden rounded-[2.5rem] border border-line bg-surface lg:grid-cols-2">
                <div class="relative min-h-72 overflow-hidden"><img src="{{ asset($first->image) }}" alt="" class="absolute inset-0 size-full object-cover transition duration-700 group-hover:scale-105"><span class="photo-credit">Imagen ilustrativa</span></div>
                <div class="flex flex-col justify-center p-8 sm:p-12">
                    <div class="flex items-center gap-3 text-xs"><span class="font-semibold text-accent">{{ $first->category }}</span>@if($first->is_demo)<x-demo-tag label="Demo" />@endif</div>
                    <h2 class="mt-4 text-3xl font-semibold leading-tight"><a href="{{ route('blog.show', $first) }}" class="after:absolute after:inset-0">{{ $first->title }}</a></h2>
                    <p class="mt-4 text-muted">{{ $first->excerpt }}</p>
                    <span class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-accent">Leer artículo <x-icon name="arrow-right" :size="16" /></span>
                </div>
            </article>
        @endif
        <div class="mt-14 grid gap-10 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($posts->skip(1) as $post)<div class="reveal"><x-site.post-card :post="$post" /></div>@endforeach
        </div>
    </section>
</x-layouts.public>
