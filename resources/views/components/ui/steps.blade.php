@props([
    'items' => [],
    'current' => 0,
    'label' => 'Tahapan',
])

<ol class="ui-steps" aria-label="{{ $label }}">
    @foreach ($items as $index => $item)
        @php
            $stepNumber = $index + 1;
            $stepClass = $stepNumber < $current ? 'is-done' : ($stepNumber === $current ? 'is-current' : '');
        @endphp
        <li class="ui-step {{ $stepClass }}" @if($stepNumber === $current) aria-current="step" @endif>
            <span class="ui-step__number">
                @if ($stepNumber < $current)
                    <x-ui.icon name="check" size="15" />
                @else
                    {{ $stepNumber }}
                @endif
            </span>
            <span class="ui-step__label">{{ $item }}</span>
        </li>
    @endforeach
</ol>
