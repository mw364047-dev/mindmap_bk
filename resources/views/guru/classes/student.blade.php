<x-app-layout>
    <x-slot name="header">
        <p class="label-kecil">{{ $schoolClass->nama_kelas }} · DETAIL HASIL YANG DIBAGIKAN</p>
        <h1>Kode responden {{ $studentProfile->kode_responden }}</h1>
        <p>Halaman ini hanya menampilkan bagian yang sudah diizinkan siswa untuk dibagikan.</p>
    </x-slot>

    <div class="teacher-workspace">
        <div class="teacher-page-actions">
            <a class="ui-button ui-button--secondary" href="{{ route('guru.kelas.show', $schoolClass) }}"><x-ui.icon name="arrow-left" size="18" /> Kembali ke progres kelas</a>
            <a class="ui-button ui-button--secondary" href="{{ route('guru.kelas.observasi.show', [$schoolClass, $student, 'observasi']) }}">Lembar observasi · Lampiran 4</a>
            <a class="ui-button ui-button--secondary" href="{{ route('guru.kelas.observasi.show', [$schoolClass, $student, 'telaah']) }}">Lembar telaah · Lampiran 2</a>
        </div>

        @if (session('status'))
            <x-ui.alert type="success" title="Perubahan tersimpan">{{ session('status') }}</x-ui.alert>
        @endif

        @if (! $hasSharedResults)
            <x-ui.empty-state title="Siswa ini belum membagikan hasilnya" description="Mind map dan refleksi tetap privat sampai siswa mengaktifkan izin berbagi pada halaman Ringkasan." />
        @else
            @if ($sharedMindmaps->isNotEmpty())
                <section class="teacher-workspace__section" aria-labelledby="student-shared-mindmap-title">
                    <div class="teacher-workspace__heading">
                        <div>
                            <p class="label-kecil">IZIN MIND MAP AKTIF</p>
                            <h2 id="student-shared-mindmap-title">Mind map yang dibagikan</h2>
                        </div>
                        <span>{{ $sharedMindmaps->count() }} mind map</span>
                    </div>

                    @foreach ($sharedMindmaps as $mindmap)
                        <article class="teacher-shared-result">
                            <div class="teacher-shared-result__heading">
                                <div>
                                    <p class="teacher-card-eyebrow">Versi {{ $mindmap->versi }} · {{ $mindmap->updated_at?->format('d/m/Y') }}</p>
                                    <h3>{{ $mindmap->topic?->judul ?? ($mindmap->data_json['pusat'] ?? 'Mind Map') }}</h3>
                                </div>
                                <span class="ui-badge ui-badge--success"><x-ui.icon name="check-circle" size="14" /> Diizinkan siswa</span>
                            </div>
                            <div class="mindmap-summary-map">
                                <div class="mindmap-summary-root">{{ $mindmap->data_json['pusat'] ?? 'Topik utama' }}</div>
                                @if (!empty($mindmap->data_json['cabang']))
                                    <div class="mindmap-summary-branches">
                                        @foreach ($mindmap->data_json['cabang'] as $branch)
                                            @php($branchColor = in_array($branch['warna'] ?? 'primer', ['primer', 'aksen', 'stabilo', 'sukses', 'info'], true) ? ($branch['warna'] ?? 'primer') : 'primer')
                                            <article class="mindmap-summary-branch mindmap-summary-branch--{{ $branchColor }}">
                                                <h3>{{ $branch['label'] ?? '' }}</h3>
                                                @if (!empty($branch['anak']))
                                                    <ul class="mindmap-summary-node-list">
                                                        @foreach ($branch['anak'] as $node)
                                                            @include('siswa.ringkasan.partials.node', ['node' => $node])
                                                        @endforeach
                                                    </ul>
                                                @endif
                                            </article>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="mindmap-summary-empty">Belum ada cabang pada mind map ini.</p>
                                @endif
                            </div>

                            <section class="teacher-comment-panel" aria-labelledby="comments-title-{{ $mindmap->id }}">
                                <div>
                                    <p class="label-kecil">TANGGAPAN GURU BK</p>
                                    <h4 id="comments-title-{{ $mindmap->id }}">Komentar untuk siswa</h4>
                                    <p>Komentar yang disimpan akan muncul di halaman Ringkasan milik siswa.</p>
                                </div>
                                <form method="POST" action="{{ route('guru.komentar.store', $mindmap) }}" class="teacher-comment-form">
                                    @csrf
                                    <label class="guru-label" for="komentar-{{ $mindmap->id }}">Tulis komentar</label>
                                    <textarea class="guru-textarea" name="komentar" id="komentar-{{ $mindmap->id }}" rows="3" maxlength="2000" required>{{ old('komentar') }}</textarea>
                                    @error('komentar')<p class="guru-error" role="alert">{{ $message }}</p>@enderror
                                    <button class="ui-button ui-button--primary" type="submit">Simpan komentar</button>
                                </form>

                                @if ($mindmap->teacherComments->isNotEmpty())
                                    <div class="teacher-comment-list">
                                        @foreach ($mindmap->teacherComments as $comment)
                                            <article class="teacher-comment-item">
                                                <div class="teacher-comment-item__meta">
                                                    <strong>{{ $comment->guru?->name ?? 'Guru BK' }}</strong>
                                                    <time datetime="{{ $comment->created_at?->toIso8601String() }}">{{ $comment->created_at?->format('d/m/Y H:i') }}</time>
                                                </div>
                                                <p>{{ $comment->komentar }}</p>
                                                @if ((int) $comment->guru_id === (int) auth()->id())
                                                    <details class="teacher-comment-edit">
                                                        <summary>Ubah komentar</summary>
                                                        <form method="POST" action="{{ route('guru.komentar.update', $comment) }}" class="teacher-comment-form">
                                                            @csrf
                                                            @method('PUT')
                                                            <label class="guru-label" for="edit-komentar-{{ $comment->id }}">Isi komentar</label>
                                                            <textarea class="guru-textarea" name="komentar" id="edit-komentar-{{ $comment->id }}" rows="3" maxlength="2000" required>{{ $comment->komentar }}</textarea>
                                                            <button class="ui-button ui-button--secondary" type="submit">Simpan perubahan</button>
                                                        </form>
                                                        <form method="POST" action="{{ route('guru.komentar.destroy', $comment) }}" onsubmit="return confirm('Hapus komentar ini?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button class="ui-text-button" type="submit">Hapus komentar</button>
                                                        </form>
                                                    </details>
                                                @endif
                                            </article>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="teacher-comment-empty">Belum ada komentar untuk mind map ini.</p>
                                @endif
                            </section>
                        </article>
                    @endforeach
                </section>
            @endif

            @if ($sharedReflections->isNotEmpty())
                <section class="teacher-workspace__section" aria-labelledby="student-shared-reflection-title">
                    <div class="teacher-workspace__heading">
                        <div>
                            <p class="label-kecil">IZIN REFLEKSI AKTIF</p>
                            <h2 id="student-shared-reflection-title">Refleksi yang dibagikan</h2>
                        </div>
                        <span>{{ $sharedReflections->count() }} refleksi</span>
                    </div>
                    @foreach ($sharedReflections as $reflection)
                        <article class="teacher-reflection-result">
                            <p class="teacher-card-eyebrow">{{ $reflection->mindmap?->topic?->judul ?? 'Catatan proses belajar' }} · {{ $reflection->updated_at?->format('d/m/Y') }}</p>
                            <div class="summary-reflection-grid">
                                <div><h3>Manfaat yang dirasakan</h3><p>{{ $reflection->manfaat }}</p></div>
                                <div><h3>Kendala</h3><p>{{ $reflection->kendala }}</p></div>
                                <div><h3>Rencana menerapkan di pelajaran</h3><p>{{ $reflection->rencana }}</p></div>
                            </div>
                        </article>
                    @endforeach
                </section>
            @endif
        @endif
    </div>
</x-app-layout>
