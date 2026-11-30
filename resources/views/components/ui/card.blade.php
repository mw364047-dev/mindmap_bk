@props([
    'title' => null,
    'eyebrow' => null,
    'description' => null,
    'href' => null,
])

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => 'ui-card ui-card--clickable']) }}>
        @if ($eyebrow)<p class="ui-card__eyebrow">{{ $eyebrow }}</p>@endif
        @if ($title)<h2 class="ui-card__title">{{ $title }}</h2>@endif
        @if ($description)<p class="ui-card__description">{{ $description }}</p>@endif
        {{ $slot }}
    </a>
@else
    <section {{ $attributes->merge(['class' => 'ui-card']) }}>
        @if ($eyebrow)<p class="ui-card__eyebrow">{{ $eyebrow }}</p>@endif
        @if ($title)<h2 class="ui-card__title">{{ $title }}</h2>@endif
        @if ($description)<p class="ui-card__description">{{ $description }}</p>@endif
        {{ $slot }}
    </section>
@endif
