{{-- Muestra un dato institucional o un marcador "por confirmar". Nunca inventa valores. --}}
@props(['value' => null, 'label' => 'Por confirmar'])
@if(filled($value)){{ $value }}@else<span {{ $attributes->merge(['class' => 'pending']) }}>{{ $label }}</span>@endif
