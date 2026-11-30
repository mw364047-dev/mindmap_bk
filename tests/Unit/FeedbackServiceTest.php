<?php

namespace Tests\Unit;

use App\Services\FeedbackService;
use App\Services\MindmapDataService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FeedbackServiceTest extends TestCase
{
    private function service(): FeedbackService
    {
        return new FeedbackService(new MindmapDataService());
    }

    private function validMap(): array
    {
        return [
            'pusat' => 'Belajar Teratur',
            'cabang' => [
                ['id' => 'a', 'label' => 'Persiapan', 'warna' => 'primer', 'anak' => [
                    ['id' => 'a1', 'label' => 'Buku', 'warna' => 'primer', 'anak' => []],
                ]],
                ['id' => 'b', 'label' => 'Fokus', 'warna' => 'aksen', 'anak' => [
                    ['id' => 'b1', 'label' => 'Konsentrasi', 'warna' => 'aksen', 'anak' => []],
                ]],
                ['id' => 'c', 'label' => 'Jeda', 'warna' => 'sukses', 'anak' => [
                    ['id' => 'c1', 'label' => 'Istirahat', 'warna' => 'sukses', 'anak' => []],
                ]],
            ],
            'relasi' => [['a1', 'b1']],
        ];
    }

    private function validKeywords(): array
    {
        return ['Persiapan', 'Buku', 'Fokus', 'Konsentrasi', 'Jeda', 'Istirahat'];
    }

    private function resultFor(array $data, array $keywords, int $ruleNo, array $templates = []): array
    {
        $result = $this->service()->evaluate($data, $keywords, $templates);
        foreach ($result['hasil_cek'] as $rule) {
            if ($rule['aturan_no'] === $ruleNo) {
                return $rule;
            }
        }

        self::fail("Aturan {$ruleNo} tidak ditemukan.");
    }

    public function test_rule_1_center_topic_is_filled_and_at_most_five_words(): void
    {
        self::assertTrue($this->resultFor($this->validMap(), $this->validKeywords(), 1)['terpenuhi']);

        $map = $this->validMap();
        $map['pusat'] = 'Strategi Belajar Mandiri yang Sangat Terarah';
        $failed = $this->resultFor($map, $this->validKeywords(), 1);
        self::assertFalse($failed['terpenuhi']);
        self::assertSame(['pusat'], $failed['node_terkait']);
    }

    public function test_rule_2_main_branch_count_is_between_three_and_seven(): void
    {
        self::assertTrue($this->resultFor($this->validMap(), $this->validKeywords(), 2)['terpenuhi']);

        $map = $this->validMap();
        array_pop($map['cabang']);
        self::assertFalse($this->resultFor($map, $this->validKeywords(), 2)['terpenuhi']);
    }

    public function test_rule_3_each_main_branch_has_at_least_one_child(): void
    {
        self::assertTrue($this->resultFor($this->validMap(), $this->validKeywords(), 3)['terpenuhi']);

        $map = $this->validMap();
        $map['cabang'][1]['anak'] = [];
        // Hubungan silang tetap sah setelah node konsentrasi dihapus.
        $map['relasi'] = [['a1', 'c1']];
        $failed = $this->resultFor($map, $this->validKeywords(), 3);
        self::assertFalse($failed['terpenuhi']);
        self::assertContains('b', $failed['node_terkait']);
    }

    public function test_rule_4_non_center_node_labels_have_at_most_three_words(): void
    {
        self::assertTrue($this->resultFor($this->validMap(), $this->validKeywords(), 4)['terpenuhi']);

        $map = $this->validMap();
        $map['cabang'][0]['anak'][0]['label'] = 'Cara Mengatur Waktu Belajar';
        $failed = $this->resultFor($map, $this->validKeywords(), 4);
        self::assertFalse($failed['terpenuhi']);
        self::assertSame(['a1'], $failed['node_terkait']);
    }

    public function test_rule_5_duplicate_labels_ignore_case_accents_and_repeated_spaces(): void
    {
        self::assertTrue($this->resultFor($this->validMap(), $this->validKeywords(), 5)['terpenuhi']);

        $map = $this->validMap();
        $map['cabang'][1]['anak'][0]['label'] = '  FÓKUS   ';
        $failed = $this->resultFor($map, $this->validKeywords(), 5);
        self::assertFalse($failed['terpenuhi']);
        self::assertContains('b', $failed['node_terkait']);
        self::assertContains('b1', $failed['node_terkait']);
    }

    public function test_rule_6_requires_at_least_one_explicit_cross_relation(): void
    {
        self::assertTrue($this->resultFor($this->validMap(), $this->validKeywords(), 6)['terpenuhi']);

        $map = $this->validMap();
        $map['relasi'] = [];
        self::assertFalse($this->resultFor($map, $this->validKeywords(), 6)['terpenuhi']);

        // Garis yang sama dengan hubungan induk-anak bukan hubungan silang.
        $map['relasi'] = [['a', 'a1']];
        self::assertFalse($this->resultFor($map, $this->validKeywords(), 6)['terpenuhi']);
    }

    public function test_rule_7_at_least_seventy_percent_of_practice_keywords_are_node_labels(): void
    {
        self::assertTrue($this->resultFor($this->validMap(), $this->validKeywords(), 7)['terpenuhi']);

        $keywords = ['Persiapan', 'Buku', 'Fokus', 'Konsentrasi', 'Kata Baru', 'Istilah Baru'];
        $failed = $this->resultFor($this->validMap(), $keywords, 7);
        self::assertFalse($failed['terpenuhi']);
        self::assertStringContainsString('Kata Baru', $failed['pesan']);
    }

    public function test_rule_8_all_nodes_are_connected_to_the_center(): void
    {
        self::assertTrue($this->resultFor($this->validMap(), $this->validKeywords(), 8)['terpenuhi']);

        $map = [
            'pusat' => 'Belajar Teratur',
            'cabang' => [],
            'relasi' => [],
        ];
        $failed = $this->resultFor($map, $this->validKeywords(), 8);
        self::assertFalse($failed['terpenuhi']);
        self::assertSame(['pusat'], $failed['node_terkait']);
    }

    public function test_uses_feedback_template_and_substitutes_node_name(): void
    {
        $map = $this->validMap();
        $map['cabang'][0]['anak'] = [];
        $map['relasi'] = [['b1', 'c1']];
        $result = $this->resultFor($map, $this->validKeywords(), 3, [
            3 => 'Cabang {cabang} perlu memiliki satu sub-cabang.',
        ]);

        self::assertSame('Cabang Persiapan perlu memiliki satu sub-cabang.', $result['pesan']);
    }

    public function test_empty_mind_map_returns_actionable_rule_results(): void
    {
        $result = $this->service()->evaluate([], []);

        self::assertCount(8, $result['hasil_cek']);
        self::assertFalse($result['hasil_cek'][0]['terpenuhi']);
        self::assertSame(['pusat'], $result['hasil_cek'][0]['node_terkait']);
    }

    public function test_malformed_tree_structure_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        $map = ['pusat' => 'Belajar', 'cabang' => 'bukan-daftar', 'relasi' => []];
        $this->service()->evaluate($map, $this->validKeywords());
    }

    public function test_returns_eight_rule_results_and_summary_without_rating_label(): void
    {
        $result = $this->service()->evaluate($this->validMap(), $this->validKeywords());

        self::assertCount(8, $result['hasil_cek']);
        self::assertSame(8, $result['jumlah_terpenuhi']);
        self::assertSame('8 dari 8 hal sudah terpenuhi.', $result['ringkasan']);
        self::assertArrayHasKey('node_terkait', $result['hasil_cek'][0]);
        self::assertArrayHasKey('pesan', $result['hasil_cek'][0]);
        self::assertArrayHasKey('terpenuhi', $result['hasil_cek'][0]);
    }
}
