{{--
    Logotipo oficial — Centro de Especialidades Médicas Prado Gómez.
    Archivos en public/images/brand/ (recortados del original en resources/brand/).
    - por defecto: logotipo a color (en modo oscuro se usa la versión blanca)
    - light: versión blanca para fondos oscuros
    - compact: sólo el isotipo (vara de Esculapio)
--}}
@props(['compact' => false, 'light' => false, 'size' => 'md'])
@php
    $name = config('clinic.name');
    $h = ['sm' => 'h-9', 'md' => 'h-12 sm:h-14 xl:h-[3.75rem]', 'lg' => 'h-14 sm:h-16'][$size] ?? 'h-11';
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center']) }}>
    @if($compact)
        <img src="{{ asset($light ? 'images/brand/isotipo-blanco.png' : 'images/brand/isotipo.png') }}" alt="{{ $name }}" width="34" height="105" class="h-10 w-auto" decoding="async">
    @elseif($light)
        <img src="{{ asset('images/brand/logo-blanco.png') }}" alt="{{ $name }}" width="1900" height="552" class="{{ $h }} w-auto" decoding="async">
    @else
        <img src="{{ asset('images/brand/logo.png') }}" alt="{{ $name }}" width="1900" height="552" class="{{ $h }} w-auto dark:hidden" fetchpriority="high" decoding="async">
        <img src="{{ asset('images/brand/logo-blanco.png') }}" alt="{{ $name }}" width="1900" height="552" class="{{ $h }} hidden w-auto dark:block" decoding="async">
    @endif
</span>
