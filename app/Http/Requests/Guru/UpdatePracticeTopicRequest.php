<?php

namespace App\Http\Requests\Guru;

use App\Models\PracticeTopic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdatePracticeTopicRequest extends FormRequest
{
    public function authorize(): bool
    {
        $topic = $this->route('topic');
        return $topic instanceof PracticeTopic && ($this->user()?->can('update', $topic) ?? false);
    }

    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:180'],
            'teks_materi' => ['required', 'string', 'max:10000'],
            'tingkat' => ['required', 'integer', 'between:1,3'],
            'aktif' => ['nullable', 'boolean'],
        ];
    }


    public function messages(): array
    {
        return [
            'judul.required' => 'Tulis judul topik latihan.',
            'judul.max' => 'Judul maksimal 180 karakter.',
            'teks_materi.required' => 'Tulis bacaan singkat untuk latihan.',
            'teks_materi.max' => 'Materi maksimal 10.000 karakter.',
            'tingkat.required' => 'Pilih tingkat latihan.',
            'tingkat.between' => 'Tingkat latihan harus 1, 2, atau 3.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $text = trim((string) $this->input('teks_materi'));
            $paragraphs = preg_split('/\R\s*\R/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $paragraphs = array_values(array_filter(array_map('trim', $paragraphs)));

            if (count($paragraphs) < 1 || count($paragraphs) > 2) {
                $validator->errors()->add('teks_materi', 'Materi harus terdiri dari 1 sampai 2 paragraf. Pisahkan paragraf dengan satu baris kosong.');
            }
        });
    }
}
