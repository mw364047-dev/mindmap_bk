<x-app-layout>
    <x-slot name="header">
        <p class="guru-eyebrow">RUANG GURU BK</p>
        <div class="guru-page-heading"><div><h1 class="guru-page-title">Topik latihan</h1><p class="guru-page-intro">Buat bacaan singkat, lalu siapkan tiga jenis soal untuk siswa.</p></div><x-ui.button :href="route('guru.topik.create')">Tambah topik</x-ui.button></div>
    </x-slot>

    <div class="guru-content-stack">
        @if(session('status'))<x-ui.alert type="success" title="Tersimpan">{{ session('status') }}</x-ui.alert>@endif
        @if($errors->has('topic'))<x-ui.alert type="error" title="Topik belum dapat dihapus">{{ $errors->first('topic') }}</x-ui.alert>@endif
        <x-ui.card>
            <form method="GET" class="guru-filter-form">
                <div><label for="q" class="guru-label">Cari topik</label><input class="guru-input" id="q" name="q" value="{{ request('q') }}" placeholder="Judul atau isi materi"></div>
                <div><label for="tingkat" class="guru-label">Tingkat</label><select class="guru-input" id="tingkat" name="tingkat"><option value="">Semua tingkat</option>@foreach([1,2,3] as $level)<option value="{{ $level }}" @selected((string)request('tingkat') === (string)$level)>Tingkat {{ $level }}</option>@endforeach</select></div>
                <div><label for="aktif" class="guru-label">Status</label><select class="guru-input" id="aktif" name="aktif"><option value="">Semua status</option><option value="1" @selected(request('aktif')==='1')>Aktif</option><option value="0" @selected(request('aktif')==='0')>Nonaktif</option></select></div>
                <div class="guru-filter-actions"><x-ui.button type="submit">Terapkan</x-ui.button><x-ui.button variant="secondary" :href="route('guru.topik.index')">Bersihkan</x-ui.button></div>
            </form>
        </x-ui.card>

        @if($topics->isEmpty())
            <x-ui.empty-state title="Belum ada topik latihan" description="Topik buatanmu dan topik bawaan admin akan tampil di sini."><x-ui.button :href="route('guru.topik.create')">Buat topik pertama</x-ui.button></x-ui.empty-state>
        @else
            <div class="guru-topic-list">
                @foreach($topics as $topic)
                    @php($owned = (int)$topic->pembuat_id === (int)auth()->id())
                    @php($questionTypes = $topic->questions->keyBy('tipe'))
                    <x-ui.card class="guru-topic-card">
                        <div class="guru-topic-heading"><div><p class="guru-eyebrow">TINGKAT {{ $topic->tingkat }}</p><h2 class="guru-topic-title">{{ $topic->judul }}</h2><p class="guru-topic-summary">{{ \Illuminate\Support\Str::limit($topic->teks_materi, 190) }}</p></div><div class="guru-topic-badges">@if($owned)<x-ui.badge type="info">Milik saya</x-ui.badge>@else<x-ui.badge type="neutral">Bawaan admin · lihat saja</x-ui.badge>@endif<x-ui.badge :type="$topic->aktif ? 'success' : 'neutral'">{{ $topic->aktif ? 'Aktif' : 'Nonaktif' }}</x-ui.badge></div></div>
                        <div class="guru-question-progress" aria-label="Kelengkapan soal"><span>Soal tersedia</span>@foreach(['topik'=>'Topik utama','kata_kunci'=>'Kata kunci','cabang'=>'Cabang'] as $type=>$label)<span class="guru-question-chip">{{ $label }}: {{ $questionTypes->has($type) ? 'Ada' : 'Belum' }}</span>@endforeach</div>
                        <div class="guru-topic-actions"><x-ui.button variant="secondary" :href="route('guru.topik.soal.index',$topic)">Lihat soal ({{ $topic->questions->count() }}/3)</x-ui.button>@if($owned)<x-ui.button variant="secondary" :href="route('guru.topik.edit',$topic)">Ubah topik</x-ui.button><x-ui.confirm-delete-modal :id="'hapus-topik-'.$topic->id" :action="route('guru.topik.destroy',$topic)" title="Hapus topik ini?" description="Topik hanya dapat dihapus jika belum memiliki jawaban atau mind map siswa. Jika sudah digunakan, nonaktifkan topik.">Hapus</x-ui.confirm-delete-modal>@endif</div>
                    </x-ui.card>
                @endforeach
            </div>
            {{ $topics->links('vendor.pagination.mindmap') }}
        @endif
    </div>
</x-app-layout>
