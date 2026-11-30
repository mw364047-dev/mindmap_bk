<x-app-layout>
    <x-slot name="header">
        <p class="label-kecil">LANGKAH 8 · RINGKASAN</p>
        <h1>Ringkasan proses belajarmu</h1>
        <p>Halaman ini merangkum hasil mind map dan refleksimu. Kamu bisa menyimpan PDF atau mengatur izin berbagi.</p>
    </x-slot>

    <div class="reflection-page summary-page">
        @if (session('status'))
            <x-ui.alert type="success" title="Pengaturan tersimpan">{{ session('status') }}</x-ui.alert>
        @endif

        <section class="summary-toolbar" aria-label="Ekspor dan navigasi">
            <div>
                <p class="label-kecil">MIND MAP FINAL</p>
                <h2>{{ $mindmap->topic?->judul ?? ($mindmap->data_json['pusat'] ?? 'Mind Map') }}</h2>
                <p>Versi {{ $mindmap->versi }} · {{ $mindmap->updated_at?->format('d/m/Y') }}</p>
            </div>
            <div class="summary-toolbar__actions">
                <x-ui.button :href="route('siswa.ringkasan.pdf', $mindmap)" variant="primary">
                    <x-ui.icon name="file-down" size="18" /> Unduh PDF
                </x-ui.button>
                @if ($mindmap->topic)
                    <x-ui.button :href="route('siswa.mindmap.editor', $mindmap->topic)" variant="secondary">
                        <x-ui.icon name="image" size="18" /> Ekspor PNG dari kanvas
                    </x-ui.button>
                @endif
            </div>
        </section>

        <section class="summary-section" aria-labelledby="summary-map-title">
            <div class="summary-section__heading">
                <p class="label-kecil">HASIL KARYA</p>
                <h2 id="summary-map-title">Mind map akhir</h2>
            </div>
            <div class="mindmap-summary-map">
                <div class="mindmap-summary-root">{{ $mindmap->data_json['pusat'] ?? 'Topik utama' }}</div>
                @if (!empty($mindmap->data_json['cabang']))
                    <div class="mindmap-summary-branches">
                        @foreach ($mindmap->data_json['cabang'] as $branch)
                            @php
                                $branchColor = in_array($branch['warna'] ?? 'primer', ['primer', 'aksen', 'stabilo', 'sukses', 'info'], true)
                                    ? ($branch['warna'] ?? 'primer')
                                    : 'primer';
                            @endphp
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
        </section>

        @if (count($relations))
            <section class="summary-section" aria-labelledby="summary-relations-title">
                <div class="summary-section__heading">
                    <p class="label-kecil">HUBUNGAN ANTARGAGASAN</p>
                    <h2 id="summary-relations-title">Garis penghubung</h2>
                </div>
                <ul class="summary-feedback-list">
                    @foreach ($relations as $relation)
                        <li><strong>{{ $relation['dari'] }}</strong> berkaitan dengan <strong>{{ $relation['ke'] }}</strong>.</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="summary-section" aria-labelledby="summary-keywords-title">
            <div class="summary-section__heading">
                <p class="label-kecil">BAHAN LATIHAN</p>
                <h2 id="summary-keywords-title">Kata kunci</h2>
            </div>
            @if (count($keywords))
                <ul class="summary-keyword-list">
                    @foreach ($keywords as $keyword)
                        <li>{{ $keyword }}</li>
                    @endforeach
                </ul>
            @else
                <x-ui.empty-state title="Kata kunci belum tersedia" description="Tidak ada kata kunci latihan yang tersimpan untuk topik ini." />
            @endif
        </section>

        <section class="summary-section" aria-labelledby="summary-reflection-title">
            <div class="summary-section__heading summary-section__heading--actions">
                <div>
                    <p class="label-kecil">CATATAN DIRI</p>
                    <h2 id="summary-reflection-title">Refleksi</h2>
                </div>
                <a href="{{ route('siswa.refleksi.show', $mindmap) }}">Ubah refleksi</a>
            </div>
            <div class="summary-reflection-grid">
                <article>
                    <h3>Manfaat yang dirasakan</h3>
                    <p>{{ $reflection->manfaat }}</p>
                </article>
                <article>
                    <h3>Kendala</h3>
                    <p>{{ $reflection->kendala }}</p>
                </article>
                <article>
                    <h3>Rencana menerapkan di pelajaran</h3>
                    <p>{{ $reflection->rencana }}</p>
                </article>
            </div>
        </section>

        <section class="summary-section" aria-labelledby="summary-feedback-title">
            <div class="summary-section__heading">
                <p class="label-kecil">CATATAN PERBAIKAN</p>
                <h2 id="summary-feedback-title">Ringkasan umpan balik</h2>
            </div>
            @if ($feedback)
                <p class="summary-feedback-intro">Pemeriksaan terakhir: {{ $feedback->jumlah_terpenuhi }} dari 8 hal pada struktur mind map sudah terpenuhi.</p>
                @if (count($feedbackMessages))
                    <ul class="summary-feedback-list">
                        @foreach ($feedbackMessages as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                @else
                    <x-ui.alert type="success" title="Struktur sudah tertata">Delapan hal pada pemeriksaan terakhir sudah terpenuhi.</x-ui.alert>
                @endif
            @else
                <x-ui.alert type="info" title="Belum ada pemeriksaan">Kamu belum menjalankan pemeriksaan struktur pada kanvas. Ringkasan ini tetap tersimpan dan bisa dibuka kembali.</x-ui.alert>
            @endif
        </section>

        <section class="summary-section student-teacher-comments" aria-labelledby="student-teacher-comments-title">
            <div class="summary-section__heading">
                <p class="label-kecil">TANGGAPAN GURU BK</p>
                <h2 id="student-teacher-comments-title">Komentar untuk mind map ini</h2>
            </div>
            @if ($teacherComments->isNotEmpty())
                <div class="student-teacher-comments__list">
                    @foreach ($teacherComments as $comment)
                        <article class="student-teacher-comments__item">
                            <div class="student-teacher-comments__meta">
                                <strong>{{ $comment->guru?->name ?? 'Guru BK' }}</strong>
                                <time datetime="{{ $comment->created_at?->toIso8601String() }}">{{ $comment->created_at?->format('d/m/Y H:i') }}</time>
                            </div>
                            <p>{{ $comment->komentar }}</p>
                        </article>
                    @endforeach
                </div>
            @else
                <x-ui.empty-state title="Belum ada komentar guru BK" description="Komentar akan muncul di sini setelah guru BK memberi tanggapan pada mind map yang kamu bagikan." />
            @endif
        </section>

        <section class="summary-section summary-sharing" aria-labelledby="summary-sharing-title">
            <div class="summary-section__heading">
                <p class="label-kecil">KENDALI PRIVASI</p>
                <h2 id="summary-sharing-title">Bagikan kepada guru BK</h2>
                <p>Hanya guru BK yang ditugaskan pada kelasmu yang dapat melihat bagian yang kamu izinkan. Siswa lain dan admin tidak dapat membuka isi mind map atau refleksimu.</p>
            </div>

            <form method="POST" action="{{ route('siswa.ringkasan.sharing', $mindmap) }}" class="sharing-form">
                @csrf
                <div class="sharing-option">
                    <div>
                        <h3>Mind map</h3>
                        <p>Izinkan guru BK melihat mind map final ini.</p>
                        <span class="sharing-state">{{ $mindmap->dibagikan ? 'Status: dibagikan' : 'Status: privat' }}</span>
                    </div>
                    <label class="sharing-switch">
                        <span class="visually-hidden">Bagikan mind map ke guru BK</span>
                        <input type="hidden" name="mindmap_dibagikan" value="0">
                        <input type="checkbox" name="mindmap_dibagikan" value="1" @checked($mindmap->dibagikan)>
                        <span class="sharing-switch__track" aria-hidden="true"></span>
                    </label>
                </div>

                <div class="sharing-option">
                    <div>
                        <h3>Refleksi</h3>
                        <p>Izinkan guru BK membaca manfaat, kendala, dan rencanamu.</p>
                        <span class="sharing-state">{{ $reflection->dibagikan ? 'Status: dibagikan' : 'Status: privat' }}</span>
                    </div>
                    <label class="sharing-switch">
                        <span class="visually-hidden">Bagikan refleksi ke guru BK</span>
                        <input type="hidden" name="refleksi_dibagikan" value="0">
                        <input type="checkbox" name="refleksi_dibagikan" value="1" @checked($reflection->dibagikan)>
                        <span class="sharing-switch__track" aria-hidden="true"></span>
                    </label>
                </div>

                <div class="sharing-form__footer">
                    <p>Sakelar yang mati menjaga bagian tersebut tetap privat. Kamu bisa menarik izin berbagi kapan saja dengan mematikannya dan menyimpan perubahan.</p>
                    <x-ui.button type="submit" variant="primary">Simpan pengaturan berbagi</x-ui.button>
                </div>
            </form>
        </section>

        <div class="summary-bottom-actions">
            <a class="ui-button ui-button--secondary" href="{{ route('siswa.mindmap.index') }}">Kembali ke daftar mind map</a>
            <x-ui.button :href="route('siswa.ringkasan.pdf', $mindmap)" variant="primary">Unduh PDF</x-ui.button>
        </div>
    </div>
</x-app-layout>
