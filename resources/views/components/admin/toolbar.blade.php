@props(['placeholder' => 'Buscar…', 'filters' => null, 'button' => 'Nuevo'])
<div class="flex flex-col gap-3 border-b border-line p-4 lg:flex-row lg:items-center lg:justify-between">
    <div class="flex flex-col gap-3 sm:flex-row">
        <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2 sm:w-72"><x-icon name="search" :size="16" class="text-muted" /><span class="sr-only">Buscar</span><input wire:model.live.debounce.300ms="search" type="search" placeholder="{{ $placeholder }}" class="w-full bg-transparent text-sm focus:outline-none"></label>
        @if($filters)
            <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2"><x-icon name="filter" :size="16" class="text-muted" /><span class="sr-only">Filtrar</span>
                <select wire:model.live="filter" class="bg-transparent text-sm focus:outline-none">@foreach($filters as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
        @endif
    </div>
    <button type="button" wire:click="create" class="btn-primary btn-sm"><x-icon name="plus" :size="15" /> {{ $button }}</button>
</div>
