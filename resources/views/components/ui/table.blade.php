@props([
    'caption' => null,
    'label' => 'Tabel data',
])

<div class="ui-table-wrap" role="region" aria-label="{{ $label }}" tabindex="0">
    <table class="ui-table">
        @if ($caption)
            <caption class="visually-hidden">{{ $caption }}</caption>
        @endif
        {{ $slot }}
    </table>
</div>
<p class="ui-table-note">Pada layar kecil, geser tabel ke samping untuk membaca kolom lainnya.</p>
