@props([
    'id',
    'title' => 'Hapus data ini?',
    'description' => 'Data yang dihapus tidak dapat dikembalikan.',
    'action',
    'method' => 'DELETE',
    'confirmText' => 'Ya, hapus',
    'demo' => false,
])

<button type="button" class="ui-button ui-button--danger" data-dialog-open="{{ $id }}">
    <x-ui.icon name="trash" size="18" />
    {{ $slot->isEmpty() ? 'Hapus' : $slot }}
</button>

<dialog class="ui-dialog" id="{{ $id }}" aria-labelledby="{{ $id }}-title" aria-describedby="{{ $id }}-description">
    <div class="ui-dialog__inner">
        <h2 class="ui-dialog__title" id="{{ $id }}-title">{{ $title }}</h2>
        <p class="ui-dialog__description" id="{{ $id }}-description">{{ $description }}</p>
        <div class="ui-dialog__actions">
            <button type="button" class="ui-button ui-button--secondary" data-dialog-close>Jangan hapus</button>
            @if ($demo)
                <button type="button" class="ui-button ui-button--secondary" data-dialog-close>Tutup contoh</button>
            @else
                <form method="POST" action="{{ $action }}">
                    @csrf
                    @method($method)
                    <button type="submit" class="ui-button ui-button--danger">{{ $confirmText }}</button>
                </form>
            @endif
        </div>
    </div>
</dialog>
