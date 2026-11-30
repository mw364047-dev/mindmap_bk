# Audit Tampilan — Blok B dan WCAG 2.1 AA

Tanggal: 29 November 2026  
Cakupan: halaman login, persetujuan, dashboard siswa/guru/admin, materi, contoh, tiga tahap latihan, editor kanvas, ringkasan, pemantauan progres kelas, serta komponen bersama.  
Figma: belum ada tautan/frame yang diberikan; implementasi mengikuti design brief Blok B, bukan klaim pixel-perfect terhadap Figma.

## Ringkasan hasil

Perbaikan dilakukan melalui design token, komponen bersama, dan stylesheet modul yang sudah dipakai aplikasi. Tidak ada perubahan controller, route, migration, database, atau aturan bisnis. JavaScript hanya disentuh untuk presentasi ikon SVG dan pemetaan warna visual mind map; alur penyimpanan dan evaluasi tidak diubah.

Audit statis pada stylesheet dan Blade tidak menemukan:

- gradien latar/tombol, glassmorphism, atau blur shadow;
- pilihan font Inter, Roboto, Arial, atau Figtree pada stylesheet aplikasi;
- emoji sebagai ikon di Blade/JavaScript;
- ukuran `font-size` CSS tetap di bawah 16 px;
- teks dummy seperti Lorem ipsum atau John Doe;
- layar utama yang seluruh kontennya diratakan ke tengah.

Teks contoh dalam atribut `placeholder` adalah petunjuk input yang fungsional (misalnya `Contoh: X-1`), bukan teks dummy. Empty state seperti “Materi belum tersedia” dan “Kata kunci belum tersedia” dipertahankan karena menjelaskan keadaan data secara spesifik.

## Temuan per halaman

| Halaman | Temuan awal | Perbaikan | Status audit statis |
|---|---|---|---|
| Login | Helper/metadata kecil; fokus input dan link perlu terlihat jelas; font WOFF2 sebelumnya direferensikan sebagai path runtime sehingga Vite tidak dapat memprosesnya. | Ukuran teks minimum CSS 16 px; fokus memakai outline stabilo 3 px dengan ring tinta; font dipindahkan ke `resources/fonts` dan direferensikan melalui URL relatif Vite. Input dan tombol minimal 44 px (field login 48 px). | Tidak ditemukan pelanggaran statis yang tersisa. Render font perlu dikonfirmasi setelah build lokal. |
| Persetujuan/consent | Konten persetujuan perlu dibaca sebagai bagian teks, tidak menjadi kumpulan kartu/ikon; checkbox dan aksi harus mudah dipilih keyboard/touch. | Struktur teks dikelompokkan dengan heading; checkbox row dan tombol minimal 44 px; fokus mengikuti ring global; isi tetap rata kiri. | Lulus inspeksi Blade/CSS. |
| Dashboard siswa | Indikator progres sebelumnya menggunakan stabilo sebagai fill pada latar kertas-2 (kontras sekitar 1,30:1). Beberapa teks kecil di modul siswa. | Fill progress menjadi teal primer; teks kecil dinaikkan ke 16 px; status selesai memakai ikon SVG dan teks. Tata letak mobile menumpuk kolom. | Kontras progress diperbaiki; breakpoint mobile tersedia. |
| Materi | Teks materi harus terbaca panjang dan konten HTML tidak boleh mengambil alih tampilan. | Lebar paragraf dibatasi sekitar 70ch; teks minimum 16 px; konten berasal dari `HtmlSanitizer` sebelum ditampilkan; empty state tetap spesifik. | Lulus inspeksi statis; konten aktual bergantung isi database. |
| Contoh mind map | Tema `orange` bawaan jsMind dapat mengabaikan palet Blok B; teks bantuan kecil. | Tema oranye dihapus dari konfigurasi tampilan; node memakai warna token melalui CSS, termasuk node pusat; teks bantuan minimum 16 px. | Lulus inspeksi statis; perlu cek render jsMind di browser. |
| Latihan 1 — memilih jawaban | Label opsi dan petunjuk; radio perlu area sentuh yang cukup dan status terpilih tidak hanya mengandalkan warna. | Opsi mempunyai tinggi minimum 54 px, radio terlihat, status terpilih mempertahankan teks/outline dan latar stabilo dengan teks tinta; fokus global. | Target sentuh memenuhi 44 px pada komponen opsi. |
| Latihan 2 — memilih kata kunci | Token kata kunci merupakan kontrol kecil dan helper text sebelumnya berada di bawah 16 px. | Token minimum 44 px; teks 16 px; selected state tetap memakai garis dan bobot teks selain warna; keyboard focus terlihat. | Lulus inspeksi statis. |
| Latihan 3 — mengelompokkan cabang | Kontrol pemindahan/penataan cabang harus tetap dapat dioperasikan tanpa pointer dan tidak kehilangan ukuran di layar kecil. | Handle/kontrol cabang minimum 44 px; tata letak grup menjadi satu kolom pada viewport sempit; label tetap ada dan fokus terlihat. | Lulus inspeksi statis; uji drag/touch perlu dilakukan di browser. |
| Editor kanvas | Ikon zoom memakai karakter `+`/`−`; beberapa warna cabang stabilo/aksen tidak memenuhi kontras bila dibaca sebagai garis; kanvas menggunakan `outline:none`. | Tombol zoom memakai komponen SVG Lucide; warna garis cabang memakai token gelap; host/frame kanvas menampilkan fokus 3 px + ring tinta; toolbar membungkus pada lebar kecil dan panel samping ditumpuk. | Lulus pemeriksaan kode; gesture/pan dan ukuran aktual perlu diuji di browser. |
| Ringkasan | Warna cabang mind map perlu konsisten; switch berbagi perlu fokus keyboard jelas; label kecil. | Cabang menggunakan token garis dengan kontras lebih tinggi; switch memiliki ring fokus; label minimum 16 px; tata letak berkolom menjadi satu kolom pada layar kecil. | Lulus inspeksi statis. |
| Dashboard guru | Metadata kecil dan struktur daftar perlu tetap terbaca tanpa mengandalkan warna untuk status berbagi. | Metadata dinaikkan ke 16 px; status menggunakan teks dan ikon; layout responsif; navigasi menggunakan struktur daftar. | Lulus inspeksi statis. |
| Tabel progres kelas | Tabel lebih lebar daripada viewport ponsel; status harus mempunyai label, bukan warna saja. | Tabel berada dalam region horizontal-scroll berlabel dan dapat difokuskan dengan keyboard; catatan menginstruksikan pengguna menggeser tabel; status “selesai/belum” disertai teks/ikon, tidak memakai peringkat/skor. | Overflow tabel dibatasi pada region tabel, bukan halaman. Perlu uji sentuh/keyboard nyata. |
| Panel admin | Dashboard lama menampilkan copy placeholder tentang fitur pengelolaan akun yang sebenarnya sudah tersedia; simbol panah teks pada tindakan; beberapa filter kolom tidak muat di layar sempit. | Dashboard diganti tautan kerja yang benar-benar tersedia dan dikelompokkan per tugas; panah menjadi SVG; stylesheet admin-management diimpor; filter menjadi satu kolom pada layar kecil. | Placeholder generik yang ditemukan sudah dihapus. |

## Design token dan kontras

Token dasar tetap dipertahankan. Warna aksen/stabilo/sukses/info asli tidak dipakai sebagai teks kecil jika tidak lolos ambang kontras. Ditambahkan varian untuk teks/garis:

| Token | Nilai | Rasio pada kertas `#F7F3EA` | Rasio pada kertas-2 `#EFE8D8` | Penggunaan |
|---|---:|---:|---:|---|
| `--tinta` | `#1D2B2A` | 13,25:1 | 12,02:1 | Teks utama |
| `--tinta-lembut` | `#4A5B59` | 6,47:1 | 5,87:1 | Teks sekunder |
| `--primer` | `#0F5C57` | 7,05:1 | 6,40:1 | Link/teks primer |
| `--aksen-teks` | `#963B18` | 6,46:1 | 5,86:1 | Teks aksen |
| `--aksen-garis` | `#B3481F` | 4,91:1 | 4,45:1 | Garis/penanda non-teks |
| `--sukses-teks` | `#205735` | 7,66:1 | 6,95:1 | Teks sukses |
| `--info-teks` | `#205775` | 7,07:1 | 6,42:1 | Teks informasi |
| `--stabilo-garis` | `#806200` | 5,17:1 | 4,69:1 | Garis cabang/penanda |

Warna dasar `--aksen` (`#D9622B`) dan `--stabilo` (`#F2C94C`) tidak memenuhi 4,5:1 sebagai teks biasa di atas warna kertas (masing-masing sekitar 3,31:1 dan 1,43:1). Keduanya tetap dipakai sebagai aksen latar/penanda bersama teks tinta gelap, bukan sebagai teks kecil. Fokus memakai outline stabilo 3 px dengan offset 2 px dan ring luar tinta agar terlihat di atas latar terang.

Tombol primer memakai teks putih di atas teal primer (7,81:1). Badge sukses/info memakai warna teks gelap dan latar lembut; status tidak disampaikan melalui warna saja.

## Responsivitas, sentuh, gerak, ikon

- Ukuran teks CSS tetap minimum 16 px; paragraf utama memakai lebar sekitar 70ch.
- Tombol, input, pagination, opsi latihan, token kata kunci, dan kontrol utama mempunyai tinggi/lebar target minimal 44 px (beberapa opsi lebih tinggi).
- Layout siswa, guru, dan admin memiliki breakpoint mobile; tabel menggunakan scroll region internal; kanvas memiliki area pan/scroll internal.
- Transisi yang ditemukan menggunakan 150 ms; tidak ditemukan deklarasi animasi dekoratif. `prefers-reduced-motion: reduce` menonaktifkan transisi/animasi dan smooth scroll.
- Ikon UI memakai komponen SVG `x-ui.icon`/Lucide dengan stroke yang konsisten. Karakter panah/centang pada kontrol diganti ikon SVG.

## Berkas yang diubah/dibuat

### CSS
- `resources/css/app.css`
- `resources/css/admin-content.css`
- `resources/css/admin-management.css`
- `resources/css/guru-monitoring.css`
- `resources/css/guru-practice.css`
- `resources/css/mindmap-auth.css`
- `resources/css/mindmap-canvas.css`
- `resources/css/siswa-learning.css`
- `resources/css/siswa-practice.css`
- `resources/css/student-reflection.css`
- `resources/css/sus.css`

### Blade
- `resources/views/dashboards/admin.blade.php`
- `resources/views/welcome.blade.php`
- `resources/views/components/ui/icon.blade.php`
- `resources/views/components/auth-session-status.blade.php`
- `resources/views/admin/materials/index.blade.php`
- `resources/views/siswa/latihan/show.blade.php`
- `resources/views/siswa/mindmap/editor.blade.php`
- `resources/views/siswa/contoh/show.blade.php`

### JavaScript dan font
- `resources/js/mindmap/canvas.js`
- `resources/js/mindmap/feedback.js`
- `resources/fonts/AtkinsonHyperlegible-Regular.woff2`
- `resources/fonts/AtkinsonHyperlegible-Bold.woff2`
- `resources/fonts/Fraunces-SemiBold.woff2`

File ini juga menjadi dokumentasi audit: `docs/audit-visual-wcag.md`.

## Hal yang sengaja tidak diubah

- Tidak ada controller, route, migration, skema database, atau logika bisnis yang diubah.
- Tidak ada UI baru. Dashboard admin hanya diperbaiki menjadi navigasi menuju fitur yang sudah tersedia.
- `resources/views/gaya.blade.php` adalah halaman showcase komponen/dev, bukan halaman alur siswa/guru/admin. Nilai warna di sana adalah swatch token, bukan warna UI hardcode.
- `resources/views/exports/mindmap-pdf.blade.php` adalah layout cetak PDF dan memakai satuan point untuk hasil cetak; tidak dihitung sebagai body text layar aplikasi dalam batas 16 px.

## Validasi yang dilakukan di lingkungan kerja

| Pemeriksaan | Hasil |
|---|---|
| Scan gradien, blur, font terlarang | Tidak ditemukan pada stylesheet aplikasi |
| Scan emoji sebagai ikon | Tidak ditemukan pada Blade/JS |
| Scan fixed CSS font-size di bawah 16 px | Tidak ditemukan pada stylesheet |
| Scan teks dummy | Tidak ditemukan; placeholder yang tersisa adalah petunjuk field yang fungsional |
| Pemeriksaan rasio kontras token | Dihitung dan varian kontras ditambahkan |
| `node --check` canvas.js dan feedback.js | Lulus |
| Kompilasi Blade 80 view tanpa resolusi komponen | 80 berhasil, 0 gagal |
| `npm run build` | Belum tervalidasi di container ini: binary esbuild pada node_modules berasal dari Windows; `npm ci` di container Linux timeout. Jalankan `npm.cmd run build` di Laragon Windows. |
| `php artisan test` | Belum dapat dijalankan di container ini karena ekstensi PHP `dom`, `mbstring`, dan `xmlwriter` tidak tersedia. Tidak ada perubahan backend/tes pada patch ini. |
| Browser manual / Lighthouse | Belum dijalankan; perlu diuji pada aplikasi hidup di Laragon. Tidak ada skor Lighthouse yang diklaim. |

## Uji ulang di Laragon

1. Salin patch ke root proyek tanpa mengganti `.env`, `vendor`, atau `node_modules`.
2. Jalankan `npm.cmd run build`.
3. Jalankan `php artisan optimize:clear`.
4. Jalankan `php artisan test` untuk memastikan tes proyek tetap hijau.
5. Login sebagai siswa, guru, dan admin; buka seluruh halaman dalam tabel audit.
6. Uji keyboard saja: `Tab`, `Shift+Tab`, `Enter`, `Space`, tombol panah pada radio group, dan `Escape` untuk dialog; pastikan ring fokus selalu terlihat dan urutan fokus masuk akal.
7. Uji zoom browser 200% dan pastikan tidak ada konten/aksi yang hilang. Tabel dan kanvas boleh memiliki scroll internal yang jelas.
8. Atur viewport tepat 360 × 800 CSS px; pastikan body tidak overflow horizontal, teks tidak terpotong, dan target sentuh utama minimal 44 × 44 px.
9. Aktifkan `prefers-reduced-motion: reduce` melalui DevTools Rendering; pastikan animasi/transisi non-esensial berhenti dan konten tetap dapat digunakan.
10. Jalankan Lighthouse pada mode Mobile dan kategori Accessibility untuk setiap template/kelompok halaman. Target skor Accessibility minimal 90. Skor harus dikonfirmasi di browser nyata; audit statis ini tidak dapat menjamin nilai Lighthouse.

### Daftar halaman untuk uji manual

- `/login` dan halaman persetujuan siswa.
- Dashboard siswa.
- Materi dan contoh mind map.
- Tiga tahap latihan: memilih jawaban, memilih kata kunci, mengelompokkan cabang.
- Daftar mind map dan editor kanvas.
- Ringkasan/refleksi.
- Dashboard guru, detail kelas, tabel progres, detail hasil berbagi.
- Dashboard admin, pengelolaan materi, akun, kelas, dan rekap.

Rekam hasil akhir browser (viewport, zoom, keyboard, reduced motion, Lighthouse score) sebelum menyatakan seluruh halaman memenuhi WCAG 2.1 AA.
