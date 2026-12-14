@props(['head', 'min' => '760px', 'target' => 'search,filter,toggle,gotoPage,nextPage,previousPage'])
<div class="relative overflow-x-auto">
    <div wire:loading.flex wire:target="{{ $target }}" class="absolute inset-0 z-10 items-center justify-center bg-surface/50"><span class="size-7 animate-spin rounded-full border-[3px] border-brand-200 border-t-brand-600"></span></div>
    <table class="w-full text-sm" style="min-width: {{ $min }}">
        <thead class="bg-page text-left text-xs uppercase tracking-wider text-muted"><tr>@foreach($head as $h)<th class="px-5 py-3 font-medium">@if($h === '')<span class="sr-only">Acciones</span>@else{{ $h }}@endif</th>@endforeach</tr></thead>
        <tbody class="divide-y divide-line">{{ $slot }}</tbody>
    </table>
</div>
