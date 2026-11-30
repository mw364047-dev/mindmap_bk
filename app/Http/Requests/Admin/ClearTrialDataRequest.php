<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClearTrialDataRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->role === 'admin'; }

    public function rules(): array
    {
        return [
            'confirmation' => ['required', 'string', Rule::in(['HAPUS'])],
            'current_password' => ['required', 'current_password'],
        ];
    }

    public function messages(): array
    {
        return [
            'confirmation.in' => 'Ketik HAPUS persis seperti yang diminta untuk melanjutkan.',
            'current_password.current_password' => 'Kata sandi akun admin belum sesuai.',
        ];
    }
}
