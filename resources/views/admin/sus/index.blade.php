<x-app-layout>
    <x-slot name="header">
        <p class="label-kecil">PENGELOLAAN SISTEM · EVALUASI</p>
        <h1>Rekap angket SUS</h1>
        <p>Lihat ringkasan seluruh kelas dan atur batas waktu pengisian atau perubahan jawaban siswa.</p>
    </x-slot>

    <div class="sus-page sus-page--report">
        @if (session('status'))
            <x-ui.alert type="success" title="Pengaturan tersimpan">{{ session('status') }}</x-ui.alert>
        @endif
        @if ($errors->any())
            <x-ui.alert type="error" title="Periksa pengaturan">{{ $errors->first() }}</x-ui.alert>
        @endif

        <section class="sus-admin-settings" aria-labelledby="sus-deadline-title">
            <div>
                <p class="sus-report-eyebrow">PENGATURAN ANGKET</p>
                <h2 id="sus-deadline-title">Batas pengisian dan perubahan</h2>
                <p>Setelah waktu ini lewat, siswa tidak dapat mengirim atau mengubah jawaban. Kosongkan tanggal untuk membuka pengisian tanpa batas waktu.</p>
            </div>
            <form method="POST" action="{{ route('admin.sus.deadline.update') }}" class="sus-deadline-form">
                @csrf
                @method('PUT')
                <label for="batas_pengisian_at">Tanggal dan waktu batas</label>
                <input
                    id="batas_pengisian_at"
                    name="batas_pengisian_at"
                    type="datetime-local"
                    value="{{ old('batas_pengisian_at', $setting->batas_pengisian_at?->format('Y-m-d\TH:i')) }}"
                >
                <button class="ui-button ui-button--primary" type="submit">Simpan batas waktu</button>
            </form>
            <p class="sus-deadline-current">
                @if ($setting->batas_pengisian_at)
                    Batas aktif: <strong>{{ $setting->batas_pengisian_at->format('d/m/Y H:i') }}</strong>
                @else
                    Belum ada batas waktu. Pengisian dan perubahan masih dibuka.
                @endif
            </p>
        </section>

        <div class="sus-report-heading">
            <div><p class="sus-report-eyebrow">SELURUH KELAS</p><p>Data disajikan sebagai ringkasan tanpa identitas responden.</p></div>
            <a class="ui-button ui-button--secondary" href="{{ route('admin.sus.export') }}"><x-ui.icon name="file-down" size="18" /> Unduh rekap CSV</a>
        </div>

        <section class="sus-metrics" aria-label="Ringkasan SUS seluruh kelas">
            <article class="sus-metric"><span>Rata-rata SUS</span><strong>{{ $report['overall']['rata_rata_sus'] === null ? '—' : number_format($report['overall']['rata_rata_sus'], 1, ',', '.') }}</strong><small>Skala 0–100</small></article>
            <article class="sus-metric"><span>Jumlah responden</span><strong>{{ $report['overall']['jumlah_responden'] }}</strong><small>Respons yang tersimpan</small></article>
        </section>

        <section class="sus-report-section" aria-labelledby="sus-admin-distribution-title">
            <div class="sus-section-heading"><div><p class="sus-report-eyebrow">DISTRIBUSI SKOR</p><h2 id="sus-admin-distribution-title">Sebaran rentang skor</h2></div></div>
            @if ($report['overall']['jumlah_responden'] === 0)
                <x-ui.empty-state title="Belum ada respons SUS" description="Ringkasan akan terisi setelah siswa mengirim angket kemudahan penggunaan." />
            @else
                <div class="sus-table-wrap" role="region" aria-label="Distribusi skor SUS" tabindex="0">
                    <table class="sus-table">
                        <thead><tr><th scope="col">Rentang skor</th><th scope="col">Jumlah responden</th><th scope="col">Persentase</th></tr></thead>
                        <tbody>@foreach ($report['overall']['distribusi'] as $band)<tr><th scope="row">{{ $band['rentang'] }}</th><td>{{ $band['jumlah'] }}</td><td>{{ number_format($band['persentase'], 1, ',', '.') }}%</td></tr>@endforeach</tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="sus-report-section" aria-labelledby="sus-admin-class-title">
            <div class="sus-section-heading"><div><p class="sus-report-eyebrow">REKAP PER KELAS</p><h2 id="sus-admin-class-title">Ringkasan kelas</h2></div></div>
            @if ($report['classes']->isEmpty())
                <x-ui.empty-state title="Belum ada respons yang dapat direkap" description="Rekap kelas akan muncul setelah siswa mengisi angket SUS." />
            @else
                <div class="sus-table-wrap" role="region" aria-label="Rekap SUS per kelas" tabindex="0">
                    <table class="sus-table">
                        <thead><tr><th scope="col">Kelas</th><th scope="col">Tahun ajaran</th><th scope="col">Responden</th><th scope="col">Rata-rata SUS</th></tr></thead>
                        <tbody>@foreach ($report['classes'] as $class)<tr><th scope="row">{{ $class['nama_kelas'] }}</th><td>{{ $class['tahun_ajaran'] }}</td><td>{{ $class['jumlah_responden'] }}</td><td>{{ $class['rata_rata_sus'] === null ? '—' : number_format($class['rata_rata_sus'], 1, ',', '.') }}</td></tr>@endforeach</tbody>
                    </table>
                </div>
            @endif
        </section>

        <x-ui.alert type="info" title="Data responden tetap rahasia">Halaman dan CSV hanya memuat data agregat. Tidak ada nama, username, kode responden, atau jawaban per siswa.</x-ui.alert>
    </div>
</x-app-layout>
