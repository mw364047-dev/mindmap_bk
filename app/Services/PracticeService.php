<?php

namespace App\Services;

use App\Models\PracticeAnswer;
use App\Models\PracticeQuestion;
use App\Models\PracticeTopic;
use App\Models\User;

class PracticeService
{
    public const TYPES = ['topik', 'kata_kunci', 'cabang'];

    public function normalize(string $value): string
    {
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);

        return function_exists('mb_strtolower')
            ? mb_strtolower($value, 'UTF-8')
            : strtolower($value);
    }

    /** @return array<int, string> Pesan kesiapan tanpa membocorkan kunci jawaban. */
    public function readinessIssues(PracticeQuestion $question): array
    {
        $options = $question->opsi;
        $answers = $question->kunci_jawaban;

        if (! is_array($options) || $answers === null || $answers === '') {
            return ['Soal ini belum memiliki pilihan atau jawaban acuan yang lengkap. Silakan hubungi guru BK.'];
        }

        if ($question->tipe === 'topik') {
            $keys = array_keys($options);
            sort($keys);
            $validOptionValues = collect($options)->every(fn ($value) => is_string($value) && trim($value) !== '');
            if ($keys !== ['A', 'B', 'C', 'D'] || ! $validOptionValues || count(array_unique(array_map(fn ($value) => $this->normalize((string) $value), $options))) !== 4 || ! is_string($answers) || ! in_array($answers, ['A', 'B', 'C', 'D'], true) || trim((string) $question->penjelasan) === '') {
                return ['Pilihan topik utama belum lengkap. Silakan hubungi guru BK.'];
            }

            return [];
        }

        if ($question->tipe === 'kata_kunci') {
            if (! array_is_list($options) || count($options) < 1 || ! array_is_list($answers) || count($answers) < 1 || count($answers) > 8) {
                return ['Kata acuan latihan ini belum lengkap. Silakan hubungi guru BK.'];
            }

            foreach ($options as $option) {
                if (! is_string($option) || trim($option) === '') {
                    return ['Daftar kata untuk latihan belum lengkap. Silakan hubungi guru BK.'];
                }
            }

            $allowed = array_map(fn ($word) => $this->normalize((string) $word), $options);
            $normalizedAnswers = [];
            foreach ($answers as $answer) {
                if (! is_string($answer) || ! in_array($this->normalize($answer), $allowed, true)) {
                    return ['Kata acuan latihan ini perlu diperiksa oleh guru BK.'];
                }
                $normalizedAnswers[] = $this->normalize($answer);
            }
            if (count($allowed) !== count(array_unique($allowed)) || count($normalizedAnswers) !== count(array_unique($normalizedAnswers))) {
                return ['Daftar kata acuan perlu diperiksa oleh guru BK.'];
            }

            $passage = (string) ($question->topic?->teks_materi ?? '');
            foreach ($answers as $answer) {
                if (! $this->phraseOccursInPassage($answer, $passage)) {
                    return ['Ada kata acuan yang belum muncul sebagai kata atau frasa utuh dalam bacaan. Silakan hubungi guru BK.'];
                }
            }

            return [];
        }

        if ($question->tipe === 'cabang') {
            if (! array_is_list($options) || count($options) < 1) {
                return ['Daftar kata untuk latihan cabang belum lengkap. Silakan hubungi guru BK.'];
            }

            $layouts = $this->allowedLayouts($answers);
            if ($layouts === []) {
                return ['Susunan acuan cabang belum lengkap. Silakan hubungi guru BK.'];
            }

            $covered = [];
            foreach ($layouts as $layout) {
                if (count($layout) < 2) {
                    return ['Susunan acuan cabang perlu diperiksa oleh guru BK.'];
                }
                foreach ($layout as $words) {
                    if (! is_array($words) || $words === []) {
                        return ['Setiap kelompok acuan perlu memiliki kata kunci. Silakan hubungi guru BK.'];
                    }
                    $seenInGroup = [];
                    foreach ($words as $word) {
                        if (! is_string($word) || ! in_array($this->normalize($word), array_map(fn ($item) => $this->normalize((string) $item), $options), true)) {
                            return ['Susunan acuan cabang perlu diperiksa oleh guru BK.'];
                        }
                        $normalizedWord = $this->normalize($word);
                        if (isset($seenInGroup[$normalizedWord])) {
                            return ['Satu kata tidak perlu diulang dalam kelompok acuan yang sama.'];
                        }
                        $seenInGroup[$normalizedWord] = true;
                        $covered[$normalizedWord] = true;
                    }
                }
            }

            foreach ($options as $option) {
                if (! is_string($option) || ! isset($covered[$this->normalize($option)])) {
                    return ['Daftar kata dan susunan acuan cabang belum cocok. Silakan hubungi guru BK.'];
                }
            }

            return [];
        }

        return ['Jenis latihan ini belum didukung. Silakan hubungi guru BK.'];
    }

    public function topikIsCorrect(PracticeQuestion $question, mixed $choice): bool
    {
        return is_string($choice)
            && is_string($question->kunci_jawaban)
            && strtoupper(trim($choice)) === strtoupper(trim($question->kunci_jawaban));
    }

    /** @return array{selected: array<int, string>, found: int, total: int} */
    public function evaluateKeywords(PracticeQuestion $question, array $selected): array
    {
        $options = is_array($question->opsi) ? $question->opsi : [];
        $references = is_array($question->kunci_jawaban) ? $question->kunci_jawaban : [];
        $allowedByNormalized = [];
        foreach ($options as $option) {
            if (is_string($option)) {
                $allowedByNormalized[$this->normalize($option)] = $option;
            }
        }

        $clean = [];
        $seen = [];
        foreach ($selected as $item) {
            if (! is_string($item)) {
                continue;
            }
            $normalized = $this->normalize($item);
            if ($normalized === '' || isset($seen[$normalized]) || ! isset($allowedByNormalized[$normalized])) {
                continue;
            }
            $seen[$normalized] = true;
            $clean[] = $allowedByNormalized[$normalized];
        }

        $referenceSet = [];
        foreach ($references as $reference) {
            if (is_string($reference)) {
                $referenceSet[$this->normalize($reference)] = true;
            }
        }

        $found = 0;
        foreach ($clean as $word) {
            if (isset($referenceSet[$this->normalize($word)])) {
                $found++;
            }
        }

        return ['selected' => $clean, 'found' => $found, 'total' => count($referenceSet)];
    }


    private function phraseOccursInPassage(string $phrase, string $passage): bool
    {
        $parts = preg_split('/\s+/u', trim($phrase), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($parts === [] || trim($passage) === '') {
            return false;
        }

        $pattern = '/(?<![\p{L}\p{N}])'
            . implode('\\s+', array_map(fn ($part) => preg_quote($part, '/'), $parts))
            . '(?![\p{L}\p{N}])/iu';

        return preg_match($pattern, $passage) === 1;
    }

    /**
     * Ambil satu atau beberapa susunan acuan. Bentuk saat ini adalah object
     * nama kelompok => daftar kata; bentuk list berisi beberapa object juga
     * didukung untuk variasi jawaban yang diizinkan guru.
     *
     * @return array<int, array<string, array<int, string>>>
     */
    public function allowedLayouts(array $answers): array
    {
        $candidates = array_is_list($answers) ? $answers : [$answers];
        $layouts = [];

        foreach ($candidates as $candidate) {
            if (! is_array($candidate) || $candidate === []) {
                continue;
            }

            $layout = [];
            $valid = true;
            foreach ($candidate as $label => $words) {
                if (! is_string($label) || trim($label) === '' || ! is_array($words)) {
                    $valid = false;
                    break;
                }
                $normalizedWords = [];
                foreach ($words as $word) {
                    if (! is_string($word) || trim($word) === '') {
                        $valid = false;
                        break 2;
                    }
                    $normalizedWords[] = $this->normalize($word);
                }
                sort($normalizedWords, SORT_STRING);
                $layout[$this->normalize($label)] = $normalizedWords;
            }

            if ($valid && count($layout) >= 2) {
                ksort($layout, SORT_STRING);
                $layouts[] = $layout;
            }
        }

        return $layouts;
    }

    /** @return array<int, string> Gabungan nama kelompok dari semua susunan yang diizinkan. */
    public function branchGroupLabels(PracticeQuestion $question): array
    {
        $answers = is_array($question->kunci_jawaban) ? $question->kunci_jawaban : [];
        $candidates = array_is_list($answers) ? $answers : [$answers];
        $labels = [];

        foreach ($candidates as $candidate) {
            if (! is_array($candidate)) {
                continue;
            }
            foreach (array_keys($candidate) as $label) {
                if (is_string($label) && trim($label) !== '') {
                    $key = $this->normalize($label);
                    $labels[$key] ??= trim($label);
                }
            }
        }

        return array_values($labels);
    }

    /**
     * Membersihkan susunan siswa. Kata yang sama boleh ditempatkan di beberapa
     * kelompok, tetapi tidak boleh dua kali pada kelompok yang sama.
     *
     * @return array{groups: array<string, array<int, string>>, matched: int, total: int, complete: bool}
     */
    public function evaluateBranches(PracticeQuestion $question, array $submitted): array
    {
        $labels = $this->branchGroupLabels($question);
        $options = is_array($question->opsi) ? $question->opsi : [];
        $allowedWords = [];
        foreach ($options as $word) {
            if (is_string($word)) {
                $allowedWords[$this->normalize($word)] = $word;
            }
        }

        $allowedGroups = [];
        foreach ($labels as $label) {
            $allowedGroups[$this->normalize($label)] = $label;
        }

        // Selalu mulai dengan seluruh kelompok acuan agar kelompok kosong juga
        // dihitung dan status setiap kelompok dapat ditampilkan secara konsisten.
        $cleanGroups = array_fill_keys($labels, []);
        foreach ($submitted as $label => $words) {
            if (! is_string($label) || ! isset($allowedGroups[$this->normalize($label)]) || ! is_array($words)) {
                continue;
            }

            $canonicalLabel = $allowedGroups[$this->normalize($label)];
            $seen = [];
            foreach ($words as $word) {
                if (! is_string($word)) {
                    continue;
                }
                $normalized = $this->normalize($word);
                if ($normalized === '' || isset($seen[$normalized]) || ! isset($allowedWords[$normalized])) {
                    continue;
                }
                $seen[$normalized] = true;
                $cleanGroups[$canonicalLabel][] = $allowedWords[$normalized];
            }
        }

        $studentLayout = $this->normalizeLayout($cleanGroups);
        $allowedLayouts = $this->allowedLayouts(is_array($question->kunci_jawaban) ? $question->kunci_jawaban : []);

        $bestLayout = [];
        $bestMatched = -1;
        $bestExactGroups = -1;
        $complete = false;

        foreach ($allowedLayouts as $layout) {
            $matched = 0;
            $exactGroups = 0;

            foreach ($layout as $groupName => $requiredWords) {
                $actualWords = $studentLayout[$groupName] ?? [];
                // Pencocokan toleran: semua kata acuan kelompok harus ada di
                // kelompok itu. Kata tambahan/salinan tidak membatalkan hasil,
                // karena satu kata kunci boleh dipakai pada lebih dari satu cabang.
                $containsAll = $requiredWords !== []
                    && count(array_diff($requiredWords, $actualWords)) === 0;

                if ($containsAll) {
                    $matched++;
                    if ($actualWords === $requiredWords) {
                        $exactGroups++;
                    }
                }
            }

            if ($matched > $bestMatched || ($matched === $bestMatched && $exactGroups > $bestExactGroups)) {
                $bestMatched = $matched;
                $bestExactGroups = $exactGroups;
                $bestLayout = $layout;
            }

            if ($matched === count($layout)) {
                $complete = true;
            }
        }

        $details = [];
        foreach ($labels as $label) {
            $key = $this->normalize($label);
            $actual = $studentLayout[$key] ?? [];
            if (array_key_exists($key, $bestLayout)) {
                $required = $bestLayout[$key];
                $status = $required !== [] && count(array_diff($required, $actual)) === 0
                    ? 'sesuai'
                    : 'periksa';
            } else {
                $status = $actual === [] ? 'tidak_dipakai' : 'periksa';
            }
            $details[] = ['label' => $label, 'status' => $status];
        }

        return [
            'groups' => $cleanGroups,
            'matched' => max(0, $bestMatched),
            'total' => max(0, ...array_map('count', $allowedLayouts)),
            'complete' => $complete,
            'details' => $details,
        ];
    }

    /** @return array<string, array<int, string>> */
    private function normalizeLayout(array $groups): array
    {
        $layout = [];
        foreach ($groups as $label => $words) {
            $normalized = array_map(fn ($word) => $this->normalize((string) $word), $words);
            sort($normalized, SORT_STRING);
            $layout[$this->normalize((string) $label)] = $normalized;
        }
        ksort($layout, SORT_STRING);

        return $layout;
    }

    /** Jawaban topik utama hanya membuka langkah berikutnya bila sesuai acuan. */
    public function canOpenKeywordStep(User $user, PracticeTopic $topic): bool
    {
        $question = $topic->questions->firstWhere('tipe', 'topik')
            ?? $topic->questions()->where('tipe', 'topik')->first();
        if (! $question) {
            return false;
        }
        $answer = PracticeAnswer::query()
            ->where('user_id', $user->id)
            ->where('question_id', $question->id)
            ->first()?->jawaban;
        $choice = is_array($answer) ? ($answer['pilihan'] ?? null) : null;

        return $this->topikIsCorrect($question, $choice);
    }

    public function hasAnswer(User $user, PracticeQuestion $question): bool
    {
        return PracticeAnswer::query()
            ->where('user_id', $user->id)
            ->where('question_id', $question->id)
            ->exists();
    }

    /** Kata yang dipilih siswa untuk dipakai kembali saat membuat kanvas. */
    public function keywordsForCanvas(User $user, PracticeTopic $topic): array
    {
        $question = $topic->questions()->where('tipe', 'kata_kunci')->first();
        if (! $question) {
            return [];
        }

        $answer = PracticeAnswer::query()
            ->where('user_id', $user->id)
            ->where('question_id', $question->id)
            ->first()?->jawaban;
        if (! is_array($answer)) {
            return [];
        }

        $selected = $answer['kata_kunci'] ?? [];
        if (! is_array($selected)) {
            return [];
        }

        $allowed = [];
        foreach ((is_array($question->opsi) ? $question->opsi : []) as $word) {
            if (is_string($word)) {
                $allowed[$this->normalize($word)] = $word;
            }
        }

        $result = [];
        foreach ($selected as $word) {
            if (is_string($word) && isset($allowed[$this->normalize($word)])) {
                $result[] = $allowed[$this->normalize($word)];
            }
        }

        return array_values(array_unique($result));
    }

}
