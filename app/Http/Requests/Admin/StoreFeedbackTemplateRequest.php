<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFeedbackTemplateRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->role === 'admin'; }

    public function rules(): array
    {
        return [
            'aturan_no' => ['required', 'integer', 'between:1,8', Rule::unique('feedback_templates', 'aturan_no')],
            'pesan' => ['required', 'string', 'max:500', function ($attribute, $value, $fail) {
                if (preg_match('/\b(salah|gagal|bodoh|buruk)\b/iu', (string) $value)) {
                    $fail('Gunakan kalimat yang mendukung dan tidak menghakimi siswa.');
                }
            }],
            'aktif' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'aturan_no.required' => 'Pilih nomor aturan 1 sampai 8.',
            'aturan_no.between' => 'Nomor aturan harus berada pada rentang 1 sampai 8.',
            'aturan_no.unique' => 'Aturan ini sudah memiliki satu pesan. Edit pesan yang tersedia.',
            'pesan.required' => 'Tulis pesan umpan balik.',
        ];
    }
}
