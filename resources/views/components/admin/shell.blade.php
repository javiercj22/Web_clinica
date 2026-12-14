@props(['note' => 'Los cambios se guardan en la base de datos y se reflejan de inmediato en el sitio público.'])
<div x-data="{ toast: null, t: null }" @toast.window="toast = $event.detail.message; clearTimeout(t); t = setTimeout(() => toast = null, 2800)">
    <div x-show="toast" x-cloak x-transition class="fixed bottom-6 right-6 z-[70] flex items-center gap-3 rounded-2xl bg-navy px-5 py-3.5 text-sm text-white shadow-2xl dark:bg-surface-2" role="status" aria-live="polite">
        <x-icon name="circle-check" :size="18" class="text-emerald-400" /><span x-text="toast"></span>
    </div>
    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-300/60 bg-emerald-50 px-5 py-4 text-sm text-emerald-950 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-100">
        <x-icon name="database" :size="18" class="mt-0.5" />
        <p><strong>Módulo funcional.</strong> {{ $note }}</p>
    </div>
    {{ $slot }}
</div>
