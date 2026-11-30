<x-app-layout>
    <x-slot name="header">
        <p class="label-kecil">AKSES AKUN</p>
        <h1>Akses belum tersedia</h1>
    </x-slot>

    @php
        $routeTujuan = match (auth()->user()?->role) {
            'siswa' => auth()->user()->consent_at ? 'siswa.dashboard' : 'siswa.consent.show',
            'guru' => 'guru.dashboard',
            'admin' => 'admin.dashboard',
            default => 'login',
        };
    @endphp

    <section class="ui-card" aria-labelledby="judul-akses-ditolak">
        <p class="ui-card__eyebrow">HALAMAN TIDAK DAPAT DIBUKA</p>
        <h2 class="ui-card__title" id="judul-akses-ditolak">Halaman ini bukan untuk akunmu.</h2>
        <p class="ui-card__description">Setiap akun memiliki ruang sesuai perannya. Kembali ke halaman akunmu untuk melanjutkan.</p>
        <div style="margin-top: 1rem;">
            <x-ui.button :href="route($routeTujuan)" variant="primary">Kembali ke halaman saya</x-ui.button>
        </div>
    </section>
</x-app-layout>
