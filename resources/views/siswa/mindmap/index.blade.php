<x-app-layout>
    <x-slot name="header">
        <p class="label-kecil">LANGKAH 6 · KANVAS</p>
        <h1>Susun mind map kamu</h1>
        <p>Pakai kata kunci yang sudah kamu pilih. Susun cabang dan hubungkan gagasan yang saling berkaitan.</p>
    </x-slot>

    <section class="mindmap-index-summary" aria-live="polite">
        <strong>{{ $finalizedCount }} dari {{ $topicCount }} mind map difinalisasi.</strong>
        <span>Setiap topik memiliki kanvas sendiri. Draf tersimpan saat kamu menekan Simpan atau saat simpan otomatis berjalan.</span>
    </section>

    <div class="mindmap-topic-list">
        @forelse ($cards as $card)
            @php($map = $card['mindmap'])
            <article class="mindmap-topic-row">
                <div class="mindmap-topic-row__body">
                    <p class="ui-card__eyebrow">TINGKAT {{ $card['topic']->tingkat }}</p>
                    <h2>{{ $card['topic']->judul }}</h2>
                    <p>{{ \Illuminate\Support\Str::limit($card['topic']->teks_materi, 140) }}</p>
                    <p class="mindmap-topic-row__meta">
                        @if ($map?->status === 'final')
                            <x-ui.badge type="success" label="Final · versi {{ $map->versi }}" />
                        @elseif ($map)
                            <x-ui.badge type="info" label="Draf tersimpan" />
                        @else
                            <x-ui.badge type="secondary" label="Belum dimulai" />
                        @endif
                        <span>{{ count($card['keywords']) }} kata kunci dari latihan tersedia</span>
                    </p>
                </div>
                <div class="mindmap-topic-row__actions">
                    <a class="ui-button ui-button--primary mindmap-topic-row__action" href="{{ route('siswa.mindmap.editor', $card['topic']) }}">
                        {{ $map ? 'Buka kanvas' : 'Mulai membuat' }}
                        <x-ui.icon name="arrow-right" size="18" />
                    </a>
                    @if ($map?->status === 'final' && $mindmapProgressCompleted)
                        <a class="ui-button ui-button--secondary mindmap-topic-row__action" href="{{ route('siswa.refleksi.show', $map) }}">
                            Refleksi dan ringkasan
                        </a>
                    @endif
                </div>
            </article>
        @empty
            <x-ui.empty-state title="Belum ada topik mind map" description="Guru BK belum membuka topik aktif untuk dibuat mind map." />
        @endforelse
    </div>
</x-app-layout>
