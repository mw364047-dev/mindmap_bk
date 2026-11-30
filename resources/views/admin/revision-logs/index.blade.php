<x-app-layout>
    <x-slot name="header"><h1 class="ui-heading">Log revisi produk</h1></x-slot>
    <div class="admin-content-page">
        <div class="admin-page-intro"><div><p class="admin-eyebrow">CATATAN PENGEMBANGAN</p><p class="admin-lead">Catat temuan, sumber, tindakan, dan status perbaikan produk.</p></div><x-ui.button :href="route('admin.revision-logs.create')">Tambah catatan</x-ui.button></div>
        @if (session('status'))<x-ui.alert type="success" title="Tersimpan">{{ session('status') }}</x-ui.alert>@endif
        <x-ui.card><form method="GET" class="admin-filter-form"><div class="admin-filter-form__field"><label class="ui-label" for="status">Filter status</label><select class="ui-select" id="status" name="status"><option value="">Semua status</option><option value="baru" @selected(request('status') === 'baru')>Baru</option><option value="dikerjakan" @selected(request('status') === 'dikerjakan')>Dikerjakan</option><option value="selesai" @selected(request('status') === 'selesai')>Selesai</option></select></div><div class="admin-filter-form__actions"><x-ui.button type="submit">Terapkan</x-ui.button><x-ui.button variant="secondary" :href="route('admin.revision-logs.index')">Bersihkan</x-ui.button></div></form></x-ui.card>
        @if($revisionLogs->isEmpty())<x-ui.empty-state title="Belum ada catatan revisi" description="Tambahkan temuan saat ada bagian produk yang perlu diperbaiki."/>@else
        <x-ui.table label="Daftar log revisi"><thead><tr><th>Tanggal</th><th>Temuan</th><th>Sumber</th><th>Tindakan</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
        @foreach($revisionLogs as $log)<tr><td>{{ $log->tanggal?->format('d-m-Y') }}</td><td>{{ $log->temuan }}</td><td>{{ $log->sumber ?: '—' }}</td><td>{{ $log->tindakan ?: 'Belum dicatat' }}</td><td><x-ui.badge :type="match($log->status) {'selesai'=>'success','dikerjakan'=>'info',default=>'warning'}">{{ ucfirst($log->status) }}</x-ui.badge></td><td><div class="admin-row-actions"><a class="ui-button ui-button--secondary ui-button--small" href="{{ route('admin.revision-logs.edit', $log) }}">Ubah</a><x-ui.confirm-delete-modal :id="'hapus-revisi-'.$log->id" :action="route('admin.revision-logs.destroy', $log)" title="Hapus catatan revisi?" description="Catatan ini akan dihapus permanen.">Hapus</x-ui.confirm-delete-modal></div></td></tr>@endforeach
        </tbody></x-ui.table>
        @include('admin.partials.pagination', ['paginator' => $revisionLogs])
        @endif
    </div>
</x-app-layout>
