<?php

namespace Tests\Unit;

use App\Models\PracticeQuestion;
use App\Services\PracticeService;
use PHPUnit\Framework\TestCase;

class PracticeServiceTest extends TestCase
{
    private PracticeService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PracticeService();
    }

    public function test_topik_answer_uses_scalar_json_key_and_can_be_retried(): void
    {
        $question = new PracticeQuestion();
        $question->setAttribute('tipe', 'topik');
        $question->setAttribute('opsi', [
            'A' => 'Kegiatan sekolah',
            'B' => 'Pengelolaan waktu belajar',
            'C' => 'Perlengkapan belajar',
            'D' => 'Kegiatan liburan',
        ]);
        $question->setAttribute('kunci_jawaban', 'B');
        $question->setAttribute('penjelasan', 'Bacaan membahas cara mengatur waktu belajar.');

        self::assertSame([], $this->service->readinessIssues($question));
        self::assertTrue($this->service->topikIsCorrect($question, 'B'));
        self::assertFalse($this->service->topikIsCorrect($question, 'A'));
    }

    public function test_keyword_count_is_based_on_reference_words(): void
    {
        $question = new PracticeQuestion();
        $question->setAttribute('tipe', 'kata_kunci');
        $question->setAttribute('opsi', ['jadwal', 'prioritas', 'istirahat', 'kantin']);
        $question->setAttribute('kunci_jawaban', ['jadwal', 'prioritas', 'istirahat']);
        $topic = new \App\Models\PracticeTopic();
        $topic->setAttribute('teks_materi', 'Siswa menyusun jadwal, menentukan prioritas, lalu mengambil waktu istirahat.');
        $question->setRelation('topic', $topic);

        self::assertSame([], $this->service->readinessIssues($question));
        self::assertSame(
            ['selected' => ['jadwal', 'kantin'], 'found' => 1, 'total' => 3],
            $this->service->evaluateKeywords($question, ['jadwal', 'kantin'])
        );
    }

    public function test_branch_comparison_ignores_word_order_and_accepts_alternative_layout(): void
    {
        $question = new PracticeQuestion();
        $question->setAttribute('tipe', 'cabang');
        $question->setAttribute('opsi', ['target', 'tugas', 'waktu', 'jeda']);
        $question->setAttribute('kunci_jawaban', [
            ['Prioritas' => ['target', 'tugas'], 'Jadwal' => ['waktu', 'jeda']],
            ['Rencana' => ['target', 'tugas'], 'Pembagian waktu' => ['waktu', 'jeda']],
        ]);

        self::assertSame([], $this->service->readinessIssues($question));
        $result = $this->service->evaluateBranches($question, [
            'Rencana' => ['tugas', 'target'],
            'Pembagian waktu' => ['jeda', 'waktu'],
        ]);

        self::assertTrue($result['complete']);
        self::assertSame(2, $result['matched']);
        self::assertSame(2, $result['total']);
    }

    public function test_empty_reference_json_is_not_ready(): void
    {
        $question = new PracticeQuestion();
        $question->setAttribute('tipe', 'kata_kunci');
        $question->setAttribute('opsi', ['jadwal']);
        $question->setAttribute('kunci_jawaban', []);

        self::assertNotSame([], $this->service->readinessIssues($question));
    }

    public function test_keyword_readiness_requires_reference_phrase_in_passage(): void
    {
        $question = new PracticeQuestion();
        $question->setAttribute('tipe', 'kata_kunci');
        $question->setAttribute('opsi', ['jadwal', 'prioritas']);
        $question->setAttribute('kunci_jawaban', ['prioritas']);
        $topic = new \App\Models\PracticeTopic();
        $topic->setAttribute('teks_materi', 'Siswa menyusun jadwal belajar.');
        $question->setRelation('topic', $topic);

        self::assertNotSame([], $this->service->readinessIssues($question));
    }
}
