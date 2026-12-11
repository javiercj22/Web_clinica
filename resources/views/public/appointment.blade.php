<x-layouts.public title="Agendar cita" description="Solicita tu cita médica en línea, sin crear una cuenta.">
    <section class="relative overflow-hidden bg-surface">
        <div aria-hidden="true" class="absolute -right-40 -top-40 size-[36rem] rounded-full bg-brand-100 blur-3xl dark:bg-brand-500/10"></div>
        <div class="container-x relative py-12 sm:py-16">
            <div class="mx-auto max-w-3xl text-center">
                <p class="eyebrow justify-center">Agenda en línea</p>
                <h1 class="mt-4 text-4xl font-semibold sm:text-5xl">Solicita tu cita</h1>
                <p class="lead mt-4">Completa los pasos y el centro te contactará para confirmar la disponibilidad.</p>
            </div>
        </div>
    </section>
    <section class="container-x pb-24">
        <livewire:appointment-wizard :specialty="request('especialidad')" :professional="request('profesional')" />
    </section>
</x-layouts.public>
