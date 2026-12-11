<x-layouts.admin :title="$meta['label']" :meta="$meta">
    @include('admin.partials.demo-note', ['text' => 'Las imágenes provienen de la base de datos (fotografías ilustrativas). La carga y organización de fotografías se habilitará en la siguiente etapa.'])
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="grid aspect-[4/3] place-items-center rounded-3xl border-2 border-dashed border-line bg-surface text-center text-muted">
            <div><x-icon name="image-up" :size="28" class="mx-auto" /><p class="mt-2 text-sm font-medium">Arrastra fotografías aquí</p><p class="text-xs">JPG, PNG o WEBP · máx. 2 MB</p></div>
        </div>
        @foreach($images as $img)
            <figure class="group relative aspect-[4/3] overflow-hidden rounded-3xl">
                <img src="{{ asset($img->image) }}" alt="{{ $img->title }}" class="size-full object-cover">
                <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-navy/85 to-transparent p-4 pt-10 text-white"><p class="text-sm font-medium">{{ $img->title }}</p><p class="text-xs text-white/70">{{ $img->area }}</p></figcaption>
                <span class="absolute left-3 top-3"><x-demo-tag label="Ilustrativa" /></span>
            </figure>
        @endforeach
    </div>
</x-layouts.admin>
