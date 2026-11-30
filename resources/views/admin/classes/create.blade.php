<x-app-layout>
    <x-slot name="header"><p class="ui-eyebrow">PENGELOLAAN KELAS</p><h1 class="ui-page-title">Tambah kelas</h1></x-slot>
    <div class="admin-content-stack admin-form-width"><x-ui.card><form method="POST" action="{{ route('admin.classes.store') }}" class="admin-form-stack">@csrf
        <x-ui.field name="nama_kelas" label="Nama kelas" required placeholder="Contoh: X-1" />
        <x-ui.field name="tahun_ajaran" label="Tahun ajaran" required placeholder="2026/2027" hint="Gunakan format YYYY/YYYY." />
        <div><label for="guru_id" class="ui-label">Guru pengampu</label><select id="guru_id" name="guru_id" class="ui-input"><option value="">Belum ditentukan</option>@foreach($teachers as $teacher)<option value="{{ $teacher->id }}" @selected(old('guru_id') == $teacher->id)>{{ $teacher->name }}</option>@endforeach</select>@error('guru_id')<p class="ui-error">{{ $message }}</p>@enderror</div>
        <div class="admin-form-actions"><x-ui.button type="submit">Simpan kelas</x-ui.button><x-ui.button href="{{ route('admin.classes.index') }}" variant="secondary">Batal</x-ui.button></div>
    </form></x-ui.card></div>
</x-app-layout>
