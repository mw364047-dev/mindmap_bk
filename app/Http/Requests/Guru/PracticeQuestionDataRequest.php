<?php

namespace App\Http\Requests\Guru;

use App\Models\PracticeQuestion;
use App\Models\PracticeTopic;
use App\Services\PracticeQuestionPayloadService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

abstract class PracticeQuestionDataRequest extends FormRequest
{
    protected bool $keywordJsonValid = true;
    protected bool $branchJsonValid = true;
    protected ?string $questionType = null;

    protected function prepareForValidation(): void
    {
        $topic = $this->route('topic');
        $question = $this->route('question');
        $type = $question instanceof PracticeQuestion
            ? $question->tipe
            : (string) $this->route('tipe');

        $this->questionType = $type;
        $prompt = $this->input('pertanyaan');
        $explanation = $this->input('penjelasan');
        $payload = [
            'tipe' => $type,
            'pertanyaan' => is_string($prompt) ? trim($prompt) : '',
            'penjelasan' => is_string($explanation) ? trim($explanation) : '',
        ];

        if ($type === 'topik') {
            $payload['opsi'] = $this->input('opsi', []);
            $answerInput = $this->input('kunci_jawaban');
            $payload['kunci_jawaban'] = is_string($answerInput) ? strtoupper(trim($answerInput)) : '';
        } elseif ($type === 'kata_kunci') {
            $rawInput = $this->input('kata_acuan_json', '');
            $raw = is_string($rawInput) ? $rawInput : '';
            $decoded = json_decode($raw, true);
            $this->keywordJsonValid = is_string($rawInput) && json_last_error() === JSON_ERROR_NONE && is_array($decoded) && array_is_list($decoded);
            $payload['opsi'] = $topic instanceof PracticeTopic
                ? app(PracticeQuestionPayloadService::class)->wordsFromPassage($topic->teks_materi)
                : [];
            $payload['kunci_jawaban'] = $this->keywordJsonValid ? $decoded : [];
        } elseif ($type === 'cabang') {
            $rawInput = $this->input('kelompok_cabang_json', '');
            $raw = is_string($rawInput) ? $rawInput : '';
            $decoded = json_decode($raw, true);
            $this->branchJsonValid = is_string($rawInput) && json_last_error() === JSON_ERROR_NONE && is_array($decoded) && ! array_is_list($decoded);
            $optionsText = $this->input('opsi_cabang_text');
            $payload['opsi'] = app(PracticeQuestionPayloadService::class)->parseLines(is_string($optionsText) ? $optionsText : '');
            $payload['kunci_jawaban'] = $this->branchJsonValid ? $decoded : [];
        }

        $this->merge($payload);
    }

    public function rules(): array
    {
        $rules = [
            'tipe' => ['required', 'in:topik,kata_kunci,cabang'],
            'pertanyaan' => ['required', 'string', 'max:2000'],
            'penjelasan' => ['nullable', 'string', 'max:2000'],
            'opsi' => ['required', 'array'],
        ];

        if ($this->questionType === 'topik') {
            $rules['kunci_jawaban'] = ['required', 'in:A,B,C,D'];
            foreach (['A', 'B', 'C', 'D'] as $letter) {
                $rules['opsi.' . $letter] = ['required', 'string', 'max:250'];
            }
            $rules['penjelasan'] = ['required', 'string', 'max:2000'];
        } elseif ($this->questionType === 'kata_kunci') {
            $rules['kunci_jawaban'] = ['required', 'array', 'min:1', 'max:8'];
            $rules['kunci_jawaban.*'] = ['required', 'string', 'max:80'];
        } elseif ($this->questionType === 'cabang') {
            $rules['opsi'] = ['required', 'array', 'min:2', 'max:40'];
            $rules['opsi.*'] = ['required', 'string', 'max:100'];
            $rules['kunci_jawaban'] = ['required', 'array', 'min:2', 'max:12'];
            $rules['kunci_jawaban.*'] = ['required', 'array', 'min:1', 'max:40'];
            $rules['kunci_jawaban.*.*'] = ['required', 'string', 'max:100'];
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $topic = $this->route('topic');
            $question = $this->route('question');
            $type = $this->questionType;

            if (! $topic instanceof PracticeTopic || ! in_array($type, ['topik', 'kata_kunci', 'cabang'], true)) {
                $validator->errors()->add('tipe', 'Jenis soal tidak dikenali.');
                return;
            }

            $duplicate = $topic->questions()->where('tipe', $type)
                ->when($question instanceof PracticeQuestion, fn ($query) => $query->where('id', '<>', $question->id))
                ->exists();

            if ($duplicate) {
                $validator->errors()->add('tipe', 'Topik ini sudah memiliki soal jenis ini. Ubah soal yang tersedia.');
            }

            $options = $this->input('opsi', []);
            $answers = $this->input('kunci_jawaban', []);

            if ($type === 'topik') {
                $expected = ['A', 'B', 'C', 'D'];
                $optionKeys = is_array($options) ? array_keys($options) : [];
                sort($optionKeys);
                if (! is_array($options) || $optionKeys !== $expected) {
                    $validator->errors()->add('opsi', 'Soal topik utama harus memiliki tepat empat pilihan A, B, C, dan D.');
                } elseif (count(array_filter($options, 'is_string')) !== 4) {
                    $validator->errors()->add('opsi', 'Setiap pilihan harus berupa teks.');
                } else {
                    $normalized = array_map(fn ($value) => $this->normalize(trim($value)), array_values($options));
                    if (count(array_unique($normalized)) !== 4) {
                        $validator->errors()->add('opsi', 'Keempat pilihan jawaban harus berbeda.');
                    }
                }

                if (! in_array($answers, $expected, true)) {
                    $validator->errors()->add('kunci_jawaban', 'Pilih tepat satu jawaban yang benar.');
                }
            }

            if ($type === 'kata_kunci') {
                if (! $this->keywordJsonValid) {
                    $validator->errors()->add('kata_acuan_json', 'Data kata acuan tidak terbaca. Pilih kembali kata melalui teks bacaan.');
                }

                if (is_array($answers)) {
                    $normalized = [];
                    foreach ($answers as $answer) {
                        if (! is_string($answer)) {
                            $validator->errors()->add('kunci_jawaban', 'Setiap kata acuan harus berupa teks.');
                            continue;
                        }
                        $normalized[] = $this->normalize(trim($answer));
                    }
                    if (count($normalized) !== count(array_unique($normalized))) {
                        $validator->errors()->add('kunci_jawaban', 'Kata acuan tidak boleh dipilih lebih dari sekali.');
                    }

                    $allowed = array_map(fn ($value) => $this->normalize((string) $value), is_array($options) ? $options : []);
                    foreach ($normalized as $word) {
                        if (! in_array($word, $allowed, true)) {
                            $validator->errors()->add('kunci_jawaban', 'Semua kata acuan harus dipilih dari teks bacaan.');
                            break;
                        }
                    }
                }
            }

            if ($type === 'cabang') {
                if (! $this->branchJsonValid) {
                    $validator->errors()->add('kelompok_cabang_json', 'Susunan kelompok cabang tidak terbaca. Susun kembali kelompoknya.');
                }

                $normalizedOptions = [];
                foreach (is_array($options) ? $options : [] as $option) {
                    if (! is_string($option)) {
                        $validator->errors()->add('opsi_cabang_text', 'Setiap kata pilihan harus berupa teks.');
                        continue;
                    }
                    $normalizedOptions[] = $this->normalize(trim($option));
                }
                if (count($normalizedOptions) !== count(array_unique($normalizedOptions))) {
                    $validator->errors()->add('opsi_cabang_text', 'Kata kunci pilihan tidak boleh duplikat.');
                }

                if (is_array($answers)) {
                    if (count($answers) < 2) {
                        $validator->errors()->add('kelompok_cabang_json', 'Buat sedikitnya dua kelompok cabang.');
                    }

                    $covered = [];
                    foreach ($answers as $group => $words) {
                        if (! is_string($group) || trim($group) === '' || mb_strlen((string) $group) > 100 || ! is_array($words) || count($words) < 1 || count($words) > 40) {
                            $validator->errors()->add('kelompok_cabang_json', 'Setiap kelompok harus memiliki nama dan sedikitnya satu kata kunci.');
                            continue;
                        }

                        $groupWords = [];
                        foreach ($words as $word) {
                            if (! is_string($word) || trim($word) === '') {
                                $validator->errors()->add('kelompok_cabang_json', 'Setiap kata di dalam kelompok harus berupa teks yang terisi.');
                                continue;
                            }
                            $normalizedWord = $this->normalize(trim($word));
                            if (! in_array($normalizedWord, $normalizedOptions, true)) {
                                $validator->errors()->add('kelompok_cabang_json', 'Kata dalam kelompok harus berasal dari daftar kata kunci pilihan.');
                            }
                            $groupWords[] = $normalizedWord;
                            $covered[$normalizedWord] = true;
                        }
                        if (count($groupWords) !== count(array_unique($groupWords))) {
                            $validator->errors()->add('kelompok_cabang_json', 'Satu kelompok tidak boleh memuat kata yang sama lebih dari sekali.');
                        }
                    }

                    foreach ($normalizedOptions as $word) {
                        if (! isset($covered[$word])) {
                            $validator->errors()->add('kelompok_cabang_json', 'Masukkan setiap kata kunci pilihan ke sedikitnya satu kelompok. Satu kata boleh berada di lebih dari satu kelompok.');
                            break;
                        }
                    }
                }
            }
        });
    }

    protected function normalize(string $value): string
    {
        return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    }

    public function messages(): array
    {
        return [
            'pertanyaan.required' => 'Tulis petunjuk atau pertanyaan untuk siswa.',
            'pertanyaan.max' => 'Petunjuk maksimal 2.000 karakter.',
            'penjelasan.required' => 'Tulis penjelasan untuk soal topik utama.',
            'penjelasan.max' => 'Penjelasan maksimal 2.000 karakter.',
            'opsi.required' => 'Lengkapi pilihan jawaban.',
            'opsi.array' => 'Bentuk pilihan jawaban tidak sesuai.',
            'opsi.min' => 'Tambahkan pilihan yang diperlukan.',
            'opsi.max' => 'Jumlah pilihan terlalu banyak.',
            'kunci_jawaban.required' => 'Tentukan jawaban acuan.',
            'kunci_jawaban.array' => 'Bentuk data jawaban tidak sesuai.',
            'kunci_jawaban.min' => 'Lengkapi jawaban acuan.',
            'kunci_jawaban.max' => $this->questionType === 'kata_kunci'
                ? 'Pilih maksimal delapan kata acuan.'
                : 'Buat maksimal dua belas kelompok cabang.',
        ];
    }
}
