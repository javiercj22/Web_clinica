<x-layouts.public title="Promociones" description="Campañas, jornadas médicas y promociones vigentes.">
    <x-page-hero eyebrow="Promociones" title="Campañas y <span class='text-accent'>jornadas de salud.</span>" lead="Iniciativas de prevención y beneficios vigentes. Las condiciones de cada campaña se informan al solicitar tu cita." image="images/demo/consulta.jpg" />
    <section class="container-x py-16">
        <h2 class="sr-only">Promociones y campañas</h2>
        @if($promotions->isEmpty())
            <div class="card p-12 text-center"><x-icon name="megaphone" :size="32" class="mx-auto text-muted" /><p class="mt-4 font-display font-semibold">No hay campañas vigentes en este momento.</p><p class="mt-1 text-sm text-muted">Vuelve pronto o síguenos en redes sociales.</p></div>
        @else
            <div class="grid gap-6 lg:grid-cols-2">
                @foreach($promotions as $promo)<div class="reveal"><x-site.promo-card :promotion="$promo" /></div>@endforeach
            </div>
        @endif
    </section>
</x-layouts.public>
