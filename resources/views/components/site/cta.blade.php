<section class="container-x py-20">
    <div class="reveal relative overflow-hidden rounded-[2.5rem] bg-navy px-6 py-14 text-white sm:px-14 sm:py-16 dark:bg-surface-2">
        <div aria-hidden="true" class="absolute -right-24 -top-24 size-96 rounded-full bg-brand-500/30 blur-3xl"></div>
        <div aria-hidden="true" class="absolute -bottom-32 left-1/3 size-80 rounded-full bg-brand-300/10 blur-3xl"></div>
        <x-site.ecg class="absolute bottom-6 left-0 w-full text-white/10" />
        <div class="relative grid items-center gap-10 lg:grid-cols-[1.4fr_1fr]">
            <div>
                <p class="eyebrow !text-brand-300">Estamos para ayudarte</p>
                <h2 class="mt-4 text-3xl font-semibold leading-tight text-white sm:text-5xl">Da el primer paso hacia tu bienestar.</h2>
                <p class="mt-4 max-w-lg text-white/70">Solicita tu cita en pocos minutos, sin crear una cuenta. Nuestro equipo te contactará para confirmar la disponibilidad.</p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row lg:flex-col lg:items-end">
                <a href="{{ route('appointment') }}" class="btn bg-brand-500 px-7 py-4 text-base text-navy-950 hover:bg-brand-400"><x-icon name="calendar-plus" :size="18" /> Solicitar una cita</a>
                <a href="{{ route('contact') }}" class="btn border border-white/20 px-7 py-4 text-base text-white hover:bg-white/10"><x-icon name="message-circle" :size="18" /> Contactar al centro</a>
            </div>
        </div>
    </div>
</section>
