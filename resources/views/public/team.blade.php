<x-layouts.public title="Equipo médico" description="Conoce al equipo de profesionales del Centro de Especialidades Médicas Prado Gómez.">
    <x-page-hero eyebrow="Equipo médico" title="Profesionales <span class='text-accent'>comprometidos</span> con tu bienestar." lead="Cada profesional aporta su experiencia para brindarte una atención cercana y de calidad." image="images/demo/profesional-02.jpg">
        <div class="mt-6 inline-flex items-center gap-2 rounded-2xl border border-amber-300/60 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-200">
            <x-icon name="info" :size="16" /> Perfiles demostrativos: nombres, credenciales y fotografías se reemplazarán por información oficial.
        </div>
    </x-page-hero>
    <section class="container-x py-16">
        <h2 class="sr-only">Profesionales del centro</h2>
        <div class="grid gap-x-6 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($professionals as $p)
                <div id="p{{ $p->id }}" class="scroll-mt-28"><x-site.professional-card :professional="$p" /></div>
            @endforeach
        </div>
    </section>
    <x-site.cta />
</x-layouts.public>
