<x-app-layout>
    <x-slot name="header">
        <p class="label-kecil">RUANG GURU BK</p>
        <h1 class="teacher-dashboard__title">Kelas yang kamu ampu</h1>
        <p class="teacher-dashboard__description">Pantau proses belajar per kelas. Isi hasil siswa hanya tampil jika siswa mengaktifkan izin berbagi.</p>
        <svg class="teacher-dashboard__branch-motif" viewBox="0 0 260 28" aria-hidden="true" focusable="false">
            <path d="M0 14h84c17 0 22-10 38-10h16m-8 0v20m8-20c16 0 21 10 38 10h84" />
            <circle cx="130" cy="4" r="2" />
            <circle cx="130" cy="24" r="2" />
        </svg>
    </x-slot>

    <div class="teacher-workspace teacher-dashboard">
        @if (session('status'))
            <x-ui.alert type="success" title="Perubahan tersimpan">{{ session('status') }}</x-ui.alert>
        @endif

        <section class="teacher-workspace__section teacher-workspace__section--classes" aria-labelledby="teacher-classes-title">
            <div class="teacher-workspace__heading">
                <div>
                    <p class="label-kecil">PEMANTAUAN KELAS</p>
                    <h2 id="teacher-classes-title">Daftar kelas</h2>
                </div>
                <span>{{ $classes->count() }} kelas ditugaskan</span>
            </div>

            @if ($classes->isEmpty())
                <x-ui.empty-state title="Belum ada kelas yang ditugaskan" description="Kelas akan muncul setelah admin menautkan kelas kepada akun guru BK ini." />
            @else
                <ul class="teacher-class-list">
                    @foreach ($classes as $summary)
                        @php
                            $schoolClass = $summary['class'];
                            $studentTotal = (int) $summary['student_count'];
                        @endphp
                        <li class="teacher-class-list__item">
                            <article class="teacher-class-card">
                                <div class="teacher-class-card__header">
                                    <div class="teacher-class-card__identity">
                                        <p class="teacher-card-eyebrow">{{ $schoolClass->tahun_ajaran }}</p>
                                        <h3>{{ $schoolClass->nama_kelas }}</h3>
                                        <p>{{ $studentTotal }} siswa terdaftar</p>
                                    </div>
                                    <a class="teacher-class-card__action" href="{{ route('guru.kelas.show', $schoolClass) }}">
                                        <span>Buka progres kelas</span>
                                        <x-ui.icon name="arrow-right" size="18" />
                                    </a>
                                </div>
                                <div class="teacher-step-counts" aria-label="Jumlah siswa yang menyelesaikan tiap langkah">
                                    @foreach (\App\Services\ProgressService::STEPS as $key => $label)
                                        @php
                                            $stepValue = (int) ($summary['step_counts'][$key] ?? 0);
                                            $progressMax = max(1, $studentTotal);
                                            $progressValue = min($progressMax, max(0, $stepValue));
                                            $stepPercent = $studentTotal > 0 ? min(100, max(0, ($stepValue / $studentTotal) * 100)) : 0;
                                        @endphp
                                        <div class="teacher-step-count">
                                            <span class="teacher-step-count__label">{{ $label }}</span>
                                            <div class="teacher-step-count__value">
                                                <strong>{{ $stepValue }}</strong>
                                                <span>/ {{ $studentTotal }}</span>
                                            </div>
                                            <div
                                                class="teacher-step-count__track"
                                                role="progressbar"
                                                aria-label="{{ $label }}"
                                                aria-valuemin="0"
                                                aria-valuemax="{{ $progressMax }}"
                                                aria-valuenow="{{ $progressValue }}"
                                                aria-valuetext="{{ $stepValue }} dari {{ $studentTotal }} siswa"
                                            >
                                                <span style="width: {{ $stepPercent }}%"></span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </article>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="teacher-workspace__section" aria-labelledby="teacher-new-shares-title">
            <div class="teacher-workspace__heading">
                <div>
                    <p class="label-kecil">IZIN BERBAGI</p>
                    <h2 id="teacher-new-shares-title">Mind map baru dibagikan</h2>
                </div>
                <span>7 hari terakhir</span>
            </div>

            @if ($recentShares->isEmpty())
                <x-ui.empty-state title="Belum ada mind map baru dibagikan" description="Mind map akan muncul di sini setelah siswa pada kelas yang kamu ampu mengaktifkan izin berbagi." />
            @else
                <div class="teacher-share-list">
                    @foreach ($recentShares as $mindmap)
                        <article class="teacher-share-row">
                            <div>
                                <div class="teacher-share-row__meta">
                                    <span class="ui-badge ui-badge--info"><x-ui.icon name="file" size="14" /> Baru dibagikan</span>
                                    <span>{{ $mindmap->user?->studentProfile?->schoolClass?->nama_kelas }}</span>
                                </div>
                                <h3>{{ $mindmap->topic?->judul ?? ($mindmap->data_json['pusat'] ?? 'Mind Map') }}</h3>
                                <p>Kode responden: <strong>{{ $mindmap->user?->studentProfile?->kode_responden ?? 'Tidak tersedia' }}</strong> · {{ $mindmap->updated_at?->format('d/m/Y H:i') }}</p>
                            </div>
                            <a class="ui-button ui-button--secondary" href="{{ route('guru.kelas.siswa.show', [$mindmap->user?->studentProfile?->class_id, $mindmap->user_id]) }}">Lihat hasil</a>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="teacher-workspace__section teacher-facilitation-link">
            <div>
                <p class="label-kecil">PANDUAN SESI</p>
                <h2>Siapkan kegiatan bersama kelas</h2>
                <p>Gunakan alur fasilitasi 30–45 menit dan pertanyaan diskusi sebagai panduan.</p>
            </div>
            <a class="ui-button ui-button--secondary" href="{{ route('guru.panduan') }}">Buka panduan fasilitasi</a>
        </section>
    </div>
</x-app-layout>
