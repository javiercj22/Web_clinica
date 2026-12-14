@props(['title' => '¿Eliminar registro?', 'text' => 'Esta acción no se puede deshacer.'])
<div class="fixed inset-0 z-[60] grid place-items-center bg-navy-950/60 p-4 backdrop-blur-sm" role="alertdialog" aria-modal="true" aria-labelledby="del-title" wire:click.self="$set('confirmingDelete', null)" x-data x-on:keydown.escape.window="$wire.set('confirmingDelete', null)">
    <div class="w-full max-w-sm rounded-3xl bg-surface p-6 text-center shadow-2xl" x-trap="true">
        <span class="mx-auto grid size-14 place-items-center rounded-full bg-rose-100 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400"><x-icon name="trash-2" :size="24" /></span>
        <h2 id="del-title" class="mt-4 text-lg font-semibold">{{ $title }}</h2>
        <p class="mt-2 text-sm text-muted">{{ $text }}</p>
        <div class="mt-6 flex justify-center gap-2"><button type="button" wire:click="$set('confirmingDelete', null)" class="btn-ghost btn-sm">Cancelar</button><button type="button" wire:click="delete" class="btn btn-sm bg-rose-600 text-white hover:bg-rose-700">Eliminar</button></div>
    </div>
</div>
