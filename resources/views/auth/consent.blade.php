<x-guest-layout>
    <section class="panel-auth panel-persetujuan" aria-labelledby="judul-persetujuan">
        <p class="label-kecil">SEBELUM MEMULAI</p>
        <h1 id="judul-persetujuan" class="judul-auth">Lembar Persetujuan</h1>
        <p class="pengantar-auth">Baca informasi berikut. Kamu boleh memilih untuk tidak melanjutkan.</p>

        <div class="isi-persetujuan">
            <section class="bagian-persetujuan">
                <h2>Tujuan penggunaan</h2>
                <p>Website ini membantu kamu berlatih menyusun mind map untuk mengatur materi belajar. Website ini merupakan media pendukung layanan BK, bukan alat diagnosis atau penentu kemampuanmu.</p>
            </section>

            <section class="bagian-persetujuan">
                <h2>Data yang dicatat</h2>
                <p>Sistem mencatat data akun (nama dan nama pengguna), jawaban latihan, mind map, refleksi, progres kegiatan, serta waktu aktivitas saat menggunakan website.</p>
            </section>

            <section class="bagian-persetujuan">
                <h2>Siapa yang dapat melihat hasilmu?</h2>
                <p>Mind map dan refleksi bersifat pribadi secara bawaan. Guru BK hanya dapat melihatnya setelah kamu memilih <strong>Bagikan ke guru</strong>. Admin mengelola akun dan sistem, bukan membaca isi mind map atau refleksimu.</p>
            </section>

            <section class="bagian-persetujuan">
                <h2>Sifat keikutsertaan</h2>
                <p>Keikutsertaan bersifat sukarela. Hasil latihan tidak digunakan untuk membuat peringkat atau memberi label kepada siswa. Jika belum bersedia, pilih <strong>Kembali</strong> untuk keluar dari akun.</p>
            </section>
        </div>

        <form method="POST" action="{{ route('siswa.consent.accept') }}" class="form-auth form-persetujuan">
            @csrf
            <label for="consent" class="pilihan-persetujuan">
                <input id="consent" type="checkbox" name="consent" value="1" required>
                <span>Saya sudah membaca informasi di atas dan setuju menggunakan media ini.</span>
            </label>
            <x-input-error :messages="$errors->get('consent')" class="error-auth" />
            <button type="submit" class="tombol-utama tombol-auth">Setuju dan lanjutkan</button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="form-kembali">
            @csrf
            <button type="submit" class="tombol-sekunder tombol-auth">Kembali</button>
        </form>
    </section>
</x-guest-layout>
