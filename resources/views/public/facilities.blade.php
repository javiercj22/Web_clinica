<x-layouts.public title="Instalaciones" description="Galería de instalaciones del Centro de Especialidades Médicas Prado Gómez.">
    <x-page-hero eyebrow="Instalaciones" title="Espacios pensados para <span class='text-accent'>tu comodidad.</span>" lead="Consultorios, áreas de diagnóstico y espacios de atención preparados para recibirte." />
    <section class="container-x py-16" x-data="{ open: false, i: 0, imgs: @js($gallery->map(fn ($g) => ['src' => asset($g->image), 'title' => $g->title, 'area' => $g->area])->values()) }" @keydown.escape.window="open=false" @keydown.arrow-right.window="open && (i = (i+1) % imgs.length)" @keydown.arrow-left.window="open && (i = (i-1+imgs.length) % imgs.length)">
        <h2 class="sr-only">Galería de instalaciones</h2>
        <div class="columns-1 gap-4 sm:columns-2 lg:columns-3 [&>*]:mb-4">
            @foreach($gallery as $g)
                <button type="button" @click="i={{ $loop->index }}; open=true" class="reveal group relative block w-full overflow-hidden rounded-[1.75rem] text-left">
                    <img src="{{ asset($g->image) }}" alt="{{ $g->title }} (imagen ilustrativa)" loading="lazy" @class(['w-full object-cover transition duration-700 group-hover:scale-105', 'aspect-[4/5]' => $loop->index % 3 === 0, 'aspect-[4/3]' => $loop->index % 3 !== 0])>
                    <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-navy/80 to-transparent p-5 pt-12 text-white"><span class="text-[11px] uppercase tracking-widest text-white/70">{{ $g->area }}</span><span class="block font-display font-medium">{{ $g->title }}</span></span>
                    <span class="absolute right-4 top-4 grid size-10 place-items-center rounded-full bg-white/90 text-navy opacity-0 transition group-hover:opacity-100"><x-icon name="expand" :size="16" /></span>
                </button>
            @endforeach
        </div>
        <p class="mt-4 flex items-center gap-2 text-xs text-muted"><x-icon name="info" :size="14" /> Fotografías ilustrativas. Se reemplazarán por fotografías autorizadas del centro.</p>

        <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-[70] grid place-items-center bg-navy-950/90 p-4 backdrop-blur" role="dialog" aria-modal="true" aria-label="Visor de imágenes" @click.self="open=false">
            <button type="button" @click="open=false" class="absolute right-5 top-5 grid size-11 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="Cerrar"><x-icon name="x" :size="20" /></button>
            <button type="button" @click="i = (i-1+imgs.length) % imgs.length" class="absolute left-3 grid size-11 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20 sm:left-6" aria-label="Anterior"><x-icon name="chevron-left" :size="22" /></button>
            <figure class="max-w-5xl">
                <img :src="imgs[i].src" alt="Imagen ampliada" :alt="imgs[i].title" class="max-h-[78vh] rounded-3xl object-contain">
                <figcaption class="mt-4 text-center text-white"><span class="text-xs uppercase tracking-widest text-white/60" x-text="imgs[i].area"></span><span class="block font-display text-lg" x-text="imgs[i].title"></span></figcaption>
            </figure>
            <button type="button" @click="i = (i+1) % imgs.length" class="absolute right-3 grid size-11 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20 sm:right-6" aria-label="Siguiente"><x-icon name="chevron-right" :size="22" /></button>
        </div>
    </section>
</x-layouts.public>
