<?php

namespace App\Services;

class PracticeQuestionPayloadService
{
    public function normalize(string $value): string
    {
        return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    }

    /** Kata-kata unik dari bacaan, dinormalisasi agar mudah dicocokkan. */
    public function wordsFromPassage(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}]+(?:[\-\x{2019}\']+[\p{L}\p{N}]+)*/u', $text, $matches);

        $words = [];
        foreach ($matches[0] ?? [] as $word) {
            $normalized = $this->normalize(trim($word));
            if ($normalized !== '' && ! in_array($normalized, $words, true)) {
                $words[] = $normalized;
            }
        }

        return $words;
    }

    public function parseLines(?string $text): array
    {
        $lines = preg_split('/\R/u', (string) $text) ?: [];
        $result = [];
        $seen = [];

        foreach ($lines as $line) {
            $value = trim($line);
            $normalized = $this->normalize($value);
            if ($value === '' || isset($seen[$normalized])) {
                continue;
            }
            $seen[$normalized] = true;
            $result[] = $value;
        }

        return $result;
    }
}
