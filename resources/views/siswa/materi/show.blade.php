<x-app-layout>
    <x-slot name="header">
        <p class="student-eyebrow">LANGKAH 1 · MATERI</p>
        <h1>Kenali cara menyusun mind map</h1>
        <p class="student-lead">Baca satu gagasan pada satu layar. Gunakan tombol untuk berpindah halaman.</p>
    </x-slot>

    <div class="student-learning-stack">
        @if (! $material)
            <x-ui.empty-state
                title="Materi belum tersedia"
                description="Guru BK belum menerbitkan materi belajar. Coba buka kembali halaman ini nanti."
            />
        @else
            <section class="student-paper" aria-labelledby="material-title">
                <div class="student-page-meta">
                    <span>Halaman {{ $page }} dari {{ $totalPages }}</span>
                    <span>Materi bertahap</span>
                </div>
                <nav class="student-page-markers" aria-label="Pilih halaman materi">
                    @for ($number = 1; $number <= $totalPages; $number++)
                        <a href="{{ route('siswa.materi.show', ['page' => $number]) }}"
                           @if ($number === $page) aria-current="page" @endif
                           aria-label="Halaman {{ $number }}"
                           title="Halaman {{ $number }}">{{ $number }}</a>
                    @endfor
                </nav>

                <h2 id="material-title">{{ $material->judul }}</h2>
                <div class="student-material-content">{!! $contentHtml !!}</div>

                <div class="student-page-actions">
                    @if ($page > 1)
                        <x-ui.button variant="secondary" :href="route('siswa.materi.show', ['page' => $page - 1])">
                            <x-ui.icon name="arrow-left" size="18" /> Sebelumnya
                        </x-ui.button>
                    @else
                        <span class="student-page-actions__hint">Mulai dari halaman pertama.</span>
                    @endif

                    @if ($page < $totalPages)
                        <x-ui.button :href="route('siswa.materi.show', ['page' => $page + 1])">
                            Berikutnya <x-ui.icon name="arrow-right" size="18" />
                        </x-ui.button>
                    @else
                        <form method="POST" action="{{ route('siswa.materi.complete', ['page' => $page]) }}">
                            @csrf
                            <button type="submit" class="ui-button ui-button--primary">
                                Selesai membaca <x-ui.icon name="check" size="18" />
                            </button>
                        </form>
                    @endif
                </div>
            </section>

            <p class="student-supporting-note">Progres langkah Materi disimpan setelah kamu menekan “Selesai membaca” di halaman terakhir.</p>
        @endif
    </div>
</x-app-layout>
