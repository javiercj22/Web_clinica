@props(['eyebrow' => null, 'title', 'lead' => null, 'center' => false])
<div {{ $attributes->class(['reveal max-w-2xl', 'mx-auto text-center' => $center]) }}>
    @if($eyebrow)<p class="eyebrow {{ $center ? 'justify-center' : '' }}">{{ $eyebrow }}</p>@endif
    <h2 class="h-section mt-4">{!! $title !!}</h2>
    @if($lead)<p class="lead mt-4">{{ $lead }}</p>@endif
    {{ $slot }}
</div>
