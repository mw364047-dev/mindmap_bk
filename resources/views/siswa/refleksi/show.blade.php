<x-app-layout>
    <x-slot name="header">
        <p class="label-kecil">LANGKAH 7 · REFLEKSI</p>
        <h1>Luangkan waktu untuk melihat kembali prosesmu</h1>
        <p>Jawab tiga pertanyaan ini dengan kata-katamu sendiri. Draf bisa disimpan dan diubah lagi.</p>
    </x-slot>

    <div class="reflection-page">
        <div class="reflection-context">
            <p class="reflection-context__label">Mind map final</p>
            <h2>{{ $mindmap->topic?->judul ?? ($mindmap->data_json['pusat'] ?? 'Mind Map') }}</h2>
            <p>Versi {{ $mindmap->versi }} · Refleksi hanya untuk akunmu sampai kamu mengaktifkan izin berbagi.</p>
        </div>

        @if (session('status'))
            <x-ui.alert type="success" title="Draf tersimpan">{{ session('status') }}</x-ui.alert>
        @endif
        @if (session('error'))
            <x-ui.alert type="error" title="Ringkasan belum bisa dibuka">{{ session('error') }}</x-ui.alert>
        @endif

        <form method="POST" action="{{ route('siswa.refleksi.update', $mindmap) }}" class="reflection-form">
            @csrf
            @method('PUT')

            <div class="reflection-question">
                <label for="manfaat">1. Manfaat apa yang kamu rasakan setelah menyusun mind map?</label>
                <p id="manfaat-hint">Ceritakan bagian yang membantumu memahami atau mengingat materi.</p>
                <textarea id="manfaat" name="manfaat" class="reflection-textarea" maxlength="2000" rows="5" aria-describedby="manfaat-hint manfaat-error">{{ old('manfaat', $reflection->manfaat) }}</textarea>
                @error('manfaat')
                    <p class="ui-error" id="manfaat-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="reflection-question">
                <label for="kendala">2. Kendala apa yang kamu temui saat menyusun mind map?</label>
                <p id="kendala-hint">Boleh ceritakan bagian yang terasa sulit atau membutuhkan waktu lebih lama.</p>
                <textarea id="kendala" name="kendala" class="reflection-textarea" maxlength="2000" rows="5" aria-describedby="kendala-hint kendala-error">{{ old('kendala', $reflection->kendala) }}</textarea>
                @error('kendala')
                    <p class="ui-error" id="kendala-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="reflection-question">
                <label for="rencana">3. Bagaimana rencanamu menerapkan cara ini pada pelajaran lain?</label>
                <p id="rencana-hint">Tuliskan satu langkah kecil yang ingin kamu coba pada kegiatan belajar berikutnya.</p>
                <textarea id="rencana" name="rencana" class="reflection-textarea" maxlength="2000" rows="5" aria-describedby="rencana-hint rencana-error">{{ old('rencana', $reflection->rencana) }}</textarea>
                @error('rencana')
                    <p class="ui-error" id="rencana-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="reflection-actions">
                <x-ui.button type="submit" variant="primary">Simpan draf refleksi</x-ui.button>
                <a class="ui-button ui-button--secondary" href="{{ route('siswa.mindmap.index') }}">Kembali ke daftar mind map</a>
            </div>
        </form>

        <section class="reflection-next" aria-labelledby="reflection-next-title">
            <div>
                <p class="label-kecil">LANGKAH BERIKUTNYA</p>
                <h2 id="reflection-next-title">Ringkasan belajarmu</h2>
                @if ($isComplete)
                    <p>Tiga jawaban sudah terisi. Buka ringkasan untuk melihat mind map, kata kunci, dan refleksimu dalam satu halaman.</p>
                @else
                    <p>Isi ketiga bagian refleksi, lalu simpan draf untuk membuka ringkasan.</p>
                @endif
            </div>
            @if ($isComplete)
                <x-ui.button :href="route('siswa.ringkasan.show', $mindmap)" variant="primary">Buka ringkasan</x-ui.button>
            @else
                <x-ui.button disabled variant="secondary">Lengkapi refleksi</x-ui.button>
            @endif
        </section>
    </div>
</x-app-layout>
