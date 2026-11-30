<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreManagedUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin' && (bool) $this->user()?->aktif;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['guru', 'siswa'])],
            'class_id' => ['nullable', 'required_if:role,siswa', 'exists:classes,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.regex' => 'Nama pengguna hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'username.unique' => 'Nama pengguna sudah dipakai. Pilih nama pengguna lain.',
            'email.unique' => 'Email sudah digunakan akun lain.',
            'class_id.required_if' => 'Pilih kelas untuk akun siswa.',
            'class_id.exists' => 'Kelas yang dipilih tidak ditemukan.',
        ];
    }
}
