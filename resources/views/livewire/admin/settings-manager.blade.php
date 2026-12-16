<x-admin.shell note="Estos datos se muestran en todo el sitio público (cabecera, pie, contacto y mapa). Deja vacío lo que no esté confirmado: el sitio mostrará «por confirmar» en lugar de un dato inventado.">
    <form wire:submit="save" class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <section class="card p-6" aria-labelledby="s-inst">
                <h2 id="s-inst" class="font-display font-semibold">Identidad</h2>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <x-admin.field name="name" label="Nombre institucional" class="sm:col-span-2" maxlength="160" />
                    <x-admin.field name="short_name" label="Nombre corto" maxlength="80" />
                    <x-admin.field name="tagline" label="Eslogan" maxlength="120" />
                </div>
            </section>
            <section class="card p-6" aria-labelledby="s-contact">
                <h2 id="s-contact" class="font-display font-semibold">Contacto y ubicación</h2>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <x-admin.field name="phone" label="Teléfono" type="tel" placeholder="Por confirmar" />
                    <x-admin.field name="whatsapp" label="WhatsApp" hint="sólo dígitos con código de país" inputmode="numeric" placeholder="593991234567" />
                    <x-admin.field name="email" label="Correo" type="email" placeholder="Por confirmar" />
                    <x-admin.field name="city" label="Ciudad" placeholder="Por confirmar" />
                    <x-admin.field name="address" label="Dirección" class="sm:col-span-2" maxlength="200" placeholder="Por confirmar" />
                    <x-admin.field name="maps_embed_url" label="Mapa de Google (enlace para insertar)" class="sm:col-span-2" placeholder="https://www.google.com/maps/embed?pb=…" />
                </div>
                <p class="mt-3 text-xs text-muted">En Google Maps: Compartir → Insertar un mapa → copia sólo el valor de <code>src</code>.</p>
            </section>
            <section class="card p-6" aria-labelledby="s-social">
                <h2 id="s-social" class="font-display font-semibold">Redes sociales</h2>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <x-admin.field name="instagram" label="Instagram" type="url" />
                    <x-admin.field name="facebook" label="Facebook" type="url" placeholder="Por confirmar" />
                </div>
            </section>
        </div>

        <div class="space-y-6">
            <section class="card p-6" aria-labelledby="s-hours">
                <h2 id="s-hours" class="font-display font-semibold">Horarios de atención</h2>
                <p class="mt-1 text-xs text-muted">Texto informativo del sitio. Los horarios para citas se definen en «Horarios».</p>
                <div class="mt-4 space-y-3">
                    @forelse($form['hours'] as $i => $h)
                        <div class="flex items-start gap-2" wire:key="h-{{ $i }}">
                            <div class="grid flex-1 gap-2">
                                <label class="sr-only" for="hd{{ $i }}">Días</label><input id="hd{{ $i }}" wire:model="form.hours.{{ $i }}.days" class="field !py-2" placeholder="Lunes a viernes" maxlength="40">
                                <label class="sr-only" for="hh{{ $i }}">Horas</label><input id="hh{{ $i }}" wire:model="form.hours.{{ $i }}.hours" class="field !py-2" placeholder="08:00 – 18:00" maxlength="40">
                                @error("form.hours.$i.days")<p class="field-error">{{ $message }}</p>@enderror @error("form.hours.$i.hours")<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <button type="button" wire:click="removeHours({{ $i }})" class="mt-2 grid size-8 place-items-center rounded-lg text-muted hover:text-rose-600" aria-label="Quitar horario"><x-icon name="x" :size="15" /></button>
                        </div>
                    @empty
                        <p class="text-sm text-muted">Sin horarios: el sitio muestra «por confirmar».</p>
                    @endforelse
                    @if(count($form['hours']) < 6)<button type="button" wire:click="addHours" class="inline-flex items-center gap-1 text-xs font-medium text-accent hover:underline"><x-icon name="plus" :size="13" /> Agregar horario</button>@endif
                </div>
            </section>
            <section class="card p-6" aria-labelledby="s-notify">
                <h2 id="s-notify" class="font-display font-semibold">Avisos por correo</h2>
                <p class="mt-1 text-xs text-muted">Recibe un aviso por cada nueva solicitud de cita o mensaje. Si lo dejas vacío se usa el correo de contacto.</p>
                <div class="mt-4"><x-admin.field name="notify_email" label="Correo para avisos" type="email" placeholder="recepcion@…" /></div>
                <p class="mt-2 text-xs text-muted">Por privacidad, el aviso sólo incluye el código y un enlace al panel; los datos del paciente no viajan por correo.</p>
            </section>
            <section class="card p-6" aria-labelledby="s-em">
                <h2 id="s-em" class="font-display font-semibold">Emergencias 24 horas</h2>
                <label class="mt-4 flex items-start gap-3 rounded-xl bg-page p-3 text-sm"><input type="checkbox" wire:model="form.emergency_24h" class="mt-0.5 size-4 accent-brand-600"> <span>Anunciar atención de emergencias 24 h en el sitio</span></label>
                <p class="mt-2 text-xs text-muted"><x-icon name="triangle-alert" :size="13" class="mr-1 text-amber-600" />Actívalo sólo si el centro confirma el servicio y el personal disponible.</p>
            </section>
            <div class="card sticky top-24 p-4">
                <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled" wire:target="save"><span wire:loading.remove wire:target="save" class="inline-flex items-center gap-2"><x-icon name="save" :size="16" /> Guardar configuración</span><span wire:loading wire:target="save">Guardando…</span></button>
                @if($errors->any())<p class="field-error mt-3 text-center" role="alert">Revisa los campos marcados.</p>@endif
            </div>
        </div>
    </form>
</x-admin.shell>
