<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Koreksi kata acuan yang sebelumnya tidak tertulis persis dalam bacaan. */
    private array $corrections = [
        [
            'topic' => 'Pengelolaan Waktu Belajar',
            'question' => 'Pilih kata kunci yang paling mewakili isi bacaan.',
            'old_options' => ['jadwal', 'prioritas', 'istirahat', 'evaluasi', 'seragam', 'liburan', 'alat tulis', 'kantin'],
            'new_options' => ['jadwal', 'didahulukan', 'beristirahat', 'memeriksa', 'kegiatan lain', 'seragam', 'liburan', 'alat tulis'],
            'old_keys' => ['jadwal', 'prioritas', 'istirahat', 'evaluasi'],
            'new_keys' => ['jadwal', 'didahulukan', 'beristirahat', 'memeriksa'],
            'old_explanation' => 'Kata-kata tersebut mewakili kegiatan utama dalam mengelola waktu belajar.',
            'new_explanation' => 'Kata-kata ini merangkum penyusunan jadwal, mendahulukan tugas, memberi waktu istirahat, dan memeriksa kegiatan yang sudah dilakukan.',
        ],
        [
            'topic' => 'Menjaga Konsentrasi Belajar',
            'question' => 'Pilih kata kunci yang berkaitan langsung dengan konsentrasi belajar.',
            'old_options' => ['tempat nyaman', 'alat belajar', 'gangguan', 'jeda', 'seragam', 'transportasi', 'hobi', 'cuaca'],
            'new_options' => ['buku', 'alat tulis', 'tempat', 'gangguan', 'satu tugas', 'jeda', 'seragam', 'transportasi'],
            'old_keys' => ['tempat nyaman', 'alat belajar', 'gangguan', 'jeda'],
            'new_keys' => ['buku', 'alat tulis', 'tempat', 'gangguan', 'satu tugas', 'jeda'],
            'old_explanation' => 'Kata kunci tersebut menunjukkan persiapan, pengaturan lingkungan, dan jeda belajar.',
            'new_explanation' => 'Kata-kata ini merangkum persiapan, pemilihan tempat, fokus pada satu tugas, dan pengaturan jeda.',
        ],
    ];

    public function up(): void
    {
        foreach ($this->corrections as $correction) {
            $question = $this->findDemoQuestion($correction);
            if (! $question) {
                continue;
            }

            $options = json_decode((string) $question->opsi, true);
            $keys = json_decode((string) $question->kunci_jawaban, true);

            // Jangan menimpa soal bila guru sudah mengubah pilihan, kunci, atau penjelasan.
            if ($options !== $correction['old_options']
                || $keys !== $correction['old_keys']
                || $question->penjelasan !== $correction['old_explanation']) {
                continue;
            }

            DB::table('practice_questions')->where('id', $question->id)->update([
                'opsi' => json_encode($correction['new_options'], JSON_UNESCAPED_UNICODE),
                'kunci_jawaban' => json_encode($correction['new_keys'], JSON_UNESCAPED_UNICODE),
                'penjelasan' => $correction['new_explanation'],
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        foreach ($this->corrections as $correction) {
            $question = $this->findDemoQuestion($correction);
            if (! $question) {
                continue;
            }

            if (json_decode((string) $question->opsi, true) !== $correction['new_options']
                || json_decode((string) $question->kunci_jawaban, true) !== $correction['new_keys']
                || $question->penjelasan !== $correction['new_explanation']) {
                continue;
            }

            DB::table('practice_questions')->where('id', $question->id)->update([
                'opsi' => json_encode($correction['old_options'], JSON_UNESCAPED_UNICODE),
                'kunci_jawaban' => json_encode($correction['old_keys'], JSON_UNESCAPED_UNICODE),
                'penjelasan' => $correction['old_explanation'],
                'updated_at' => now(),
            ]);
        }
    }

    private function findDemoQuestion(array $correction): ?object
    {
        $topicId = DB::table('practice_topics')
            ->where('judul', $correction['topic'])
            ->value('id');

        if (! $topicId) {
            return null;
        }

        return DB::table('practice_questions')
            ->where('topic_id', $topicId)
            ->where('tipe', 'kata_kunci')
            ->where('pertanyaan', $correction['question'])
            ->first();
    }
};
