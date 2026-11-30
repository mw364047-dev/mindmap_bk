<x-app-layout>
    <x-slot name="header"><p class="ui-eyebrow">PENGELOLAAN AKUN</p><h1 class="ui-page-title">Impor siswa dari CSV</h1><p class="ui-page-intro">Satu baris yang gagal tidak menghentikan baris lain yang valid.</p></x-slot>
    <div class="admin-content-stack admin-form-width">
        @if ($errors->any()) <x-ui.alert type="error" title="File belum dapat diproses">{{ $errors->first('csv_file') }}</x-ui.alert> @endif
        <x-ui.card>
            <h2 class="ui-card-title">1. Unduh templat</h2>
            <p>Templat memakai kolom <code>nama;username;kelas</code>. Pemisah koma juga diterima.</p>
            <x-ui.button href="{{ route('admin.users.template') }}" variant="secondary"><x-ui.icon name="download" size="18"/> Unduh templat CSV</x-ui.button>
        </x-ui.card>
        <x-ui.card>
            <h2 class="ui-card-title">2. Unggah data siswa</h2>
            <form method="POST" action="{{ route('admin.users.import') }}" enctype="multipart/form-data" class="admin-form-stack">@csrf
                <div><label class="ui-label" for="csv_file">File CSV (maksimal 2 MB)</label><input class="ui-input" id="csv_file" name="csv_file" type="file" accept=".csv,.txt,text/csv" required>@error('csv_file')<p class="ui-error">{{ $message }}</p>@enderror</div>
                <p class="ui-help">Gunakan UTF-8 atau UTF-8 dengan BOM. Excel Indonesia yang memakai titik koma didukung. Maksimal 500 baris data per file. Kelas harus sudah dibuat dan nama kelas harus unik.</p>
                <div class="admin-form-actions"><x-ui.button type="submit">Proses impor siswa</x-ui.button><x-ui.button href="{{ route('admin.users.index') }}" variant="secondary">Kembali</x-ui.button></div>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>
