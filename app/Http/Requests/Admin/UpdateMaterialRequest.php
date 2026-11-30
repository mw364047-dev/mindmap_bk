<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Services\MindMapExampleDataService;
use InvalidArgumentException;

class UpdateMaterialRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->role === 'admin'; }

    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:180'],
            'isi' => ['required', 'string', 'max:50000'],
            'tipe' => ['required', Rule::in(['materi', 'contoh'])],
            'data_json' => [$this->input('tipe') === 'contoh' ? 'required' : 'nullable', 'string', 'json', 'max:30000'],
            'aktif' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if ($this->input('tipe') !== 'contoh' || $validator->errors()->has('data_json')) {
                return;
            }

            try {
                app(MindMapExampleDataService::class)->decodeAndValidate((string) $this->input('data_json'));
            } catch (InvalidArgumentException $exception) {
                $validator->errors()->add('data_json', $exception->getMessage());
            }
        });
    }

    public function messages(): array
    {
        return [
            'judul.required' => 'Tulis judul materi.',
            'isi.required' => 'Isi materi belum diisi.',
            'isi.max' => 'Isi materi terlalu panjang. Batasi sampai 50.000 karakter.',
            'tipe.in' => 'Pilih jenis materi atau contoh.',
            'data_json.required' => 'Data JSON wajib diisi untuk contoh mind map.',
            'data_json.json' => 'Data mind map harus berupa JSON yang valid.',
            'data_json.max' => 'Data mind map terlalu besar. Batasi sampai 30.000 karakter.',
        ];
    }
}
