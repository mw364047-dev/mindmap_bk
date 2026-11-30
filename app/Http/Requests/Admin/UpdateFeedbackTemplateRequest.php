<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFeedbackTemplateRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->role === 'admin'; }

    public function rules(): array
    {
        $template = $this->route('feedback_template');
        $id = is_object($template) ? $template->id : $template;

        return [
            'aturan_no' => ['required', 'integer', 'between:1,8', Rule::unique('feedback_templates', 'aturan_no')->ignore($id)],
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
            'aturan_no.between' => 'Nomor aturan harus berada pada rentang 1 sampai 8.',
            'aturan_no.unique' => 'Aturan ini sudah memiliki satu pesan.',
            'pesan.required' => 'Tulis pesan umpan balik.',
        ];
    }
}
