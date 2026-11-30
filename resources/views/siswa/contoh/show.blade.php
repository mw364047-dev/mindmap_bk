<x-app-layout>
    <x-slot name="header">
        <p class="student-eyebrow">LANGKAH 2 · CONTOH</p>
        <h1>Lihat contoh mind map</h1>
        <p class="student-lead">Perhatikan hubungan topik utama dan cabang. Contoh ini hanya untuk dilihat, bukan untuk diubah.</p>
    </x-slot>

    <div class="student-learning-stack">
        @if (session('status'))
            <x-ui.alert type="success" title="Progres tersimpan">{{ session('status') }}</x-ui.alert>
        @endif
        @if ($errors->has('contoh'))
            <x-ui.alert type="error" title="Contoh belum selesai">{{ $errors->first('contoh') }}</x-ui.alert>
        @endif

        @if (! $material || $exampleError)
            <x-ui.empty-state
                title="Contoh belum siap ditampilkan"
                :description="$exampleError ?: 'Guru BK belum menerbitkan contoh mind map. Progres langkah ini belum akan ditandai selesai.'"
            />
        @else
            <section class="student-paper" aria-labelledby="example-title">
                <p class="student-eyebrow">CONTOH MIND MAP</p>
                <h2 id="example-title">{{ $material->judul }}</h2>
                @if (trim(strip_tags($material->isi)) !== '')
                    <div class="student-material-content">{!! app(\App\Services\HtmlSanitizer::class)->clean($material->isi) !!}</div>
                @endif

                <div class="student-map-frame">
                    <div class="student-map-frame__heading">
                        <h3>Peta gagasan</h3>
                        <span class="student-readonly-label"><x-ui.icon name="lock" size="15" /> Hanya lihat</span>
                    </div>
                    <div id="student-example-map" class="student-jsmind" role="img" aria-label="Mind map Pengelolaan Waktu Belajar. Rincian cabang dijelaskan setelah peta."></div>
                    <p id="student-map-status" class="student-map-status" role="status" aria-live="polite">Menyiapkan peta contoh…</p>
                </div>

                <section class="student-branch-notes" aria-labelledby="branch-notes-title">
                    <h3 id="branch-notes-title">Penjelasan tiap cabang</h3>
                    <ol>
                        @foreach ($branches as $branch)
                            <li>
                                <h4>{{ $branch['topic'] }}</h4>
                                <p>{{ $branch['description'] }}</p>
                            </li>
                        @endforeach
                    </ol>
                </section>

                <form method="POST" action="{{ route('siswa.contoh.complete') }}" class="student-finish-form">
                    @csrf
                    <p>Setelah melihat peta dan membaca penjelasan cabangnya, tandai langkah ini selesai.</p>
                    <button type="submit" class="ui-button ui-button--primary">
                        Selesai melihat contoh <x-ui.icon name="check" size="18" />
                    </button>
                </form>
            </section>
        @endif
    </div>

    @if ($mapData)
        @push('head')
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/jsmind@0.9.1/style/jsmind.min.css">
        @endpush
        @push('scripts')
            <script id="student-example-data" type="application/json">@json($mapData)</script>
            <script>
                (() => {
                    const mapElement = document.getElementById('student-example-map');
                    const statusElement = document.getElementById('student-map-status');
                    const dataElement = document.getElementById('student-example-data');

                    if (!mapElement || !statusElement || !dataElement) return;

                    const showFallbackMessage = () => {
                        statusElement.textContent = 'Peta visual tidak termuat. Kamu tetap bisa mempelajari semua cabang melalui penjelasan di bawah peta.';
                    };

                    const renderMap = () => {
                        if (typeof window.jsMind !== 'function') {
                            showFallbackMessage();
                            return;
                        }

                        try {
                            const mindData = JSON.parse(dataElement.textContent);
                            const mind = new window.jsMind({
                                container: 'student-example-map',
                                editable: false,
                                mode: 'full',
                                view: {
                                    hmargin: 56,
                                    vmargin: 38,
                                    line_width: 2,
                                },
                            });

                            mind.show(mindData);
                            mind.disable_edit();
                            statusElement.textContent = 'Peta contoh berhasil dimuat. Peta ini hanya dapat dilihat.';
                        } catch (error) {
                            console.error('Gagal memuat contoh jsMind.', error);
                            showFallbackMessage();
                        }
                    };

                    const script = document.createElement('script');
                    script.src = 'https://cdn.jsdelivr.net/npm/jsmind@0.9.1/es6/jsmind.min.js';
                    script.onload = renderMap;
                    script.onerror = showFallbackMessage;
                    document.head.appendChild(script);
                })();
            </script>
        @endpush
    @endif
</x-app-layout>
