<?php

namespace Database\Seeders;

use App\Models\FeedbackTemplate;
use App\Models\Material;
use App\Models\PracticeQuestion;
use App\Models\PracticeTopic;
use App\Models\SchoolClass;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class MindMapBkSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = config('seeders.admin.password');
        $dummyPassword = config('seeders.dummy_password');

        if (! is_string($adminPassword) || trim($adminPassword) === '') {
            throw new RuntimeException(
                'SEED_ADMIN_PASSWORD belum diisi di .env. Isi password admin sebelum menjalankan seeder.'
            );
        }

        if (! is_string($dummyPassword) || trim($dummyPassword) === '') {
            throw new RuntimeException(
                'SEED_DUMMY_PASSWORD belum diisi di .env. Isi password akun guru dan siswa dummy sebelum menjalankan seeder.'
            );
        }

        DB::transaction(function () use ($adminPassword, $dummyPassword): void {
            $adminConfig = config('seeders.admin');

            $admin = User::updateOrCreate(
                ['username' => $adminConfig['username']],
                [
                    'name' => $adminConfig['name'],
                    'email' => $adminConfig['email'],
                    'password' => Hash::make($adminPassword),
                    'role' => 'admin',
                    'aktif' => true,
                ]
            );

            $guru = User::updateOrCreate(
                ['username' => 'guru.bk.contoh'],
                [
                    'name' => 'Guru BK Contoh',
                    'email' => 'guru.bk@mindmap-bk.test',
                    'password' => Hash::make($dummyPassword),
                    'role' => 'guru',
                    'aktif' => true,
                ]
            );

            $kelas = SchoolClass::updateOrCreate(
                ['nama_kelas' => 'X-Contoh-A', 'tahun_ajaran' => '2026/2027'],
                ['guru_id' => $guru->id]
            );

            foreach (range(1, 5) as $number) {
                $suffix = str_pad((string) $number, 2, '0', STR_PAD_LEFT);
                $kode = 'S' . str_pad((string) $number, 3, '0', STR_PAD_LEFT);

                $student = User::updateOrCreate(
                    ['username' => 'siswa' . $suffix],
                    [
                        'name' => 'Siswa Contoh ' . $suffix,
                        'email' => 'siswa' . $suffix . '@mindmap-bk.test',
                        'password' => Hash::make($dummyPassword),
                        'role' => 'siswa',
                        'aktif' => true,
                    ]
                );

                StudentProfile::updateOrCreate(
                    ['user_id' => $student->id],
                    ['class_id' => $kelas->id, 'kode_responden' => $kode]
                );
            }

            $materials = [
                [
                    'judul' => 'Langkah 1 â€” Tentukan topik utama',
                    'isi' => 'Pilih satu materi yang ingin kamu ringkas. Tulis topik utama di bagian tengah mind map dengan kata-kata singkat dan jelas.',
                ],
                [
                    'judul' => 'Langkah 2 â€” Pahami gagasan utama',
                    'isi' => 'Baca materi sampai selesai. Cari gagasan yang paling mewakili isi bacaan sebelum memilih rincian pendukung.',
                ],
                [
                    'judul' => 'Langkah 3 â€” Catat kata kunci',
                    'isi' => 'Pilih kata yang membawa informasi penting. Gunakan kata atau frasa pendek, bukan kalimat panjang.',
                ],
                [
                    'judul' => 'Langkah 4 â€” Kelompokkan gagasan',
                    'isi' => 'Satukan kata kunci yang membahas hal serupa. Beri nama kelompok yang mudah dipahami.',
                ],
                [
                    'judul' => 'Langkah 5 â€” Susun cabang utama',
                    'isi' => 'Buat 3 sampai 7 cabang utama dari topik pusat. Letakkan setiap kelompok pada cabang yang sesuai.',
                ],
                [
                    'judul' => 'Langkah 6 â€” Tambahkan sub-cabang',
                    'isi' => 'Tambahkan rincian pendukung pada setiap cabang utama. Pastikan tiap cabang memiliki setidaknya satu sub-cabang.',
                ],
                [
                    'judul' => 'Langkah 7 â€” Hubungkan gagasan terkait',
                    'isi' => 'Cari dua gagasan pada cabang berbeda yang saling berkaitan. Tambahkan garis hubungan jika memang membantu pemahaman.',
                ],
                [
                    'judul' => 'Langkah 8 â€” Periksa dan rapikan',
                    'isi' => 'Baca kembali mind map dari pusat ke setiap cabang. Ringkas label, periksa hubungan, lalu simpan hasilnya.',
                ],
            ];

            foreach ($materials as $index => $material) {
                Material::updateOrCreate(
                    ['tipe' => 'materi', 'urutan' => $index + 1],
                    [
                        'judul' => $material['judul'],
                        'isi' => $material['isi'],
                        'dibuat_oleh' => $admin->id,
                        'aktif' => true,
                    ]
                );
            }

            $topics = [
                [
                    'judul' => 'Pengelolaan Waktu Belajar',
                    'tingkat' => 1,
                    'teks_materi' => 'Pengelolaan waktu belajar membantu siswa membagi waktu untuk belajar, beristirahat, dan melakukan kegiatan lain. Siswa dapat membuat jadwal, menentukan tugas yang perlu didahulukan, lalu memeriksa kembali kegiatan yang sudah dilakukan. Jadwal yang baik tetap memberi ruang untuk istirahat dan dapat disesuaikan dengan kebutuhan.',
                    'questions' => [
                        [
                            'tipe' => 'topik',
                            'pertanyaan' => 'Apa gagasan utama bacaan tersebut?',
                            'opsi' => [
                                'A' => 'Jenis kegiatan di sekolah',
                                'B' => 'Pengelolaan waktu belajar',
                                'C' => 'Cara memilih alat tulis',
                                'D' => 'Kegiatan saat liburan',
                            ],
                            'kunci_jawaban' => 'B',
                            'penjelasan' => 'Bacaan membahas cara membagi dan memeriksa waktu belajar serta kegiatan lain.',
                        ],
                        [
                            'tipe' => 'kata_kunci',
                            'pertanyaan' => 'Pilih kata kunci yang paling mewakili isi bacaan.',
                            'opsi' => ['jadwal', 'didahulukan', 'beristirahat', 'memeriksa', 'kegiatan lain', 'seragam', 'liburan', 'alat tulis'],
                            'kunci_jawaban' => ['jadwal', 'didahulukan', 'beristirahat', 'memeriksa'],
                            'penjelasan' => 'Kata-kata ini merangkum penyusunan jadwal, mendahulukan tugas, memberi waktu istirahat, dan memeriksa kegiatan yang sudah dilakukan.',
                        ],
                        [
                            'tipe' => 'cabang',
                            'pertanyaan' => 'Kelompokkan kata kunci ke cabang yang sesuai.',
                            'opsi' => ['target belajar', 'tugas penting', 'waktu belajar', 'waktu istirahat', 'catatan kegiatan', 'perbaikan jadwal'],
                            'kunci_jawaban' => [
                                'Prioritas' => ['target belajar', 'tugas penting'],
                                'Jadwal' => ['waktu belajar', 'waktu istirahat'],
                                'Evaluasi' => ['catatan kegiatan', 'perbaikan jadwal'],
                            ],
                            'penjelasan' => 'Prioritas menentukan hal yang didahulukan, jadwal membagi waktu, dan evaluasi membantu perbaikan.',
                        ],
                    ],
                ],
                [
                    'judul' => 'Menjaga Konsentrasi Belajar',
                    'tingkat' => 2,
                    'teks_materi' => 'Konsentrasi membantu siswa memahami materi. Sebelum belajar, siswa dapat menyiapkan buku dan alat tulis serta memilih tempat yang cukup nyaman. Saat belajar, jauhkan gangguan yang tidak diperlukan dan kerjakan satu tugas dalam satu waktu. Jika mulai lelah, ambil jeda singkat, lalu lanjutkan kembali.',
                    'questions' => [
                        [
                            'tipe' => 'topik',
                            'pertanyaan' => 'Topik utama yang paling sesuai untuk bacaan ini adalah ...',
                            'opsi' => [
                                'A' => 'Menjaga konsentrasi belajar',
                                'B' => 'Memilih kegiatan ekstrakurikuler',
                                'C' => 'Membuat laporan perjalanan',
                                'D' => 'Menata ruang kelas untuk acara',
                            ],
                            'kunci_jawaban' => 'A',
                            'penjelasan' => 'Semua saran dalam bacaan bertujuan membantu siswa tetap berkonsentrasi saat belajar.',
                        ],
                        [
                            'tipe' => 'kata_kunci',
                            'pertanyaan' => 'Pilih kata kunci yang berkaitan langsung dengan konsentrasi belajar.',
                            'opsi' => ['buku', 'alat tulis', 'tempat', 'gangguan', 'satu tugas', 'jeda', 'seragam', 'transportasi'],
                            'kunci_jawaban' => ['buku', 'alat tulis', 'tempat', 'gangguan', 'satu tugas', 'jeda'],
                            'penjelasan' => 'Kata-kata ini merangkum persiapan, pemilihan tempat, fokus pada satu tugas, dan pengaturan jeda.',
                        ],
                        [
                            'tipe' => 'cabang',
                            'pertanyaan' => 'Kelompokkan kata kunci berdasarkan bagian kegiatan belajar.',
                            'opsi' => ['menyiapkan buku', 'memilih tempat', 'menjauhkan gangguan', 'fokus satu tugas', 'jeda singkat', 'melanjutkan belajar'],
                            'kunci_jawaban' => [
                                'Persiapan' => ['menyiapkan buku', 'memilih tempat'],
                                'Saat belajar' => ['menjauhkan gangguan', 'fokus satu tugas'],
                                'Pengaturan jeda' => ['jeda singkat', 'melanjutkan belajar'],
                            ],
                            'penjelasan' => 'Kelompokkan berdasarkan urutan: persiapan, kegiatan belajar, lalu pengaturan jeda.',
                        ],
                    ],
                ],
                [
                    'judul' => 'Strategi Menghadapi Ujian',
                    'tingkat' => 3,
                    'teks_materi' => 'Persiapan ujian dapat dimulai dengan mencatat materi yang akan dipelajari dan membaginya menjadi beberapa bagian. Siswa dapat menyusun jadwal pengulangan, mencoba latihan soal, dan menandai bagian yang masih perlu dipahami. Menjelang ujian, siapkan perlengkapan, tidur cukup, dan baca petunjuk soal dengan teliti.',
                    'questions' => [
                        [
                            'tipe' => 'topik',
                            'pertanyaan' => 'Gagasan utama bacaan tersebut adalah ...',
                            'opsi' => [
                                'A' => 'Peraturan kegiatan olahraga',
                                'B' => 'Strategi menghadapi ujian',
                                'C' => 'Cara membuat kerajinan',
                                'D' => 'Kegiatan setelah pulang sekolah',
                            ],
                            'kunci_jawaban' => 'B',
                            'penjelasan' => 'Bacaan memuat langkah mengatur materi, latihan, dan persiapan sebelum ujian.',
                        ],
                        [
                            'tipe' => 'kata_kunci',
                            'pertanyaan' => 'Pilih kata kunci yang menggambarkan persiapan ujian.',
                            'opsi' => ['materi', 'jadwal pengulangan', 'latihan soal', 'perlengkapan', 'pertandingan', 'piknik', 'dekorasi', 'koleksi'],
                            'kunci_jawaban' => ['materi', 'jadwal pengulangan', 'latihan soal', 'perlengkapan'],
                            'penjelasan' => 'Kata-kata tersebut merangkum kegiatan utama sebelum mengikuti ujian.',
                        ],
                        [
                            'tipe' => 'cabang',
                            'pertanyaan' => 'Susun kata kunci ke dalam kelompok persiapan ujian.',
                            'opsi' => ['mencatat materi', 'membagi materi', 'mengulang pelajaran', 'mengerjakan latihan', 'menyiapkan alat tulis', 'membaca petunjuk soal'],
                            'kunci_jawaban' => [
                                'Rencana belajar' => ['mencatat materi', 'membagi materi'],
                                'Latihan dan tinjauan' => ['mengulang pelajaran', 'mengerjakan latihan'],
                                'Hari ujian' => ['menyiapkan alat tulis', 'membaca petunjuk soal'],
                            ],
                            'penjelasan' => 'Kelompokkan berdasarkan rencana belajar, latihan, dan hal yang dilakukan pada hari ujian.',
                        ],
                    ],
                ],
            ];

            foreach ($topics as $topicData) {
                $topic = PracticeTopic::updateOrCreate(
                    ['judul' => $topicData['judul']],
                    [
                        'teks_materi' => $topicData['teks_materi'],
                        'tingkat' => $topicData['tingkat'],
                        'pembuat_id' => $guru->id,
                        'aktif' => true,
                    ]
                );

                foreach ($topicData['questions'] as $index => $questionData) {
                    PracticeQuestion::updateOrCreate(
                        [
                            'topic_id' => $topic->id,
                            'tipe' => $questionData['tipe'],
                            'pertanyaan' => $questionData['pertanyaan'],
                        ],
                        [
                            'opsi' => $questionData['opsi'],
                            'kunci_jawaban' => $questionData['kunci_jawaban'],
                            'penjelasan' => $questionData['penjelasan'],
                            'urutan' => $index + 1,
                        ]
                    );
                }
            }

            $feedbacks = [
                1 => 'Tulis topik utama di pusat, singkat saja.',
                2 => 'Coba kelompokkan menjadi 3 sampai 7 cabang utama.',
                3 => 'Cabang {cabang} belum punya detail pendukung.',
                4 => 'Node {node} bisa diringkas menjadi kata kunci.',
                5 => 'Ada dua node bernama {node}, coba gabungkan atau bedakan.',
                6 => 'Coba hubungkan dua gagasan yang berkaitan.',
                7 => 'Beberapa kata kunci latihanmu belum masuk.',
                8 => 'Node {node} belum terhubung ke cabang mana pun.',
            ];

            foreach ($feedbacks as $number => $message) {
                FeedbackTemplate::updateOrCreate(
                    ['aturan_no' => $number],
                    ['pesan' => $message, 'aktif' => true]
                );
            }
        });
    }
}
