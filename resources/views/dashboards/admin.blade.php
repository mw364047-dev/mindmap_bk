<x-app-layout>
    <x-slot name="header">
        <p class="label-kecil">RUANG PENGELOLAAN</p>
        <h1>Selamat datang, {{ auth()->user()->name }}.</h1>
        <p>Gunakan menu berikut untuk mengelola akun, kelas, materi, dan catatan pelaksanaan.</p>
    </x-slot>

    <div class="admin-dashboard">
        <section class="admin-dashboard-intro" aria-labelledby="admin-intro-heading">
            <p class="ui-card__eyebrow">PENGELOLAAN SISTEM</p>
            <h2 id="admin-intro-heading">Pilih pekerjaan yang ingin dilakukan.</h2>
            <p>Data siswa dan hasil belajarnya tetap mengikuti aturan akses masing-masing peran.</p>
        </section>

        <section class="admin-dashboard-group" aria-labelledby="admin-account-heading">
            <h2 id="admin-account-heading">Akun dan kelas</h2>
            <ul class="admin-dashboard-links">
                <li>
                    <a href="{{ route('admin.users.index') }}" class="admin-dashboard-link">
                        <x-ui.icon name="users" size="22" />
                        <span class="admin-dashboard-link__copy"><strong class="admin-dashboard-link__title">Kelola akun</strong><span class="admin-dashboard-link__description">Tambah akun, ubah peran, dan atur status pengguna.</span></span>
                        <x-ui.icon name="arrow-right" size="20" />
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.classes.index') }}" class="admin-dashboard-link">
                        <x-ui.icon name="book-open" size="22" />
                        <span class="admin-dashboard-link__copy"><strong class="admin-dashboard-link__title">Kelola kelas</strong><span class="admin-dashboard-link__description">Atur kelas dan guru BK yang bertugas.</span></span>
                        <x-ui.icon name="arrow-right" size="20" />
                    </a>
                </li>
            </ul>
        </section>

        <section class="admin-dashboard-group" aria-labelledby="admin-learning-heading">
            <h2 id="admin-learning-heading">Materi dan umpan balik</h2>
            <ul class="admin-dashboard-links">
                <li>
                    <a href="{{ route('admin.materials.index') }}" class="admin-dashboard-link">
                        <x-ui.icon name="book" size="22" />
                        <span class="admin-dashboard-link__copy"><strong class="admin-dashboard-link__title">Kelola materi dan contoh</strong><span class="admin-dashboard-link__description">Atur bacaan dan contoh mind map untuk siswa.</span></span>
                        <x-ui.icon name="arrow-right" size="20" />
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.feedback-templates.index') }}" class="admin-dashboard-link">
                        <x-ui.icon name="file" size="22" />
                        <span class="admin-dashboard-link__copy"><strong class="admin-dashboard-link__title">Template umpan balik</strong><span class="admin-dashboard-link__description">Atur kalimat umpan balik untuk hasil latihan.</span></span>
                        <x-ui.icon name="arrow-right" size="20" />
                    </a>
                </li>
            </ul>
        </section>

        <section class="admin-dashboard-group" aria-labelledby="admin-report-heading">
            <h2 id="admin-report-heading">Laporan dan catatan</h2>
            <ul class="admin-dashboard-links">
                <li>
                    <a href="{{ route('admin.sus.index') }}" class="admin-dashboard-link">
                        <x-ui.icon name="file" size="22" />
                        <span class="admin-dashboard-link__copy"><strong class="admin-dashboard-link__title">Rekap angket SUS</strong><span class="admin-dashboard-link__description">Lihat rata-rata dan distribusi jawaban secara agregat.</span></span>
                        <x-ui.icon name="arrow-right" size="20" />
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.activity-logs.index') }}" class="admin-dashboard-link">
                        <x-ui.icon name="info" size="22" />
                        <span class="admin-dashboard-link__copy"><strong class="admin-dashboard-link__title">Log aktivitas</strong><span class="admin-dashboard-link__description">Periksa catatan aktivitas pada sistem.</span></span>
                        <x-ui.icon name="arrow-right" size="20" />
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.revision-logs.index') }}" class="admin-dashboard-link">
                        <x-ui.icon name="check-circle" size="22" />
                        <span class="admin-dashboard-link__copy"><strong class="admin-dashboard-link__title">Log revisi</strong><span class="admin-dashboard-link__description">Catat temuan dan tindak lanjut perbaikan.</span></span>
                        <x-ui.icon name="arrow-right" size="20" />
                    </a>
                </li>
            </ul>
        </section>
    </div>
</x-app-layout>
