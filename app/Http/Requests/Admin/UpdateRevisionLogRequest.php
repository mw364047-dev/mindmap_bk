<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRevisionLogRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->role === 'admin'; }

    public function rules(): array
    {
        return [
            'temuan' => ['required', 'string', 'max:10000'],
            'sumber' => ['nullable', 'string', 'max:180'],
            'tindakan' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', Rule::in(['baru', 'dikerjakan', 'selesai'])],
            'tanggal' => ['required', 'date'],
        ];
    }
}
