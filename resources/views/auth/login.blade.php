<x-login-layout>
    <div class="login-form">
        <h1 id="judul-login" class="login-form__title">Masuk ke akunmu</h1>

        @if (session('status'))
            <p class="login-form__status" role="status" aria-live="polite">{{ session('status') }}</p>
        @endif

        <p class="login-form__help">Gunakan akun dari admin sekolahmu.</p>

        <form method="POST" action="{{ route('login') }}" class="login-fields">
            @csrf

            <div class="login-field">
                <x-input-label for="login" value="Nama pengguna atau email" />
                <input
                    id="login"
                    class="login-input"
                    type="text"
                    name="login"
                    value="{{ old('login') }}"
                    required
                    autofocus
                    autocomplete="username"
                    @if ($errors->has('login')) aria-invalid="true" aria-describedby="login-error" @endif
                >
                <x-input-error :messages="$errors->get('login')" class="login-error" id="login-error" />
            </div>

            <div class="login-field">
                <x-input-label for="password" value="Kata sandi" />
                <div class="login-password">
                    <input
                        id="password"
                        class="login-input login-input--password"
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif
                    >
                    <button
                        type="button"
                        class="login-password__toggle"
                        aria-label="Tampilkan kata sandi"
                        aria-pressed="false"
                        aria-controls="password"
                        data-password-toggle="password"
                    >
                        <svg data-password-show viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
                            <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
                            <circle cx="12" cy="12" r="2.75" stroke="currentColor" stroke-width="1.75" />
                        </svg>
                        <svg data-password-hide viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false" hidden>
                            <path d="m3 3 18 18M10.6 6.2A10.8 10.8 0 0 1 12 6c6.1 0 9.5 6 9.5 6a16.8 16.8 0 0 1-3.1 3.7M6.2 6.3C3.8 7.8 2.5 12 2.5 12s3.4 6 9.5 6c1.2 0 2.3-.2 3.3-.6" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
                            <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>
                <x-input-error :messages="$errors->get('password')" class="login-error" id="password-error" />
            </div>

            <label for="remember_me" class="login-remember">
                <input id="remember_me" type="checkbox" name="remember">
                <span>Ingat saya di perangkat ini</span>
            </label>

            <button type="submit" class="login-submit">Masuk</button>
        </form>

        @if (Route::has('password.request'))
            <p class="login-recovery">
                <a href="{{ route('password.request') }}">Lupa kata sandi? Minta bantuan admin sekolah.</a>
            </p>
        @endif
    </div>
</x-login-layout>
