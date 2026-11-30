@php($material = new \App\Models\Material())
<x-app-layout>
    <x-slot name="header"><h1 class="ui-heading">{{ $material->exists ? 'Ubah materi' : 'Tambah materi' }}</h1></x-slot>
    <div class="admin-content-page admin-form-wrap">
        @if ($errors->any()) <x-ui.alert type="error" title="Periksa kembali isian">Ada bagian yang perlu diperbaiki. Pesan galat ditampilkan di dekat kolom terkait.</x-ui.alert> @endif
        <x-ui.card>
            <form method="POST" action="{{ $material->exists ? route('admin.materials.update', $material) : route('admin.materials.store') }}" class="admin-form-stack">
                @csrf
                @if ($material->exists) @method('PUT') @endif
                <x-ui.field name="judul" label="Judul" :value="$material->judul" required placeholder="Contoh: Tentukan topik utama" />
                <div class="ui-field">
                    <label class="ui-label" for="isi">Isi materi</label>
                    <textarea class="ui-textarea" id="isi" name="isi" rows="10" required aria-describedby="isi-help isi-error">{{ old('isi', $material->isi) }}</textarea>
                    <p class="ui-help" id="isi-help">Boleh memakai paragraf, daftar, tebal, miring, dan subjudul sederhana. Tag dan atribut berbahaya akan dibuang saat disimpan.</p>
                    @error('isi')<p class="ui-error" id="isi-error" role="alert">{{ $message }}</p>@enderror
                </div>
                <div class="ui-field" id="data-json-field" @if(old('tipe', $material->tipe ?: 'materi') !== 'contoh') hidden @endif>
                    <label class="ui-label" for="data_json">Data JSON mind map</label>
                    <textarea class="ui-textarea" id="data_json" name="data_json" rows="16" spellcheck="false" aria-describedby="data-json-help data-json-error" @if(old('tipe', $material->tipe ?: 'materi') !== 'contoh') disabled @endif>{{ old('data_json', $material->data_json ? json_encode($material->data_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '') }}</textarea>
                    <p class="ui-help" id="data-json-help">Untuk contoh, gunakan format jsMind node_tree. Setiap cabang utama perlu data.description. Contoh awal tersedia melalui seeder StudentLearningExampleSeeder.</p>
                    @error('data_json')<p class="ui-error" id="data-json-error">{{ $message }}</p>@enderror
                </div>
                <div class="ui-field"><label class="ui-label" for="tipe">Jenis konten</label><select class="ui-select" id="tipe" name="tipe" required><option value="materi" @selected(old('tipe', $material->tipe ?: 'materi') === 'materi')>Materi</option><option value="contoh" @selected(old('tipe', $material->tipe) === 'contoh')>Contoh mind map</option></select>@error('tipe')<p class="ui-error">{{ $message }}</p>@enderror</div>
                <label class="admin-check"><input type="checkbox" name="aktif" value="1" @checked(old('aktif', $material->exists ? $material->aktif : true))><span>Materi aktif dan dapat ditampilkan kepada siswa</span></label>
                <div class="admin-form-actions"><x-ui.button type="submit">Simpan materi</x-ui.button><x-ui.button variant="secondary" :href="route('admin.materials.index')">Kembali</x-ui.button></div>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>

@push('scripts')
<script>
    (() => {
        const typeSelect = document.getElementById('tipe');
        const dataField = document.getElementById('data-json-field');
        if (!typeSelect || !dataField) return;
        const jsonInput = dataField.querySelector('textarea[name="data_json"]');
        const syncDataField = () => {
            const isExample = typeSelect.value === 'contoh';
            dataField.hidden = !isExample;
            if (jsonInput) jsonInput.disabled = !isExample;
        };
        typeSelect.addEventListener('change', syncDataField);
        syncDataField();
    })();
</script>
@endpush
