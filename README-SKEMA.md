# Skema Database — Mind Map Interaktif BK

Paket ini ditujukan untuk **Laravel 10 + PHP 8.1+ + MySQL/MariaDB pada Laragon**. Isinya hanya migration, Eloquent model, konfigurasi dan seeder database. Paket tidak mengubah route atau view.

## Isi paket

- 18 migration tambahan: 1 untuk memperluas `users` Laravel dan 17 untuk tabel aplikasi.
- 18 model termasuk `User` dan `SchoolClass` (model untuk tabel `classes`).
- Relasi `belongsTo`, `hasMany`, dan `hasOne` serta cast kolom JSON.
- Seeder untuk 1 admin, 1 guru, 1 kelas, 5 siswa dummy, 3 topik latihan dengan 9 soal, 8 langkah materi, dan 8 template umpan balik.
- `config/seeders.php` mengambil password dari `.env`.

## Sebelum memasang

1. Buat backup proyek/database bila sudah ada data yang perlu dipertahankan.
2. Ekstrak seluruh ZIP ke folder sementara, misalnya `D:\laragon\www\mindmap-bk-database-package`.
3. Dari PowerShell pada folder hasil ekstrak, jalankan installer:

   ```powershell
   Set-ExecutionPolicy -Scope Process -ExecutionPolicy Bypass
   .\scripts\install-database-schema.ps1 -ProjectPath 'D:\laragon\www\mindmap-bk'
   ```

   Installer mencadangkan file tujuan yang akan ditimpa ke folder `database-schema-backup\<waktu>` dan menambahkan key seeder ke `.env` hanya jika key tersebut belum ada. Installer tidak menyentuh `routes` atau `resources/views`.
4. File `app/Models/User.php` dan `database/seeders/DatabaseSeeder.php` merupakan versi lengkap untuk skema ini. Bila dua file tersebut sudah berisi kode tambahan milikmu, gabungkan perubahan relasi/Seeder dari paket dengan kode lama. Salinan lama tersedia di folder backup.
5. Isi `SEED_ADMIN_PASSWORD` dan `SEED_DUMMY_PASSWORD` pada `.env` dengan password lokal. Jangan masukkan password ke Git.

Alternatifnya, isi folder `app`, `config`, dan `database` dalam ZIP dapat disalin manual ke root proyek Laravel dengan mempertahankan struktur folder. Periksa konflik file sebelum menimpa.

Contoh `.env`:

```dotenv
SEED_ADMIN_NAME="Admin Mind Map BK"
SEED_ADMIN_USERNAME=admin
SEED_ADMIN_EMAIL=admin@mindmap-bk.test
SEED_ADMIN_PASSWORD="ganti-dengan-password-lokal-yang-kuat"
SEED_DUMMY_PASSWORD="password-khusus-akun-demo"
```

Seeder sengaja berhenti dengan pesan yang jelas bila salah satu password belum diisi. Password akun admin dan akun dummy tidak ditulis langsung di kode.

## Jalankan migration dan seeder

Buka Laragon Terminal / PowerShell di root proyek:

```powershell
cd D:\laragon\www\mindmap-bk
php artisan optimize:clear
php artisan migrate:fresh --seed
php artisan migrate:status
```

> **Peringatan:** `migrate:fresh` menghapus seluruh tabel pada database yang dipilih sebelum membuatnya kembali. Pastikan `.env` benar-benar menunjuk ke database pengembangan `mindmap_bk` dan tidak ada data yang perlu dipertahankan.

Database target diharapkan memakai:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=mindmap_bk
DB_USERNAME=root
DB_PASSWORD=
```

## Uji cepat melalui Tinker

```powershell
php artisan tinker
```

Cek akun guru dan kelas yang diampu:

```php
$guru = App\Models\User::with('classesAsGuru')->where('role', 'guru')->first();
$guru->classesAsGuru->pluck('nama_kelas');
```

Cek profil dan kelas salah satu siswa:

```php
$siswa = App\Models\User::with('studentProfile.schoolClass')->where('role', 'siswa')->first();
$siswa->studentProfile->kode_responden;
$siswa->studentProfile->schoolClass->nama_kelas;
```

Cek topik beserta soal:

```php
App\Models\PracticeTopic::with('questions')->get()->map(fn ($topik) => [
    'judul' => $topik->judul,
    'jumlah_soal' => $topik->questions->count(),
]);
```

Cek materi dan template:

```php
App\Models\Material::where('tipe', 'materi')->orderBy('urutan')->pluck('judul');
App\Models\FeedbackTemplate::orderBy('aturan_no')->pluck('pesan', 'aturan_no');
```

Cek cast JSON pada mind map dan soal (mindmap belum dibuat oleh seeder):

```php
App\Models\PracticeQuestion::first()->kunci_jawaban;
```

## Relasi dan aturan penghapusan

- `classes.guru_id` → `users.id`, `ON DELETE SET NULL`.
- `student_profiles.user_id` → `users.id`, `ON DELETE CASCADE`.
- `student_profiles.class_id` → `classes.id`, `ON DELETE SET NULL`; menghapus kelas tidak menghapus akun siswa/profilnya.
- `practice_answers.user_id` dan `mindmaps.user_id` → `users.id`, `ON DELETE CASCADE`.
- `reflections.user_id` dan `reflections.mindmap_id` → masing-masing parent, `ON DELETE CASCADE`.
- Jawaban latihan, mind map, refleksi dan data anak terkait dihapus saat akun pemilik dihapus sesuai aturan FK.
- `mindmaps.data_json`, `practice_questions.opsi`, `practice_questions.kunci_jawaban`, `practice_answers.jawaban`, dan `auto_feedbacks.hasil_cek` memakai kolom JSON dan cast `array` di model terkait.

## Catatan validasi

- Laravel menjalankan migration berdasarkan timestamp nama file. Migration `users` tambahan dijalankan setelah migration bawaan Laravel membuat tabel `users`; tabel `classes` dibuat sebelum `student_profiles`.
- Seluruh kolom FK menggunakan `foreignId()` agar cocok dengan `id()` Laravel yang bertipe unsigned BIGINT.
- Kolom JSON memerlukan MySQL 5.7.8+ atau MariaDB dengan dukungan JSON. Gunakan MySQL/MariaDB yang tersedia di instalasi Laragon dan pastikan `pdo_mysql` aktif.
- Nilai `tingkat` dan `hasil` bertipe unsigned tiny integer; aturan rentang tingkat 1–3 dan hasil observasi 1–4 tetap perlu divalidasi pada Form Request/service ketika fitur form dibuat.
- Seeder hanya mengisi data dummy. Jawaban latihan, mind map, refleksi, observasi, progres, lencana, dan log tidak dibuat otomatis karena seharusnya berasal dari aktivitas pengguna/sistem.
