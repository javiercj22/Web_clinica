<x-admin.shell note="Edita los textos principales del sitio. La identidad visual (logotipo, colores y tipografía) es la oficial del centro y se mantiene fija para conservar la coherencia y el contraste accesible.">
    <form wire:submit="save" class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
        <div class="space-y-6">
            <section class="card p-6" aria-labelledby="p-hero">
                <h2 id="p-hero" class="font-display font-semibold">Portada</h2>
                <div class="mt-5 space-y-5">
                    <x-admin.field name="badge" label="Etiqueta superior" hint="máx. 60" maxlength="60" live />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-admin.field live name="title" label="Título" hint="máx. 60" maxlength="60" />
                        <x-admin.field live name="highlight" label="Texto destacado" hint="en color, máx. 40" maxlength="40" />
                    </div>
                    <x-admin.field live name="lead" label="Subtítulo" hint="máx. 220" :rows="3" maxlength="220" />
                </div>
            </section>
            <section class="card p-6" aria-labelledby="p-home">
                <h2 id="p-home" class="font-display font-semibold">Secciones del inicio</h2>
                <div class="mt-4 space-y-3 text-sm">
                    <label class="flex items-center justify-between gap-3 rounded-xl bg-page p-3"><span>Mostrar promociones vigentes</span><input type="checkbox" wire:model="form.show_promotions" class="size-4 accent-brand-600"></label>
                    <label class="flex items-center justify-between gap-3 rounded-xl bg-page p-3"><span>Mostrar artículos del blog</span><input type="checkbox" wire:model="form.show_blog" class="size-4 accent-brand-600"></label>
                </div>
            </section>
            <section class="card p-6" aria-labelledby="p-site">
                <h2 id="p-site" class="font-display font-semibold">Sitio</h2>
                <div class="mt-5 space-y-5">
                    <x-admin.field live name="announcement" label="Aviso en la barra superior" hint="opcional, máx. 140" maxlength="140" placeholder="Ej.: Atención normal el feriado del 25 de diciembre" />
                    <x-admin.field live name="description" label="Descripción para buscadores" hint="50–160 caracteres" :rows="2" maxlength="160" />
                </div>
            </section>
            <button type="submit" class="btn-primary w-full sm:w-auto" wire:loading.attr="disabled" wire:target="save"><x-icon name="save" :size="16" /> Publicar cambios</button>
        </div>

        <div class="space-y-6">
            {{-- Vista previa en vivo --}}
            <section class="card overflow-hidden xl:sticky xl:top-24" aria-labelledby="p-prev">
                <div class="flex items-center justify-between border-b border-line px-5 py-3"><h2 id="p-prev" class="text-sm font-semibold">Vista previa de la portada</h2><a href="{{ route('home') }}" target="_blank" class="text-xs font-medium text-accent">Abrir sitio</a></div>
                @if(filled($form['announcement'] ?? null))<div class="bg-brand-600 px-4 py-1.5 text-center text-xs font-medium text-white">{{ $form['announcement'] }}</div>@endif
                <div class="bg-surface p-6 sm:p-8" x-data="{ f: $wire.entangle('form') }">
                    <span class="inline-flex items-center gap-2 rounded-full border border-line bg-page px-3 py-1 text-[11px] font-medium"><span class="rounded-full bg-brand-600 px-1.5 text-[10px] text-white">Nuevo</span><span x-text="f.badge"></span></span>
                    <p class="mt-5 font-display text-3xl font-semibold leading-tight text-ink"><span x-text="f.title"></span> <span class="text-accent" x-text="f.highlight"></span></p>
                    <p class="mt-4 text-sm text-muted" x-text="f.lead"></p>
                    <div class="mt-6 flex gap-2"><span class="btn-primary btn-sm pointer-events-none">Agendar una cita</span><span class="btn-ghost btn-sm pointer-events-none">Ver especialidades</span></div>
                </div>
                <div class="border-t border-line bg-page px-5 py-4">
                    <p class="text-[11px] uppercase tracking-wider text-muted">Así aparece en Google</p>
                    <p class="mt-1 truncate text-sm font-medium text-[#1a0dab] dark:text-sky-300">{{ config('clinic.name') }}</p>
                    <p class="line-clamp-2 text-xs text-muted" x-data="{ f: $wire.entangle('form') }" x-text="f.description"></p>
                </div>
            </section>

            <section class="card p-6" aria-labelledby="p-id">
                <h2 id="p-id" class="font-display font-semibold">Identidad oficial</h2>
                <div class="mt-4 flex items-center gap-4 rounded-2xl border border-line p-4"><x-logo size="sm" /><span class="ml-auto inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-300"><x-icon name="badge-check" :size="12" /> Oficial</span></div>
                <div class="mt-4 grid grid-cols-4 gap-2">
                    @foreach([['Celeste', '#22C3DC'], ['Turquesa', '#009CAF'], ['Turquesa oscuro', '#007C91'], ['Azul institucional', '#103C50']] as [$n, $hex])
                        <div class="overflow-hidden rounded-xl border border-line"><div class="h-10" style="background: {{ $hex }}"></div><p class="px-2 py-1.5 text-[10px] leading-tight"><span class="block font-medium">{{ $n }}</span><span class="text-muted">{{ $hex }}</span></p></div>
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-muted">Tipografía: Poppins (títulos) e Inter (textos).</p>
            </section>
        </div>
    </form>
</x-admin.shell>
