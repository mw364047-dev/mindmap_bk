<x-app-layout>
    <x-slot name="header">
        <p class="label-kecil">{{ $topic->judul }}</p>
        <h1>{{ ['topik' => 'Tentukan topik utama', 'kata_kunci' => 'Pilih kata kunci', 'cabang' => 'Kelompokkan cabang'][$type] }}</h1>
        <p class="practice-intro">{{ $question->pertanyaan }}</p>
    </x-slot>

    <div class="practice-page-topline">
        <a class="practice-back-link" href="{{ route('siswa.latihan.index') }}"><x-ui.icon name="arrow-left" size="18" /> Semua topik</a>
        <span class="practice-topic-label">Tingkat {{ $topic->tingkat }}</span>
    </div>

    <x-ui.steps
        :items="['Topik utama', 'Kata kunci', 'Kelompok cabang']"
        :current="array_search($type, ['topik', 'kata_kunci', 'cabang'], true) + 1"
        label="Tiga latihan pada topik ini"
    />

    @if (session('status'))
        <div class="practice-flash"><x-ui.alert type="info" title="Catatan">{{ session('status') }}</x-ui.alert></div>
    @endif

    @if ($issues !== [])
        <x-ui.alert type="error" title="Latihan belum siap">{{ $issues[0] }}</x-ui.alert>
    @else
        <section class="practice-panel" aria-labelledby="practice-question-heading">
            <div class="practice-panel__eyebrow">{{ ['topik' => 'LATIHAN 1 DARI 3', 'kata_kunci' => 'LATIHAN 2 DARI 3', 'cabang' => 'LATIHAN 3 DARI 3'][$type] }}</div>

            @if ($type === 'topik')
                <h2 class="practice-panel__title" id="practice-question-heading">Baca teks, lalu pilih topik utamanya.</h2>
                <div class="practice-passage" aria-label="Teks bacaan">
                    <p>{{ $topic->teks_materi }}</p>
                </div>

                <form class="practice-answer-form" data-practice-form data-type="topik" data-endpoint="{{ route('siswa.latihan.answer', [$topic, $type]) }}">
                    @csrf
                    <fieldset class="practice-options">
                        <legend>{{ $question->pertanyaan }}</legend>
                        @foreach (['A', 'B', 'C', 'D'] as $letter)
                            <label class="practice-option">
                                <input type="radio" name="pilihan" value="{{ $letter }}" @checked(($savedAnswer['pilihan'] ?? '') === $letter)>
                                <span class="practice-option__letter">{{ $letter }}</span>
                                <span>{{ $question->opsi[$letter] }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                    <button class="ui-button ui-button--primary" type="submit" @disabled($issues !== [])>Simpan jawaban</button>
                </form>

                <div class="practice-response" data-response role="status" aria-live="polite" @if (! array_key_exists('pilihan', $savedAnswer)) hidden @endif>
                    @if (array_key_exists('pilihan', $savedAnswer))
                        <p class="practice-response__message">{{ $practice->topikIsCorrect($question, $savedAnswer['pilihan']) ? 'Pilihanmu sesuai dengan gagasan utama. Kamu bisa lanjut ke kata kunci.' : 'Jawabanmu sudah tersimpan. Baca penjelasannya, lalu coba pilih lagi.' }}</p>
                        @if ($question->penjelasan)<p class="practice-response__explanation"><strong>Penjelasan:</strong> {{ $question->penjelasan }}</p>@endif
                    @endif
                </div>
                <a class="ui-button ui-button--secondary practice-next-link" data-next-link href="{{ route('siswa.latihan.show', [$topic, 'kata_kunci']) }}" @if (! $practice->topikIsCorrect($question, $savedAnswer['pilihan'] ?? null)) hidden @endif>Lanjut ke kata kunci <x-ui.icon name="arrow-right" size="18" /></a>

            @elseif ($type === 'kata_kunci')
                <h2 class="practice-panel__title" id="practice-question-heading">Klik kata yang menurutmu penting.</h2>
                <p class="practice-help">Pilih paling banyak delapan kata. Klik kata yang sama lagi untuk membatalkan pilihan.</p>
                <div class="practice-keyword-passage" data-keyword-passage data-keyword-options="{{ json_encode($question->opsi, JSON_UNESCAPED_UNICODE) }}" data-keyword-selected="{{ json_encode($savedAnswer['kata_kunci'] ?? [], JSON_UNESCAPED_UNICODE) }}">
                    <p class="practice-passage__text">{{ $topic->teks_materi }}</p>
                </div>
                <div class="practice-keyword-toolbar">
                    <p class="practice-keyword-count" data-keyword-count aria-live="polite">Pilihan: {{ count($savedAnswer['kata_kunci'] ?? []) }} dari 8 · Sisa  {{ max(0, 8 - count($savedAnswer['kata_kunci'] ?? [])) }}</p>
                    <button class="ui-button ui-button--primary" type="button" data-keyword-save data-endpoint="{{ route('siswa.latihan.answer', [$topic, $type]) }}">Simpan pilihan kata</button>
                </div>
                <div class="practice-response" data-response role="status" aria-live="polite" @if (! array_key_exists('kata_kunci', $savedAnswer)) hidden @endif>
                    @if (array_key_exists('kata_kunci', $savedAnswer))
                        @php($keywordCount = $practice->evaluateKeywords($question, $savedAnswer['kata_kunci']))
                        <p class="practice-response__message">{{ $keywordCount['found'] }} dari {{ $keywordCount['total'] }} kata acuan sudah kamu temukan.</p>
                    @endif
                </div>
                <a class="ui-button ui-button--secondary practice-next-link" data-next-link href="{{ route('siswa.latihan.show', [$topic, 'cabang']) }}" @if (! array_key_exists('kata_kunci', $savedAnswer)) hidden @endif>Lanjut ke kelompok cabang <x-ui.icon name="arrow-right" size="18" /></a>

            @else
                <h2 class="practice-panel__title" id="practice-question-heading">Seret kata ke kelompok yang sesuai.</h2>
                <p class="practice-help">Satu kata boleh masuk ke lebih dari satu kelompok. Di HP, kamu juga bisa memilih kelompok dari menu pada setiap kata.</p>
                @php($savedGroups = $savedAnswer['kelompok'] ?? [])
                <form class="practice-answer-form" data-practice-form data-type="cabang" data-endpoint="{{ route('siswa.latihan.answer', [$topic, $type]) }}">
                    @csrf
                    <section class="branch-pool" aria-labelledby="branch-pool-heading">
                        <div class="branch-section-heading">
                            <h3 id="branch-pool-heading">Kata yang tersedia</h3>
                            <p>Seret salinannya ke kelompok. Daftar ini tetap tersedia bila satu kata perlu dipakai lagi.</p>
                        </div>
                        <ul class="branch-dropzone branch-dropzone--pool" data-branch-pool aria-label="Daftar kata yang dapat dikelompokkan">
                            @foreach ($question->opsi as $word)
                                @include('siswa.latihan.partials.branch-word', ['word' => $word, 'groups' => $branchGroups, 'inPool' => true])
                            @endforeach
                        </ul>
                    </section>

                    <div class="branch-groups" data-branch-groups>
                        @foreach ($branchGroups as $groupIndex => $groupLabel)
                            @php($existingWords = collect($savedGroups)->first(fn ($items, $label) => $practice->normalize((string) $label) === $practice->normalize($groupLabel)) ?? [])
                            <section class="branch-group" aria-labelledby="branch-group-{{ $groupIndex }}-title">
                                <div class="branch-section-heading">
                                    <h3 id="branch-group-{{ $groupIndex }}-title">{{ $groupLabel }}</h3>
                                    <span class="branch-group__count" data-group-count>{{ count($existingWords) }} kata</span>
                                </div>
                                <ul class="branch-dropzone" data-branch-zone data-group-label="{{ $groupLabel }}" aria-label="Kelompok {{ $groupLabel }}">
                                    @foreach ($existingWords as $savedWord)
                                        @include('siswa.latihan.partials.branch-word', ['word' => $savedWord, 'groups' => $branchGroups, 'inPool' => false])
                                    @endforeach
                                </ul>
                            </section>
                        @endforeach
                    </div>

                    <div class="practice-keyboard-note">
                        <x-ui.icon name="info" size="18" />
                        <p>Dari daftar kata, pilih “Tambahkan ke kelompok”. Pada kartu di dalam kelompok, pilih “Pindahkan ke kelompok” untuk memindahkannya. Ambil salinan lagi dari daftar kata bila ingin memakai kata yang sama di kelompok lain.</p>
                    </div>
                    <button class="ui-button ui-button--primary" type="submit">Simpan susunan cabang</button>
                </form>

                <div class="practice-response" data-response role="status" aria-live="polite" @if (! array_key_exists('kelompok', $savedAnswer)) hidden @endif>
                    @if (array_key_exists('kelompok', $savedAnswer))
                        @php($branchResult = $practice->evaluateBranches($question, $savedAnswer['kelompok']))
                        <p class="practice-response__message">{{ $branchResult['matched'] }} dari {{ $branchResult['total'] }} kelompok sudah sesuai dengan acuan. {{ $branchResult['complete'] ? 'Susunanmu cocok dengan salah satu pengelompokan acuan.' : 'Periksa status setiap kelompok di bawah ini.' }}</p>
                        <ul class="practice-branch-feedback">
                            @foreach ($branchResult['details'] as $detail)
                                <li>{{ $detail['label'] }}: {{ $detail['status'] === 'sesuai' ? 'susunannya sesuai' : ($detail['status'] === 'tidak_dipakai' ? 'tidak dipakai pada susunan ini' : 'periksa kembali susunannya') }}.</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                <a class="ui-button ui-button--secondary practice-next-link" data-next-link href="{{ route('siswa.latihan.index') }}" @if (! array_key_exists('kelompok', $savedAnswer)) hidden @endif>Kembali ke semua topik <x-ui.icon name="arrow-right" size="18" /></a>
            @endif
        </section>
    @endif
</x-app-layout>

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.7/Sortable.min.js" crossorigin="anonymous"></script>
@endpush
