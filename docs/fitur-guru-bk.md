FITUR GURU BK — MIND MAP INTERAKTIF BK
======================================

Cakupan
- Dashboard menampilkan hanya kelas yang ditugaskan kepada guru yang login.
- Ringkasan kelas menghitung jumlah siswa yang sudah menyelesaikan tiap dari 8 langkah.
- Matriks progres memakai kode_responden dan urut kode, bukan urutan capaian.
- Mind map/refleksi hanya ditampilkan bila status berbagi siswa aktif dan mind map final.
- Komentar guru dapat ditambah, diubah, dan dihapus selama mind map masih dibagikan.
- Komentar tampil di Ringkasan siswa.
- Lembar Lampiran 4 (observasi) dan Lampiran 2 (telaah) menyimpan aspek, skala integer 1-4, dan catatan.
- CSV memuat kode responden, status 8 langkah, dan status izin berbagi; tidak memuat nama/email.
- Panduan fasilitasi menyediakan alur 30-45 menit dan pertanyaan diskusi.

Catatan sumber instrumen
ZIP proyek yang tersedia tidak memuat berkas Lampiran 2 atau Lampiran 4.
Karena itu, halaman observasi/telaah menyediakan baris aspek yang dapat diisi
sesuai butir asli. Nama indikator, redaksi butir, dan jangkar makna angka 1-4
belum diisi otomatis agar tidak mengarang isi instrumen. Setelah dokumen lampiran
tersedia, butir dapat dimasukkan ke form/config sesuai redaksi aslinya.

File inti yang ditambah/diubah
- app/Http/Controllers/Guru/KelasController.php
- app/Http/Controllers/Guru/KomentarController.php
- app/Http/Controllers/Guru/ObservasiController.php
- app/Services/ClassMonitoringService.php
- app/Services/TeacherCommentService.php
- app/Services/ObservationService.php
- app/Policies/SchoolClassPolicy.php
- app/Policies/TeacherCommentPolicy.php
- app/Providers/AuthServiceProvider.php
- database/migrations/2026_11_29_000004_add_jenis_to_observation_sheets_table.php
- app/Models/ObservationSheet.php
- routes/mindmap-bk.php
- resources/views/dashboards/guru.blade.php
- resources/views/guru/classes/*
- resources/views/guru/observations/*
- resources/views/guru/guide.blade.php
- resources/views/layouts/guru.blade.php
- resources/views/siswa/ringkasan/show.blade.php
- app/Http/Controllers/Siswa/RingkasanController.php
- resources/css/guru-monitoring.css dan resources/css/app.css
- resources/js/guru-observasi.js dan resources/js/app.js
- tests/Unit/SchoolClassPolicyTest.php
- tests/Unit/TeacherCommentPolicyTest.php

Kueri dan privasi
- Ringkasan progres per kelas dihitung dengan satu aggregate query.
- Matriks memuat profil+satu relasi progres secara eager-load dan mengambil
  status berbagi secara batch; jumlah query tidak bertambah per siswa.
- Semua route kelas memanggil SchoolClassPolicy; akses kelas guru lain 403.
- Detail siswa mensyaratkan siswa benar-benar terdaftar pada kelas di route.
- Query detail hanya memilih mind map final yang dibagikan dan refleksi yang
  dibagikan pada mind map final.
- Komentar dibuat hanya setelah MindmapPolicy mengizinkan baca mind map.
  Ubah/hapus hanya oleh guru pembuat komentar dan selama izin map masih aktif.
- Ekspor CSV memakai kode responden dan tidak memilih nama/email.

Cara menjalankan
1. Cadangkan database mindmap_bk.
2. Salin berkas perubahan ke proyek lokal.
3. Jalankan: php artisan migrate
4. Jalankan: npm run build
5. Jalankan: php artisan optimize:clear
6. Login dengan akun guru BK.

Uji dua guru dan dua kelas
1. Buat Guru A dan Guru B.
2. Buat Kelas X-A dengan guru_id Guru A; Kelas X-B dengan guru_id Guru B.
3. Tempatkan Siswa A pada X-A dan Siswa B pada X-B.
4. Login Guru A: dashboard hanya memuat X-A; buka /guru/kelas/{id-X-B}
   secara langsung harus menghasilkan 403.
5. Login Guru B: dashboard hanya memuat X-B; buka kelas X-A harus 403.
6. Login Siswa A dan aktifkan berbagi hanya setelah mind map final serta
   refleksi selesai. Guru A dapat melihat bagian yang diaktifkan; sakelar
   yang mati tetap menghasilkan 403 pada akses langsung.
7. Guru A menambah komentar. Siswa A membuka Ringkasan dan melihat komentar.
8. Guru B mencoba mengubah/menghapus komentar Guru A: harus 403.
9. Matikan izin mind map. Guru A membuka kembali detail mind map atau mencoba
   komentar: harus 403. Refleksi mengikuti sakelar refleksi yang terpisah.
10. Isi lembar observasi dan telaah. Pastikan hasil hanya menerima angka 1-4.
11. Unduh CSV dan pastikan kolom identitas hanya berisi kode_responden.
12. Periksa tampilan pada lebar 360 px; tabel progres dapat digeser mendatar.

Catatan dependensi CSV
Composer proyek belum memuat maatwebsite/excel. Fitur rekap menggunakan
streamed CSV bawaan Laravel agar dapat berjalan tanpa menambahkan dependency.

Verifikasi kode sebelum uji manual
- Jalankan `php artisan test --filter=SchoolClassPolicyTest`.
- Jalankan `php artisan test --filter=TeacherCommentPolicyTest`.
- Jalankan `php artisan route:list --path=guru` untuk memeriksa route guru.
- Jalankan `npm run build` untuk membangun CSS dan JavaScript.

Di paket sumber yang diperiksa, folder vendor dan node_modules memang tidak
disertakan. Karena itu, pemeriksaan Artisan/PHPUnit dan build Vite perlu
dijalankan lagi pada instalasi Laragon yang memiliki dependency lokal.
