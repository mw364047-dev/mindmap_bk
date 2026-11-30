<x-app-layout>
    <x-slot name="header">
        <h1 class="judul-header">Profil dan keamanan akun</h1>
    </x-slot>

    <div class="kolom-halaman">
        @if (session('status'))
            <div class="status-auth" role="status">{{ session('status') }}</div>
        @endif

        <section class="panel-dashboard" aria-labelledby="judul-profil">
            <p class="label-kecil">DATA AKUN</p>
            <h2 id="judul-profil" class="judul-dashboard">Perbarui profilmu</h2>
            <p class="deskripsi-panel">Perubahan di bagian ini hanya berlaku untuk akun yang sedang kamu gunakan.</p>

            <form method="POST" action="{{ route('profile.update') }}" class="form-auth form-profil">
                @csrf
                @method('PATCH')

                <div class="kelompok-form">
                    <x-input-label for="name" value="Nama" />
                    <input id="name" name="name" type="text" class="input-auth" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name">
                    <x-input-error :messages="$errors->get('name')" />
                </div>

                @if ($user->role === 'siswa')
                    <div class="kelompok-form">
                        <x-input-label for="nama_panggilan" value="Nama panggilan untuk hasil belajar" />
                        <input id="nama_panggilan" name="nama_panggilan" type="text" class="input-auth" value="{{ old('nama_panggilan', $studentProfile?->nama_panggilan) }}" maxlength="60" autocomplete="nickname">
                        <p class="deskripsi-panel">Nama ini dicantumkan pada PDF mind map. Kosongkan untuk memakai nama depan akun.</p>
                        <x-input-error :messages="$errors->get('nama_panggilan')" />
                    </div>
                @endif

                <div class="kelompok-form">
                    <x-input-label for="username" value="Nama pengguna" />
                    <input id="username" name="username" type="text" class="input-auth" value="{{ old('username', $user->username) }}" required maxlength="50" autocomplete="username">
                    <x-input-error :messages="$errors->get('username')" />
                </div>

                <div class="kelompok-form">
                    <x-input-label for="email" value="Email (boleh dikosongkan)" />
                    <input id="email" name="email" type="email" class="input-auth" value="{{ old('email', $user->email) }}" maxlength="255" autocomplete="email">
                    <x-input-error :messages="$errors->get('email')" />
                </div>

                <button type="submit" class="tombol-utama tombol-auth">Simpan profil</button>
            </form>
        </section>

        <section class="panel-dashboard" aria-labelledby="judul-password">
            <p class="label-kecil">KEAMANAN AKUN</p>
            <h2 id="judul-password" class="judul-dashboard">Ubah kata sandi</h2>
            <p class="deskripsi-panel">Masukkan kata sandi saat ini sebelum membuat kata sandi baru.</p>

            <form method="POST" action="{{ route('password.update') }}" class="form-auth form-profil">
                @csrf
                @method('PUT')

                <div class="kelompok-form">
                    <x-input-label for="current_password" value="Kata sandi saat ini" />
                    <input id="current_password" name="current_password" type="password" class="input-auth" required autocomplete="current-password">
                    <x-input-error :messages="$errors->get('current_password')" />
                </div>

                <div class="kelompok-form">
                    <x-input-label for="password" value="Kata sandi baru" />
                    <input id="password" name="password" type="password" class="input-auth" required minlength="8" autocomplete="new-password">
                    <x-input-error :messages="$errors->get('password')" />
                </div>

                <div class="kelompok-form">
                    <x-input-label for="password_confirmation" value="Ulangi kata sandi baru" />
                    <input id="password_confirmation" name="password_confirmation" type="password" class="input-auth" required minlength="8" autocomplete="new-password">
                </div>

                <button type="submit" class="tombol-utama tombol-auth">Perbarui kata sandi</button>
            </form>
        </section>
    </div>
</x-app-layout>
