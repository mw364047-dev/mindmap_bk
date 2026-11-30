<?php

namespace Database\Seeders;

use App\Models\Material;
use Illuminate\Database\Seeder;

class StudentLearningExampleSeeder extends Seeder
{
    public function run(): void
    {
        // Jangan menimpa contoh yang sudah tersedia atau diedit oleh admin.
        $material = Material::query()
            ->where('tipe', 'contoh')
            ->where('aktif', true)
            ->orderBy('urutan')
            ->first();

        if ($material?->data_json) {
            return;
        }

        if (! $material) {
            $material = new Material([
                'tipe' => 'contoh',
                'urutan' => ((int) Material::query()->where('tipe', 'contoh')->max('urutan')) + 1,
                'dibuat_oleh' => null,
                'aktif' => true,
            ]);
        }

        $material->fill([
                'judul' => 'Pengelolaan Waktu Belajar',
                'isi' => '<p>Contoh ini menunjukkan cara membagi waktu belajar, kegiatan lain, dan istirahat. Mulai dari topik utama, lalu perhatikan lima cabang yang membantu menyusun kebiasaan belajar.</p>',
                'data_json' => [
                    'meta' => [
                        'name' => 'Pengelolaan Waktu Belajar',
                        'author' => 'Mind Map Interaktif BK',
                        'version' => '1.0',
                    ],
                    'format' => 'node_tree',
                    'data' => [
                        'id' => 'pengelolaan-waktu',
                        'topic' => 'Pengelolaan Waktu Belajar',
                        'expanded' => true,
                        'children' => [
                            [
                                'id' => 'jadwal',
                                'topic' => 'Menyusun jadwal',
                                'data' => ['description' => 'Catat kegiatan sekolah, waktu belajar, dan waktu istirahat dalam jadwal yang realistis.'],
                                'children' => [
                                    ['id' => 'daftar-kegiatan', 'topic' => 'Daftar kegiatan'],
                                    ['id' => 'waktu-belajar', 'topic' => 'Waktu belajar'],
                                ],
                            ],
                            [
                                'id' => 'prioritas',
                                'topic' => 'Menentukan prioritas',
                                'data' => ['description' => 'Dahulukan tugas yang penting atau memiliki batas waktu lebih dekat.'],
                                'children' => [
                                    ['id' => 'tugas-penting', 'topic' => 'Tugas penting'],
                                    ['id' => 'batas-waktu', 'topic' => 'Batas waktu'],
                                ],
                            ],
                            [
                                'id' => 'fokus',
                                'topic' => 'Menjaga fokus',
                                'data' => ['description' => 'Kerjakan satu tugas pada satu waktu dan kurangi hal yang mengganggu perhatian.'],
                                'children' => [
                                    ['id' => 'satu-tugas', 'topic' => 'Satu tugas'],
                                    ['id' => 'kurangi-gangguan', 'topic' => 'Kurangi gangguan'],
                                ],
                            ],
                            [
                                'id' => 'istirahat',
                                'topic' => 'Memberi waktu istirahat',
                                'data' => ['description' => 'Sediakan jeda agar tubuh dan pikiran tetap siap untuk belajar.'],
                                'children' => [
                                    ['id' => 'jeda', 'topic' => 'Jeda singkat'],
                                    ['id' => 'tidur-cukup', 'topic' => 'Tidur cukup'],
                                ],
                            ],
                            [
                                'id' => 'evaluasi',
                                'topic' => 'Memeriksa kegiatan',
                                'data' => ['description' => 'Lihat kegiatan yang sudah dilakukan, lalu sesuaikan jadwal jika ada perubahan.'],
                                'children' => [
                                    ['id' => 'cek-harian', 'topic' => 'Cek harian'],
                                    ['id' => 'sesuaikan', 'topic' => 'Sesuaikan jadwal'],
                                ],
                            ],
                        ],
                    ],
                ],
            ]);

        $material->save();
    }
}
