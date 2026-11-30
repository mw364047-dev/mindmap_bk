<x-app-layout>
    <x-slot name="header">
        <p class="student-eyebrow">LANGKAH BERIKUTNYA</p>
        <h1>{{ $stepLabel }}</h1>
        <p class="student-lead">Kamu sudah menyelesaikan langkah sebelumnya. Progresmu tetap tersimpan.</p>
    </x-slot>

    <section class="student-paper student-unavailable" aria-labelledby="step-unavailable-title">
        <x-ui.icon name="book-open" size="28" />
        <h2 id="step-unavailable-title">Langkah ini belum tersedia</h2>
        <p>Bagian {{ $stepLabel }} belum termasuk dalam fitur yang sedang diaktifkan. Kamu tidak kehilangan progres Materi dan Contoh yang sudah selesai.</p>
        <a class="ui-button ui-button--secondary" href="{{ route('siswa.dashboard') }}">Kembali ke dashboard</a>
    </section>
</x-app-layout>
