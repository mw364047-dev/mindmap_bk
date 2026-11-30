<x-guest-layout>
    <section class="panel-auth" aria-labelledby="judul-password-baru">
        <p class="label-kecil">KEAMANAN AKUN</p>
        <h1 id="judul-password-baru" class="judul-auth">Buat kata sandi baru</h1>
        <p class="pengantar-auth">Password sementara hanya untuk masuk pertama kali. Buat kata sandi pribadi sebelum melanjutkan.</p>
        @if($errors->any())<x-ui.alert type="error" title="Periksa kembali data">Ada isian yang belum sesuai.</x-ui.alert>@endif
        <form method="POST" action="{{ route('password.force.update') }}" class="form-auth">@csrf @method('PUT')
            <x-ui.field name="current_password" label="Password sementara saat ini" type="password" required />
            <x-ui.field name="password" label="Kata sandi baru" type="password" required hint="Minimal 12 karakter." />
            <x-ui.field name="password_confirmation" label="Ulangi kata sandi baru" type="password" required />
            <x-ui.button type="submit">Simpan kata sandi baru</x-ui.button>
        </form>
        <form method="POST" action="{{ route('logout') }}" class="form-kembali">@csrf<x-ui.button type="submit" variant="secondary">Keluar</x-ui.button></form>
    </section>
</x-guest-layout>
