# Pengamanan dan pengujian hak akses

## Database pengujian wajib terpisah

Suite Feature Test memakai MySQL `mindmap_bk_test`. `phpunit.xml` memaksa
`DB_CONNECTION=mysql` dan `DB_DATABASE=mindmap_bk_test`; `tests/CreatesApplication.php`
memiliki guard yang menghentikan test jika konfigurasi tersebut berubah. Ini mencegah
`RefreshDatabase` menjalankan migrasi atau membersihkan database pengembangan `mindmap_bk`.

Buat database sekali melalui phpMyAdmin atau SQL:

```sql
CREATE DATABASE mindmap_bk_test
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

Kredensial host, pengguna, dan kata sandi diambil dari `.env` lokal. Bila kredensial
pengujian berbeda, sediakan `.env.testing` lokal yang tidak dikomit. Jangan memakai akun
produksi untuk pengujian.

## Jalankan suite

Dari root proyek:

```powershell
php artisan test
```

Untuk pengujian tertentu:

```powershell
php artisan test --filter=RoleAccessMatrixTest
php artisan test --filter=SecurityControlsTest
```

`RefreshDatabase` hanya bekerja pada `mindmap_bk_test`. Factory `UserFactory` yang sudah
tersedia digunakan untuk membuat aktor peran; kelas, profil siswa, mind map, dan refleksi
uji dibuat dengan model yang sudah ada. Test tidak menjalankan `DatabaseSeeder`, sehingga
hasilnya tidak bergantung pada data contoh atau password seed produksi.

## Cakupan

- Semua route yang memiliki middleware `role:siswa`, `role:guru`, atau `role:admin`
  dicoba oleh dua peran yang tidak berhak. Pada route yang terdaftar saat ini, test menjalankan
  196 kombinasi lintas peran (27 route siswa, 27 route guru, dan 44 route admin). Test memilih
  setiap method HTTP dan mengganti parameter route dengan nilai uji; model binding dinonaktifkan
  hanya pada test matriks agar middleware role teruji pada semua route sebelum controller dijalankan.
- Kepemilikan diuji secara terpisah dengan model binding aktif: siswa A tidak dapat
  membuka mind map/refleksi siswa B.
- Guru tidak dapat membuka kelas yang ditugaskan kepada guru lain. Guru yang ditugaskan pada
  kelas siswa tetap ditolak untuk mind map/refleksi yang belum dibagikan, termasuk ketika
  mencoba mengirim komentar pada mind map tersebut.
- Admin ditolak ketika membuka route baca mind map siswa.
- Akun yang dinonaktifkan setelah login ditolak pada route area peran.
- Pengujian keamanan memeriksa header dasar, 42 form mutasi saat ini memiliki `@csrf`,
  tidak ada URI web yang dikecualikan dari CSRF, password di-hash oleh cast model,
  rate limit login, contoh `.env` menonaktifkan debug, escaping Blade, dan pola query mentah.

## Batasan yang diketahui

- Dokumen PRD Bagian 7 tidak ada di paket proyek yang tersedia. Matriks dijalankan terhadap
  semua route aplikasi yang saat ini memiliki middleware `role:*` dan terhadap kasus akses data
  spesifik yang disebutkan dalam permintaan. Nama/nomor butir PRD belum dapat dicocokkan.

- Route matrix menguji middleware peran di seluruh route. Itu bukan pengganti pengujian
  validasi bisnis masing-masing controller; tes kepemilikan dan izin berbagi menguji
  batas data yang secara khusus diminta.
- Blade menggunakan raw output hanya pada lima view yang sudah diaudit: HTML materi
  disanitasi oleh `HtmlSanitizer`, contoh materi disanitasi langsung, teks bacaan memakai
  `e()` sebelum `nl2br`, dan konfigurasi kanvas memakai seluruh flag `JSON_HEX_*`.
- Ekspresi SQL mentah di service terbatas pada agregat konstan `SusReportService` dan
  `ClassMonitoringService`. Nilai dari request tetap menggunakan query builder/binding.
  Pernyataan SQL pada migration adalah DDL/konversi skema statis.
- Middleware header tidak menambahkan Content Security Policy karena editor mind map
  masih memerlukan skrip inline; CSP perlu dirancang dengan nonce/hash pada pekerjaan
  terpisah agar tidak merusak editor.

## Perubahan keamanan

- `RoleMiddleware` kini memeriksa `aktif` selain peran, sehingga sesi yang masih hidup
  tidak mempertahankan akses setelah akun dinonaktifkan.
- `SecurityHeaders` menambahkan `X-Content-Type-Options`, `X-Frame-Options`,
  `Referrer-Policy`, `Permissions-Policy`, dan `X-Permitted-Cross-Domain-Policies`.
  HSTS hanya ditambahkan ketika request memakai HTTPS.
- `.env.example` memakai `APP_DEBUG=false` untuk konfigurasi aman.
- `phpunit.xml` mengarahkan pengujian ke database terpisah dan memakai konfigurasi
  source PHPUnit 10.
