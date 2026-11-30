@props(['value' => null])

<label {{ $attributes->merge(['class' => 'label-form']) }}>
    {{ $value ?? $slot }}
</label>
