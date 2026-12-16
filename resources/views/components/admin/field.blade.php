@props(['name', 'label', 'type' => 'text', 'hint' => null, 'rows' => null, 'options' => null, 'placeholder' => null, 'live' => false])
@php($id = 'f-'.str_replace('.', '-', $name))
@php($model = $live ? 'wire:model.live.debounce.400ms' : 'wire:model')
<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="field-label">{{ $label }}@if($hint) <span class="font-normal text-muted">({{ $hint }})</span>@endif</label>
    @if($options !== null)
        <select id="{{ $id }}" {{ $model }}="form.{{ $name }}" class="field">@foreach($options as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
    @elseif($rows)
        <textarea id="{{ $id }}" {{ $model }}="form.{{ $name }}" rows="{{ $rows }}" class="field" placeholder="{{ $placeholder }}" {{ $attributes->except('class') }}></textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" {{ $model }}="form.{{ $name }}" class="field" placeholder="{{ $placeholder }}" {{ $attributes->except('class') }}>
    @endif
    @error('form.'.$name)<p class="field-error">{{ $message }}</p>@enderror
</div>
