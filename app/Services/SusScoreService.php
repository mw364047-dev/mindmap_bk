<?php

namespace App\Services;

use InvalidArgumentException;

/** Menghitung System Usability Scale sesuai pembalikan butir ganjil/genap. */
class SusScoreService
{
    /** Pernyataan SUS versi Bahasa Indonesia, berurutan dari butir 1 sampai 10. */
    public const QUESTIONS = [
        'q1' => 'Saya pikir saya akan sering menggunakan sistem ini.',
        'q2' => 'Sistem ini terasa terlalu rumit tanpa perlu.',
        'q3' => 'Sistem ini mudah digunakan.',
        'q4' => 'Saya membutuhkan bantuan orang yang paham teknis untuk menggunakan sistem ini.',
        'q5' => 'Fungsi-fungsi pada sistem ini terintegrasi dengan baik.',
        'q6' => 'Terdapat terlalu banyak ketidakkonsistenan pada sistem ini.',
        'q7' => 'Kebanyakan orang akan cepat belajar menggunakan sistem ini.',
        'q8' => 'Sistem ini sangat merepotkan untuk digunakan.',
        'q9' => 'Saya merasa sangat percaya diri saat menggunakan sistem ini.',
        'q10' => 'Saya perlu mempelajari banyak hal sebelum dapat menggunakan sistem ini.',
    ];

    /**
     * @param array<string, int|string> $answers q1..q10, nilai 1..5
     * @return float Skor SUS 0..100 dengan satu angka desimal.
     */
    public function calculate(array $answers): float
    {
        $total = 0;

        foreach (array_keys(self::QUESTIONS) as $index => $key) {
            if (! array_key_exists($key, $answers) || filter_var($answers[$key], FILTER_VALIDATE_INT) === false) {
                throw new InvalidArgumentException("Jawaban {$key} wajib berupa bilangan bulat 1 sampai 5.");
            }

            $answer = (int) $answers[$key];
            if ($answer < 1 || $answer > 5) {
                throw new InvalidArgumentException("Jawaban {$key} harus berada pada rentang 1 sampai 5.");
            }

            $questionNumber = $index + 1;
            $total += $questionNumber % 2 === 1
                ? $answer - 1
                : 5 - $answer;
        }

        return round($total * 2.5, 1);
    }

    public function questions(): array
    {
        return self::QUESTIONS;
    }
}
