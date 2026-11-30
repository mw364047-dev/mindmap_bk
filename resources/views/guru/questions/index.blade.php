<x-app-layout>
    <x-slot name="header"><p class="guru-eyebrow">SOAL LATIHAN</p><h1 class="guru-page-title">{{ $topic->judul }}</h1><p class="guru-page-intro">Lengkapi satu soal untuk setiap jenis latihan. Topik bawaan admin hanya dapat dilihat.</p></x-slot>
    <div class="guru-content-stack">
        @if(session('status'))<x-ui.alert type="success" title="Tersimpan">{{ session('status') }}</x-ui.alert>@endif
        @if($errors->any())<x-ui.alert type="error" title="Soal belum dapat dihapus">{{ $errors->first() }}</x-ui.alert>@endif
        <x-ui.card><p class="guru-eyebrow">BACAAN SISWA</p><div class="guru-passage-text">{!! nl2br(e($topic->teks_materi)) !!}</div><p class="guru-help">Tingkat {{ $topic->tingkat }} · {{ $topic->aktif ? 'Topik aktif' : 'Topik nonaktif' }}</p></x-ui.card>
        <div class="guru-question-list">
            @foreach(['topik'=>'Topik utama','kata_kunci'=>'Kata kunci','cabang'=>'Cabang'] as $type=>$label)
                @php($question = $questionsByType->get($type))
                <x-ui.card class="guru-question-card">
                    <div class="guru-question-heading"><div><p class="guru-eyebrow">JENIS SOAL</p><h2 class="guru-card-title">{{ $label }}</h2></div>@if($question)<x-ui.badge type="success">Sudah dibuat</x-ui.badge>@else<x-ui.badge type="warning">Belum dibuat</x-ui.badge>@endif</div>
                    @if($question)
                        <p class="guru-question-prompt">{{ $question->pertanyaan }}</p>
                        <div class="guru-question-actions"><x-ui.button variant="secondary" :href="route('guru.topik.soal.preview',[$topic,$question])">Pratinjau siswa</x-ui.button>@if((int)$topic->pembuat_id === (int)auth()->id())<x-ui.button variant="secondary" :href="route('guru.topik.soal.edit',[$topic,$question])">Ubah soal</x-ui.button>@if($question->answers_count === 0)<x-ui.confirm-delete-modal :id="'hapus-soal-'.$question->id" :action="route('guru.topik.soal.destroy',[$topic,$question])" title="Hapus soal ini?" description="Soal hanya dapat dihapus sebelum ada siswa yang menjawabnya.">Hapus</x-ui.confirm-delete-modal>@else<span class="guru-help">Sudah dijawab siswa; tidak dapat dihapus.</span>@endif @endif</div>
                    @else
                        <p class="guru-question-prompt">Belum ada soal {{ strtolower($label) }} untuk topik ini.</p>
                        @if((int)$topic->pembuat_id === (int)auth()->id())<x-ui.button :href="route('guru.topik.soal.create',[$topic,$type])">Buat soal {{ strtolower($label) }}</x-ui.button>@endif
                    @endif
                </x-ui.card>
            @endforeach
        </div>
        <div class="guru-form-actions"><x-ui.button variant="secondary" :href="route('guru.topik.index')">Kembali ke topik</x-ui.button>@if((int)$topic->pembuat_id === (int)auth()->id())<x-ui.button variant="secondary" :href="route('guru.topik.edit',$topic)">Ubah bacaan</x-ui.button>@endif</div>
    </div>
</x-app-layout>
