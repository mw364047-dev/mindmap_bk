<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateManagedUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');
        return $target instanceof User
            && $this->user()?->can('update', $target);
    }

    public function rules(): array
    {
        $target = $this->route('user');
        $id = $target instanceof User ? $target->id : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'class_id' => [$target instanceof User && $target->role === 'siswa' ? 'required' : 'nullable', 'nullable', 'exists:classes,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.regex' => 'Nama pengguna hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'username.unique' => 'Nama pengguna sudah dipakai akun lain.',
            'email.unique' => 'Email sudah digunakan akun lain.',
            'class_id.required' => 'Pilih kelas untuk akun siswa.',
        ];
    }
}
