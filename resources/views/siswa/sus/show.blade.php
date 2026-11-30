<x-app-layout>
    <x-slot name="header">
        <p class="student-eyebrow">ANGKET KEMUDAHAN PENGGUNAAN</p>
        <h1>Bagaimana pengalamanmu menggunakan website ini?</h1>
        <p class="student-lead">Pilih satu jawaban untuk setiap pernyataan. Jawabanmu membantu kami memperbaiki Mind Map Interaktif BK.</p>
    </x-slot>

    <div class="sus-page sus-page--student">
        @if (session('status'))
            <x-ui.alert type="success" title="Jawaban tersimpan">{{ session('status') }}</x-ui.alert>
        @endif

        @if ($errors->any())
            <x-ui.alert type="error" title="Masih ada jawaban yang perlu dipilih">Periksa pernyataan yang ditandai, lalu pilih satu jawaban pada setiap pernyataan.</x-ui.alert>
        @endif

        <section class="sus-instruction" aria-labelledby="sus-instruction-title">
            <x-ui.icon name="info" size="22" />
            <div>
                <h2 id="sus-instruction-title">Cara mengisi</h2>
                <p>Gunakan pengalamanmu sendiri setelah mencoba website. Tidak ada jawaban benar atau salah.</p>
                <div class="sus-scale-legend" aria-label="Arti skala jawaban">
                    <span><strong>1</strong> Sangat tidak setuju</span>
                    <span><strong>2</strong> Tidak setuju</span>
                    <span><strong>3</strong> Netral</span>
                    <span><strong>4</strong> Setuju</span>
                    <span><strong>5</strong> Sangat setuju</span>
                </div>
            </div>
        </section>

        @if ($setting->batas_pengisian_at)
            <p class="sus-deadline-note">
                Batas pengisian dan perubahan jawaban: <strong>{{ $setting->batas_pengisian_at->format('d/m/Y H:i') }}</strong>.
            </p>
        @else
            <p class="sus-deadline-note">Batas waktu belum ditetapkan. Jawaban dapat diubah sampai admin mengatur batas pengisian.</p>
        @endif

        @if ($canEdit)
            <form method="POST" action="{{ route('siswa.sus.store') }}" class="sus-form">
                @csrf
                @foreach ($questions as $key => $question)
                    @php($number = (int) substr($key, 1))
                    <fieldset class="sus-question @error($key) is-invalid @enderror">
                        <legend>
                            <span class="sus-question__number">{{ $number }}</span>
                            <span>{{ $question }}</span>
                        </legend>
                        <div class="sus-options" role="radiogroup" aria-label="Jawaban pernyataan {{ $number }}">
                            @foreach ([1, 2, 3, 4, 5] as $value)
                                <label class="sus-option" aria-label="{{ $value }} - {{ [1 => 'Sangat tidak setuju', 2 => 'Tidak setuju', 3 => 'Netral', 4 => 'Setuju', 5 => 'Sangat setuju'][$value] }}">
                                    <input
                                        type="radio"
                                        name="{{ $key }}"
                                        value="{{ $value }}"
                                        @checked((string) old($key, $response ? $response->{$key} : '') === (string) $value)
                                        required
                                    >
                                    <span>
                                        {{ $value }}
                                        @if ((string) old($key, $response ? $response->{$key} : '') === (string) $value)
                                            <x-ui.icon name="check" size="14" />
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error($key)
                            <p class="sus-field-error">{{ $message }}</p>
                        @enderror
                    </fieldset>
                @endforeach

                <div class="sus-form-footer">
                    <p>Pastikan semua 10 pernyataan sudah dijawab. Skor hasil angket tidak ditampilkan pada akun siswa.</p>
                    <x-ui.button type="submit" variant="primary">
                        {{ $response ? 'Simpan perubahan' : 'Kirim jawaban' }}
                        <x-ui.icon name="arrow-right" size="18" />
                    </x-ui.button>
                </div>
            </form>
        @else
            @if ($response)
                <x-ui.alert type="info" title="Periode perubahan sudah ditutup">Jawabanmu sudah tersimpan pada {{ $response->updated_at?->format('d/m/Y H:i') }}. Kamu masih dapat melihat jawaban, tetapi tidak dapat mengubahnya setelah batas waktu.</x-ui.alert>
                <div class="sus-form sus-form--readonly">
                    @foreach ($questions as $key => $question)
                        @php($number = (int) substr($key, 1))
                        <fieldset class="sus-question">
                            <legend><span class="sus-question__number">{{ $number }}</span><span>{{ $question }}</span></legend>
                            <div class="sus-options" aria-label="Jawaban tersimpan untuk pernyataan {{ $number }}">
                                @foreach ([1, 2, 3, 4, 5] as $value)
                                    <span class="sus-option {{ (int) $response->{$key} === $value ? 'is-selected' : '' }}">
                                        <span>{{ $value }}</span>
                                        @if ((int) $response->{$key} === $value)
                                            <x-ui.icon name="check" size="14" />
                                        @endif
                                    </span>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                </div>
            @else
                <x-ui.empty-state
                    title="Periode pengisian sudah ditutup"
                    description="Admin sudah menetapkan batas waktu dan periode pengisian telah berakhir. Kamu tidak perlu mengirim ulang angket."
                />
            @endif
        @endif

        <div class="sus-page-actions">
            <a class="ui-button ui-button--secondary" href="{{ route('siswa.dashboard') }}">
                <x-ui.icon name="arrow-left" size="18" /> Kembali ke dashboard
            </a>
        </div>
    </div>
</x-app-layout>
