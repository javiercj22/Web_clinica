@props(['id', 'label', 'href' => null])
<div class="inline-flex gap-1">
    @if($href)<a href="{{ $href }}" target="_blank" class="grid size-8 place-items-center rounded-lg text-muted hover:bg-surface-2 hover:text-accent" aria-label="Ver en el sitio: {{ $label }}"><x-icon name="external-link" :size="15" /></a>@endif
    {{ $slot }}
    <button type="button" wire:click="edit({{ $id }})" class="grid size-8 place-items-center rounded-lg text-muted hover:bg-surface-2 hover:text-accent" aria-label="Editar {{ $label }}"><x-icon name="pencil" :size="15" /></button>
    <button type="button" wire:click="$set('confirmingDelete', {{ $id }})" class="grid size-8 place-items-center rounded-lg text-muted hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10" aria-label="Eliminar {{ $label }}"><x-icon name="trash-2" :size="15" /></button>
</div>
