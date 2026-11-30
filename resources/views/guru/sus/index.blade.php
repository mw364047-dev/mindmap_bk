<x-app-layout>
    <x-slot name="header">
        <p class="label-kecil">RUANG GURU BK · EVALUASI KEMUDAHAN</p>
        <h1>Rekap angket SUS</h1>
        <p>Ringkasan jawaban siswa pada kelas yang kamu ampu. Halaman ini tidak menampilkan nama atau jawaban perorangan.</p>
    </x-slot>

    <div class="sus-page sus-page--report">
        <div class="sus-report-heading">
            <div>
                <p class="sus-report-eyebrow">CAKUPAN DATA</p>
                <p>Hanya kelas yang ditugaskan kepada akun guru BK ini.</p>
            </div>
            <a class="ui-button ui-button--secondary" href="{{ route('guru.sus.export') }}">
                <x-ui.icon name="file-down" size="18" /> Unduh rekap CSV
            </a>
        </div>

        <section class="sus-metrics" aria-label="Ringkasan SUS">
            <article class="sus-metric">
                <span>Rata-rata SUS</span>
                <strong>{{ $report['overall']['rata_rata_sus'] === null ? '—' : number_format($report['overall']['rata_rata_sus'], 1, ',', '.') }}</strong>
                <small>Skala 0–100</small>
            </article>
            <article class="sus-metric">
                <span>Jumlah responden</span>
                <strong>{{ $report['overall']['jumlah_responden'] }}</strong>
                <small>Respons yang tersimpan</small>
            </article>
        </section>

        <section class="sus-report-section" aria-labelledby="sus-distribution-title">
            <div class="sus-section-heading">
                <div><p class="sus-report-eyebrow">DISTRIBUSI SKOR</p><h2 id="sus-distribution-title">Sebaran rentang skor</h2></div>
            </div>
            @if ($report['overall']['jumlah_responden'] === 0)
                <x-ui.empty-state title="Belum ada respons SUS" description="Distribusi akan muncul setelah siswa menyelesaikan angket kemudahan penggunaan." />
            @else
                <div class="sus-table-wrap" role="region" aria-label="Distribusi rentang skor SUS" tabindex="0">
                    <table class="sus-table">
                        <thead><tr><th scope="col">Rentang skor</th><th scope="col">Jumlah responden</th><th scope="col">Persentase</th></tr></thead>
                        <tbody>
                            @foreach ($report['overall']['distribusi'] as $band)
                                <tr><th scope="row">{{ $band['rentang'] }}</th><td>{{ $band['jumlah'] }}</td><td>{{ number_format($band['persentase'], 1, ',', '.') }}%</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="sus-report-section" aria-labelledby="sus-class-title">
            <div class="sus-section-heading"><div><p class="sus-report-eyebrow">RINGKASAN KELAS</p><h2 id="sus-class-title">Rata-rata per kelas</h2></div></div>
            @if ($report['classes']->isEmpty())
                <x-ui.empty-state title="Belum ada respons dari kelas ampuan" description="Rekap per kelas akan tampil setelah siswa pada kelas yang kamu ampu mengisi angket." />
            @else
                <div class="sus-table-wrap" role="region" aria-label="Rata-rata SUS per kelas" tabindex="0">
                    <table class="sus-table">
                        <thead><tr><th scope="col">Kelas</th><th scope="col">Tahun ajaran</th><th scope="col">Responden</th><th scope="col">Rata-rata SUS</th></tr></thead>
                        <tbody>
                            @foreach ($report['classes'] as $class)
                                <tr>
                                    <th scope="row">{{ $class['nama_kelas'] }}</th>
                                    <td>{{ $class['tahun_ajaran'] }}</td>
                                    <td>{{ $class['jumlah_responden'] }}</td>
                                    <td>{{ $class['rata_rata_sus'] === null ? '—' : number_format($class['rata_rata_sus'], 1, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <x-ui.alert type="info" title="Privasi responden">Rekap hanya berisi jumlah, rata-rata, dan distribusi skor. Nama, kode responden, serta jawaban setiap siswa tidak ditampilkan atau diekspor.</x-ui.alert>
    </div>
</x-app-layout>
