<?php

namespace Tests\Unit;

use App\Models\PracticeQuestion;
use App\Services\PracticeService;
use PHPUnit\Framework\TestCase;

class PracticeBranchToleranceTest extends TestCase
{
    private function question(): PracticeQuestion
    {
        $question = new PracticeQuestion();
        $question->setAttribute('tipe', 'cabang');
        $question->setAttribute('opsi', [
            'menyiapkan buku',
            'memilih tempat',
            'menjauhkan gangguan',
            'fokus satu tugas',
            'jeda singkat',
            'melanjutkan belajar',
        ]);
        $question->setAttribute('kunci_jawaban', [
            'Persiapan' => ['menyiapkan buku', 'memilih tempat'],
            'Saat belajar' => ['menjauhkan gangguan', 'fokus satu tugas'],
            'Pengaturan jeda' => ['jeda singkat', 'melanjutkan belajar'],
        ]);

        return $question;
    }

    public function test_exact_tingkat_dua_layout_is_complete(): void
    {
        $result = (new PracticeService())->evaluateBranches($this->question(), [
            'Persiapan' => ['menyiapkan buku', 'memilih tempat'],
            'Saat belajar' => ['menjauhkan gangguan', 'fokus satu tugas'],
            'Pengaturan jeda' => ['jeda singkat', 'melanjutkan belajar'],
        ]);

        self::assertTrue($result['complete']);
        self::assertSame(3, $result['matched']);
        self::assertSame(3, $result['total']);
    }

    public function test_duplicate_or_extra_placements_do_not_cancel_correct_groups(): void
    {
        $result = (new PracticeService())->evaluateBranches($this->question(), [
            'Persiapan' => ['menyiapkan buku', 'memilih tempat', 'menjauhkan gangguan'],
            'Saat belajar' => ['menjauhkan gangguan', 'fokus satu tugas', 'jeda singkat'],
            'Pengaturan jeda' => ['jeda singkat', 'melanjutkan belajar', 'memilih tempat'],
        ]);

        self::assertTrue($result['complete']);
        self::assertSame(3, $result['matched']);
        self::assertSame(['sesuai', 'sesuai', 'sesuai'], array_column($result['details'], 'status'));
    }

    public function test_a_missing_reference_word_keeps_one_group_incomplete(): void
    {
        $result = (new PracticeService())->evaluateBranches($this->question(), [
            'Persiapan' => ['menyiapkan buku', 'memilih tempat'],
            'Saat belajar' => ['menjauhkan gangguan'],
            'Pengaturan jeda' => ['jeda singkat', 'melanjutkan belajar'],
        ]);

        self::assertFalse($result['complete']);
        self::assertSame(2, $result['matched']);
        self::assertSame('periksa', $result['details'][1]['status']);
    }
}
