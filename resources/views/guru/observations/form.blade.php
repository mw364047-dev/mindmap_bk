<x-app-layout>
    <x-slot name="header">
        <p class="label-kecil">{{ $schoolClass->nama_kelas }} · KODE RESPONDEN {{ $studentProfile->kode_responden }}</p>
        <h1>{{ $judulInstrumen }}</h1>
        <p>Masukkan butir sesuai instrumen yang digunakan. Beri nilai 1 sampai 4 dan tambahkan catatan bila diperlukan.</p>
    </x-slot>

    <div class="teacher-workspace">
        <div class="teacher-page-actions">
            <a class="ui-button ui-button--secondary" href="{{ route('guru.kelas.siswa.show', [$schoolClass, $student]) }}"><x-ui.icon name="arrow-left" size="18" /> Kembali ke detail siswa</a>
            <a class="ui-button ui-button--secondary" href="{{ route('guru.kelas.observasi.show', [$schoolClass, $student, $jenis === 'observasi' ? 'telaah' : 'observasi']) }}">Buka {{ $jenis === 'observasi' ? 'lembar telaah' : 'lembar observasi' }}</a>
        </div>

        @if (session('status'))
            <x-ui.alert type="success" title="Lembar tersimpan">{{ session('status') }}</x-ui.alert>
        @endif

        <x-ui.alert type="info" title="Petunjuk pengisian">
            Gunakan skala 1–4 sesuai keterangan pada instrumen asli. Nama aspek dan bunyi setiap butir harus mengikuti Lampiran yang menjadi acuan. Catatan bersifat opsional.
        </x-ui.alert>

        <section class="teacher-workspace__section teacher-observation-form-section">
            <div class="teacher-workspace__heading">
                <div>
                    <p class="label-kecil">IDENTITAS CATATAN</p>
                    <h2>{{ $studentProfile->kode_responden }}</h2>
                </div>
                <span>{{ $items->count() }} aspek tersimpan</span>
            </div>

            @if ($items->isEmpty())
                <x-ui.empty-state title="Belum ada aspek yang diisi" description="Tambahkan butir dari Lampiran yang sesuai, lalu pilih skala 1 sampai 4." />
            @endif

            <form method="POST" action="{{ route('guru.kelas.observasi.update', [$schoolClass, $student, $jenis]) }}" class="teacher-observation-form">
                @csrf
                @method('PUT')

                <div class="teacher-observation-list" data-observation-list data-next-index="{{ $nextIndex }}">
                    @forelse ($items as $index => $item)
                        @include('guru.observations._row', ['index' => $index, 'item' => $item])
                    @empty
                        @include('guru.observations._row', ['index' => 0, 'item' => null])
                    @endforelse
                </div>

                @error('items')<p class="guru-error" role="alert">{{ $message }}</p>@enderror
                @error('items.*.aspek')<p class="guru-error" role="alert">{{ $message }}</p>@enderror
                @error('items.*.hasil')<p class="guru-error" role="alert">{{ $message }}</p>@enderror

                <button class="ui-button ui-button--secondary" type="button" data-add-observation-row>
                    <x-ui.icon name="plus" size="18" /> Tambah aspek
                </button>

                <div class="teacher-observation-actions">
                    <p>Skala yang dapat disimpan adalah angka 1, 2, 3, atau 4.</p>
                    <button class="ui-button ui-button--primary" type="submit">Simpan lembar</button>
                </div>
            </form>
        </section>
    </div>

    <template id="observation-row-template">
        @include('guru.observations._row', ['index' => '__INDEX__', 'item' => null])
    </template>
</x-app-layout>
