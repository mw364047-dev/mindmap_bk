@props([
    'variant' => 'primary',
    'href' => null,
    'type' => 'button',
    'size' => 'normal',
    'disabled' => false,
])

@php
    $variantClass = in_array($variant, ['primary', 'secondary', 'danger'], true) ? $variant : 'primary';
    $sizeClass = $size === 'small' ? 'ui-button--small' : '';
    $classes = trim('ui-button ui-button--' . $variantClass . ' ' . $sizeClass . ' ' . $attributes->get('class', ''));
@endphp

@if ($href)
    <a href="{{ $disabled ? '#' : $href }}" {{ $attributes->except('class')->merge(['class' => $classes]) }} @if($disabled) aria-disabled="true" tabindex="-1" @endif>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->except('class')->merge(['class' => $classes]) }} @disabled($disabled)>
        {{ $slot }}
    </button>
@endif
