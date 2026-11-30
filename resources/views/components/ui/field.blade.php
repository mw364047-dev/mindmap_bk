@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'id' => null,
])

@php
    $fieldId = $id ?: $name;
    $errorMessage = $error ?: $errors->first($name);
    $hintId = $fieldId . '-hint';
    $errorId = $fieldId . '-error';
    $describedBy = trim(implode(' ', array_filter([$hint ? $hintId : null, $errorMessage ? $errorId : null])));
@endphp

<div class="ui-field" {{ $attributes->only('data-field') }}>
    <label class="ui-label" for="{{ $fieldId }}">{{ $label }} @if($required)<span aria-hidden="true">*</span>@endif</label>
    <input
        id="{{ $fieldId }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name, $value) }}"
        @if($placeholder) placeholder="{{ $placeholder }}" @endif
        @if($required) required @endif
        @if($errorMessage) aria-invalid="true" @endif
        @if($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->except(['data-field', 'class'])->merge(['class' => 'ui-input ' . $attributes->get('class', '')]) }}
    >
    @if ($hint)<p class="ui-help" id="{{ $hintId }}">{{ $hint }}</p>@endif
    @if ($errorMessage)<p class="ui-error" id="{{ $errorId }}" role="alert">{{ $errorMessage }}</p>@endif
</div>
