@props(['title', 'wide' => false])
<div class="fixed inset-0 z-[60] flex justify-end bg-navy-950/60 backdrop-blur-sm" wire:click.self="$set('showForm', false)" role="dialog" aria-modal="true" aria-labelledby="drawer-title" x-data x-on:keydown.escape.window="$wire.set('showForm', false)">
    <form wire:submit="save" @class(['flex h-full w-full flex-col bg-surface shadow-2xl', 'max-w-3xl' => $wide, 'max-w-xl' => ! $wide]) x-trap.noscroll="true" x-init="$el.querySelector('input:not([type=file]),textarea,select')?.focus()">
        <div class="flex items-center justify-between border-b border-line px-6 py-5"><h2 id="drawer-title" class="text-xl font-semibold">{{ $title }}</h2><button type="button" wire:click="$set('showForm', false)" class="rounded-lg p-1 text-muted hover:text-ink" aria-label="Cerrar"><x-icon name="x" :size="20" /></button></div>
        <div class="flex-1 space-y-5 overflow-y-auto p-6">{{ $slot }}</div>
        <div class="flex justify-end gap-2 border-t border-line px-6 py-4">
            <button type="button" wire:click="$set('showForm', false)" class="btn-ghost btn-sm">Cancelar</button>
            <button type="submit" class="btn-primary btn-sm" wire:loading.attr="disabled" wire:target="save,photo"><span wire:loading.remove wire:target="save">Guardar</span><span wire:loading wire:target="save">Guardando…</span></button>
        </div>
    </form>
</div>
