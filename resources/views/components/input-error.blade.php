@props(['messages' => []])

@if ($messages)
    <ul {{ $attributes->merge(['class' => 'error-auth']) }} role="alert">
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
