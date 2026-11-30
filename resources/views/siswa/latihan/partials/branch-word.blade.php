<li class="branch-word" data-branch-word data-word="{{ $word }}">
    <span class="branch-word__handle" aria-hidden="true"><svg viewBox="0 0 16 20" width="16" height="20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><path d="M5 4h.01M11 4h.01M5 10h.01M11 10h.01M5 16h.01M11 16h.01" /></svg></span>
    <span class="branch-word__label">{{ $word }}</span>
    <label class="branch-word__select-wrap">
        <span class="visually-hidden">Pilih kelompok untuk kata {{ $word }}</span>
        <select class="ui-select branch-word__select" data-branch-keyboard-select aria-label="Pilih kelompok untuk kata {{ $word }}">
            <option value="">{{ $inPool ? 'Tambahkan ke kelompok' : 'Pindahkan ke kelompok' }}</option>
            @foreach ($groups as $group)
                <option value="{{ $group }}">{{ $group }}</option>
            @endforeach
            @if (! $inPool)
                <option value="__pool">Keluarkan dari kelompok</option>
            @endif
        </select>
    </label>
</li>
