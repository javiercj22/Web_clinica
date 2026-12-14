<x-layouts.public title="Nosotros" description="Conoce el Centro de Especialidades Médicas Prado Gómez: nuestra misión, valores y compromiso con la salud de las familias.">
    <x-page-hero eyebrow="Nosotros" title="Cuidamos de tu salud <span class='text-accent'>con cercanía.</span>" lead="Un centro de especialidades médicas comprometido con una atención humana, coordinada y de calidad para toda la familia." image="images/demo/equipo-medico.jpg" />

    <section class="container-x py-20">
        <div class="grid gap-6 md:grid-cols-3">
            @foreach([
                ['target', 'Misión', 'Brindar atención médica especializada, accesible y humana, que acompañe a cada paciente en el cuidado de su salud.'],
                ['eye', 'Visión', 'Ser un referente de confianza en atención médica integral, reconocido por la calidad de su servicio y su cercanía con la comunidad.'],
                ['heart-handshake', 'Compromiso', 'Escuchar, orientar con claridad y coordinar la atención entre especialidades para el bienestar del paciente.'],
            ] as [$icon, $t, $d])
                <div class="reveal card p-8" style="transition-delay: {{ $loop->index * 90 }}ms">
                    <span class="grid size-12 place-items-center rounded-2xl bg-surface-2 text-accent"><x-icon :name="$icon" :size="22" /></span>
                    <h2 class="mt-6 text-2xl font-semibold">{{ $t }}</h2>
                    <p class="mt-3 text-sm leading-relaxed text-muted">{{ $d }}</p>
                </div>
            @endforeach
        </div>
        <p class="mt-6 flex items-center gap-2 text-xs text-muted"><x-icon name="info" :size="14" /> Textos de propuesta. La misión, visión e historia oficiales serán proporcionadas por el centro.</p>
    </section>

    <section class="bg-surface py-20">
        <div class="container-x grid items-center gap-14 lg:grid-cols-2">
            <div>
                <x-section-heading eyebrow="Nuestra historia" title="Una trayectoria al servicio de la comunidad." />
                <div class="reveal mt-6 space-y-4 text-muted">
                    <p>Este espacio está reservado para la historia institucional del centro: su origen, su crecimiento y los hitos que han marcado su servicio a los pacientes.</p>
                    <p class="rounded-2xl border border-dashed border-line bg-page p-4 text-sm"><x-demo-tag label="Pendiente" /> <span class="ml-2">Historia, fecha de fundación y datos institucionales por confirmar con el centro.</span></p>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-4">
                @foreach($gallery as $g)
                    <div @class(['reveal relative overflow-hidden rounded-[1.75rem]', 'col-span-2 row-span-2 aspect-square' => $loop->first, 'aspect-square' => ! $loop->first])>
                        <img src="{{ asset($g->image) }}" alt="" loading="lazy" class="size-full object-cover">
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="container-x py-20">
        <x-section-heading center eyebrow="Valores" title="Lo que nos guía cada día." />
        <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach([['hand-heart', 'Calidez humana'], ['shield-check', 'Ética y confidencialidad'], ['sparkles', 'Mejora continua'], ['message-circle', 'Comunicación clara']] as [$icon, $t])
                <div class="reveal flex items-center gap-4 rounded-3xl border border-line bg-surface p-5"><x-icon :name="$icon" :size="22" class="text-accent" /><span class="font-display font-medium">{{ $t }}</span></div>
            @endforeach
        </div>
    </section>

    <x-site.cta />
</x-layouts.public>
