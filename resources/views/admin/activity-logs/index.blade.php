<x-app-layout>
    <x-slot name="header"><h1 class="ui-heading">Log aktivitas</h1></x-slot>
    <div class="admin-content-page">
        <p class="admin-eyebrow">CATATAN SISTEM · BACA SAJA</p>
        <p class="admin-lead">Log menampilkan jenis aksi dan waktu. Isi mind map, refleksi, jawaban, serta data pribadi siswa tidak ditampilkan di sini.</p>
        @if($logs->isEmpty())
            <x-ui.empty-state title="Belum ada aktivitas tercatat" description="Catatan login dan perubahan data master akan muncul setelah ada aktivitas."/>
        @else
            <x-ui.table label="Daftar aktivitas sistem"><thead><tr><th>Waktu</th><th>Akun ID</th><th>Aktivitas</th></tr></thead><tbody>
            @foreach($logs as $log)<tr><td>{{ $log->waktu?->format('d-m-Y H:i') }}</td><td>{{ $log->user_id ? 'Akun #'.$log->user_id : 'Sistem' }}</td><td>{{ $log->aksi }}</td></tr>@endforeach
            </tbody></x-ui.table>
            @include('admin.partials.pagination', ['paginator' => $logs])
        @endif
    </div>
</x-app-layout>
