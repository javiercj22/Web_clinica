<div x-data="{ open: false }" @open-preview-modal.window="open = true" @keydown.escape.window="open = false">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-[60] grid place-items-center bg-navy-950/60 p-4 backdrop-blur-sm" @click.self="open = false" role="dialog" aria-modal="true" aria-labelledby="pm-title">
        <div x-show="open" x-transition.scale.95 class="w-full max-w-lg rounded-3xl border border-line bg-surface p-6 shadow-2xl sm:p-8">
            <div class="flex items-start justify-between"><h2 id="pm-title" class="text-xl font-semibold">{{ $modalTitle ?? 'Nuevo registro' }}</h2><button type="button" @click="open = false" class="text-muted" aria-label="Cerrar"><x-icon name="x" :size="20" /></button></div>
            <div class="mt-5 grid gap-4">
                <div><label class="field-label">Título</label><input class="field" placeholder="Ej.: nombre del registro"></div>
                <div><label class="field-label">Descripción</label><textarea class="field resize-none" rows="3"></textarea></div>
                <div class="grid grid-cols-2 gap-4"><div><label class="field-label">Estado</label><select class="field"><option>Borrador</option><option>Publicado</option></select></div><div><label class="field-label">Orden</label><input type="number" class="field" value="1"></div></div>
            </div>
            <p class="mt-5 flex items-center gap-2 rounded-2xl bg-amber-50 p-3 text-xs text-amber-900 dark:bg-amber-400/10 dark:text-amber-200"><x-icon name="info" :size="14" /> Formulario de vista previa: el guardado se habilitará en la siguiente etapa.</p>
            <div class="mt-6 flex justify-end gap-2"><button type="button" @click="open = false" class="btn-ghost btn-sm">Cancelar</button><button type="button" disabled class="btn-primary btn-sm">Guardar</button></div>
        </div>
    </div>
</div>
