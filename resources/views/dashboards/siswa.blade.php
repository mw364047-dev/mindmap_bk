<x-app-layout>
    <x-slot name="header">
        <p class="student-eyebrow">RUANG BELAJAR SISWA</p>
        <h1>Halo, {{ $firstName }}.</h1>
        <p class="student-lead">Kita susun mind map sedikit demi sedikit. Kerjakan sesuai urutan; kamu bisa mengulang materi kapan saja.</p>
    </x-slot>

    @if (session('status'))
        <x-ui.alert type="success" title="Progres tersimpan">{{ session('status') }}</x-ui.alert>
    @endif

    <div class="student-dashboard-stack">
        <section class="student-next-card" aria-labelledby="student-next-title">
            <p class="student-eyebrow">LANGKAH BERIKUTNYA</p>
            @if ($progressState['next_key'])
                <h2 id="student-next-title">{{ $continueLabel }}</h2>
            @else
                <h2 id="student-next-title">Semua langkah selesai</h2>
            @endif
            <p>{{ $continueDescription }}</p>
            <x-ui.button :href="$continueUrl" class="student-primary-action">
                Lanjutkan <x-ui.icon name="arrow-right" size="18" />
            </x-ui.button>
        </section>

        <x-ui.card title="Progres belajarmu" description="Setiap langkah yang selesai akan tersimpan pada akun ini. Membuka ulang halaman tidak menambah hitungan." class="student-progress-card">
            <div class="student-progress-meter" role="group" aria-label="Progres belajar">
                <div class="student-progress-meter__label">
                    <strong>{{ $progressState['completed_count'] }} / {{ $progressState['total'] }}</strong>
                    <span>langkah selesai</span>
                </div>
                <div class="student-progress-meter__track" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $progressState['total'] }}" aria-valuenow="{{ $progressState['completed_count'] }}" aria-label="Langkah selesai">
                    <span style="width: {{ ($progressState['completed_count'] / $progressState['total']) * 100 }}%"></span>
                </div>
            </div>
            <ol class="student-checklist">
                @foreach ($progressState['labels'] as $key => $label)
                    <li class="{{ isset($progressState['completed'][$key]) ? 'is-done' : '' }}">
                        @if (isset($progressState['completed'][$key]))
                            <x-ui.icon name="check-circle" size="18" />
                            <span>{{ $label }}</span>
                            <span class="student-checklist__status">Selesai</span>
                        @else
                            <x-ui.icon name="circle" size="18" />
                            <span>{{ $label }}</span>
                            <span class="student-checklist__status">{{ $key === $progressState['next_key'] ? 'Berikutnya' : 'Belum dibuka' }}</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </x-ui.card>

        <section class="student-achievements" aria-labelledby="student-achievements-title">
            <div class="student-achievements__heading">
                <div>
                    <p class="student-eyebrow">CATATAN PENCAPAIAN</p>
                    <h2 id="student-achievements-title">Lencana yang kamu dapatkan</h2>
                </div>
                <span>{{ $earnedBadges->count() }} lencana</span>
            </div>
            @if ($earnedBadges->isEmpty())
                <p class="student-achievements__empty">Lencana akan muncul setelah kamu menyelesaikan langkah atau membuat mind map pertama.</p>
            @else
                <ul class="student-achievements__list">
                    @foreach ($earnedBadges as $badge)
                        <li class="student-achievement">
                            <span class="student-achievement__icon"><x-ui.icon :name="$badge['ikon']" size="22" /></span>
                            <span><strong>{{ $badge['judul'] }}</strong><small>{{ $badge['keterangan'] }}</small></span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if ($susAvailable)
            <section class="student-sus-invite" aria-labelledby="student-sus-title">
                <div>
                    <p class="student-eyebrow">TANGGAPAN PENGGUNA</p>
                    <h2 id="student-sus-title">Angket kemudahan penggunaan</h2>
                    <p>Setelah mencoba seluruh langkah, bantu kami mengetahui bagian website yang mudah atau masih perlu diperbaiki. Ada 10 pernyataan singkat.</p>
                    @if ($susSubmitted)
                        <p class="student-sus-invite__status"><x-ui.icon name="check-circle" size="17" /> Jawaban sudah tersimpan. Kamu masih dapat mengubahnya selama periode pengisian dibuka.</p>
                    @endif
                </div>
                <a class="ui-button ui-button--primary" href="{{ route('siswa.sus.show') }}">
                    {{ $susSubmitted ? 'Lihat atau ubah jawaban' : 'Isi angket SUS' }}
                    <x-ui.icon name="arrow-right" size="18" />
                </a>
            </section>
        @endif

        <p class="student-reassurance">Tidak ada peringkat atau perbandingan dengan siswa lain. Fokus pada proses belajarmu sendiri.</p>
    </div>
</x-app-layout>
