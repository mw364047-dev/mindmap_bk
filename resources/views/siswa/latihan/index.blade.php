<x-app-layout>
    <x-slot name="header">
        <p class="label-kecil">LATIHAN MIND MAP</p>
        <h1>Pilih topik latihan</h1>
        <p class="practice-intro">Kerjakan tiga latihan pada setiap topik. Jawabanmu tersimpan, jadi kamu bisa melanjutkan saat kembali.</p>
    </x-slot>

    @if (session('status'))
        <x-ui.alert type="info" title="Catatan">{{ session('status') }}</x-ui.alert>
    @endif

    <section class="practice-summary" aria-label="Ringkasan latihan">
        <p><strong>{{ $completedTopics }} dari {{ $totalTopics }}</strong> topik sudah kamu selesaikan.</p>
        <p>Setiap topik memiliki tiga latihan: topik utama, kata kunci, dan kelompok cabang.</p>
    </section>

    @forelse ($topicCards as $card)
        @php
            $topic = $card['topic'];
            $statuses = $card['statuses'];
            $stepLabels = ['topik' => 'Topik utama', 'kata_kunci' => 'Kata kunci', 'cabang' => 'Kelompok cabang'];
            $stepNumber = 0;
            foreach (['topik', 'kata_kunci', 'cabang'] as $stepType) {
                if ($statuses[$stepType]['done']) $stepNumber++;
                else break;
            }
            $firstQuestion = $statuses[$card['first_open']]['question'];
        @endphp
        <x-ui.card class="practice-topic-card" aria-labelledby="topic-{{ $topic->id }}-title">
            <div class="practice-topic-card__heading">
                <div>
                    <p class="ui-card__eyebrow">TINGKAT {{ $topic->tingkat }}</p>
                    <h2 class="ui-card__title" id="topic-{{ $topic->id }}-title">{{ $topic->judul }}</h2>
                </div>
                @if ($card['completed'])
                    <x-ui.badge type="success" label="Tiga latihan selesai" />
                @else
                    <x-ui.badge type="info" :label="$stepNumber . ' dari 3 latihan'" />
                @endif
            </div>

            <p class="practice-topic-card__description">{{ \Illuminate\Support\Str::limit($topic->teks_materi, 170) }}</p>

            <ol class="practice-task-list" aria-label="Status latihan {{ $topic->judul }}">
                @foreach (['topik', 'kata_kunci', 'cabang'] as $stepType)
                    <li class="practice-task-list__item">
                        <span class="practice-task-list__name">{{ $stepLabels[$stepType] }}</span>
                        @if ($statuses[$stepType]['done'])
                            <span class="practice-status practice-status--done"><x-ui.icon name="check-circle" size="16" /> Selesai</span>
                        @elseif ($statuses[$stepType]['question'])
                            <span class="practice-status">Belum selesai</span>
                        @else
                            <span class="practice-status practice-status--muted">Belum disiapkan guru</span>
                        @endif
                    </li>
                @endforeach
            </ol>

            @if (! $card['available'])
                <x-ui.alert type="info" title="Latihan belum lengkap">Guru BK belum menyiapkan ketiga jenis soal untuk topik ini.</x-ui.alert>
            @else
                <a class="ui-button ui-button--primary practice-topic-card__action" href="{{ route('siswa.latihan.show', [$topic, $card['first_open']]) }}">
                    {{ $card['completed'] ? 'Lihat latihan terakhir' : 'Lanjutkan latihan' }}
                    <x-ui.icon name="arrow-right" size="18" />
                </a>
            @endif
        </x-ui.card>
    @empty
        <x-ui.empty-state
            title="Belum ada topik latihan"
            description="Guru BK belum membuka topik latihan. Coba periksa lagi nanti atau tanyakan kepada guru BK."
        />
    @endforelse
</x-app-layout>
