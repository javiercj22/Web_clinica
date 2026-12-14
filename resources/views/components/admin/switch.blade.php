@props(['id', 'field' => 'is_active', 'on', 'label'])
<button type="button" wire:click="toggle({{ $id }}, '{{ $field }}')" role="switch" aria-checked="{{ $on ? 'true' : 'false' }}" aria-label="{{ $label }}"
        @class(['relative inline-flex h-6 w-11 items-center rounded-full transition', 'bg-brand-600 dark:bg-brand-500' => $on, 'bg-line' => ! $on])>
    <span @class(['inline-block size-4 rounded-full bg-white shadow transition', 'translate-x-6' => $on, 'translate-x-1' => ! $on])></span>
</button>
