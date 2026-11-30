<x-app-layout>
    <x-slot name="header">
        <p class="label-kecil">RUANG GURU BK · PANDUAN</p>
        <h1>Panduan fasilitasi sesi</h1>
        <p>Gunakan alur ini sebagai pegangan. Sesuaikan waktu dengan kebutuhan kelas dan beri ruang bagi siswa untuk berpikir.</p>
    </x-slot>

    <div class="teacher-workspace">
        <section class="teacher-workspace__section" aria-labelledby="guide-flow-title">
            <div class="teacher-workspace__heading">
                <div>
                    <p class="label-kecil">ALUR 30–45 MENIT</p>
                    <h2 id="guide-flow-title">Urutan kegiatan</h2>
                </div>
            </div>
            <ol class="teacher-facilitation-timeline">
                <li>
                    <span class="teacher-facilitation-time">0–5 menit</span>
                    <div><h3>Pembukaan</h3><p>Sampaikan tujuan sesi: siswa berlatih mengelompokkan gagasan dan menghubungkan informasi. Tegaskan bahwa kegiatan ini bukan tes untuk memberi peringkat.</p></div>
                </li>
                <li>
                    <span class="teacher-facilitation-time">5–10 menit</span>
                    <div><h3>Pengantar dan contoh</h3><p>Ajak siswa mengingat kembali topik belajar. Tunjukkan cara menulis topik utama, memilih kata kunci, dan membentuk cabang.</p></div>
                </li>
                <li>
                    <span class="teacher-facilitation-time">10–25 menit</span>
                    <div><h3>Menyusun mind map</h3><p>Beri waktu siswa menyusun mind map secara mandiri. Dampingi dengan pertanyaan penuntun, bukan mengambil alih pekerjaan siswa.</p></div>
                </li>
                <li>
                    <span class="teacher-facilitation-time">25–35 menit</span>
                    <div><h3>Refleksi dan berbagi</h3><p>Minta siswa menuliskan manfaat, kendala, dan rencana penerapan. Siswa menentukan sendiri apakah hasilnya akan dibagikan kepada guru BK.</p></div>
                </li>
                <li>
                    <span class="teacher-facilitation-time">35–45 menit</span>
                    <div><h3>Diskusi dan penutup</h3><p>Ajak siswa menyampaikan strategi yang membantu mereka. Berikan komentar yang spesifik, ramah, dan berfokus pada proses.</p></div>
                </li>
            </ol>
        </section>

        <section class="teacher-workspace__section" aria-labelledby="guide-discussion-title">
            <div class="teacher-workspace__heading">
                <div><p class="label-kecil">PERTANYAAN DISKUSI</p><h2 id="guide-discussion-title">Pertanyaan untuk kelas</h2></div>
            </div>
            <ul class="teacher-discussion-list">
                <li>Bagian mana dari materi yang paling mudah kamu kelompokkan? Apa alasannya?</li>
                <li>Apa yang kamu pertimbangkan ketika memilih kata kunci?</li>
                <li>Hubungan antargagasan mana yang baru kamu sadari setelah membuat mind map?</li>
                <li>Bagian apa yang paling menantang, dan cara apa yang kamu coba untuk mengatasinya?</li>
                <li>Di pelajaran lain, kapan cara mencatat seperti ini mungkin bisa membantumu?</li>
                <li>Apa satu hal yang ingin kamu perbaiki pada kegiatan belajar berikutnya?</li>
            </ul>
        </section>

        <x-ui.alert type="info" title="Cara memberi tanggapan">Sebutkan bagian yang sudah jelas, berikan satu saran yang dapat dicoba, lalu ajak siswa menentukan langkah berikutnya. Hindari membandingkan hasil antarsiswa.</x-ui.alert>
        <div class="teacher-page-actions"><a class="ui-button ui-button--secondary" href="{{ route('guru.dashboard') }}"><x-ui.icon name="arrow-left" size="18" /> Kembali ke dashboard</a></div>
    </div>
</x-app-layout>
