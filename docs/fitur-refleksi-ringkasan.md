# Fitur Refleksi, Ringkasan, Berbagi, dan Ekspor

## Catatan integrasi

Fitur mengikuti struktur Laravel 10 yang sudah ada. Data refleksi menggunakan tabel `reflections`; izin mind map dan refleksi memakai kolom `mindmaps.dibagikan` dan `reflections.dibagikan` secara terpisah. Izin refleksi tidak bergantung pada sakelar mind map, tetapi tetap mensyaratkan mind map induk berstatus final. Progress memakai kunci `refleksi` dan `ringkasan` yang sudah tersedia di `ProgressService`.

Figma tidak disertakan pada brief ini. Tampilan mengikuti token dan pola Blok B pada stylesheet proyek: kertas hangat, tinta gelap, garis tegas, dan teks yang suportif. Tidak ada skor peringkat atau label siswa yang ditambahkan.

## Menyiapkan dependensi dan database

Dari direktori proyek:

```bash
composer update barryvdh/laravel-dompdf --with-dependencies
npm ci
php artisan migrate
npm run build
```

Perintah Composer diperlukan karena ZIP awal belum memuat `barryvdh/laravel-dompdf` di `composer.lock`. Perintah tersebut memperbarui lock file dan memasang DomPDF beserta dependensinya.

Pastikan `.env` lokal tetap menggunakan koneksi MySQL Laragon dan database `mindmap_bk`. ZIP pembaruan tidak menyertakan `.env`; jangan mengganti `.env` lokal yang sudah berisi konfigurasi database dan `APP_KEY`.

Migration baru menambahkan kolom nullable `student_profiles.nama_panggilan`. Siswa dapat mengisinya melalui halaman Profil. Jika kosong, PDF menggunakan kata pertama dari nama akun.

## Alur siswa

1. Selesaikan langkah-langkah sebelum Mind Map dan finalisasi semua topik aktif sampai progress `mind_map` selesai.
2. Buka daftar Mind Map. Tautan **Refleksi dan ringkasan** muncul pada mind map final.
3. Isi manfaat yang dirasakan, kendala, dan rencana menerapkan pada pelajaran. Tekan **Simpan draf refleksi**; jawaban masih bisa diubah.
4. Setelah ketiga isian memiliki jawaban, buka **Ringkasan**. Saat halaman ringkasan berhasil dibuka, sistem menandai `refleksi` lalu `ringkasan` selesai.
5. Unduh PDF dari ringkasan. Untuk PNG, buka kembali kanvas dan tekan **Ekspor PNG**.
6. Sakelar **Mind map** dan **Refleksi** terpisah dan awalnya mati. Simpan pengaturan setelah mengubah sakelar. Siswa dapat mematikannya lagi kapan saja.

## Uji akses guru sebelum siswa berbagi

Gunakan dua akun uji yang sudah tersambung ke kelas yang sama: satu siswa dan guru BK yang ditugaskan untuk kelas tersebut.

1. Sebelum sakelar diaktifkan, login sebagai guru.
2. Coba buka `/guru/berbagi/mindmap/{id}` dan `/guru/berbagi/refleksi/{id}` dengan ID milik siswa. Keduanya harus mengembalikan **403**.
3. Login sebagai siswa, buka ringkasan, aktifkan hanya sakelar Mind map, lalu simpan.
4. Login kembali sebagai guru. Halaman mind map harus dapat dibuka; halaman refleksi tetap **403**.
5. Kembali sebagai siswa, matikan Mind map dan aktifkan hanya Refleksi. Setelah disimpan, guru harus mendapat **403** untuk mind map dan dapat membuka refleksi.
6. Matikan kedua sakelar. Guru harus kembali mendapat **403** pada kedua halaman.

Jika siswa belum memiliki kelas atau guru BK belum ditugaskan sebagai wali kelasnya, kebijakan akses menolak akses guru meskipun sakelar dinyalakan.

## Uji ekspor dan karakter

- Coba ekspor mind map dengan label berisi `belajar`, `pengelolaan waktu`, `jadwal`, dan kata beraksen seperti `café` untuk memeriksa UTF-8.
- PDF memakai font bawaan DomPDF `DejaVu Sans`; tidak memuat font atau gambar dari URL luar.
- Jika siswa mengubah isi refleksi yang sebelumnya sudah dibagikan, izin berbagi refleksi otomatis dimatikan. Siswa perlu meninjau ulang dan menyalakannya kembali bila setuju.
- PNG digambar ulang dari posisi node jsMind pada kanvas HTML. Proses ini tidak memuat gambar eksternal sehingga tidak membuat canvas tercemar oleh CORS.
- Bila kanvas kosong atau node belum dirender, ekspor PNG menampilkan pesan dan tidak mengunduh gambar kosong.
- Batas data mind map yang sudah diberlakukan tetap maksimal 100 node dan 60 karakter per label. Ekspor PDF memakai kertas A4 lanskap dan dapat berlanjut ke halaman berikutnya untuk mind map besar.

## Berkas utama

- `app/Http/Controllers/Siswa/RefleksiController.php`
- `app/Http/Controllers/Siswa/RingkasanController.php`
- `app/Services/ExportService.php`
- `app/Http/Controllers/Guru/SharedMindmapController.php`
- `app/Policies/MindmapPolicy.php` dan `app/Policies/ReflectionPolicy.php`
- `resources/views/siswa/refleksi/`, `resources/views/siswa/ringkasan/`, `resources/views/exports/`, dan `resources/views/guru/shared/`
- `resources/js/mindmap/canvas.js` dan `resources/css/student-reflection.css`
- `routes/siswa-refleksi.php`, route guru di `routes/mindmap-bk.php`, dan `routes/web.php`
- `database/migrations/2026_11_29_000003_add_nama_panggilan_to_student_profiles_table.php`
- `tests/Unit/SharingPolicyTest.php`

## Pemeriksaan yang dilakukan saat penyiapan

- PHP lint berhasil pada semua file PHP yang ditambahkan atau diubah.
- `php artisan route:list` berhasil dan menampilkan route refleksi, ringkasan, PDF, serta halaman hasil dibagikan guru.
- `node --check resources/js/mindmap/canvas.js` berhasil.
- Kompilasi langsung 11 berkas Blade menggunakan Laravel Blade Compiler berhasil. Perintah `php artisan view:cache` belum dapat dijalankan karena ekstensi PHP `dom` (`DOMDocument`) tidak tersedia.
- PHPUnit belum dapat dijalankan karena ekstensi PHP `dom`, `mbstring`, dan `xmlwriter` tidak tersedia pada lingkungan pemeriksaan.
- Vite build belum dapat diperiksa di Linux ini karena folder `node_modules` dari ZIP berisi binary esbuild Windows. Jalankan `npm ci` pada mesin lokal sebelum `npm run build`.
