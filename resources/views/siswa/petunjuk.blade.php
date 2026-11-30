<x-app-layout>
    <x-slot name="header">
        <p class="student-eyebrow">PETUNJUK PENGGUNAAN</p>
        <h1>Belajar dengan langkah kecil</h1>
        <p class="student-lead">Petunjuk ini bisa kamu buka kapan saja dari menu atas.</p>
    </x-slot>

    <div class="student-learning-stack">
        <section class="student-paper" aria-labelledby="guide-title">
            <h2 id="guide-title">Cara menggunakan ruang belajar</h2>
            <ol class="student-guide-list">
                <li><strong>Ikuti urutan langkah.</strong> Mulai dari Materi, lalu lihat Contoh. Langkah berikutnya akan terbuka setelah langkah sebelumnya selesai.</li>
                <li><strong>Baca materi per halaman.</strong> Gunakan tombol Sebelumnya dan Berikutnya. Progres Materi tersimpan setelah halaman terakhir selesai dibaca.</li>
                <li><strong>Amati contoh mind map.</strong> Perhatikan topik utama, cabang, dan penjelasannya. Contoh hanya untuk dilihat.</li>
                <li><strong>Periksa progres di dashboard.</strong> Langkah yang selesai akan tetap tersimpan saat halaman dimuat ulang atau kamu masuk kembali.</li>
                <li><strong>Belajar tanpa membandingkan diri.</strong> Tidak ada peringkat atau label kemampuan. Gunakan kegiatan ini untuk memahami cara menyusun gagasan.</li>
            </ol>
            <div class="student-guide-note">
                <x-ui.icon name="info" size="20" />
                <p>Website ini merupakan media pendukung layanan BK bidang belajar, bukan alat diagnosis atau penentu kemampuan siswa.</p>
            </div>
        </section>
    </div>
</x-app-layout>
