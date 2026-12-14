<x-layouts.public title="Contacto" description="Dirección, horarios, teléfonos y canales de contacto del Centro de Especialidades Médicas Prado Gómez.">
    <x-page-hero eyebrow="Contacto" title="Hablemos. <span class='text-accent'>Estamos para ayudarte.</span>" lead="Escríbenos tus consultas y nuestro equipo te responderá a la brevedad." />
    <section class="container-x grid gap-10 py-16 lg:grid-cols-[1fr_1.2fr]">
        <div class="space-y-4">
            <div class="rounded-3xl border border-rose-200 bg-rose-50 p-6 text-rose-950 dark:border-rose-400/20 dark:bg-rose-500/10 dark:text-rose-100">
                <p class="flex items-center gap-2 font-display font-semibold"><x-icon name="siren" :size="18" /> ¿Es una emergencia?</p>
                <p class="mt-2 text-sm">Llama al <strong>911</strong> o acude al servicio de emergencias más cercano. No utilices este formulario para urgencias médicas.</p>
            </div>
            <livewire:contact-form />
        </div>
        <div>@include('public.partials.location')</div>
    </section>
    <section id="preguntas" class="container-x scroll-mt-28 pb-24">
        <x-section-heading eyebrow="Preguntas frecuentes" title="Antes de escribirnos" />
        <div class="mt-8"><x-site.faq :faqs="$faqs" /></div>
    </section>
</x-layouts.public>
