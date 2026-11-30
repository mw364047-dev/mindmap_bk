<x-app-layout>
    <x-slot name="header">
        <p class="label-kecil">REFLEKSI YANG DIBAGIKAN</p>
        <h1>Refleksi belajar</h1>
        <p>Catatan ini dibagikan oleh {{ $reflection->user->name }}.</p>
    </x-slot>

    <section class="teacher-shared-detail">
        <article class="summary-reflection-grid">
            <div>
                <h2>Manfaat yang dirasakan</h2>
                <p>{{ $reflection->manfaat }}</p>
            </div>
            <div>
                <h2>Kendala</h2>
                <p>{{ $reflection->kendala }}</p>
            </div>
            <div>
                <h2>Rencana menerapkan di pelajaran</h2>
                <p>{{ $reflection->rencana }}</p>
            </div>
        </article>
        <div class="teacher-shared-detail__actions">
            <a class="ui-button ui-button--secondary" href="{{ route('guru.dashboard') }}">Kembali ke hasil dibagikan</a>
        </div>
    </section>
</x-app-layout>
