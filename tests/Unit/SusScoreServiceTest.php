<?php

namespace Tests\Unit;

use App\Services\SusScoreService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SusScoreServiceTest extends TestCase
{
    private SusScoreService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SusScoreService();
    }

    public function test_all_neutral_answers_produce_fifty_points(): void
    {
        $answers = $this->answers([3, 3, 3, 3, 3, 3, 3, 3, 3, 3]);

        // Ganjil: 5 x (3-1) = 10. Genap: 5 x (5-3) = 10.
        // (10 + 10) x 2,5 = 50.
        self::assertSame(50.0, $this->service->calculate($answers));
    }

    public function test_answers_most_positive_for_all_ten_items_produce_one_hundred_points(): void
    {
        $answers = $this->answers([5, 1, 5, 1, 5, 1, 5, 1, 5, 1]);

        // Setiap butir menyumbang 4: 10 x 4 x 2,5 = 100.
        self::assertSame(100.0, $this->service->calculate($answers));
    }

    public function test_mixed_manual_answer_set_produces_eighty_points(): void
    {
        $answers = $this->answers([3, 2, 4, 1, 5, 2, 4, 3, 5, 1]);

        // Ganjil: 2 + 3 + 4 + 3 + 4 = 16.
        // Genap: 3 + 4 + 3 + 2 + 4 = 16.
        // (16 + 16) x 2,5 = 80.
        self::assertSame(80.0, $this->service->calculate($answers));
    }

    public function test_every_question_is_required(): void
    {
        $answers = $this->answers([3, 3, 3, 3, 3, 3, 3, 3, 3, 3]);
        unset($answers['q7']);

        $this->expectException(InvalidArgumentException::class);
        $this->service->calculate($answers);
    }

    public function test_answers_outside_one_to_five_are_rejected(): void
    {
        $answers = $this->answers([3, 3, 3, 3, 3, 3, 3, 3, 3, 3]);
        $answers['q10'] = 6;

        $this->expectException(InvalidArgumentException::class);
        $this->service->calculate($answers);
    }

    private function answers(array $values): array
    {
        $answers = [];
        foreach ($values as $index => $value) {
            $answers['q' . ($index + 1)] = $value;
        }

        return $answers;
    }
}
