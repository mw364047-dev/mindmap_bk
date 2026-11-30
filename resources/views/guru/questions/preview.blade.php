<x-app-layout>
    <x-slot name="header"><p class="guru-eyebrow">PRATINJAU SISWA</p><h1 class="guru-page-title">{{ $topic->judul }}</h1><p class="guru-page-intro">{{ ucfirst(str_replace('_',' ',$question->tipe)) }} · Tingkat {{ $topic->tingkat }}</p></x-slot>
    <div class="guru-content-stack guru-preview-page">
        <x-ui.card><p class="guru-eyebrow">BACAAN</p><div class="guru-passage-text">{!! nl2br(e($topic->teks_materi)) !!}</div></x-ui.card>
        <x-ui.card>
            <p class="guru-eyebrow">SOAL</p><h2 class="guru-card-title">{{ $question->pertanyaan }}</h2>
            @if($question->tipe === 'topik')
                <div class="guru-preview-options">@foreach($question->opsi ?? [] as $letter=>$option)<label class="guru-preview-option"><input type="radio" name="preview-answer"><span><strong>{{ $letter }}.</strong> {{ $option }}</span></label>@endforeach</div>
            @elseif($question->tipe === 'kata_kunci')
                <p class="guru-help">Siswa memilih kata yang dianggap penting dari bacaan.</p>
                <div class="guru-preview-keywords">@foreach($question->opsi ?? [] as $word)<button type="button" class="guru-word-token" aria-pressed="false" data-preview-word>{{ $word }}</button>@endforeach</div>
            @else
                <p class="guru-help">Siswa memindahkan kata kunci dari daftar ke kelompok yang sesuai.</p>
                <div class="guru-preview-keywords">@foreach($question->opsi ?? [] as $word)<span class="guru-preview-chip">{{ $word }}</span>@endforeach</div>
                <div class="guru-preview-groups">@foreach($question->kunci_jawaban ?? [] as $group=>$words)<div class="guru-preview-group"><strong>{{ $group }}</strong><span>Area penempatan kata kunci</span></div>@endforeach</div>
            @endif
            @if($question->tipe === 'kata_kunci')
                <script>
                document.querySelectorAll('[data-preview-word]').forEach((button) => button.addEventListener('click', () => {
                    const selected = button.getAttribute('aria-pressed') === 'true';
                    button.setAttribute('aria-pressed', String(!selected));
                    button.classList.toggle('is-selected', !selected);
                }));
                </script>
            @endif
        </x-ui.card>
        <div class="guru-form-actions"><x-ui.button variant="secondary" :href="route('guru.topik.soal.index',$topic)">Kembali ke daftar soal</x-ui.button>@if((int)$topic->pembuat_id === (int)auth()->id())<x-ui.button :href="route('guru.topik.soal.edit',[$topic,$question])">Ubah soal</x-ui.button>@endif</div>
    </div>
</x-app-layout>
