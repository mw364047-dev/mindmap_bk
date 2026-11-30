@php
    $typeLabels = ['topik' => 'Topik utama', 'kata_kunci' => 'Kata kunci', 'cabang' => 'Cabang'];
    $isEdit = $question->exists;
    $savedOptions = old('opsi', $question->opsi ?? []);
    $savedAnswers = old('kunci_jawaban', $question->kunci_jawaban ?? []);
    $selectedKeywords = [];
    if ($tipe === 'kata_kunci' && is_array($savedAnswers)) {
        $passageWords = app(\App\Services\PracticeQuestionPayloadService::class)->wordsFromPassage($topic->teks_materi);
        $selectedKeywords = array_values(array_filter($savedAnswers, fn ($word) => is_string($word) && in_array(app(\App\Services\PracticeQuestionPayloadService::class)->normalize($word), $passageWords, true)));
    }
    if (is_string(old('kata_acuan_json'))) {
        $oldKeywords = json_decode(old('kata_acuan_json'), true);
        if (is_array($oldKeywords)) $selectedKeywords = array_slice(array_values(array_filter($oldKeywords, 'is_string')), 0, 8);
    }
    $branchText = is_array($savedOptions) && $tipe === 'cabang' ? implode("\n", $savedOptions) : '';
    $branchGroups = $tipe === 'cabang' && is_array($savedAnswers) ? $savedAnswers : [];
    if (is_string(old('kelompok_cabang_json'))) {
        $oldGroups = json_decode(old('kelompok_cabang_json'), true);
        if (is_array($oldGroups)) $branchGroups = $oldGroups;
    }
@endphp
<x-app-layout>
    <x-slot name="header"><p class="guru-eyebrow">{{ $isEdit ? 'UBAH SOAL' : 'BUAT SOAL' }} · {{ $typeLabels[$tipe] }}</p><h1 class="guru-page-title">{{ $typeLabels[$tipe] }}</h1><p class="guru-page-intro">Topik: {{ $topic->judul }}</p></x-slot>
    <div class="guru-content-stack guru-question-form-page">
        @if($errors->any())<x-ui.alert type="error" title="Periksa kembali soal">Ada data yang belum sesuai. Perbaiki bagian yang ditandai lalu simpan kembali.</x-ui.alert>@endif
        <x-ui.card>
            <form method="POST" action="{{ $isEdit ? route('guru.topik.soal.update',[$topic,$question]) : route('guru.topik.soal.store',[$topic,$tipe]) }}" class="guru-form-stack" data-question-form data-question-type="{{ $tipe }}">
                @csrf @if($isEdit) @method('PUT') @endif
                <div><label for="pertanyaan" class="guru-label">Petunjuk untuk siswa</label><textarea id="pertanyaan" class="guru-textarea" name="pertanyaan" rows="2" maxlength="2000" required>{{ old('pertanyaan',$question->pertanyaan) }}</textarea>@error('pertanyaan')<p class="guru-error">{{ $message }}</p>@enderror</div>

                @if($tipe === 'topik')
                    <fieldset class="guru-question-fieldset"><legend>Pilihan jawaban (empat pilihan)</legend>
                        @foreach(['A','B','C','D'] as $letter)
                            <div class="guru-option-row"><span class="guru-option-letter">{{ $letter }}</span><div><input class="guru-input" type="text" name="opsi[{{ $letter }}]" value="{{ old('opsi.'.$letter, is_array($savedOptions) ? ($savedOptions[$letter] ?? '') : '') }}" maxlength="250" placeholder="Isi pilihan {{ $letter }}" required>@error('opsi.'.$letter)<p class="guru-error">{{ $message }}</p>@enderror</div><label class="guru-answer-radio"><input type="radio" name="kunci_jawaban" value="{{ $letter }}" @checked((string)$savedAnswers === $letter) required><span>Benar</span></label></div>
                        @endforeach
                        @error('opsi')<p class="guru-error">{{ $message }}</p>@enderror
                        @error('kunci_jawaban')<p class="guru-error">{{ $message }}</p>@enderror
                    </fieldset>
                    <div><label for="penjelasan" class="guru-label">Penjelasan jawaban</label><textarea id="penjelasan" class="guru-textarea" name="penjelasan" rows="3" required>{{ old('penjelasan',$question->penjelasan) }}</textarea>@error('penjelasan')<p class="guru-error">{{ $message }}</p>@enderror</div>
                @elseif($tipe === 'kata_kunci')
                    <fieldset class="guru-question-fieldset"><legend>Tandai kata acuan pada bacaan</legend>
                        <p class="guru-help">Klik kata yang penting pada bacaan. Pilih 1 sampai 8 kata acuan. Kata yang dipilih akan menjadi jawaban yang diharapkan.</p>
                        <div class="guru-word-selection" data-word-picker data-passage="{{ $topic->teks_materi }}" data-selected="{{ json_encode($selectedKeywords, JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_HEX_TAG) }}"></div>
                        <input type="hidden" name="kata_acuan_json" value="{{ json_encode($selectedKeywords, JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_HEX_TAG) }}" data-selected-words>
                        <p class="guru-selection-count" data-selection-count aria-live="polite">{{ count($selectedKeywords) }} dari 8 kata dipilih.</p>
                        @error('kata_acuan_json')<p class="guru-error">{{ $message }}</p>@enderror
                        @error('kunci_jawaban')<p class="guru-error">{{ $message }}</p>@enderror
                    </fieldset>
                    <div><label for="penjelasan" class="guru-label">Penjelasan untuk siswa (boleh dikosongkan)</label><textarea id="penjelasan" class="guru-textarea" name="penjelasan" rows="3">{{ old('penjelasan',$question->penjelasan) }}</textarea></div>
                @elseif($tipe === 'cabang')
                    <fieldset class="guru-question-fieldset"><legend>Kata kunci yang akan dikelompokkan</legend>
                        <label for="opsi_cabang_text" class="guru-label">Satu kata atau frasa per baris</label>
                        <textarea id="opsi_cabang_text" name="opsi_cabang_text" class="guru-textarea" rows="6" placeholder="jadwal belajar&#10;waktu istirahat&#10;tugas penting&#10;catatan kegiatan">{{ old('opsi_cabang_text',$branchText) }}</textarea>
                        <p class="guru-help">Masukkan 2 sampai 40 kata atau frasa. Setiap kata kunci harus masuk ke sedikitnya satu kelompok.</p>
                        @error('opsi')<p class="guru-error">{{ $message }}</p>@enderror
                        @error('opsi_cabang_text')<p class="guru-error">{{ $message }}</p>@enderror
                    </fieldset>
                    <fieldset class="guru-question-fieldset"><legend>Kelompok cabang</legend>
                        <p class="guru-help">Buat minimal dua kelompok. Satu kata boleh cocok dengan lebih dari satu kelompok jika memang masuk akal.</p>
                        <div data-branch-builder data-initial="{{ json_encode($branchGroups, JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_HEX_TAG) }}"></div>
                        <p class="guru-error" data-branch-error role="alert" tabindex="-1" hidden></p>
                        <input type="hidden" name="kelompok_cabang_json" value="{{ json_encode($branchGroups, JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_HEX_TAG) }}" data-branch-json>
                        @error('kelompok_cabang_json')<p class="guru-error">{{ $message }}</p>@enderror
                    </fieldset>
                    <div><label for="penjelasan" class="guru-label">Penjelasan pengelompokan (boleh dikosongkan)</label><textarea id="penjelasan" class="guru-textarea" name="penjelasan" rows="3">{{ old('penjelasan',$question->penjelasan) }}</textarea></div>
                @endif

                <section class="guru-student-preview" aria-labelledby="live-preview-title" data-live-preview data-topic-text="{{ $topic->teks_materi }}">
                    <div class="guru-preview-heading"><div><p class="guru-eyebrow">PRATINJAU</p><h2 class="guru-card-title" id="live-preview-title">Tampilan untuk siswa</h2></div><span class="guru-preview-label">Contoh tampilan</span></div>
                    <p class="guru-preview-question" data-preview-question>{{ old('pertanyaan',$question->pertanyaan ?: 'Petunjuk soal akan tampil di sini.') }}</p>
                    <div data-preview-content data-type="{{ $tipe }}">
                        @if($tipe === 'topik')
                            <div class="guru-preview-options">@foreach(['A','B','C','D'] as $letter)<label class="guru-preview-option"><input type="radio" disabled><span><strong>{{ $letter }}.</strong> {{ is_array($savedOptions) ? ($savedOptions[$letter] ?? 'Pilihan '.$letter) : 'Pilihan '.$letter }}</span></label>@endforeach</div>
                        @elseif($tipe === 'kata_kunci')
                            <p class="guru-preview-passage">{{ $topic->teks_materi }}</p><p class="guru-help">Siswa akan memilih kata langsung dari bacaan.</p>
                        @else
                            <div class="guru-preview-groups">@foreach($branchGroups as $group=>$words)<div class="guru-preview-group"><strong>{{ $group }}</strong><span>Tempat siswa menaruh kata kunci</span></div>@endforeach</div>
                            <p class="guru-help">Daftar kata kunci muncul terpisah untuk dikelompokkan siswa.</p>
                        @endif
                    </div>
                </section>

                <div class="guru-form-actions"><x-ui.button type="submit">Simpan soal</x-ui.button><x-ui.button variant="secondary" :href="route('guru.topik.soal.index',$topic)">Kembali ke soal</x-ui.button></div>
            </form>
        </x-ui.card>
    </div>

@push('scripts')
<script>
(() => {
    const form = document.querySelector('[data-question-form]');
    if (!form) return;
    const type = form.dataset.questionType;
    const previewQuestion = form.querySelector('[data-preview-question]');
    const prompt = form.querySelector('[name="pertanyaan"]');
    const previewContent = form.querySelector('[data-preview-content]');
    const topicText = form.querySelector('[data-live-preview]')?.dataset.topicText || '';
    prompt?.addEventListener('input', () => { previewQuestion.textContent = prompt.value || 'Petunjuk soal akan tampil di sini.'; });

    if (type === 'topik') {
        const refresh = () => {
            previewContent.replaceChildren();
            const wrapper = document.createElement('div'); wrapper.className = 'guru-preview-options';
            ['A','B','C','D'].forEach((letter) => {
                const label = document.createElement('label'); label.className = 'guru-preview-option';
                const radio = document.createElement('input'); radio.type = 'radio'; radio.disabled = true;
                const text = document.createElement('span'); text.textContent = letter + '. ' + (form.querySelector(`[name="opsi[${letter}]"]`)?.value || 'Pilihan ' + letter);
                label.append(radio, text); wrapper.append(label);
            });
            previewContent.append(wrapper);
        };
        form.querySelectorAll('[name^="opsi["]').forEach((input) => input.addEventListener('input', refresh));
        refresh();
    }

    if (type === 'kata_kunci') {
        const picker = form.querySelector('[data-word-picker]');
        const hidden = form.querySelector('[data-selected-words]');
        const count = form.querySelector('[data-selection-count]');
        let selected = [];
        try { selected = JSON.parse(picker.dataset.selected || '[]'); } catch (_) { selected = []; }
        const normalize = (value) => value.toLocaleLowerCase('id-ID');
        const draw = () => {
            picker.replaceChildren();
            const regex = /[\p{L}\p{N}]+(?:[-’'][\p{L}\p{N}]+)*/gu;
            let cursor = 0; let match;
            while ((match = regex.exec(topicText)) !== null) {
                if (match.index > cursor) picker.append(document.createTextNode(topicText.slice(cursor, match.index)));
                const word = match[0]; const button = document.createElement('button');
                button.type = 'button'; button.className = 'guru-word-token'; button.textContent = word;
                const normalized = normalize(word);
                button.setAttribute('aria-pressed', selected.some((item) => normalize(item) === normalized));
                if (button.getAttribute('aria-pressed') === 'true') button.classList.add('is-selected');
                button.addEventListener('click', () => {
                    const index = selected.findIndex((item) => normalize(item) === normalized);
                    if (index >= 0) selected.splice(index, 1);
                    else if (selected.length < 8) selected.push(normalized);
                    else { count.textContent = 'Maksimal delapan kata acuan. Hapus pilihan sebelum menambah kata lain.'; return; }
                    hidden.value = JSON.stringify(selected);
                    count.textContent = `${selected.length} dari 8 kata dipilih.`;
                    draw();
                });
                picker.append(button); cursor = regex.lastIndex;
            }
            if (cursor < topicText.length) picker.append(document.createTextNode(topicText.slice(cursor)));
            hidden.value = JSON.stringify(selected);
            count.textContent = `${selected.length} dari 8 kata dipilih.`;
        };
        draw();
    }

    if (type === 'cabang') {
        const builder = form.querySelector('[data-branch-builder]');
        const hidden = form.querySelector('[data-branch-json]');
        const optionsInput = form.querySelector('[name="opsi_cabang_text"]');
        const branchError = form.querySelector('[data-branch-error]');
        let sync = () => {};
        let groups = {};
        try { groups = JSON.parse(builder.dataset.initial || '{}'); } catch (_) { groups = {}; }
        const createGroup = (name = '', words = []) => {
            const row = document.createElement('div'); row.className = 'guru-branch-builder-row';
            const nameLabel = document.createElement('label'); nameLabel.className = 'guru-label'; nameLabel.textContent = 'Nama kelompok';
            const nameInput = document.createElement('input'); nameInput.className = 'guru-input'; nameInput.type = 'text'; nameInput.maxLength = 100; nameInput.value = name; nameInput.placeholder = 'Contoh: Persiapan';
            nameLabel.append(nameInput);
            const wordLabel = document.createElement('label'); wordLabel.className = 'guru-label'; wordLabel.textContent = 'Kata kunci dalam kelompok';
            const wordInput = document.createElement('textarea'); wordInput.className = 'guru-textarea'; wordInput.rows = 3; wordInput.value = words.join('\n'); wordInput.placeholder = 'Satu kata kunci per baris';
            wordLabel.append(wordInput);
            const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'ui-button ui-button--secondary ui-button--small'; remove.textContent = 'Hapus kelompok';
            remove.addEventListener('click', () => { row.remove(); sync(); });
            [nameInput, wordInput].forEach((el) => el.addEventListener('input', () => sync()));
            row.append(nameLabel, wordLabel, remove); builder.append(row);
        };
        Object.entries(groups).forEach(([name, words]) => createGroup(name, Array.isArray(words) ? words : []));
        if (!Object.keys(groups).length) { createGroup('Kelompok 1'); createGroup('Kelompok 2'); }
        sync = () => {
            const data = {};
            builder.querySelectorAll('.guru-branch-builder-row').forEach((row) => {
                const inputs = row.querySelectorAll('input,textarea');
                const name = inputs[0].value.trim();
                const words = inputs[1].value.split(/\r?\n/).map((v) => v.trim()).filter(Boolean);
                if (name) data[name] = words;
            });
            hidden.value = JSON.stringify(data);
            const names = builder.querySelectorAll('.guru-branch-builder-row input');
            const normalizedNames = [...names].map((input) => input.value.trim().toLocaleLowerCase('id-ID')).filter(Boolean);
            const hasDuplicateNames = normalizedNames.length !== new Set(normalizedNames).size;
            if (branchError) {
                branchError.hidden = !hasDuplicateNames;
                branchError.textContent = hasDuplicateNames ? 'Nama kelompok harus berbeda. Periksa kembali nama setiap kelompok.' : '';
            }
            previewContent.replaceChildren();
            const groupsWrap = document.createElement('div'); groupsWrap.className = 'guru-preview-groups';
            Object.keys(data).forEach((name) => {
                const card = document.createElement('div'); card.className = 'guru-preview-group';
                const title = document.createElement('strong'); title.textContent = name;
                const note = document.createElement('span'); note.textContent = 'Tempat siswa menaruh kata kunci';
                card.append(title, note); groupsWrap.append(card);
            });
            previewContent.append(groupsWrap);
            const bankTitle = document.createElement('p'); bankTitle.className = 'guru-help'; bankTitle.textContent = 'Kata kunci yang tersedia untuk dikelompokkan:'; previewContent.append(bankTitle);
            const bank = document.createElement('div'); bank.className = 'guru-preview-keywords';
            optionsInput.value.split(/\r?\n/).map((v) => v.trim()).filter(Boolean).forEach((word) => {
                const chip = document.createElement('span'); chip.className = 'guru-preview-chip'; chip.textContent = word; bank.append(chip);
            });
            previewContent.append(bank);
        };
        const add = document.createElement('button'); add.type = 'button'; add.className = 'ui-button ui-button--secondary'; add.textContent = 'Tambah kelompok'; add.addEventListener('click', () => { createGroup(); sync(); });
        builder.append(add);
        optionsInput.addEventListener('input', sync);
        form.addEventListener('submit', (event) => {
            const rows = [...builder.querySelectorAll('.guru-branch-builder-row')];
            const messages = [];
            if (rows.length < 2) messages.push('Buat sedikitnya dua kelompok cabang.');
            const names = [];
            rows.forEach((row) => {
                const fields = row.querySelectorAll('input,textarea');
                const name = fields[0].value.trim();
                const words = fields[1].value.split(/\r?\n/).map((value) => value.trim()).filter(Boolean);
                if (!name) messages.push('Isi nama setiap kelompok.');
                if (words.length === 0) messages.push('Isi sedikitnya satu kata kunci pada setiap kelompok.');
                if (name) names.push(name.toLocaleLowerCase('id-ID'));
            });
            if (names.length !== new Set(names).size) messages.push('Nama kelompok tidak boleh duplikat.');
            const options = optionsInput.value.split(/\r?\n/).map((value) => value.trim()).filter(Boolean);
            if (options.length < 2 || options.length > 40) messages.push('Masukkan 2 sampai 40 kata atau frasa pilihan.');
            if (messages.length) {
                event.preventDefault();
                if (branchError) {
                    branchError.hidden = false;
                    branchError.textContent = [...new Set(messages)].join(' ');
                    branchError.focus?.();
                }
            }
        });
        sync();
    }
})();
</script>
@endpush

</x-app-layout>
