<x-app-layout>
    <x-slot name="header"><p class="ui-eyebrow">PENGELOLAAN AKUN</p><h1 class="ui-page-title">Tambah akun</h1><p class="ui-page-intro">Buat akun guru BK atau siswa. Password sementara dibuat otomatis.</p></x-slot>
    <div class="admin-content-stack admin-form-width">
        @if ($errors->any()) <x-ui.alert type="error" title="Periksa kembali data">Ada bagian yang belum sesuai. Pesan galat ditampilkan di bawah kolom terkait.</x-ui.alert> @endif
        <x-ui.card>
            <form method="POST" action="{{ route('admin.users.store') }}" class="admin-form-stack">@csrf
                <x-ui.field name="name" label="Nama lengkap" required />
                <x-ui.field name="username" label="Username" required hint="Gunakan huruf, angka, titik, garis bawah, atau tanda hubung." />
                <x-ui.field name="email" label="Email (boleh dikosongkan)" type="email" />
                <div><label for="role" class="ui-label">Peran *</label><select class="ui-input" id="role" name="role" required><option value="">Pilih peran</option><option value="guru" @selected(old('role') === 'guru')>Guru BK</option><option value="siswa" @selected(old('role') === 'siswa')>Siswa</option></select>@error('role')<p class="ui-error">{{ $message }}</p>@enderror</div>
                <div><label for="class_id" class="ui-label">Kelas siswa</label><select class="ui-input" id="class_id" name="class_id"><option value="">Pilih kelas (wajib untuk siswa)</option>@foreach($classes as $class)<option value="{{ $class->id }}" @selected((string)old('class_id') === (string)$class->id)>{{ $class->nama_kelas }} · {{ $class->tahun_ajaran }}</option>@endforeach</select>@error('class_id')<p class="ui-error">{{ $message }}</p>@enderror</div>
                <p class="ui-help">Akun baru akan diminta mengganti password sementara saat pertama kali masuk.</p>
                <div class="admin-form-actions"><x-ui.button type="submit">Simpan akun</x-ui.button><x-ui.button href="{{ route('admin.users.index') }}" variant="secondary">Batal</x-ui.button></div>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>
