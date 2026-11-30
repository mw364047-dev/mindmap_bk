const KEYWORD_LIMIT = 8;

function readJson(value, fallback) {
    try {
        return JSON.parse(value || '');
    } catch (_error) {
        return fallback;
    }
}

function showResponse(root, message, isError = false) {
    const response = root.querySelector('[data-response]');
    if (!response) return;

    response.hidden = false;
    response.dataset.state = isError ? 'error' : 'success';
    response.replaceChildren();
    const paragraph = document.createElement('p');
    paragraph.className = 'practice-response__message';
    paragraph.textContent = message;
    response.append(paragraph);
}

async function postJson(endpoint, payload, csrfToken) {
    const response = await fetch(endpoint, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(payload),
    });

    const contentType = response.headers.get('content-type') || '';
    if (!contentType.includes('application/json')) {
        throw new Error('Sesi atau koneksi perlu diperiksa. Muat ulang halaman, lalu coba simpan lagi.');
    }

    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        const firstError = data?.errors ? Object.values(data.errors).flat()[0] : null;
        throw new Error(firstError || data.message || 'Jawaban belum tersimpan. Periksa pilihanmu, lalu coba lagi.');
    }

    return data;
}

function setButtonBusy(button, busy, defaultLabel) {
    if (!button) return;
    button.disabled = busy;
    button.textContent = busy ? 'Menyimpan…' : defaultLabel;
}

function updateNextLink(root, data) {
    const link = root.querySelector('[data-next-link]');
    if (!link) return;
    if (data.next_url) {
        link.href = data.next_url;
        link.hidden = false;
    } else {
        link.hidden = true;
    }
}

function setupTopikAndBranchForms(root) {
    root.querySelectorAll('[data-practice-form]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            const label = button?.textContent?.trim() || 'Simpan jawaban';
            const type = form.dataset.type;
            let payload = {};

            if (type === 'topik') {
                const selected = form.querySelector('input[name="pilihan"]:checked');
                if (!selected) {
                    showResponse(root, 'Pilih satu jawaban sebelum menyimpan.', true);
                    return;
                }
                payload = { pilihan: selected.value };
            } else if (type === 'cabang') {
                const groups = Object.create(null);
                form.querySelectorAll('[data-branch-zone]').forEach((zone) => {
                    const labelText = zone.dataset.groupLabel || '';
                    groups[labelText] = Array.from(zone.querySelectorAll('[data-branch-word]'))
                        .map((item) => item.dataset.word || '')
                        .filter(Boolean);
                });
                payload = { kelompok: groups };
            }

            setButtonBusy(button, true, label);
            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.content || form.querySelector('input[name="_token"]')?.value || '';
                const data = await postJson(form.dataset.endpoint, payload, csrf);
                const needsReview = type === 'cabang' && data.sesuai === false;
                showResponse(root, data.pesan || 'Jawabanmu sudah tersimpan.', needsReview);

                if (type === 'cabang' && Array.isArray(data.detail_kelompok)) {
                    const response = root.querySelector('[data-response]');
                    const list = document.createElement('ul');
                    list.className = 'practice-branch-feedback';
                    data.detail_kelompok.forEach((detail) => {
                        const item = document.createElement('li');
                        const status = detail.status === 'sesuai'
                            ? 'susunannya sesuai'
                            : (detail.status === 'tidak_dipakai' ? 'tidak dipakai pada susunan ini' : 'periksa kembali susunannya');
                        item.textContent = `${detail.label}: ${status}.`;
                        list.append(item);
                    });
                    response.append(list);
                }

                if (type === 'topik' && data.penjelasan) {
                    const response = root.querySelector('[data-response]');
                    let explanation = response.querySelector('[data-practice-explanation]');
                    if (!explanation) {
                        explanation = document.createElement('p');
                        explanation.className = 'practice-response__explanation';
                        explanation.dataset.practiceExplanation = 'true';
                        response.append(explanation);
                    }
                    explanation.replaceChildren();
                    const strong = document.createElement('strong');
                    strong.textContent = 'Penjelasan: ';
                    explanation.append(strong, document.createTextNode(data.penjelasan));
                }

                updateNextLink(root, data);
            } catch (error) {
                showResponse(root, error.message || 'Jawaban belum tersimpan. Coba lagi.', true);
            } finally {
                setButtonBusy(button, false, label);
            }
        });
    });
}

function setupKeywordSelection(root) {
    const passage = root.querySelector('[data-keyword-passage]');
    if (!passage) return;

    const options = readJson(passage.dataset.keywordOptions, []);
    const saved = readJson(passage.dataset.keywordSelected, []);
    const normalizeKeyword = (value) => String(value || '').trim().replace(/\s+/g, ' ').toLocaleLowerCase('id-ID');
    const allowed = new Map();
    options.forEach((word) => {
        if (typeof word === 'string') allowed.set(normalizeKeyword(word), word);
    });

    const selected = new Set();
    saved.forEach((word) => {
        const key = normalizeKeyword(word);
        if (allowed.has(key) && selected.size < KEYWORD_LIMIT) selected.add(key);
    });

    const source = passage.querySelector('.practice-passage__text');
    if (!source) return;
    const originalText = source.textContent || '';
    const escapePattern = (value) => value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    const patterns = Array.from(allowed.keys())
        .sort((a, b) => b.length - a.length)
        .map((value) => value.split(/\s+/).map(escapePattern).join('\\s+'));
    const matcher = patterns.length
        ? new RegExp(`(?<![\\p{L}\\p{N}])(${patterns.join('|')})(?![\\p{L}\\p{N}])`, 'giu')
        : null;
    const fragment = document.createDocumentFragment();
    let cursor = 0;
    let match;

    while (matcher && (match = matcher.exec(originalText)) !== null) {
        const phrase = match[0];
        const key = normalizeKeyword(phrase);
        if (!allowed.has(key)) continue;

        fragment.append(document.createTextNode(originalText.slice(cursor, match.index)));
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'keyword-token';
        button.dataset.keywordValue = allowed.get(key);
        button.textContent = phrase;
        button.setAttribute('aria-pressed', selected.has(key) ? 'true' : 'false');
        button.classList.toggle('is-selected', selected.has(key));
        fragment.append(button);
        cursor = match.index + phrase.length;
    }
    fragment.append(document.createTextNode(originalText.slice(cursor)));
    source.replaceChildren(fragment);

    const count = root.querySelector('[data-keyword-count]');
    const saveButton = root.querySelector('[data-keyword-save]');
    const result = root.querySelector('[data-response]');

    const refresh = () => {
        passage.querySelectorAll('[data-keyword-value]').forEach((button) => {
            const key = normalizeKeyword(button.dataset.keywordValue);
            const active = selected.has(key);
            button.classList.toggle('is-selected', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        if (count) {
            count.textContent = `Dipilih: ${selected.size} dari ${KEYWORD_LIMIT} · Sisa ${KEYWORD_LIMIT - selected.size}`;
        }
    };

    passage.addEventListener('click', (event) => {
        const button = event.target.closest('[data-keyword-value]');
        if (!button) return;
        const word = button.dataset.keywordValue;
        const key = normalizeKeyword(word);
        if (selected.has(key)) {
            selected.delete(key);
        } else if (selected.size < KEYWORD_LIMIT) {
            selected.add(key);
        } else {
            if (result) showResponse(root, 'Kamu sudah memilih delapan kata. Batalkan satu pilihan untuk memilih kata lain.', true);
            return;
        }
        refresh();
    });

    saveButton?.addEventListener('click', async () => {
        if (selected.size === 0) {
            if (result) showResponse(root, 'Pilih sedikitnya satu kata dari bacaan.', true);
            return;
        }
        const label = saveButton.textContent.trim();
        setButtonBusy(saveButton, true, label);
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const words = Array.from(selected).map((key) => allowed.get(key));
            const data = await postJson(saveButton.dataset.endpoint, { kata_kunci: words }, csrf);
            if (result) showResponse(root, data.pesan || 'Pilihan kata sudah tersimpan.');
            updateNextLink(root, data);
            passage.dataset.keywordSelected = JSON.stringify(words);
        } catch (error) {
            if (result) showResponse(root, error.message || 'Pilihan belum tersimpan. Coba lagi.', true);
        } finally {
            setButtonBusy(saveButton, false, label);
        }
    });

    refresh();
}

function ensureBranchRemovalOption(item) {
    const select = item?.querySelector('[data-branch-keyboard-select]');
    if (!select) return;

    if (!Array.from(select.options).some((option) => option.value === '__pool')) {
        const removeOption = document.createElement('option');
        removeOption.value = '__pool';
        removeOption.textContent = 'Hapus dari kelompok';
        select.append(removeOption);
    }
}

function branchWordMarkupSafeClone(sourceItem) {
    const clone = sourceItem.cloneNode(true);
    const select = clone.querySelector('[data-branch-keyboard-select]');
    if (select) select.value = '';
    ensureBranchRemovalOption(clone);
    return clone;
}

function setupBranchGrouping(root) {
    const form = root.querySelector('[data-type="cabang"]');
    if (!form) return;

    const pool = form.querySelector('[data-branch-pool]');
    const zones = Array.from(form.querySelectorAll('[data-branch-zone]'));
    if (!pool || zones.length === 0) return;

    const normalize = (value) => String(value || '').trim().toLocaleLowerCase('id-ID').replace(/\s+/g, ' ');
    const zoneFor = (label) => zones.find((zone) => normalize(zone.dataset.groupLabel) === normalize(label));

    function refreshCounts() {
        zones.forEach((zone) => {
            const count = zone.closest('.branch-group')?.querySelector('[data-group-count]');
            const words = zone.querySelectorAll('[data-branch-word]');
            if (count) count.textContent = `${words.length} kata`;
        });
    }

    function containsWord(zone, word, excluding = null) {
        return Array.from(zone.querySelectorAll('[data-branch-word]')).some((item) => item !== excluding && normalize(item.dataset.word) === normalize(word));
    }

    function moveOrCopy(item, destination, copy = false) {
        if (!destination || !item) return;
        const word = item.dataset.word || '';
        if (containsWord(destination, word, copy ? null : item)) return;
        const placed = copy ? branchWordMarkupSafeClone(item) : item;
        destination.append(placed);
        const select = placed.querySelector('[data-branch-keyboard-select]');
        if (select) select.value = '';
        refreshCounts();
    }

    // Pilihan menu tetap berfungsi walau SortableJS tidak dapat dimuat dari CDN.
    form.addEventListener('change', (event) => {
        const select = event.target.closest('[data-branch-keyboard-select]');
        if (!select || !select.value) return;
        const item = select.closest('[data-branch-word]');
        if (!item) return;

        if (select.value === '__pool') {
            item.remove();
            refreshCounts();
            return;
        }

        const destination = zoneFor(select.value);
        if (!destination) {
            select.value = '';
            return;
        }

        // Dari daftar sumber, tambahkan salinan. Dari dalam kelompok, pindahkan
        // kartu agar pilihan ulang tidak meninggalkan penempatan lama tanpa sengaja.
        const fromPool = Boolean(item.closest('[data-branch-pool]'));
        moveOrCopy(item, destination, fromPool);
        select.value = '';
    });

    if (window.Sortable) {
        const groupName = `practice-branch-${form.dataset.endpoint || 'answer'}`;
        window.Sortable.create(pool, {
            group: { name: groupName, pull: 'clone', put: false },
            sort: false,
            animation: 150,
            forceFallback: true,
            fallbackOnBody: true,
            touchStartThreshold: 5,
            handle: '.branch-word__handle',
        });

        zones.forEach((zone) => {
            window.Sortable.create(zone, {
                group: { name: groupName, pull: true, put: true },
                animation: 150,
                forceFallback: true,
                fallbackOnBody: true,
                touchStartThreshold: 5,
                handle: '.branch-word__handle',
                onAdd: (event) => {
                    const item = event.item;
                    if (containsWord(zone, item.dataset.word, item)) item.remove();
                    else ensureBranchRemovalOption(item);
                    const select = item.querySelector('[data-branch-keyboard-select]');
                    if (select) select.value = '';
                    refreshCounts();
                },
                onUpdate: refreshCounts,
                onRemove: refreshCounts,
            });
        });
    } else {
        // Fallback Pointer Events untuk drag sentuh/pen tanpa ketergantungan jaringan.
        let dragged = null;
        let startX = 0;
        let startY = 0;
        let moved = false;

        form.addEventListener('pointerdown', (event) => {
            const handle = event.target.closest('.branch-word__handle');
            if (!handle) return;
            dragged = handle.closest('[data-branch-word]');
            if (!dragged) return;
            startX = event.clientX;
            startY = event.clientY;
            moved = false;
            if (typeof event.target.setPointerCapture === 'function') {
                try { event.target.setPointerCapture(event.pointerId); } catch (_error) { /* Pointer may already be released. */ }
            }
        });

        form.addEventListener('pointermove', (event) => {
            if (!dragged) return;
            if (Math.abs(event.clientX - startX) + Math.abs(event.clientY - startY) > 8) moved = true;
            if (moved) dragged.classList.add('is-dragging');
        });

        form.addEventListener('pointerup', (event) => {
            if (!dragged) return;
            const target = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-branch-zone]');
            if (moved && target) {
                const fromPool = Boolean(dragged.closest('[data-branch-pool]'));
                moveOrCopy(dragged, target, fromPool);
            }
            dragged.classList.remove('is-dragging');
            dragged = null;
            refreshCounts();
        });

        form.addEventListener('pointercancel', () => {
            if (dragged) dragged.classList.remove('is-dragging');
            dragged = null;
        });
    }

    refreshCounts();
}

function initStudentPractice() {
    const root = document.querySelector('.practice-page, .app-content');
    if (!root) return;
    setupTopikAndBranchForms(root);
    setupKeywordSelection(root);
    setupBranchGrouping(root);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initStudentPractice, { once: true });
} else {
    initStudentPractice();
}
