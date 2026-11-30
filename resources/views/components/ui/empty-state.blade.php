@props([
    'title',
    'description',
])

@php($headingId = $attributes->get('id') ?: 'empty-state-' . \Illuminate\Support\Str::uuid())

<section {{ $attributes->merge(['class' => 'ui-empty']) }} aria-labelledby="{{ $headingId }}">
    <x-ui.icon name="file" size="28" class="ui-empty__icon" />
    <h3 class="ui-empty__title" id="{{ $headingId }}">{{ $title }}</h3>
    <p class="ui-empty__description">{{ $description }}</p>
    @if (trim((string) $slot) !== '')
        <div class="ui-empty__action">{{ $slot }}</div>
    @endif
</section>
