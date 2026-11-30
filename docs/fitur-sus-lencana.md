# Angket SUS, lencana, dan rekap

## Alur siswa

- Angket tersedia setelah langkah Ringkasan selesai.
- Satu akun hanya memiliki satu baris `sus_responses` (unique pada `user_id`).
- Siswa dapat memperbarui sepuluh jawaban sampai batas waktu global yang diatur admin.
- Jika admin mengosongkan batas waktu, pengisian dan perubahan tetap terbuka.
- Skor dihitung di server dan tidak dikirim ke halaman siswa.

## Pernyataan dan skala

Angket memakai 10 pernyataan SUS Bahasa Indonesia dan skala 1 sampai 5:
1. Saya pikir saya akan sering menggunakan sistem ini.
2. Sistem ini terasa terlalu rumit tanpa perlu.
3. Sistem ini mudah digunakan.
4. Saya membutuhkan bantuan orang yang paham teknis untuk menggunakan sistem ini.
5. Fungsi-fungsi pada sistem ini terintegrasi dengan baik.
6. Terdapat terlalu banyak ketidakkonsistenan pada sistem ini.
7. Kebanyakan orang akan cepat belajar menggunakan sistem ini.
8. Sistem ini sangat merepotkan untuk digunakan.
9. Saya merasa sangat percaya diri saat menggunakan sistem ini.
10. Saya perlu mempelajari banyak hal sebelum dapat menggunakan sistem ini.

## Perhitungan

- Butir ganjil: jawaban dikurangi 1.
- Butir genap: 5 dikurangi jawaban.
- Jumlah seluruh kontribusi dikalikan 2,5.
- Skor berada pada rentang 0 sampai 100. Kolom `skor_total` disimpan sebagai `DECIMAL(5,1)` agar nilai berakhiran 0,5 tidak hilang.

## Lencana

- `langkah_selesai_{kunci_langkah}` diberikan sekali untuk setiap delapan langkah.
- `mind_map_pertama` diberikan saat siswa memfinalisasi mind map pertamanya.
- Dashboard juga menyelaraskan lencana dari progres dan mind map final yang sudah ada sebelum fitur ini dipasang.

## Rekap dan privasi

- Guru hanya melihat agregat kelas yang memiliki `guru_id` sama dengan akun guru.
- Admin melihat agregat seluruh kelas.
- Rekap menampilkan jumlah respons, rata-rata, dan lima rentang distribusi skor.
- CSV berisi rekap keseluruhan dan rekap per kelas; tidak ada data per responden.

## Batas waktu admin

Admin membuka menu **Rekap SUS**, mengisi tanggal dan waktu, lalu menyimpan. Setelah waktu tersebut terlewati, endpoint siswa menolak pengiriman maupun perubahan. Mengosongkan kolom akan membuka pengisian kembali.

## Pengujian manual skor

| Set | Jawaban q1–q10 | Kontribusi ganjil | Kontribusi genap | Skor SUS |
|---|---|---:|---:|---:|
| A | 3,3,3,3,3,3,3,3,3,3 | 10 | 10 | 50,0 |
| B | 5,1,5,1,5,1,5,1,5,1 | 20 | 20 | 100,0 |
| C | 3,2,4,1,5,2,4,3,5,1 | 16 | 16 | 80,0 |

Unit test: `php artisan test --filter=SusScoreServiceTest`.
