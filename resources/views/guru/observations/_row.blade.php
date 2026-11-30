@php
    $aspectValue = old("items.$index.aspek", $item?->aspek ?? '');
    $resultValue = old("items.$index.hasil", $item?->hasil ?? '');
    $noteValue = old("items.$index.catatan", $item?->catatan ?? '');
@endphp
<fieldset class="teacher-observation-row" data-observation-row>
    <legend>Aspek <span data-row-number>{{ is_numeric($index) ? ((int) $index + 1) : '' }}</span></legend>
    <div class="teacher-observation-row__fields">
        <div>
            <label class="guru-label" for="items_{{ $index }}_aspek">Nama aspek / butir</label>
            <input class="guru-input" id="items_{{ $index }}_aspek" name="items[{{ $index }}][aspek]" type="text" maxlength="100" value="{{ $aspectValue }}" placeholder="Salin butir dari Lampiran" required>
        </div>
        <div>
            <label class="guru-label" for="items_{{ $index }}_hasil">Skala 1–4</label>
            <select class="guru-input" id="items_{{ $index }}_hasil" name="items[{{ $index }}][hasil]" required>
                <option value="">Pilih nilai</option>
                @foreach ([1, 2, 3, 4] as $scale)
                    <option value="{{ $scale }}" @selected((string) $resultValue === (string) $scale)>{{ $scale }}</option>
                @endforeach
            </select>
        </div>
        <div class="teacher-observation-row__note">
            <label class="guru-label" for="items_{{ $index }}_catatan">Catatan (opsional)</label>
            <input class="guru-input" id="items_{{ $index }}_catatan" name="items[{{ $index }}][catatan]" type="text" maxlength="1000" value="{{ $noteValue }}" placeholder="Catatan singkat berdasarkan pengamatan">
        </div>
        <button class="ui-button ui-button--secondary teacher-observation-remove" type="button" data-remove-observation-row aria-label="Hapus aspek ini">
            <x-ui.icon name="trash" size="18" /> Hapus
        </button>
    </div>
</fieldset>
