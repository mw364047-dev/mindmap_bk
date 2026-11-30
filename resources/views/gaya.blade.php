<x-guest-layout>
    <div class="panel-auth" style="width: min(100%, 900px);">
        <p class="label-kecil">PRA TINJAU KOMPONEN</p>
        <h1 class="judul-auth">Pustaka komponen Mind Map BK</h1>
        <p class="pengantar-auth">Halaman ini hanya tersedia di lingkungan lokal. Gunakan untuk memeriksa warna, teks, fokus, tombol, tabel, dan keadaan kosong.</p>

        <section class="gaya-section" aria-labelledby="gaya-token-heading">
            <h2 class="gaya-section__heading" id="gaya-token-heading">Token warna</h2>
            <div class="token-grid">
                @foreach ([['Kertas', '--kertas', '#F7F3EA'], ['Kertas 2', '--kertas-2', '#EFE8D8'], ['Tinta', '--tinta', '#1D2B2A'], ['Tinta lembut', '--tinta-lembut', '#4A5B59'], ['Primer', '--primer', '#0F5C57'], ['Aksen', '--aksen', '#D9622B'], ['Stabilo', '--stabilo', '#F2C94C'], ['Sukses', '--sukses', '#2F7D4F'], ['Info', '--info', '#2A6F97'], ['Garis', '--garis', '#1D2B2A']] as $token)
                    <div class="token-chip">
                        <span class="token-chip__swatch" style="background: var({{ $token[1] }});"></span>
                        <span><span class="token-chip__name">{{ $token[0] }}</span><span class="token-chip__value">{{ $token[1] }} · {{ $token[2] }}</span></span>
                    </div>
                @endforeach
            </div>
            <p class="ui-help" style="margin-top: .6rem;">Judul menggunakan Fraunces 600. Isi dan antarmuka menggunakan Atkinson Hyperlegible 400/700.</p>
        </section>

        <section class="gaya-section" aria-labelledby="gaya-button-heading">
            <h2 class="gaya-section__heading" id="gaya-button-heading">Tombol</h2>
            <div class="d-flex flex-wrap gap-2">
                <x-ui.button variant="primary">Simpan perubahan</x-ui.button>
                <x-ui.button variant="secondary">Kembali</x-ui.button>
                <x-ui.button variant="danger">Hapus data</x-ui.button>
                <x-ui.button variant="secondary" size="small">Ukuran ringkas</x-ui.button>
            </div>
        </section>

        <section class="gaya-section" aria-labelledby="gaya-card-heading">
            <h2 class="gaya-section__heading" id="gaya-card-heading">Kartu</h2>
            <div class="gaya-examples">
                <x-ui.card eyebrow="CONTOH KARTU" title="Kartu informasi" description="Kartu biasa untuk mengelompokkan keterangan terkait." />
                <x-ui.card eyebrow="TAUTAN" title="Kartu yang bisa dibuka" description="Bayangan offset hanya digunakan pada kartu yang dapat diklik." href="{{ url('/gaya') }}" />
            </div>
        </section>

        <section class="gaya-section" aria-labelledby="gaya-field-heading">
            <h2 class="gaya-section__heading" id="gaya-field-heading">Input, label, dan pesan</h2>
            <div class="gaya-examples">
                <x-ui.field name="judul_contoh" label="Judul mind map" value="Pengelolaan Waktu Belajar" hint="Gunakan judul yang singkat dan jelas." />
                <x-ui.field name="kata_kunci_contoh" label="Kata kunci" placeholder="Tulis satu kata kunci" error="Kolom ini perlu diisi." />
            </div>
        </section>

        <section class="gaya-section" aria-labelledby="gaya-alert-heading">
            <h2 class="gaya-section__heading" id="gaya-alert-heading">Pesan status</h2>
            <div class="d-grid gap-2">
                <x-ui.alert type="success" title="Perubahan tersimpan">Data contoh berhasil disimpan.</x-ui.alert>
                <x-ui.alert type="info" title="Informasi">Hasil mind map tetap pribadi sampai kamu membagikannya.</x-ui.alert>
                <x-ui.alert type="error" title="Belum berhasil">Periksa kembali kolom yang ditandai.</x-ui.alert>
            </div>
        </section>

        <section class="gaya-section" aria-labelledby="gaya-badge-heading">
            <h2 class="gaya-section__heading" id="gaya-badge-heading">Badge status</h2>
            <div class="d-flex flex-wrap gap-2">
                <x-ui.badge type="success">Aktif</x-ui.badge>
                <x-ui.badge type="info">Draf</x-ui.badge>
                <x-ui.badge type="warning">Menunggu</x-ui.badge>
                <x-ui.badge type="danger">Tidak aktif</x-ui.badge>
                <x-ui.badge type="neutral">Belum dimulai</x-ui.badge>
            </div>
        </section>

        <section class="gaya-section" aria-labelledby="gaya-steps-heading">
            <h2 class="gaya-section__heading" id="gaya-steps-heading">Progres langkah</h2>
            <x-ui.steps :items="['Pahami materi', 'Pilih topik', 'Susun cabang', 'Periksa hasil']" :current="2" label="Contoh progres latihan" />
        </section>

        <section class="gaya-section" aria-labelledby="gaya-table-heading">
            <h2 class="gaya-section__heading" id="gaya-table-heading">Tabel responsif</h2>
            <x-ui.table caption="Contoh tampilan tabel" label="Contoh tampilan tabel">
                <thead><tr><th scope="col">Kolom</th><th scope="col">Keterangan</th><th scope="col">Status</th></tr></thead>
                <tbody><tr><td>Nama akun</td><td>Contoh isi tabel untuk pemeriksaan komponen</td><td><x-ui.badge type="success">Aktif</x-ui.badge></td></tr></tbody>
            </x-ui.table>
        </section>

        <section class="gaya-section" aria-labelledby="gaya-empty-heading">
            <h2 class="gaya-section__heading" id="gaya-empty-heading">Keadaan kosong</h2>
            <x-ui.empty-state title="Belum ada data" description="Data akan muncul di bagian ini setelah kamu menyimpan hasil latihan." />
        </section>

        <section class="gaya-section" aria-labelledby="gaya-dialog-heading">
            <h2 class="gaya-section__heading" id="gaya-dialog-heading">Konfirmasi hapus</h2>
            <p class="ui-help">Buka dialog, lalu pilih Jangan hapus untuk menutup contoh ini.</p>
            <x-ui.confirm-delete-modal id="demo-hapus-dialog" title="Hapus contoh ini?" description="Ini hanya contoh tampilan. Tidak ada data yang akan dihapus." action="{{ url('/gaya') }}" demo>
                Lihat dialog hapus
            </x-ui.confirm-delete-modal>
        </section>
    </div>
</x-guest-layout>
