<x-app-layout>
    <x-slot name="header"><h1 class="ui-heading">Template pesan umpan balik</h1></x-slot>
    <div class="admin-content-page">
        <div class="admin-page-intro"><div><p class="admin-eyebrow">PESAN UNTUK SISWA</p><p class="admin-lead">Satu pesan untuk setiap aturan. Gunakan kalimat yang jelas dan mendukung.</p></div>@if ($templates->count() < 8)<x-ui.button :href="route('admin.feedback-templates.create')">Tambah aturan yang belum ada</x-ui.button>@endif</div>
        @if (session('status'))<x-ui.alert type="success" title="Tersimpan">{{ session('status') }}</x-ui.alert>@endif
        @if ($templates->isEmpty())<x-ui.empty-state title="Belum ada template" description="Tambahkan pesan untuk aturan 1 sampai 8."/>@else
        <x-ui.table label="Daftar template umpan balik"><thead><tr><th>Aturan</th><th>Pesan</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
        @foreach ($templates as $template)<tr><td>Aturan {{ $template->aturan_no }}</td><td>{{ $template->pesan }}</td><td><x-ui.badge :type="$template->aktif ? 'success' : 'neutral'">{{ $template->aktif ? 'Aktif' : 'Nonaktif' }}</x-ui.badge></td><td><div class="admin-row-actions"><a class="ui-button ui-button--secondary ui-button--small" href="{{ route('admin.feedback-templates.edit', $template) }}">Ubah</a><x-ui.confirm-delete-modal :id="'hapus-template-'.$template->id" :action="route('admin.feedback-templates.destroy', $template)" title="Hapus pesan aturan ini?" description="Aturan akan tetap ada, tetapi belum memiliki pesan sampai admin membuatnya kembali.">Hapus</x-ui.confirm-delete-modal></div></td></tr>@endforeach
        </tbody></x-ui.table>
        @include('admin.partials.pagination', ['paginator' => $templates])
        @endif
    </div>
</x-app-layout>
