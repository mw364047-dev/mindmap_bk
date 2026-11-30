<x-app-layout>
    <x-slot name="header"><h1 class="ui-heading">Materi dan contoh mind map</h1></x-slot>
    <div class="admin-content-page">
        <div class="admin-page-intro">
            <div><p class="admin-eyebrow">KONTEN PEMBELAJARAN</p><p class="admin-lead">Atur materi delapan langkah dan contoh yang dapat dibaca siswa.</p></div>
            <x-ui.button :href="route('admin.materials.create')"><x-ui.icon name="book" size="18"/> Tambah materi</x-ui.button>
        </div>
        @if (session('status')) <x-ui.alert type="success" title="Tersimpan">{{ session('status') }}</x-ui.alert> @endif
        @if ($errors->has('material')) <x-ui.alert type="error" title="Materi belum dapat dihapus">{{ $errors->first('material') }}</x-ui.alert> @endif
        <x-ui.card>
            <form method="GET" class="admin-filter-form">
                <div class="admin-filter-form__field"><label class="ui-label" for="q">Cari judul atau isi</label><input class="ui-input" id="q" name="q" value="{{ request('q') }}" placeholder="Tulis kata yang dicari"></div>
                <div class="admin-filter-form__field"><label class="ui-label" for="tipe">Jenis</label><select class="ui-select" id="tipe" name="tipe"><option value="">Semua jenis</option><option value="materi" @selected(request('tipe') === 'materi')>Materi</option><option value="contoh" @selected(request('tipe') === 'contoh')>Contoh</option></select></div>
                <div class="admin-filter-form__field"><label class="ui-label" for="aktif">Status</label><select class="ui-select" id="aktif" name="aktif"><option value="">Semua status</option><option value="1" @selected(request('aktif') === '1')>Aktif</option><option value="0" @selected(request('aktif') === '0')>Nonaktif</option></select></div>
                <div class="admin-filter-form__actions"><x-ui.button type="submit">Terapkan</x-ui.button><x-ui.button variant="secondary" :href="route('admin.materials.index')">Bersihkan</x-ui.button></div>
            </form>
        </x-ui.card>
        @if ($materials->isEmpty())
            <x-ui.empty-state title="Belum ada materi" description="Tambahkan materi atau contoh agar dapat dipakai dalam layanan belajar."><x-ui.button :href="route('admin.materials.create')">Tambah materi</x-ui.button></x-ui.empty-state>
        @else
            <x-ui.table label="Daftar materi dan contoh">
                <thead><tr><th>Urutan</th><th>Materi</th><th>Jenis</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                @foreach ($materials as $material)
                    <tr>
                        <td>{{ $material->urutan }}</td>
                        <td><strong>{{ $material->judul }}</strong><div class="admin-table-secondary">{{ \Illuminate\Support\Str::limit(strip_tags($material->isi), 100) }}</div></td>
                        <td>{{ $material->tipe === 'materi' ? 'Materi' : 'Contoh' }}</td>
                        <td><x-ui.badge :type="$material->aktif ? 'success' : 'neutral'">{{ $material->aktif ? 'Aktif' : 'Nonaktif' }}</x-ui.badge></td>
                        <td><div class="admin-row-actions">
                            <form method="POST" action="{{ route('admin.materials.move', [$material, 'up']) }}">@csrf<button class="admin-icon-button" type="submit" aria-label="Naikkan urutan {{ $material->judul }}" title="Naikkan"><x-ui.icon name="arrow-up" size="18" /></button></form>
                            <form method="POST" action="{{ route('admin.materials.move', [$material, 'down']) }}">@csrf<button class="admin-icon-button" type="submit" aria-label="Turunkan urutan {{ $material->judul }}" title="Turunkan"><x-ui.icon name="arrow-down" size="18" /></button></form>
                            <a class="ui-button ui-button--secondary ui-button--small" href="{{ route('admin.materials.edit', $material) }}">Ubah</a>
                            <form method="POST" action="{{ route('admin.materials.status', $material) }}">@csrf @method('PATCH')<button class="ui-button ui-button--secondary ui-button--small" type="submit">{{ $material->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                            @if (! $material->aktif)
                                <x-ui.confirm-delete-modal :id="'hapus-materi-'.$material->id" :action="route('admin.materials.destroy', $material)" title="Hapus materi ini?" description="Materi yang sudah nonaktif akan dihapus permanen. Pastikan tidak sedang dipakai dalam kegiatan belajar.">Hapus</x-ui.confirm-delete-modal>
                            @else
                                <span class="admin-table-secondary">Nonaktifkan sebelum hapus</span>
                            @endif
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </x-ui.table>
            @include('admin.partials.pagination', ['paginator' => $materials])
        @endif
    </div>
</x-app-layout>
