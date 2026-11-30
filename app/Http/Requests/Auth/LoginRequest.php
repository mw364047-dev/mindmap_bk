<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Pengunjung boleh mengirim formulir login.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validasi identitas dan kata sandi.
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    /** Pesan validasi berbahasa Indonesia. */
    public function messages(): array
    {
        return [
            'login.required' => 'Masukkan nama pengguna atau email.',
            'login.string' => 'Nama pengguna atau email harus berupa teks.',
            'password.required' => 'Masukkan kata sandi.',
        ];
    }

    /**
     * Autentikasi memakai username atau email.
     * Lima percobaan gagal dalam 60 detik akan membatasi percobaan berikutnya.
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $identifier = trim((string) $this->input('login'));

        $user = User::query()
            ->where('username', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if ($user && ! $user->aktif) {
            // Pesan akun nonaktif hanya ditampilkan setelah kata sandinya benar.
            // Ini mengurangi risiko orang lain menebak status akun melalui formulir login.
            if (! Hash::check((string) $this->input('password'), $user->getAuthPassword())) {
                RateLimiter::hit($this->throttleKey(), 60);

                throw ValidationException::withMessages([
                    'login' => 'Nama pengguna/email atau kata sandi belum sesuai. Periksa kembali lalu coba lagi.',
                ]);
            }

            RateLimiter::hit($this->throttleKey(), 60);

            throw ValidationException::withMessages([
                'login' => 'Akun ini sedang tidak aktif. Silakan hubungi admin sekolah untuk meminta bantuan.',
            ]);
        }

        $authenticated = $user && Auth::attempt([
            'username' => $user->username,
            'password' => (string) $this->input('password'),
            'aktif' => true,
        ], $this->boolean('remember'));

        if (! $authenticated) {
            RateLimiter::hit($this->throttleKey(), 60);

            throw ValidationException::withMessages([
                'login' => 'Nama pengguna/email atau kata sandi belum sesuai. Periksa kembali lalu coba lagi.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Pastikan identitas belum melewati batas percobaan.
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'login' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
        ]);
    }

    /**
     * Pembatasan dihitung per identitas dan alamat IP.
     */
    protected function throttleKey(): string
    {
        return Str::transliterate(
            Str::lower(trim((string) $this->input('login'))) . '|' . $this->ip()
        );
    }
}
