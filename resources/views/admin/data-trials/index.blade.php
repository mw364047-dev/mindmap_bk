<x-app-layout>
    <x-slot name="header"><h1 class="ui-heading">Penghapusan data uji coba</h1></x-slot>
    <div class="admin-content-page admin-form-wrap">
        @if(session('status'))<x-ui.alert type="success" title="Selesai">{{ session('status') }}</x-ui.alert>@endif
        <x-ui.alert type="info" title="Privasi isi siswa tetap dijaga">Halaman ini hanya menampilkan jumlah data. Admin tidak dapat membuka isi mind map atau refleksi siswa.</x-ui.alert>
        <x-ui.card title="Jumlah data yang akan dihapus" description="Angka berikut dihitung tanpa membaca isi kolom privat.">
            <dl class="admin-count-list">
                <div><dt>Mind map</dt><dd>{{ number_format($counts['mindmaps']) }}</dd></div>
                <div><dt>Refleksi</dt><dd>{{ number_format($counts['reflections']) }}</dd></div>
                <div><dt>Jawaban latihan</dt><dd>{{ number_format($counts['practice_answers']) }}</dd></div>
            </dl>
        </x-ui.card>
        <x-ui.card title="Hapus data uji coba" description="Tindakan ini menghapus seluruh mind map, refleksi, dan jawaban latihan. Akun, kelas, materi, template umpan balik, dan log aktivitas tidak dihapus.">
            <p class="admin-danger-note">Gunakan hanya setelah memastikan data yang tersimpan memang data uji coba. Tindakan ini tidak dapat dibatalkan.</p>
            @if($errors->any())<x-ui.alert type="error" title="Konfirmasi belum sesuai">{{ $errors->first() }}</x-ui.alert>@endif
            <button type="button" class="ui-button ui-button--danger" data-dialog-open="hapus-data-uji-coba">Hapus semua data uji coba</button>
            <dialog class="ui-dialog admin-confirm-dialog" id="hapus-data-uji-coba" aria-labelledby="hapus-data-title" aria-describedby="hapus-data-description">
                <div class="ui-dialog__inner">
                    <h2 class="ui-dialog__title" id="hapus-data-title">Konfirmasi penghapusan data</h2>
                    <p class="ui-dialog__description" id="hapus-data-description">Semua mind map, refleksi, dan jawaban latihan akan dihapus permanen. Data master dan akun tetap ada.</p>
                    <form method="POST" action="{{ route('admin.data-trials.destroy') }}" class="admin-form-stack">
                        @csrf @method('DELETE')
                        <div class="ui-field"><label class="ui-label" for="confirmation">Ketik HAPUS untuk melanjutkan</label><input class="ui-input" id="confirmation" name="confirmation" required autocomplete="off" pattern="HAPUS" title="Ketik HAPUS dengan huruf kapital."><p class="ui-help">Ketik kata HAPUS dengan huruf kapital.</p></div>
                        <div class="ui-field"><label class="ui-label" for="current_password">Kata sandi admin saat ini</label><input class="ui-input" id="current_password" type="password" name="current_password" required autocomplete="current-password"></div>
                        <div class="ui-dialog__actions"><button type="button" class="ui-button ui-button--secondary" data-dialog-close>Batal</button><button type="submit" class="ui-button ui-button--danger">Hapus data sekarang</button></div>
                    </form>
                </div>
            </dialog>
        </x-ui.card>
    </div>
</x-app-layout>
