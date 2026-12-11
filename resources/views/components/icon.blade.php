@props(['name', 'size' => 20])
<i data-lucide="{{ $name }}" {{ $attributes->merge(['style' => "width:{$size}px;height:{$size}px", 'class' => 'inline-block shrink-0']) }}></i>
