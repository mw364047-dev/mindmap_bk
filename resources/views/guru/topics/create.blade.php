@php($topic = new \App\Models\PracticeTopic())
<x-app-layout>
    <x-slot name="header"><p class="guru-eyebrow">PENGELOLAAN TOPIK</p><h1 class="guru-page-title">{{ $topic->exists ? 'Ubah topik latihan' : 'Buat topik latihan' }}</h1><p class="guru-page-intro">Tulis bacaan yang terdiri dari satu atau dua paragraf.</p></x-slot>
    <div class="guru-content-stack guru-form-width">
        @if($errors->any())<x-ui.alert type="error" title="Periksa kembali isian">Ada bagian yang belum sesuai. Pesan galat ada di bawah kolom terkait.</x-ui.alert>@endif
        <x-ui.card>
            <form method="POST" action="{{ $topic->exists ? route('guru.topik.update',$topic) : route('guru.topik.store') }}" class="guru-form-stack">
                @csrf @if($topic->exists) @method('PUT') @endif
                <div><label for="judul" class="guru-label">Judul topik</label><input id="judul" class="guru-input" name="judul" maxlength="180" required value="{{ old('judul',$topic->judul) }}" placeholder="Contoh: Mengatur waktu belajar">@error('judul')<p class="guru-error">{{ $message }}</p>@enderror</div>
                <div><label for="teks_materi" class="guru-label">Teks materi</label><textarea id="teks_materi" class="guru-textarea" name="teks_materi" rows="8" required placeholder="Tulis bacaan singkat untuk latihan siswa...">{{ old('teks_materi',$topic->teks_materi) }}</textarea><p class="guru-help">Gunakan 1–2 paragraf. Pisahkan paragraf dengan satu baris kosong. Teks ini akan menjadi bacaan siswa.</p>@error('teks_materi')<p class="guru-error">{{ $message }}</p>@enderror</div>
                <div class="guru-level-row"><div><label for="tingkat" class="guru-label">Tingkat latihan</label><select id="tingkat" name="tingkat" class="guru-input">@foreach([1,2,3] as $level)<option value="{{ $level }}" @selected((string)old('tingkat',$topic->tingkat ?: 1)===(string)$level)>Tingkat {{ $level }}</option>@endforeach</select>@error('tingkat')<p class="guru-error">{{ $message }}</p>@enderror</div><label class="guru-checkbox"><input type="checkbox" name="aktif" value="1" @checked(old('aktif',$topic->exists ? $topic->aktif : true))><span>Topik aktif dan dapat dipilih siswa</span></label></div>
                <div class="guru-form-actions"><x-ui.button type="submit">Simpan topik</x-ui.button><x-ui.button variant="secondary" :href="route('guru.topik.index')">Kembali</x-ui.button></div>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>
