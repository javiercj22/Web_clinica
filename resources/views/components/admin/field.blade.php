@props(['name', 'label', 'type' => 'text', 'hint' => null, 'rows' => null, 'options' => null, 'placeholder' => null, 'live' => false])
@php($id = 'f-'.str_replace('.', '-', $name))
@php($model = $live ? 'wire:model.live.debounce.400ms' : 'wire:model')
@php($a11y = $errors->has('form.'.$name) ? 'aria-invalid=true aria-describedby='.$id.'-error' : '')
<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="field-label">{{ $label }}@if($hint) <span class="font-normal text-muted">({{ $hint }})</span>@endif</label>
    @if($options !== null)
        <select id="{{ $id }}" {!! $a11y !!} {{ $model }}="form.{{ $name }}" class="field">@foreach($options as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
    @elseif($rows)
        <textarea id="{{ $id }}" {!! $a11y !!} {{ $model }}="form.{{ $name }}" rows="{{ $rows }}" class="field" placeholder="{{ $placeholder }}" {{ $attributes->except('class') }}></textarea>
    @else
        <input id="{{ $id }}" {!! $a11y !!} type="{{ $type }}" {{ $model }}="form.{{ $name }}" class="field" placeholder="{{ $placeholder }}" {{ $attributes->except('class') }}>
    @endif
    @error('form.'.$name)<p id="{{ $id }}-error" class="field-error" role="alert">{{ $message }}</p>@enderror
</div>
