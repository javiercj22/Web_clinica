<x-layouts.admin :title="$meta['label']" :meta="$meta">
    @include('admin.partials.demo-note', ['text' => 'Formulario de vista previa. Actualmente estos datos se definen en config/clinic.php y en el archivo .env; en la Etapa 6 se editarán desde aquí.'])
    @php($c = config('clinic'))
    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card p-6 xl:col-span-2">
            <h2 class="font-display font-semibold">Información institucional</h2>
            <div class="mt-6 grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2"><label class="field-label">Nombre institucional</label><input class="field" value="{{ $c['name'] }}"></div>
                <div><label class="field-label">Teléfono</label><input class="field" value="{{ $c['contact']['phone'] }}" placeholder="Por confirmar"></div>
                <div><label class="field-label">WhatsApp</label><input class="field" value="{{ $c['contact']['whatsapp'] }}" placeholder="Por confirmar (ej.: 5939XXXXXXXX)"></div>
                <div><label class="field-label">Correo</label><input class="field" value="{{ $c['contact']['email'] }}" placeholder="Por confirmar"></div>
                <div><label class="field-label">Ciudad</label><input class="field" value="{{ $c['contact']['city'] }}" placeholder="Por confirmar"></div>
                <div class="sm:col-span-2"><label class="field-label">Dirección</label><input class="field" value="{{ $c['contact']['address'] }}" placeholder="Por confirmar"></div>
                <div class="sm:col-span-2"><label class="field-label">URL de Google Maps (embed)</label><input class="field" value="{{ $c['contact']['maps_embed_url'] }}" placeholder="https://www.google.com/maps/embed?..."></div>
                <div><label class="field-label">Instagram</label><input class="field" value="{{ $c['social']['instagram'] }}"></div>
                <div><label class="field-label">Facebook</label><input class="field" value="{{ $c['social']['facebook'] }}" placeholder="Por confirmar"></div>
            </div>
            <div class="mt-6 flex justify-end"><button type="button" disabled class="btn-primary btn-sm">Guardar cambios</button></div>
        </div>
        <div class="space-y-6">
            <div class="card p-6">
                <h2 class="font-display font-semibold">Horarios de atención</h2>
                <ul class="mt-4 space-y-2 text-sm">@foreach(['Lunes a viernes', 'Sábado', 'Domingo'] as $d)<li class="flex items-center justify-between rounded-xl bg-page px-3 py-2.5"><span>{{ $d }}</span><span class="pending text-xs">Por confirmar</span></li>@endforeach</ul>
            </div>
            <div class="card p-6">
                <h2 class="font-display font-semibold">Emergencias 24 horas</h2>
                <p class="mt-1 text-xs text-muted">Sólo activar cuando el centro confirme el servicio.</p>
                <div class="mt-4 flex items-center justify-between rounded-xl bg-page px-3 py-3 text-sm"><span>Mostrar en el sitio</span><span @class(['rounded-full px-2.5 py-0.5 text-[11px] font-semibold', 'bg-emerald-100 text-emerald-800' => $c['emergency_24h'], 'bg-surface-2 text-muted' => ! $c['emergency_24h']])>{{ $c['emergency_24h'] ? 'Activo' : 'Desactivado' }}</span></div>
            </div>
        </div>
    </div>
</x-layouts.admin>
