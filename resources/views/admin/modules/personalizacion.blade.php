<x-layouts.admin :title="$meta['label']" :meta="$meta">
    @include('admin.partials.demo-note', ['text' => 'Vista previa de la identidad visual. Los colores se centralizan en resources/css/app.css; el editor visual se habilitará más adelante.'])
    <div class="grid gap-6 xl:grid-cols-2">
        <div class="card p-6">
            <h2 class="font-display font-semibold">Paleta institucional</h2>
            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach([['Turquesa principal', '#009CAF'], ['Turquesa oscuro', '#007C91'], ['Azul institucional', '#103C50'], ['Celeste suave', '#DDF4F6'], ['Gris clínico', '#F5F9FC'], ['Blanco', '#FFFFFF']] as [$n, $hex])
                    <div class="overflow-hidden rounded-2xl border border-line"><div class="h-20" style="background: {{ $hex }}"></div><div class="p-3"><p class="text-xs font-medium">{{ $n }}</p><p class="font-mono text-[11px] text-muted">{{ $hex }}</p></div></div>
                @endforeach
            </div>
        </div>
        <div class="card p-6">
            <h2 class="font-display font-semibold">Tipografía</h2>
            <div class="mt-5 space-y-5">
                <div class="rounded-2xl bg-page p-5"><p class="text-xs text-muted">Títulos · Poppins</p><p class="mt-1 font-display text-3xl font-semibold">Tu salud merece la mejor atención.</p></div>
                <div class="rounded-2xl bg-page p-5"><p class="text-xs text-muted">Textos e interfaz · Inter</p><p class="mt-1 text-base">Comprometidos con tu bienestar y el de toda tu familia.</p></div>
            </div>
            <h2 class="mt-8 font-display font-semibold">Logotipo</h2>
            <div class="mt-4 flex items-center gap-4 rounded-2xl border border-dashed border-line p-5"><x-logo /><span class="ml-auto inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-300"><x-icon name="badge-check" :size="12" /> Oficial</span></div>
            <p class="mt-2 text-xs text-muted">Reemplazar por el logotipo oficial en alta resolución.</p>
        </div>
        <div class="card p-6 xl:col-span-2">
            <h2 class="font-display font-semibold">Componentes</h2>
            <div class="mt-5 flex flex-wrap items-center gap-3"><button class="btn-primary">Botón principal</button><button class="btn-navy">Institucional</button><button class="btn-ghost">Secundario</button><span class="chip">Etiqueta</span><x-demo-tag /></div>
        </div>
    </div>
</x-layouts.admin>
