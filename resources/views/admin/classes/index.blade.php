<x-app-layout>
    <x-slot name="header"><div class="admin-page-heading"><div><p class="ui-eyebrow">PENGELOLAAN KELAS</p><h1 class="ui-page-title">Daftar kelas</h1><p class="ui-page-intro">Atur tahun ajaran dan guru pengampu setiap kelas.</p></div><x-ui.button href="{{ route('admin.classes.create') }}">Tambah kelas</x-ui.button></div></x-slot>
    <div class="admin-content-stack">
        @if(session('status'))<x-ui.alert type="success">{{ session('status') }}</x-ui.alert>@endif
        @if($classes->isEmpty())
            <x-ui.empty-state title="Belum ada kelas" description="Buat kelas terlebih dahulu sebelum menambahkan siswa atau mengimpor daftar siswa." />
        @else
            <x-ui.card><x-ui.table label="Daftar kelas" caption="Daftar kelas, tahun ajaran, guru pengampu, dan jumlah siswa"><thead><tr><th>Kelas</th><th>Tahun ajaran</th><th>Guru pengampu</th><th>Jumlah siswa</th><th>Aksi</th></tr></thead><tbody>
                @foreach($classes as $class)
                    <tr><td><strong>{{ $class->nama_kelas }}</strong></td><td>{{ $class->tahun_ajaran }}</td><td>{{ $class->guru?->name ?? 'Belum ditentukan' }}</td><td>{{ $class->student_profiles_count }}</td><td class="admin-row-actions"><a class="ui-text-link" href="{{ route('admin.classes.edit', $class) }}">Ubah</a><x-ui.confirm-delete-modal :id="'hapus-kelas-'.$class->id" :action="route('admin.classes.destroy', $class)" title="Hapus kelas ini?" description="Profil siswa tetap ada, tetapi penempatan kelasnya akan dikosongkan.">Hapus</x-ui.confirm-delete-modal></td></tr>
                @endforeach
            </tbody></x-ui.table><div class="admin-pagination">{{ $classes->links('vendor.pagination.mindmap') }}</div></x-ui.card>
        @endif
    </div>
</x-app-layout>
