<x-layouts.public title="Especialidades" description="Especialidades y servicios médicos del Centro de Especialidades Médicas Prado Gómez.">
    <x-page-hero eyebrow="Especialidades" title="Especialidades y <span class='text-accent'>servicios médicos.</span>" lead="Encuentra el área que necesitas y solicita tu cita en línea." image="images/demo/medicina-general.jpg" />

    <section class="container-x py-16" x-data="{ cat: 'all', q: '' }">
        <h2 class="sr-only">Listado de especialidades</h2>
        <div class="sticky top-[76px] xl:top-[84px] z-20 -mx-5 flex flex-col gap-4 border-b border-line bg-page/90 px-5 py-4 backdrop-blur sm:-mx-8 sm:px-8 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex gap-2 overflow-x-auto scrollbar-none" role="tablist" aria-label="Filtrar por categoría">
                <button type="button" role="tab" @click="cat='all'" :aria-selected="cat==='all'" :class="cat==='all' ? 'bg-navy text-white dark:bg-brand-500 dark:text-navy-950 border-transparent' : 'bg-surface text-muted hover:text-ink'" class="shrink-0 rounded-full border border-line px-4 py-2 text-sm font-medium transition">Todas</button>
                @foreach($categories as $key => $label)
                    <button type="button" role="tab" @click="cat='{{ $key }}'" :aria-selected="cat==='{{ $key }}'" :class="cat==='{{ $key }}' ? 'bg-navy text-white dark:bg-brand-500 dark:text-navy-950 border-transparent' : 'bg-surface text-muted hover:text-ink'" class="shrink-0 rounded-full border border-line px-4 py-2 text-sm font-medium transition">{{ $label }}</button>
                @endforeach
            </div>
            <label class="flex items-center gap-2 rounded-full border border-line bg-surface px-4 py-2 lg:w-72">
                <x-icon name="search" :size="16" class="text-muted" /><span class="sr-only">Buscar</span>
                <input x-model="q" type="search" placeholder="Buscar especialidad" class="w-full bg-transparent text-sm focus:outline-none">
            </label>
        </div>

        <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($specialties as $s)
                <div x-show="(cat==='all' || cat==='{{ $s->category }}') && '{{ Str::lower(Str::ascii($s->name.' '.$s->summary)) }}'.includes(q.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,''))" x-transition.opacity>
                    <x-site.specialty-card :specialty="$s" />
                </div>
            @endforeach
        </div>
        <p class="mt-8 flex items-center gap-2 text-xs text-muted"><x-icon name="info" :size="14" /> Catálogo preliminar identificado a partir de publicaciones del centro. Pendiente de confirmación oficial.</p>
    </section>

    <x-site.cta />
</x-layouts.public>
