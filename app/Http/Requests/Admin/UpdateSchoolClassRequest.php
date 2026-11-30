<?php

namespace App\Http\Requests\Admin;

use App\Models\SchoolClass;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSchoolClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        $class = $this->route('class');
        return $class instanceof SchoolClass && ($this->user()?->can('update', $class) ?? false);
    }

    public function rules(): array
    {
        $class = $this->route('class');
        $id = $class instanceof SchoolClass ? $class->id : null;

        return [
            'nama_kelas' => [
                'required', 'string', 'max:80',
                Rule::unique('classes', 'nama_kelas')->where(fn ($query) => $query->where('tahun_ajaran', $this->input('tahun_ajaran')))->ignore($id),
            ],
            'tahun_ajaran' => ['required', 'regex:/^\d{4}\/\d{4}$/', 'max:9'],
            'guru_id' => ['nullable', Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'guru')->where('aktif', true))],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_kelas.unique' => 'Nama kelas sudah terdaftar pada tahun ajaran tersebut.',
            'tahun_ajaran.regex' => 'Gunakan format tahun ajaran, misalnya 2026/2027.',
            'guru_id.exists' => 'Guru pengampu harus merupakan akun guru yang aktif.',
        ];
    }
}
