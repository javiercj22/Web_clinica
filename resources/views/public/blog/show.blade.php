<x-layouts.public :title="$post->title" :description="$post->excerpt" :image="$post->image" type="article">
    <article>
        <header class="container-x max-w-3xl pb-10 pt-14 text-center">
            <a href="{{ route('blog.index') }}" class="inline-flex items-center gap-1 text-sm text-muted hover:text-accent"><x-icon name="arrow-left" :size="16" /> Blog</a>
            <div class="mt-6 flex items-center justify-center gap-3 text-xs text-muted"><span class="font-semibold text-accent">{{ $post->category }}</span><span>·</span><time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->isoFormat('D [de] MMMM [de] YYYY') }}</time><span>·</span><span>{{ $post->reading_minutes }} min</span></div>
            <h1 class="mt-4 text-4xl font-semibold leading-tight sm:text-5xl">{{ $post->title }}</h1>
            @if($post->is_demo)<x-demo-tag label="Artículo demostrativo" class="mt-6" />@endif
        </header>
        <div class="container-x max-w-5xl"><div class="relative aspect-[16/8] overflow-hidden rounded-[2.5rem]"><img fetchpriority="high" src="{{ asset($post->image) }}" alt="" class="size-full object-cover"><span class="photo-credit">Imagen ilustrativa</span></div></div>
        <div class="prose-content container-x max-w-3xl py-14 text-lg leading-relaxed text-muted">
            {!! \App\Support\HtmlSanitizer::clean($post->body) !!}{{-- Saneado por lista blanca también al mostrar (defensa en profundidad). --}}
            <p class="mt-10 rounded-2xl border border-line bg-surface p-5 text-sm"><x-icon name="info" :size="16" class="mr-1 text-accent" /> La información del blog es orientativa y no reemplaza la consulta con un profesional de la salud.</p>
        </div>
    </article>
    @if($more->isNotEmpty())
        <section class="border-t border-line bg-surface py-16"><div class="container-x"><h2 class="text-2xl font-semibold">Sigue leyendo</h2><div class="mt-8 grid gap-10 sm:grid-cols-2">@foreach($more as $p)<x-site.post-card :post="$p" />@endforeach</div></div></section>
    @endif
</x-layouts.public>
