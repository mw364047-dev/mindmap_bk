<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PasswordController extends Controller
{
    /** Ubah kata sandi dengan verifikasi kata sandi saat ini. */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Masukkan kata sandi saat ini.',
            'current_password.current_password' => 'Kata sandi saat ini belum benar.',
            'password.required' => 'Masukkan kata sandi baru.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Ulangi kata sandi baru dengan benar.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
        ]);

        // Model User memakai cast 'hashed', sehingga Laravel meng-hash nilai ini.
        $request->user()->forceFill([
            'password' => $validated['password'],
        ])->save();

        return redirect()->route('profile.edit')
            ->with('status', 'Kata sandi berhasil diperbarui.');
    }
}
