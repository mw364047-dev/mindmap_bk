@props(['status' => null])

@if ($status)
    <div {{ $attributes->merge(['class' => 'status-auth']) }} role="status" aria-live="polite">
        <x-ui.icon name="check-circle" size="18" />
        {{ $status }}
    </div>
@endif
