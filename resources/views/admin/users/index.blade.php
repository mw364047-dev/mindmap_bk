<x-app-layout>
    <x-slot name="header">
        <div class="admin-page-heading">
            <div><p class="ui-eyebrow">PENGELOLAAN AKUN</p><h1 class="ui-page-title">Akun guru dan siswa</h1><p class="ui-page-intro">Cari akun, ubah data, atau atur status akses.</p></div>
            <div class="admin-page-actions">
                <x-ui.button href="{{ route('admin.users.import.form') }}" variant="secondary">Impor siswa CSV</x-ui.button>
                <x-ui.button href="{{ route('admin.users.create') }}">Tambah akun</x-ui.button>
            </div>
        </div>
    </x-slot>

    <div class="admin-content-stack">
        @if (session('status')) <x-ui.alert type="success">{{ session('status') }}</x-ui.alert> @endif
        @if ($errors->has('account')) <x-ui.alert type="error">{{ $errors->first('account') }}</x-ui.alert> @endif

        @if (session('temporary_credentials'))
            <x-ui.card class="credential-once">
                <x-ui.alert type="success" title="Password sementara">{{ session('temporary_credentials.title') }} Catat sekarang; setelah meninggalkan halaman ini, password tidak ditampilkan lagi.</x-ui.alert>
                <div class="ui-table-wrap" role="region" aria-label="Password sementara akun" tabindex="0">
                    <table class="ui-table">
                        <thead><tr><th>Nama</th><th>Username</th><th>Password sementara</th></tr></thead>
                        <tbody>
                        @foreach (session('temporary_credentials.accounts', []) as $credential)
                            <tr><td>{{ $credential['name'] }}</td><td>{{ $credential['username'] }}</td><td><code>{{ $credential['password'] }}</code></td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        @endif

        @if (session('import_result'))
            @php($report = session('import_result'))
            <x-ui.card>
                <h2 class="ui-card-title">Ringkasan impor CSV</h2>
                <p>{{ $report['created'] }} siswa berhasil dibuat. {{ $report['failed_count'] }} baris tidak diproses.</p>
                <p class="ui-help">Pemisah terdeteksi: {{ $report['delimiter'] }}. Password sementara hanya ditampilkan pada pemuatan halaman ini.</p>
                @if (count($report['credentials']))
                    <div class="ui-table-wrap" role="region" aria-label="Kredensial sementara hasil impor" tabindex="0">
                        <table class="ui-table"><thead><tr><th>Username</th><th>Password sementara</th></tr></thead><tbody>
                        @foreach ($report['credentials'] as $credential)
                            <tr><td>{{ $credential['username'] }}</td><td><code>{{ $credential['temporary_password'] }}</code></td></tr>
                        @endforeach
                        </tbody></table>
                    </div>
                @endif
                @if (count($report['failed']))
                    <h3 class="ui-section-title">Baris yang gagal</h3>
                    <x-ui.table label="Baris CSV yang gagal"><thead><tr><th>Baris</th><th>Alasan</th></tr></thead><tbody>
                    @foreach ($report['failed'] as $failure)
                        <tr><td>{{ $failure['row'] }}</td><td>{{ $failure['reason'] }}</td></tr>
                    @endforeach
                    </tbody></x-ui.table>
                @else
                    <x-ui.alert type="success">Semua baris data berhasil diproses.</x-ui.alert>
                @endif
            </x-ui.card>
        @endif

        <x-ui.card>
            <form method="GET" action="{{ route('admin.users.index') }}" class="admin-filter-form">
                <div class="filter-search"><label class="ui-label" for="q">Cari nama, username, atau email</label><input class="ui-input" id="q" name="q" value="{{ request('q') }}" placeholder="Ketik kata pencarian"></div>
                <div><label class="ui-label" for="role">Peran</label><select class="ui-input" id="role" name="role"><option value="">Semua peran</option><option value="guru" @selected(request('role') === 'guru')>Guru BK</option><option value="siswa" @selected(request('role') === 'siswa')>Siswa</option></select></div>
                <div><label class="ui-label" for="aktif">Status</label><select class="ui-input" id="aktif" name="aktif"><option value="">Semua status</option><option value="1" @selected(request('aktif') === '1')>Aktif</option><option value="0" @selected(request('aktif') === '0')>Nonaktif</option></select></div>
                <div class="admin-filter-actions"><x-ui.button type="submit">Terapkan</x-ui.button><x-ui.button href="{{ route('admin.users.index') }}" variant="secondary">Reset</x-ui.button></div>
            </form>
        </x-ui.card>

        @if ($users->isEmpty())
            <x-ui.empty-state title="Akun belum ditemukan" description="Ubah kata pencarian atau filter. Kamu juga dapat menambahkan akun baru." />
        @else
            <x-ui.card>
                <div class="ui-table-wrap" role="region" aria-label="Daftar akun guru dan siswa" tabindex="0">
                    <table class="ui-table">
                        <thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Kelas / Responden</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td><strong>{{ $user->name }}</strong><br><span class="ui-help">{{ $user->email ?: 'Email belum diisi' }}</span></td>
                                <td>{{ $user->username }}</td>
                                <td><x-ui.badge :type="$user->role === 'guru' ? 'info' : 'neutral'">{{ $user->role === 'guru' ? 'Guru BK' : 'Siswa' }}</x-ui.badge></td>
                                <td>@if($user->role === 'siswa') {{ $user->studentProfile?->schoolClass?->nama_kelas ?? 'Belum ditempatkan' }}<br><span class="ui-help">{{ $user->studentProfile?->kode_responden }}</span> @else {{ $user->classesAsGuru->pluck('nama_kelas')->join(', ') ?: 'Belum mengampu kelas' }} @endif</td>
                                <td><x-ui.badge :type="$user->aktif ? 'success' : 'warning'">{{ $user->aktif ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>@if($user->must_change_password)<br><span class="ui-help">Menunggu ganti password</span>@endif</td>
                                <td class="admin-row-actions">
                                    <a class="ui-text-link" href="{{ route('admin.users.edit', $user) }}">Ubah</a>
                                    <form method="POST" action="{{ route('admin.users.reset-password', $user) }}">@csrf<button class="ui-text-button" type="submit">Reset password</button></form>
                                    <form method="POST" action="{{ route('admin.users.status', $user) }}">@csrf @method('PATCH')<button class="ui-text-button" type="submit">{{ $user->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                                    <x-ui.confirm-delete-modal :id="'hapus-akun-'.$user->id" :action="route('admin.users.destroy', $user)" title="Hapus akun ini?" description="Akun dan data yang terhubung akan mengikuti aturan penghapusan database. Tindakan ini tidak dapat dibatalkan.">Hapus</x-ui.confirm-delete-modal>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="admin-pagination">{{ $users->links('vendor.pagination.mindmap') }}</div>
            </x-ui.card>
        @endif
    </div>
</x-app-layout>
