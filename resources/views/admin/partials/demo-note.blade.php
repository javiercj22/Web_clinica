<div class="mb-6 flex items-start gap-3 rounded-2xl border border-amber-300/60 bg-amber-50 px-5 py-4 text-sm text-amber-950 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-100">
    <x-icon name="flask-round" :size="18" class="mt-0.5" />
    <p>{{ $slot ?? '' }}{{ $text ?? 'Vista previa del módulo con datos de ejemplo. Las acciones de guardar, editar o eliminar aún no están conectadas.' }}</p>
</div>
