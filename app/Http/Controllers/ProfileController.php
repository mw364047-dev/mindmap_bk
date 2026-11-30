<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /** Tampilkan formulir profil milik pengguna yang sedang masuk. */
    public function edit(Request $request): View
    {
        $user = $request->user()->loadMissing('studentProfile');

        return view('profile.edit', [
            'user' => $user,
            'studentProfile' => $user->studentProfile,
        ]);
    }

    /** Simpan perubahan profil milik sendiri. */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:50',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'email' => [
                'nullable',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ];

        if ($user->role === 'siswa') {
            $rules['nama_panggilan'] = ['nullable', 'string', 'max:60'];
        }

        $validated = $request->validate($rules, [
            'name.required' => 'Nama perlu diisi.',
            'username.required' => 'Nama pengguna perlu diisi.',
            'username.unique' => 'Nama pengguna sudah dipakai akun lain.',
            'email.email' => 'Format email belum sesuai.',
            'email.unique' => 'Email sudah dipakai akun lain.',
            'nama_panggilan.max' => 'Nama panggilan maksimal 60 karakter.',
        ]);

        if (($validated['email'] ?? null) !== $user->email) {
            $user->email_verified_at = null;
        }

        $user->fill(collect($validated)->except('nama_panggilan')->all());
        $user->save();

        if ($user->role === 'siswa' && $user->studentProfile) {
            $user->studentProfile->update([
                'nama_panggilan' => trim((string) ($validated['nama_panggilan'] ?? '')) ?: null,
            ]);
        }

        return redirect()->route('profile.edit')
            ->with('status', 'Perubahan profil berhasil disimpan.');
    }
}
