const editor = document.querySelector('[data-mindmap-editor]');

if (editor) {
    const configNode = editor.querySelector('[data-mindmap-config]');
    const config = JSON.parse(configNode?.textContent || '{}');
    const panel = editor.querySelector('[data-feedback-panel]');
    const alertHost = panel?.querySelector('[data-feedback-alert]');
    const resultList = panel?.querySelector('[data-feedback-list]');
    const canvasHost = editor.querySelector('#mindmap-canvas');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const checkButton = editor.querySelector('[data-action="check-feedback"]');
    let checking = false;
    let pendingHighlightIds = [];

    const ruleTitles = {
        1: 'Topik pusat',
        2: 'Jumlah cabang utama',
        3: 'Sub-cabang pada setiap cabang utama',
        4: 'Label node ringkas',
        5: 'Nama node tidak berulang',
        6: 'Hubungan silang',
        7: 'Pemakaian kata kunci latihan',
        8: 'Keterhubungan semua node',
    };

    function updateAlert(type, title, message) {
        const alert = alertHost?.querySelector('.ui-alert');
        if (!alert) return;
        alert.classList.remove('ui-alert--success', 'ui-alert--info', 'ui-alert--error');
        alert.classList.add(`ui-alert--${type}`);
        const titleNode = alert.querySelector('.ui-alert__title');
        const textNode = alert.querySelector('.ui-alert__text');
        if (titleNode) titleNode.textContent = title;
        if (textNode) textNode.textContent = message;
    }

    function clearNodeHighlights() {
        canvasHost?.querySelectorAll('jmnode.is-feedback-related').forEach((node) => {
            node.classList.remove('is-feedback-related');
            node.removeAttribute('data-feedback-marker');
            node.removeAttribute('aria-description');
        });
    }

    function highlightNodes(ids) {
        clearNodeHighlights();
        const wanted = new Set((Array.isArray(ids) ? ids : []).map((id) => String(id)));
        const elements = Array.from(canvasHost?.querySelectorAll('jmnode[nodeid]') || []);
        const matches = elements.filter((element) => wanted.has(element.getAttribute('nodeid')));

        matches.forEach((element) => {
            element.classList.add('is-feedback-related');
            element.setAttribute('data-feedback-marker', 'Perlu diperiksa');
            element.setAttribute('aria-description', 'Node ini terkait dengan catatan pemeriksaan mind map.');
        });

        if (matches[0]) {
            const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches === true;
            matches[0].scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth', block: 'center', inline: 'center' });
            matches[0].focus({ preventScroll: true });
        }

        return matches.length;
    }

    function makeStatusMark(fulfilled) {
        const namespace = 'http://www.w3.org/2000/svg';
        const mark = document.createElement('span');
        const icon = document.createElementNS(namespace, 'svg');
        const path = document.createElementNS(namespace, 'path');

        mark.className = 'mindmap-feedback-item__mark';
        mark.setAttribute('aria-hidden', 'true');
        icon.setAttribute('viewBox', '0 0 24 24');
        icon.setAttribute('width', '16');
        icon.setAttribute('height', '16');
        icon.setAttribute('fill', 'none');
        icon.setAttribute('stroke', 'currentColor');
        icon.setAttribute('stroke-width', '1.75');
        icon.setAttribute('stroke-linecap', 'round');
        icon.setAttribute('stroke-linejoin', 'round');
        path.setAttribute('d', fulfilled ? 'm5 12 4 4L19 6' : 'M12 8v5m0 3h.01');
        icon.appendChild(path);
        mark.appendChild(icon);

        return mark;
    }

    function renderResults(payload) {
        const results = Array.isArray(payload?.hasil_cek) ? payload.hasil_cek : [];
        if (!results.length) {
            updateAlert('error', 'Hasil pemeriksaan belum tersedia', 'Data pemeriksaan belum lengkap. Muat ulang halaman dan coba periksa kembali.');
            return;
        }

        const satisfied = Number(payload.jumlah_terpenuhi ?? results.filter((rule) => rule.terpenuhi).length);
        const total = Number(payload.jumlah_aturan ?? 8);
        const fullySatisfied = satisfied === total;
        updateAlert(
            fullySatisfied ? 'success' : 'info',
            fullySatisfied ? 'Struktur mind map sudah rapi' : 'Catatan untuk merapikan mind map',
            payload.ringkasan || `${satisfied} dari ${total} hal sudah terpenuhi.`
        );

        clearNodeHighlights();
        resultList.replaceChildren();
        pendingHighlightIds = [];
        results.forEach((rule) => {
            const fulfilled = Boolean(rule.terpenuhi);
            const item = document.createElement('li');
            item.className = fulfilled ? 'is-done mindmap-feedback-item' : 'mindmap-feedback-item is-needs-review';
            item.appendChild(makeStatusMark(fulfilled));

            const body = document.createElement('div');
            body.className = 'mindmap-feedback-item__body';
            const heading = document.createElement('strong');
            heading.textContent = ruleTitles[Number(rule.aturan_no)] || `Aturan ${rule.aturan_no}`;
            const message = document.createElement('p');
            message.textContent = String(rule.pesan || 'Periksa kembali bagian ini pada kanvas.');
            body.append(heading, message);
            item.appendChild(body);

            const related = Array.isArray(rule.node_terkait) ? rule.node_terkait.map(String) : [];
            if (!fulfilled && related.length > 0) {
                related.forEach((id) => pendingHighlightIds.push(id));
                const action = document.createElement('button');
                action.type = 'button';
                action.className = 'ui-button ui-button--secondary mindmap-feedback-item__action';
                action.textContent = 'Lihat node terkait';
                action.addEventListener('click', () => {
                    const count = highlightNodes(related);
                    if (count === 0) {
                        updateAlert('info', 'Node belum ditemukan', 'Muat ulang kanvas agar penanda node dapat ditampilkan.');
                    }
                });
                item.appendChild(action);
            } else {
                const status = document.createElement('span');
                status.className = 'student-checklist__status';
                status.textContent = fulfilled ? 'Terpenuhi' : 'Perlu dilihat';
                item.appendChild(status);
            }

            resultList.appendChild(item);
        });
        resultList.hidden = false;
        pendingHighlightIds = [...new Set(pendingHighlightIds)];
        if (pendingHighlightIds.length > 0) highlightNodes(pendingHighlightIds);
    }

    async function runFeedback(event) {
        if (checking) return;
        const detail = event?.detail || {};
        if (!detail.data || !Number.isInteger(Number(detail.lockVersion))) {
            updateAlert('error', 'Data kanvas belum siap', 'Muat ulang kanvas, lalu tekan Periksa mind map kembali.');
            return;
        }
        checking = true;
        if (checkButton) {
            checkButton.disabled = true;
            checkButton.dataset.originalLabel = checkButton.textContent;
            checkButton.textContent = 'Memeriksa…';
        }
        updateAlert('info', 'Sedang memeriksa', 'Memeriksa delapan hal pada struktur mind map.');
        resultList.hidden = true;
        try {
            const response = await fetch(config.feedbackUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    data: detail.data,
                    lock_version: Number(detail.lockVersion),
                }),
            });
            const payload = await response.json();
            if (!response.ok) {
                const firstError = payload.errors ? Object.values(payload.errors).flat()[0] : payload.message;
                throw new Error(firstError || 'Pemeriksaan belum dapat dilakukan. Muat ulang halaman lalu coba lagi.');
            }
            renderResults(payload);
            window.dispatchEvent(new CustomEvent('mindmap:feedback:saved', {
                detail: {
                    lockVersion: payload.lock_version,
                    snapshotText: detail.snapshotText,
                    dataChanged: Boolean(payload.data_changed),
                },
            }));
        } catch (error) {
            updateAlert('error', 'Pemeriksaan belum dapat dilakukan', error.message || 'Periksa koneksi, lalu coba lagi.');
        } finally {
            checking = false;
            if (checkButton) {
                checkButton.disabled = false;
                checkButton.textContent = checkButton.dataset.originalLabel || 'Periksa mind map';
            }
        }
    }

    window.addEventListener('mindmap:feedback:run', runFeedback);
    window.addEventListener('mindmap:canvas:ready', () => {
        if (pendingHighlightIds.length > 0) highlightNodes(pendingHighlightIds);
    });

    if (config.initialFeedback?.hasil_cek?.length) {
        renderResults(config.initialFeedback);
    }
}
