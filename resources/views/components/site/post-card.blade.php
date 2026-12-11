@props(['post'])
<article class="group relative flex flex-col">
    <div class="relative aspect-[16/10] overflow-hidden rounded-3xl">
        <img src="{{ asset($post->image) }}" alt="" loading="lazy" class="size-full object-cover transition duration-700 ease-soft group-hover:scale-105">
        <span class="photo-credit">Imagen ilustrativa</span>
    </div>
    <div class="mt-5 flex items-center gap-3 text-xs text-muted">
        <span class="font-semibold text-accent">{{ $post->category }}</span><span>·</span><span>{{ $post->reading_minutes }} min de lectura</span>
        @if($post->is_demo)<x-demo-tag label="Demo" />@endif
    </div>
    <h3 class="mt-2 text-lg font-semibold leading-snug transition group-hover:text-accent">
        <a href="{{ route('blog.show', $post) }}" class="after:absolute after:inset-0">{{ $post->title }}</a>
    </h3>
    <p class="mt-2 line-clamp-2 text-sm text-muted">{{ $post->excerpt }}</p>
</article>
