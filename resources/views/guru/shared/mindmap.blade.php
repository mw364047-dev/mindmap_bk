<x-app-layout>
    <x-slot name="header">
        <p class="label-kecil">MIND MAP YANG DIBAGIKAN</p>
        <h1>{{ $mindmap->topic?->judul ?? ($mindmap->data_json['pusat'] ?? 'Mind Map') }}</h1>
        <p>Hasil final yang dibagikan oleh {{ $mindmap->user->name }}.</p>
    </x-slot>

    <section class="teacher-shared-detail">
        <div class="mindmap-summary-map">
            <div class="mindmap-summary-root">{{ $mindmap->data_json['pusat'] ?? 'Topik utama' }}</div>
            @if (!empty($mindmap->data_json['cabang']))
                <div class="mindmap-summary-branches">
                    @foreach ($mindmap->data_json['cabang'] as $branch)
                        @php
                            $branchColor = in_array($branch['warna'] ?? 'primer', ['primer', 'aksen', 'stabilo', 'sukses', 'info'], true)
                                ? ($branch['warna'] ?? 'primer')
                                : 'primer';
                        @endphp
                        <article class="mindmap-summary-branch mindmap-summary-branch--{{ $branchColor }}">
                            <h3>{{ $branch['label'] ?? '' }}</h3>
                            @if (!empty($branch['anak']))
                                <ul class="mindmap-summary-node-list">
                                    @foreach ($branch['anak'] as $node)
                                        @include('siswa.ringkasan.partials.node', ['node' => $node])
                                    @endforeach
                                </ul>
                            @endif
                        </article>
                    @endforeach
                </div>
            @else
                <p class="mindmap-summary-empty">Belum ada cabang pada mind map ini.</p>
            @endif
        </div>

        <div class="teacher-shared-detail__actions">
            <a class="ui-button ui-button--secondary" href="{{ route('guru.dashboard') }}">Kembali ke hasil dibagikan</a>
        </div>
    </section>
</x-app-layout>
