<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ImportStudentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin' && (bool) $this->user()?->aktif;
    }

    public function rules(): array
    {
        return [
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'csv_file.required' => 'Pilih file CSV yang akan diimpor.',
            'csv_file.mimes' => 'Gunakan file CSV atau TXT yang berisi data CSV.',
            'csv_file.max' => 'Ukuran file maksimal 2 MB.',
        ];
    }
}
