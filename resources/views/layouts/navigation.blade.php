<nav class="navigasi-utama" aria-label="Navigasi utama">
    <a href="{{ route('dashboard') }}" class="identitas-navigasi" aria-label="Mind Map Interaktif BK, dashboard">
        <x-brand-logo class="identitas-navigasi__logo" />
    </a>

    <div class="navigasi-akun">
        <div class="identitas-akun">
            <span class="nama-akun">{{ auth()->user()->name }}</span>
            <span class="peran-akun">{{ ['siswa' => 'Siswa', 'guru' => 'Guru BK', 'admin' => 'Admin'][auth()->user()->role] ?? 'Pengguna' }}</span>
        </div>
        <a href="{{ route('profile.edit') }}" class="tautan-navigasi">Profil</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="tombol-sekunder tombol-keluar">Keluar</button>
        </form>
    </div>
</nav>
