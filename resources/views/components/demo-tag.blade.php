@props(['label' => 'Demostrativo'])
<span {{ $attributes->merge(['class' => 'demo-tag']) }}><x-icon name="flask-round" :size="11" /> {{ $label }}</span>
