@props([
    'type' => 'info',
    'title' => null,
])

@php
    $alertType = in_array($type, ['success', 'info', 'error'], true) ? $type : 'info';
    $iconName = ['success' => 'check-circle', 'info' => 'info', 'error' => 'alert'][$alertType];
    $role = $alertType === 'error' ? 'alert' : 'status';
@endphp

<div {{ $attributes->merge(['class' => 'ui-alert ui-alert--' . $alertType]) }} role="{{ $role }}">
    <x-ui.icon :name="$iconName" size="22" class="ui-alert__icon" />
    <div class="ui-alert__body">
        @if ($title)<strong class="ui-alert__title">{{ $title }}</strong>@endif
        <div class="ui-alert__text">{{ $slot }}</div>
    </div>
</div>
