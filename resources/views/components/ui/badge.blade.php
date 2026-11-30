@props([
    'type' => 'neutral',
    'label' => null,
])

@php
    $badgeType = in_array($type, ['success', 'info', 'warning', 'danger', 'neutral'], true) ? $type : 'neutral';
    $iconName = [
        'success' => 'check-circle',
        'info' => 'info',
        'warning' => 'alert',
        'danger' => 'close',
        'neutral' => 'file',
    ][$badgeType];
@endphp

<span {{ $attributes->merge(['class' => 'ui-badge ui-badge--' . $badgeType]) }}>
    <x-ui.icon :name="$iconName" size="14" class="ui-badge__icon" />
    {{ $label ?? $slot }}
</span>
