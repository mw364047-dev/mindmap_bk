<x-app-layout>
    <x-slot name="header">
        <div class="mindmap-editor-heading">
            <div>
                <p class="label-kecil">LANGKAH 6 · KANVAS MIND MAP</p>
                <h1>{{ $topic->judul }}</h1>
                <p>Pilih node, lalu gunakan tombol untuk menambah atau mengubah gagasan. Setiap node maksimal 60 karakter. Mind map dapat memuat sampai 100 node.</p>
            </div>
            <a class="ui-button ui-button--secondary" href="{{ $routes['back'] }}">
                <x-ui.icon name="arrow-left" size="18" /> Kembali ke daftar
            </a>
        </div>
    </x-slot>

    <div class="mindmap-editor" data-mindmap-editor data-map-id="{{ $mindmap->id }}">
        <script type="application/json" data-mindmap-config>{!! json_encode([
            'dataUrl' => $routes['data'],
            'saveUrl' => $routes['save'],
            'finalizeUrl' => $routes['finalize'],
            'versionsUrl' => $routes['versions'],
            'feedbackUrl' => $routes['feedback'],
            'initialFeedback' => $latestFeedback ? [
                'hasil_cek' => $latestFeedback->hasil_cek,
                'jumlah_terpenuhi' => $latestFeedback->jumlah_terpenuhi,
                'jumlah_aturan' => 8,
                'ringkasan' => $latestFeedback->jumlah_terpenuhi . ' dari 8 hal sudah terpenuhi.',
                'created_at' => $latestFeedback->created_at?->toISOString(),
            ] : null,
            'initialData' => $mindmap->data_json ?: ['pusat' => $topic->judul, 'cabang' => [], 'relasi' => []],
            'initialLockVersion' => $mindmap->lock_version ?? 0,
            'initialStatus' => $mindmap->status,
            'initialVersion' => $mindmap->versi,
            'keywords' => array_values($keywords),
            'topicTitle' => $topic->judul,
        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>

        <div class="mindmap-toolbar" role="toolbar" aria-label="Alat kanvas mind map">
            <div class="mindmap-toolbar__group">
                <button type="button" class="ui-button ui-button--secondary" data-action="add-child">Tambah anak</button>
                <button type="button" class="ui-button ui-button--secondary" data-action="add-sibling">Tambah setara</button>
                <button type="button" class="ui-button ui-button--secondary" data-action="edit">Ubah teks</button>
                <button type="button" class="ui-button ui-button--secondary" data-action="delete">Hapus node</button>
            </div>
                                    <div class="mindmap-toolbar__group mindmap-layout-switch" role="group" aria-label="Arah anak dari node terpilih">
                <span class="mindmap-layout-switch__label">Arah anak node terpilih</span>
                <button type="button" class="ui-button ui-button--secondary" data-node-layout="vertical" aria-pressed="true">Vertikal</button>
                <button type="button" class="ui-button ui-button--secondary" data-node-layout="horizontal" aria-pressed="false">Horizontal</button>
                <span class="mindmap-layout-switch__hint" data-node-layout-hint role="status">Pilih node untuk mengatur arah anaknya.</span>
            </div><div class="mindmap-toolbar__group">
                <button type="button" class="ui-button ui-button--secondary" data-action="connect" aria-pressed="false">Hubungkan dua node</button>
                <label class="mindmap-color-control" for="mindmap-color">Warna cabang</label>
                <select id="mindmap-color" data-color-select aria-label="Warna cabang">
                    <option value="primer">Teal</option>
                    <option value="aksen">Terakota</option>
                    <option value="stabilo">Stabilo</option>
                    <option value="sukses">Hijau</option>
                    <option value="info">Biru</option>
                </select>
            </div>
            <div class="mindmap-toolbar__group">
                <button type="button" class="ui-button ui-button--secondary" data-action="undo" disabled>Urungkan</button>
                <button type="button" class="ui-button ui-button--secondary" data-action="redo" disabled>Ulangi</button>
                <button type="button" class="ui-button ui-button--secondary" data-action="zoom-out" aria-label="Perkecil kanvas"><x-ui.icon name="minus" size="18" /></button>
                <button type="button" class="ui-button ui-button--secondary" data-action="zoom-in" aria-label="Perbesar kanvas"><x-ui.icon name="plus" size="18" /></button>
                <button type="button" class="ui-button ui-button--secondary" data-action="export-png">Ekspor PNG</button>
                <button type="button" class="ui-button ui-button--secondary" data-action="export">Ekspor JSON</button>
            </div>
            <div class="mindmap-toolbar__group mindmap-toolbar__group--save">
                <button type="button" class="ui-button ui-button--secondary" data-action="save">Simpan draf</button>
                <button type="button" class="ui-button ui-button--secondary" data-action="check-feedback">Periksa mind map</button>
                <button type="button" class="ui-button ui-button--primary" data-action="finalize">Finalisasi</button>
            </div>
        </div>

        <div class="mindmap-save-status" data-save-status role="status" aria-live="polite">
            <span class="mindmap-save-status__dot" aria-hidden="true"></span>
            <span data-save-message>Draf siap. Perubahan disimpan otomatis setiap 30 detik.</span>
            <span data-version-label>Versi final: {{ $mindmap->versi }}</span>
        </div>

        <div class="mindmap-workspace">
            <section class="mindmap-canvas-panel" aria-label="Kanvas mind map">
                <p class="mindmap-canvas-hint">Pilih node di kanvas. Gunakan tombol di atas untuk menambah, mengubah, menghapus, atau menghubungkan gagasan.</p>
                <div class="mindmap-canvas-frame">
                    <div id="mindmap-canvas" class="mindmap-canvas-host" tabindex="0" aria-label="Kanvas mind map interaktif"></div>
                </div>
                <p class="mindmap-keyboard-hint">Keyboard: Tab untuk berpindah ke node dan tombol. Enter atau Spasi untuk memilih node. Tombol di atas tidak memerlukan drag.</p>
                <section class="mindmap-relations-list" aria-labelledby="mindmap-relations-title">
                    <h2 id="mindmap-relations-title">Garis penghubung</h2>
                    <p data-relations-summary>Belum ada garis penghubung.</p>
                </section>
            </section>

            <aside class="mindmap-side-panel" aria-label="Kata kunci dan riwayat versi">
                <details class="mindmap-drawer" open>
                    <summary>Kata kunci dari latihan</summary>
                    <p>Klik kata untuk menambahkannya ke node terpilih. Pilih node pusat untuk membuat cabang utama.</p>
                    <div class="mindmap-keyword-list" data-keyword-list>
                        @forelse ($keywords as $keyword)
                            <button class="mindmap-keyword" type="button" data-keyword="{{ $keyword }}">{{ $keyword }} <x-ui.icon name="plus" size="16" /></button>
                        @empty
                            <p class="mindmap-empty-keywords">Kata kunci dari latihan belum tersedia untuk topik ini.</p>
                        @endforelse
                    </div>
                </details>

                <details class="mindmap-history" data-history-panel>
                    <summary>Riwayat versi</summary>
                    <p>Versi final tersimpan di sini. Draf yang belum difinalisasi tidak menambah nomor versi.</p>
                    <button type="button" class="ui-button ui-button--secondary" data-action="load-versions">Muat riwayat versi</button>
                    <div data-version-list class="mindmap-version-list"></div>
                </details>
            </aside>
        </div>
        <section class="mindmap-feedback-panel" data-feedback-panel aria-labelledby="mindmap-feedback-title">
            <div class="mindmap-feedback-panel__heading">
                <div>
                    <p class="label-kecil">CATATAN UNTUK PERBAIKAN</p>
                    <h2 id="mindmap-feedback-title">Periksa struktur mind map</h2>
                    <p>Delapan hal ini membantu kamu merapikan topik, cabang, dan hubungan antargagasan.</p>
                </div>
            </div>
            <div data-feedback-alert aria-live="polite">
                <x-ui.alert type="info" title="Belum diperiksa">Tekan tombol Periksa mind map. Draf akan disimpan lebih dahulu sebelum diperiksa.</x-ui.alert>
            </div>
            <ul class="student-checklist mindmap-feedback-checklist" data-feedback-list aria-label="Daftar pemeriksaan mind map" hidden></ul>
        </section>

        <p class="mindmap-conflict-message" data-conflict-message role="alert" hidden></p>
    </div>
</x-app-layout>
