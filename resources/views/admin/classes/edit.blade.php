<x-app-layout>
    <x-slot name="header"><p class="ui-eyebrow">PENGELOLAAN KELAS</p><h1 class="ui-page-title">Ubah kelas</h1></x-slot>
    <div class="admin-content-stack admin-form-width"><x-ui.card><form method="POST" action="{{ route('admin.classes.update', $schoolClass) }}" class="admin-form-stack">@csrf @method('PUT')
        <x-ui.field name="nama_kelas" label="Nama kelas" :value="$schoolClass->nama_kelas" required />
        <x-ui.field name="tahun_ajaran" label="Tahun ajaran" :value="$schoolClass->tahun_ajaran" required />
        <div><label for="guru_id" class="ui-label">Guru pengampu</label><select id="guru_id" name="guru_id" class="ui-input"><option value="">Belum ditentukan</option>@foreach($teachers as $teacher)<option value="{{ $teacher->id }}" @selected((string)old('guru_id', $schoolClass->guru_id) === (string)$teacher->id)>{{ $teacher->name }}</option>@endforeach</select>@error('guru_id')<p class="ui-error">{{ $message }}</p>@enderror</div>
        <div class="admin-form-actions"><x-ui.button type="submit">Simpan perubahan</x-ui.button><x-ui.button href="{{ route('admin.classes.index') }}" variant="secondary">Kembali</x-ui.button></div>
    </form></x-ui.card></div>
</x-app-layout>
