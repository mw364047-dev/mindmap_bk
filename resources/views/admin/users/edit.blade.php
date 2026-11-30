<x-app-layout>
    <x-slot name="header"><p class="ui-eyebrow">PENGELOLAAN AKUN</p><h1 class="ui-page-title">Ubah data akun</h1><p class="ui-page-intro">Peran akun tidak dapat diubah dari formulir ini.</p></x-slot>
    <div class="admin-content-stack admin-form-width">
        <x-ui.card><form method="POST" action="{{ route('admin.users.update', $user) }}" class="admin-form-stack">@csrf @method('PUT')
            <x-ui.field name="name" label="Nama lengkap" :value="$user->name" required />
            <x-ui.field name="username" label="Username" :value="$user->username" required />
            <x-ui.field name="email" label="Email (boleh dikosongkan)" type="email" :value="$user->email" />
            <div><span class="ui-label">Peran</span><p><x-ui.badge :type="$user->role === 'guru' ? 'info' : 'neutral'">{{ $user->role === 'guru' ? 'Guru BK' : 'Siswa' }}</x-ui.badge></p></div>
            @if($user->role === 'siswa')
                <div><label for="class_id" class="ui-label">Kelas siswa *</label><select class="ui-input" id="class_id" name="class_id" required><option value="">Pilih kelas</option>@foreach($classes as $class)<option value="{{ $class->id }}" @selected((string)old('class_id', $user->studentProfile?->class_id) === (string)$class->id)>{{ $class->nama_kelas }} · {{ $class->tahun_ajaran }}</option>@endforeach</select>@error('class_id')<p class="ui-error">{{ $message }}</p>@enderror</div>
            @endif
            <div class="admin-form-actions"><x-ui.button type="submit">Simpan perubahan</x-ui.button><x-ui.button href="{{ route('admin.users.index') }}" variant="secondary">Kembali</x-ui.button></div>
        </form></x-ui.card>
    </div>
</x-app-layout>
