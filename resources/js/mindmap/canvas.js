import jsMind from 'jsmind';
import 'jsmind/style/jsmind.css';
import { measureHybridSubtree, placeHybridSubtree, normalizeNodeDirection } from './hybrid-layout.mjs';

const editor = document.querySelector('[data-mindmap-editor]');
if (editor) {
    const configNode = editor.querySelector('[data-mindmap-config]');
    const config = JSON.parse(configNode?.textContent || '{}');
    const host = editor.querySelector('#mindmap-canvas');
    const statusBar = editor.querySelector('.mindmap-save-status');
    const statusMessage = editor.querySelector('[data-save-message]');
    const versionLabel = editor.querySelector('[data-version-label]');
    const conflictMessage = editor.querySelector('[data-conflict-message]');
    const relationsSummary = editor.querySelector('[data-relations-summary]');
    const undoButton = editor.querySelector('[data-action="undo"]');
    const redoButton = editor.querySelector('[data-action="redo"]');
    const colorSelect = editor.querySelector('[data-color-select]');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const mapId = editor.dataset.mapId;
    const localKey = `mindmap-draft:${mapId}`;

    const palette = {
        primer: readToken('--primer'),
        aksen: readToken('--aksen') || '#D9622B',
        stabilo: readToken('--stabilo-garis'),
        sukses: readToken('--sukses-teks'),
        info: readToken('--info-teks'),
    };
    const paper = readToken('--kertas-2');
    const ink = readToken('--tinta');
    const lightPaper = readToken('--kertas');

    let jm = null;
    let lockVersion = Number(config.initialLockVersion || 0);
    let finalVersion = Number(config.initialVersion || 0);
    let dirty = false;
    let saving = false;
    let conflicted = false;
    let relationPairs = [];
    let linkMode = false;
    let linkOrigin = null;
    let undoStack = [];
    let redoStack = [];
    let relationOverlay = null;
    let statusTimer = null;
    const wiredElements = new WeakSet();

    function readToken(name) {
        return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    }

    function deepCopy(value) {
        return JSON.parse(JSON.stringify(value));
    }

    // Arah disimpan pada setiap node sebagai arah penataan anak-anaknya.
    function normalizeDirection(value) {
        return normalizeNodeDirection(value);
    }

    function directionOf(node) {
        return normalizeDirection(node?.data?.arah);
    }

    function makeId() {
        if (window.crypto?.randomUUID) return `n_${window.crypto.randomUUID().replaceAll('-', '')}`;
        return `n_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;
    }

    function cleanLabel(value) {
        return String(value ?? '').replace(/<[^>]*>/g, ' ').replace(/[\u0000-\u001F\u007F]/g, ' ')
            .replace(/\s+/g, ' ').trim();
    }

    // Label yang sudah ada dipangkas saat dipulihkan dari data lama; input baru
    // diperiksa terpisah agar siswa mendapat pesan, bukan pemotongan diam-diam.
    function safeLabel(value) {
        return Array.from(cleanLabel(value)).slice(0, 60).join('');
    }

    function currentTree() {
        if (!jm) return null;
        const raw = jm.get_data('node_tree');
        return raw?.data || null;
    }

    function nodeToCanonical(node, inheritedColor = 'primer') {
        const color = Object.hasOwn(palette, node?.data?.warna) ? node.data.warna : inheritedColor;
        return {
            id: String(node.id),
            label: safeLabel(node.topic),
            warna: color,
            arah: directionOf(node),
            anak: Array.isArray(node.children) ? node.children.map((child) => nodeToCanonical(child, color)) : [],
        };
    }

    function canonicalData() {
        const root = currentTree();
        if (!root) return deepCopy(config.initialData);
        return {
            pusat: safeLabel(root.topic),
            arah: directionOf(root),
            cabang: Array.isArray(root.children) ? root.children.map((node) => nodeToCanonical(node, 'primer')) : [],
            relasi: deepCopy(relationPairs),
        };
    }

    function nodeToJsMind(node) {
        const color = Object.hasOwn(palette, node.warna) ? node.warna : 'primer';
        return {
            id: node.id,
            topic: safeLabel(node.label),
            warna: color,
            arah: normalizeDirection(node.arah),
            'background-color': paper,
            'foreground-color': ink,
            'leading-line-color': palette[color],
            children: (node.anak || []).map(nodeToJsMind),
        };
    }

    function jsMindTree(data) {
        return {
            meta: { name: 'Mind Map Interaktif BK', author: 'Siswa', version: '1.0' },
            format: 'node_tree',
            data: {
                id: 'pusat',
                topic: safeLabel(data.pusat || config.topicTitle),
                pusat: true,
                warna: 'primer',
                arah: normalizeDirection(data.arah),
                'background-color': palette.primer,
                'foreground-color': lightPaper,
                'leading-line-color': palette.primer,
                children: (data.cabang || []).map(nodeToJsMind),
            },
        };
    }

    function walkNodes(node, callback) {
        if (!node) return;
        callback(node);
        (node.children || []).forEach((child) => walkNodes(child, callback));
    }

    function countNodes() {
        let total = 0;
        walkNodes(jm?.get_root?.(), () => { total += 1; });
        return total;
    }

    function branchRoot(node) {
        if (!node || node.isroot) return null;
        let cursor = node;
        while (cursor.parent && !cursor.parent.isroot) cursor = cursor.parent;
        return cursor;
    }

    function nodeElement(node) {
        if (!node || !host) return null;
        // jsMind 0.9.x merender node sebagai <jmnode nodeid="...">.
        // Gunakan DOM publik hasil render, bukan properti internal node._data.view.
        const id = String(node.id);
        return host.querySelector(`jmnode[nodeid="${id}"]`) || node?._data?.view?.element || null;
    }

    function applyNodeStyle(node) {
        const element = nodeElement(node);
        if (!element) return;
        const isRoot = Boolean(node.isroot);
        const colorName = isRoot ? 'primer' : (Object.hasOwn(palette, node.data?.warna) ? node.data.warna : 'primer');
        const branchColor = palette[colorName];
        element.dataset.mindmapNodeId = String(node.id);
        element.tabIndex = 0;
        element.setAttribute('role', 'button');
        element.setAttribute('aria-pressed', 'false');
        element.setAttribute('aria-label', `${isRoot ? 'Topik utama' : 'Node'}: ${safeLabel(node.topic)}. Tekan Enter untuk memilih.`);
        element.style.borderColor = isRoot ? ink : branchColor;
        element.style.backgroundColor = isRoot ? palette.primer : paper;
        element.style.color = isRoot ? lightPaper : ink;
    }

    function annotateNodes() {
        const root = jm?.get_root?.();
        walkNodes(root, (node) => {
            if (node.data && typeof node.data === 'object') {
                const colorName = Object.hasOwn(palette, node.data.warna) ? node.data.warna : 'primer';
                node.data.warna = colorName;
                node.data.arah = normalizeDirection(node.data.arah);
                node.data['leading-line-color'] = palette[colorName];
                try {
                    jm.set_node_color(node.id, node.isroot ? palette.primer : paper, node.isroot ? lightPaper : ink);
                } catch (_) {
                    // Gaya tetap ditetapkan langsung pada elemen node di bawah.
                }
            }
            applyNodeStyle(node);
        });
        // Tata letak vertikal: pusat di atas, cabang melebar ke samping,
        // dan subcabang turun pada baris berikutnya.
        applyTreeLayout();
        refreshRelationOverlay();
        updateSelectionStatus();
    }

    function renderMap(data) {
        relationPairs = Array.isArray(data.relasi) ? deepCopy(data.relasi) : [];
        const tree = jsMindTree(data);
        jm.show(tree);
        // jsMind memakai ukuran kontainer untuk menghitung posisi dan area garis.
        // Panggil resize setelah render agar posisi node juga benar pada layout responsif.
        jm.resize?.();
        annotateNodes();
        const root = jm.get_root?.();
        if (root) jm.select_node(root.id);
        updateSelectionStatus();
        updateHistoryButtons();
        refreshRelationSummary();
        requestAnimationFrame(() => {
            jm.resize?.();
            annotateNodes();
            drawRelations();
            requestAnimationFrame(() => {
                const renderedRoot = root ? nodeElement(root) : null;
                if (!renderedRoot || renderedRoot.getClientRects().length === 0) {
                    setStatus('Node pusat belum tampil. Periksa ukuran kanvas dan aset jsMind, lalu muat ulang halaman.', 'error');
                }
            });
        });
    }

    function createOverlay() {
        const existing = host.querySelector('.mindmap-relations-overlay');
        if (existing) existing.remove();
        relationOverlay = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        relationOverlay.classList.add('mindmap-relations-overlay');
        relationOverlay.setAttribute('aria-hidden', 'true');
        host.appendChild(relationOverlay);
    }

    function visibleChildren(node) {
        if (!node || node.expanded === false) return [];
        return Array.isArray(node.children) ? node.children : [];
    }

    // Setiap node mengatur arah anaknya sendiri; node lain tidak ikut berubah.
    function applyTreeLayout() {
        if (!jm || !host) return;
        const root = jm.get_root?.();
        const nodesLayer = jm.view?.e_nodes || host.querySelector('jmnodes');
        const panel = jm.view?.e_panel || host.querySelector('.jsmind-inner');
        if (!root || !nodesLayer || !panel) return;

        const horizontalGap = 66;
        const verticalGap = 58;
        const paddingX = 48;
        const paddingY = 46;
        const metrics = measureHybridSubtree(root, (node) => {
            const element = nodeElement(node);
            return { width: element?.offsetWidth || 150, height: element?.offsetHeight || 52 };
        }, horizontalGap, verticalGap);
        const viewportWidth = Math.max(320, host.clientWidth || panel.clientWidth || 800);
        const viewportHeight = Math.max(500, host.clientHeight || panel.clientHeight || 600);
        const contentWidth = Math.max(viewportWidth, metrics.subtreeWidth + paddingX * 2);
        const contentHeight = Math.max(viewportHeight, metrics.subtreeHeight + paddingY * 2);

        panel.style.overflow = 'auto';
        nodesLayer.style.position = 'absolute';
        nodesLayer.style.left = '0px';
        nodesLayer.style.top = '0px';
        nodesLayer.style.width = `${contentWidth}px`;
        nodesLayer.style.height = `${contentHeight}px`;

        const placements = placeHybridSubtree(
            metrics,
            (contentWidth - metrics.subtreeWidth) / 2,
            (contentHeight - metrics.subtreeHeight) / 2,
            horizontalGap,
            verticalGap
        );
        placements.forEach((placement) => {
            const element = nodeElement(placement.node);
            if (!element) return;
            element.style.position = 'absolute';
            element.style.left = `${placement.left}px`;
            element.style.top = `${placement.top}px`;
            element.style.display = '';
            element.style.visibility = 'visible';
            element.style.zIndex = placement.node.isroot ? '4' : '3';
            element.dataset.childrenDirection = placement.direction;
        });

        nodesLayer.querySelectorAll('jmexpander').forEach((expander) => {
            expander.style.display = 'none';
        });
        updateNodeLayoutButtons();
        refreshRelationOverlay();
    }

    function updateNodeLayoutButtons() {
        const selected = selectedNode();
        const mode = directionOf(selected);
        editor.querySelectorAll('[data-node-layout]').forEach((button) => {
            const active = button.dataset.nodeLayout === mode;
            button.setAttribute('aria-pressed', String(active));
            button.disabled = !selected;
        });
        const hint = editor.querySelector('[data-node-layout-hint]');
        if (hint) {
            hint.textContent = selected
                ? `Anak dari “${safeLabel(selected.topic)}” disusun ${mode === 'vertical' ? 'ke bawah' : 'ke kanan'}.`
                : 'Pilih node untuk mengatur arah anaknya.';
        }
    }

    function setNodeLayout(mode) {
        if (mode !== 'vertical' && mode !== 'horizontal') return;
        const selected = selectedNode();
        if (!selected) {
            setStatus('Pilih node yang anak-anaknya ingin kamu atur.', 'error');
            return;
        }
        if (directionOf(selected) === mode) {
            updateNodeLayoutButtons();
            return;
        }
        const before = canonicalData();
        selected.data = { ...(selected.data || {}), arah: mode };
        applyTreeLayout();
        recordMutation(before);
        updateNodeLayoutButtons();
        setStatus(
            `Arah anak dari “${safeLabel(selected.topic)}” diubah menjadi ${mode === 'vertical' ? 'vertikal' : 'horizontal'}.`,
            'dirty'
        );
    }

    function appendOverlayPath(d, stroke, className) {
        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        path.setAttribute('d', d);
        path.setAttribute('stroke', stroke);
        path.style.stroke = stroke;
        if (className === 'mindmap-tree-line') path.style.strokeDasharray = 'none';
        path.setAttribute('class', className);
        relationOverlay.appendChild(path);
    }

    function drawRelations() {
        if (!host || !jm) return;
        if (!relationOverlay || !host.contains(relationOverlay)) createOverlay();
        const bounds = host.getBoundingClientRect();
        relationOverlay.setAttribute('viewBox', `0 0 ${Math.max(1, bounds.width)} ${Math.max(1, bounds.height)}`);
        relationOverlay.setAttribute('width', String(bounds.width));
        relationOverlay.setAttribute('height', String(bounds.height));
        relationOverlay.replaceChildren();

        // Garis induk-anak mengikuti arah milik masing-masing node induk.
        const root = jm.get_root?.();
        walkNodes(root, (parent) => {
            visibleChildren(parent).forEach((child) => {
                const parentElement = nodeElement(parent);
                const childElement = nodeElement(child);
                if (!parentElement || !childElement) return;
                const a = parentElement.getBoundingClientRect();
                const b = childElement.getBoundingClientRect();
                const colorName = Object.hasOwn(palette, child.data?.warna) ? child.data.warna : 'primer';
                const color = palette[colorName] || palette.primer;
                let pathData;
                if (directionOf(parent) === 'horizontal') {
                    const x1 = a.right - bounds.left;
                    const y1 = a.top + a.height / 2 - bounds.top;
                    const x2 = b.left - bounds.left;
                    const y2 = b.top + b.height / 2 - bounds.top;
                    const bend = Math.max(24, Math.min(70, (x2 - x1) / 2));
                    pathData = `M ${x1} ${y1} C ${x1 + bend} ${y1}, ${x2 - bend} ${y2}, ${x2} ${y2}`;
                } else {
                    const x1 = a.left + a.width / 2 - bounds.left;
                    const y1 = a.bottom - bounds.top;
                    const x2 = b.left + b.width / 2 - bounds.left;
                    const y2 = b.top - bounds.top;
                    const bend = Math.max(24, Math.min(70, (y2 - y1) / 2));
                    pathData = `M ${x1} ${y1} C ${x1} ${y1 + bend}, ${x2} ${y2 - bend}, ${x2} ${y2}`;
                }
                appendOverlayPath(pathData, color, 'mindmap-tree-line');
            });
        });

        // Relasi silang dibedakan dengan garis terakota putus-putus.
        relationPairs.forEach(([fromId, toId]) => {
            const from = nodeElement(jm.get_node(fromId));
            const to = nodeElement(jm.get_node(toId));
            if (!from || !to) return;
            const a = from.getBoundingClientRect();
            const b = to.getBoundingClientRect();
            const ax = a.left + a.width / 2;
            const ay = a.top + a.height / 2;
            const bx = b.left + b.width / 2;
            const by = b.top + b.height / 2;
            if (Math.abs(bx - ax) >= Math.abs(by - ay)) {
                const fromBefore = bx >= ax;
                const x1 = (fromBefore ? a.right : a.left) - bounds.left;
                const y1 = ay - bounds.top;
                const x2 = (fromBefore ? b.left : b.right) - bounds.left;
                const y2 = by - bounds.top;
                const bend = Math.max(36, Math.min(90, Math.abs(x2 - x1) / 3));
                const direction = fromBefore ? 1 : -1;
                appendOverlayPath(
                    `M ${x1} ${y1} C ${x1 + bend * direction} ${y1}, ${x2 - bend * direction} ${y2}, ${x2} ${y2}`,
                    palette.aksen,
                    'mindmap-cross-link'
                );
            } else {
                const fromAbove = by >= ay;
                const x1 = ax - bounds.left;
                const y1 = (fromAbove ? a.bottom : a.top) - bounds.top;
                const x2 = bx - bounds.left;
                const y2 = (fromAbove ? b.top : b.bottom) - bounds.top;
                const bend = Math.max(36, Math.min(90, Math.abs(y2 - y1) / 3));
                const direction = fromAbove ? 1 : -1;
                appendOverlayPath(
                    `M ${x1} ${y1} C ${x1} ${y1 + bend * direction}, ${x2} ${y2 - bend * direction}, ${x2} ${y2}`,
                    palette.aksen,
                    'mindmap-cross-link'
                );
            }
        });
    }

    function refreshRelationOverlay() {
        requestAnimationFrame(drawRelations);
    }

    function refreshRelationSummary() {
        if (!relationsSummary) return;
        if (relationPairs.length === 0) {
            relationsSummary.textContent = 'Belum ada garis penghubung.';
            return;
        }
        relationsSummary.textContent = `${relationPairs.length} garis penghubung sudah dibuat.`;
    }

    function setStatus(message, state = 'saved') {
        statusMessage.textContent = message;
        statusBar.classList.toggle('is-dirty', state === 'dirty');
        statusBar.classList.toggle('is-error', state === 'error');
    }

    function selectedNode() {
        return jm?.get_selected_node?.() || null;
    }

    function updateSelectionStatus() {
        const selected = selectedNode();
        const selectedId = selected ? String(selected.id) : null;
        host.querySelectorAll('jmnode[nodeid]').forEach((element) => {
            element.setAttribute('aria-pressed', String(element.getAttribute('nodeid') === selectedId));
        });
        const selectedColor = branchRoot(selected)?.data?.warna || 'primer';
        if (colorSelect) colorSelect.value = selectedColor;
        updateNodeLayoutButtons();
    }

    function updateHistoryButtons() {
        undoButton.disabled = undoStack.length === 0;
        redoButton.disabled = redoStack.length === 0;
    }

    function updateDirtyState() {
        dirty = true;
        setStatus('Ada perubahan yang belum tersimpan. Simpan otomatis berjalan setiap 30 detik.', 'dirty');
        storeLocalDraft();
        updateHistoryButtons();
    }

    function storeLocalDraft() {
        try {
            localStorage.setItem(localKey, JSON.stringify({
                data: canonicalData(),
                baseLockVersion: lockVersion,
                savedAt: new Date().toISOString(),
            }));
        } catch (_) {
            setStatus('Cadangan lokal tidak dapat dibuat. Simpan draf ke server.', 'error');
        }
    }

    function recordMutation(before) {
        const after = canonicalData();
        if (JSON.stringify(before) === JSON.stringify(after)) return;
        undoStack.push(before);
        if (undoStack.length > 50) undoStack.shift();
        redoStack = [];
        updateDirtyState();
        refreshRelationSummary();
        refreshRelationOverlay();
    }

    function mutate(operation) {
        const before = canonicalData();
        operation();
        requestAnimationFrame(() => {
            annotateNodes();
            recordMutation(before);
        });
    }

    function activateNode(id) {
        const node = jm?.get_node(id);
        if (!node) return;
        jm.select_node(id);
        updateSelectionStatus();
        if (linkMode) {
            if (!linkOrigin) {
                linkOrigin = id;
                setStatus(`Node pertama dipilih: ${safeLabel(node.topic)}. Pilih node kedua.`, 'dirty');
                return;
            }
            if (linkOrigin === id) {
                setStatus('Pilih node yang berbeda untuk membuat garis penghubung.', 'dirty');
                return;
            }
            const before = canonicalData();
            const pair = [linkOrigin, id];
            const duplicate = relationPairs.some(([a, b]) => (a === pair[0] && b === pair[1]) || (a === pair[1] && b === pair[0]));
            if (!duplicate && relationPairs.length >= 200) {
                linkOrigin = null;
                linkMode = false;
                const button = editor.querySelector('[data-action="connect"]');
                button.setAttribute('aria-pressed', 'false');
                button.textContent = 'Hubungkan dua node';
                setStatus('Mind map dapat memuat maksimal 200 garis penghubung.', 'error');
                return;
            }
            if (!duplicate) relationPairs.push(pair);
            linkOrigin = null;
            linkMode = false;
            const button = editor.querySelector('[data-action="connect"]');
            button.setAttribute('aria-pressed', 'false');
            button.textContent = 'Hubungkan dua node';
            recordMutation(before);
            setStatus(duplicate ? 'Garis antara dua node itu sudah ada.' : 'Garis penghubung berhasil dibuat.', duplicate ? 'saved' : 'dirty');
            drawRelations();
        }
    }

    function wireNodeAccess() {
        const root = jm?.get_root?.();
        walkNodes(root, (node) => {
            const element = nodeElement(node);
            if (!element) return;
            applyNodeStyle(node);
            if (wiredElements.has(element)) return;
            wiredElements.add(element);
            element.addEventListener('click', () => activateNode(String(node.id)));
            element.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    activateNode(String(node.id));
                }
            });
        });
    }

    function renderWithAccess(data) {
        renderMap(data);
        wireNodeAccess();
        requestAnimationFrame(() => {
            wireNodeAccess();
            window.dispatchEvent(new CustomEvent('mindmap:canvas:ready'));
        });
    }

    function promptLabel(title, initial = '') {
        const answer = window.prompt(title, initial);
        if (answer === null) return null;
        const label = cleanLabel(answer);
        if (!label) {
            setStatus('Teks node tidak boleh kosong.', 'error');
            return null;
        }
        if (Array.from(label).length > 60) {
            setStatus('Teks node maksimal 60 karakter. Pendekkan teksnya lalu coba lagi.', 'error');
            return null;
        }
        return label;
    }

    function createNode(kind) {
        const selected = selectedNode();
        if (!selected) {
            setStatus('Pilih node terlebih dahulu.', 'error');
            return;
        }
        if (countNodes() >= 100) {
            setStatus('Mind map sudah mencapai batas 100 node termasuk topik utama.', 'error');
            return;
        }
        const label = promptLabel(kind === 'child' ? 'Teks node anak:' : 'Teks node setara:');
        if (!label) return;
        const before = canonicalData();
        const selectedBranch = branchRoot(selected);
        const color = selectedBranch?.data?.warna || 'primer';
        const data = { warna: color, arah: 'vertical', 'leading-line-color': palette[color] };
        let added = null;
        if (kind === 'child' || selected.isroot) {
            added = jm.add_node(selected, makeId(), label, data);
        } else {
            added = jm.insert_node_after(selected, makeId(), label, data);
        }
        if (added) {
            jm.select_node(added.id);
            requestAnimationFrame(() => {
                wireNodeAccess();
                annotateNodes();
                recordMutation(before);
            });
        } else {
            setStatus('Node belum dapat ditambahkan. Coba pilih node lain.', 'error');
        }
    }

    function editSelected() {
        const node = selectedNode();
        if (!node) return;
        const label = promptLabel('Ubah teks node (maksimal 60 karakter):', node.topic);
        if (!label || label === node.topic) return;
        const before = canonicalData();
        jm.update_node(node.id, label);
        recordMutation(before);
        wireNodeAccess();
    }

    function collectSubtreeIds(node, ids = []) {
        if (!node) return ids;
        ids.push(String(node.id));
        (node.children || []).forEach((child) => collectSubtreeIds(child, ids));
        return ids;
    }

    function deleteSelected() {
        const node = selectedNode();
        if (!node || node.isroot) {
            setStatus('Topik utama tidak dapat dihapus.', 'error');
            return;
        }
        if ((node.children || []).length > 0 && !window.confirm('Node ini memiliki sub-cabang. Hapus node beserta semua sub-cabangnya?')) return;
        const before = canonicalData();
        const removed = collectSubtreeIds(node);
        jm.remove_node(node.id);
        relationPairs = relationPairs.filter(([a, b]) => !removed.includes(a) && !removed.includes(b));
        const root = jm.get_root();
        jm.select_node(root.id);
        recordMutation(before);
        annotateNodes();
    }

    function changeBranchColor(colorName) {
        if (!Object.hasOwn(palette, colorName)) return;
        const node = selectedNode();
        if (!node || node.isroot) {
            setStatus('Pilih salah satu node cabang untuk mengubah warnanya.', 'error');
            return;
        }
        const rootBranch = branchRoot(node);
        if (!rootBranch) return;
        const before = canonicalData();
        walkNodes(rootBranch, (child) => {
            child.data = { ...(child.data || {}), warna: colorName, 'leading-line-color': palette[colorName] };
            try { jm.set_node_color(child.id, paper, ink); } catch (_) {}
            applyNodeStyle(child);
        });
        recordMutation(before);
        drawRelations();
    }

    function addKeyword(label) {
        const clean = safeLabel(label);
        if (countNodes() >= 100) {
            setStatus('Mind map sudah mencapai batas 100 node termasuk topik utama.', 'error');
            return;
        }
        if (!clean || clean.length > 60) {
            setStatus('Kata kunci ini terlalu panjang untuk dijadikan node.', 'error');
            return;
        }
        const selected = selectedNode() || jm.get_root();
        const parent = selected.isroot ? selected : selected;
        const branch = branchRoot(selected);
        const color = branch?.data?.warna || 'primer';
        const before = canonicalData();
        const added = jm.add_node(parent, makeId(), clean, { warna: color, arah: 'vertical', 'leading-line-color': palette[color] });
        if (added) {
            jm.select_node(added.id);
            requestAnimationFrame(() => {
                wireNodeAccess();
                annotateNodes();
                recordMutation(before);
            });
        }
    }

    function undo() {
        if (!undoStack.length) return;
        const current = canonicalData();
        const previous = undoStack.pop();
        redoStack.push(current);
        renderWithAccess(previous);
        updateDirtyState();
        updateHistoryButtons();
    }

    function redo() {
        if (!redoStack.length) return;
        const current = canonicalData();
        const next = redoStack.pop();
        undoStack.push(current);
        renderWithAccess(next);
        updateDirtyState();
        updateHistoryButtons();
    }

    function downloadJson(data, filename = 'mind-map.json') {
        const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(url);
    }

    function exportMap() {
        downloadJson(canonicalData(), `mind-map-${mapId}.json`);
        setStatus('File JSON mind map sudah disiapkan.', 'saved');
    }

    async function exportPng() {
        const root = jm?.get_root?.();
        if (!root || !host) {
            setStatus('Kanvas belum siap. Muat ulang halaman sebelum mengekspor PNG.', 'error');
            return;
        }

        const elements = Array.from(host.querySelectorAll('jmnode[nodeid]'));
        if (elements.length === 0) {
            setStatus('Kanvas masih kosong. Tambahkan topik atau cabang sebelum mengekspor PNG.', 'error');
            return;
        }

        try {
            await document.fonts?.ready;
            drawRelations();
            await new Promise((resolve) => requestAnimationFrame(resolve));

            const boxes = new Map();
            let minX = Number.POSITIVE_INFINITY;
            let minY = Number.POSITIVE_INFINITY;
            let maxX = Number.NEGATIVE_INFINITY;
            let maxY = Number.NEGATIVE_INFINITY;

            elements.forEach((element) => {
                const rect = element.getBoundingClientRect();
                if (rect.width <= 0 || rect.height <= 0) return;

                const id = element.getAttribute('nodeid');
                const box = { left: rect.left, top: rect.top, width: rect.width, height: rect.height };
                boxes.set(String(id), box);
                minX = Math.min(minX, box.left);
                minY = Math.min(minY, box.top);
                maxX = Math.max(maxX, box.left + box.width);
                maxY = Math.max(maxY, box.top + box.height);
            });

            if (boxes.size === 0 || !Number.isFinite(minX) || !Number.isFinite(minY)) {
                setStatus('Tidak ada node yang dapat digambar. Periksa kanvas lalu coba lagi.', 'error');
                return;
            }

            const padding = 48;
            const logicalWidth = Math.max(1, Math.ceil(maxX - minX + padding * 2));
            const logicalHeight = Math.max(1, Math.ceil(maxY - minY + padding * 2));
            const scale = Math.min(2, 5000 / Math.max(logicalWidth, logicalHeight));
            const exportCanvas = document.createElement('canvas');
            exportCanvas.width = Math.max(1, Math.ceil(logicalWidth * scale));
            exportCanvas.height = Math.max(1, Math.ceil(logicalHeight * scale));

            const context = exportCanvas.getContext('2d');
            if (!context) {
                setStatus('Peramban tidak dapat menyiapkan kanvas ekspor. Coba gunakan peramban terbaru.', 'error');
                return;
            }

            context.scale(scale, scale);
            context.fillStyle = readToken('--kertas') || '#F7F3EA';
            context.fillRect(0, 0, logicalWidth, logicalHeight);

            const point = (id) => {
                const box = boxes.get(String(id));
                if (!box) return null;
                return {
                    x: box.left - minX + padding,
                    y: box.top - minY + padding,
                    width: box.width,
                    height: box.height,
                };
            };

            const branchColor = (node) => {
                const key = Object.hasOwn(palette, node?.data?.warna) ? node.data.warna : 'primer';
                return palette[key] || palette.primer;
            };

            // Garis induk-anak digambar dari posisi node yang dirender jsMind.
            context.lineWidth = 2.75;
            context.lineCap = 'round';
            context.lineJoin = 'round';
            walkNodes(root, (parent) => {
                visibleChildren(parent).forEach((child) => {
                    const a = point(parent.id);
                    const b = point(child.id);
                    if (!a || !b) return;

                    context.beginPath();
                    context.strokeStyle = branchColor(child);
                    if (directionOf(parent) === 'horizontal') {
                        const x1 = a.x + a.width;
                        const y1 = a.y + a.height / 2;
                        const x2 = b.x;
                        const y2 = b.y + b.height / 2;
                        const bend = Math.max(24, Math.min(70, (x2 - x1) / 2));
                        context.moveTo(x1, y1);
                        context.bezierCurveTo(x1 + bend, y1, x2 - bend, y2, x2, y2);
                    } else {
                        const x1 = a.x + a.width / 2;
                        const y1 = a.y + a.height;
                        const x2 = b.x + b.width / 2;
                        const y2 = b.y;
                        const bend = Math.max(24, Math.min(70, (y2 - y1) / 2));
                        context.moveTo(x1, y1);
                        context.bezierCurveTo(x1, y1 + bend, x2, y2 - bend, x2, y2);
                    }
                    context.stroke();
                });
            });

            // Garis silang menggunakan pola putus-putus agar berbeda dari cabang utama.
            context.save();
            context.strokeStyle = palette.aksen;
            context.lineWidth = 2.5;
            context.setLineDash([7, 5]);
            relationPairs.forEach(([fromId, toId]) => {
                const a = point(fromId);
                const b = point(toId);
                if (!a || !b) return;

                const ax = a.x + a.width / 2;
                const ay = a.y + a.height / 2;
                const bx = b.x + b.width / 2;
                const by = b.y + b.height / 2;

                context.beginPath();
                if (Math.abs(bx - ax) >= Math.abs(by - ay)) {
                    const forward = bx >= ax;
                    const x1 = forward ? a.x + a.width : a.x;
                    const x2 = forward ? b.x : b.x + b.width;
                    const bend = Math.max(36, Math.min(90, Math.abs(x2 - x1) / 3));
                    const direction = forward ? 1 : -1;
                    context.moveTo(x1, ay);
                    context.bezierCurveTo(x1 + bend * direction, ay, x2 - bend * direction, by, x2, by);
                } else {
                    const downward = by >= ay;
                    const y1 = downward ? a.y + a.height : a.y;
                    const y2 = downward ? b.y : b.y + b.height;
                    const bend = Math.max(36, Math.min(90, Math.abs(y2 - y1) / 3));
                    const direction = downward ? 1 : -1;
                    context.moveTo(ax, y1);
                    context.bezierCurveTo(ax, y1 + bend * direction, bx, y2 - bend * direction, bx, y2);
                }
                context.stroke();
            });
            context.restore();

            // Gambar node di atas garis. Tidak ada gambar dari host eksternal,
            // sehingga canvas tidak tercemar oleh sumber lintas-domain (CORS).
            elements.forEach((element) => {
                const box = point(element.getAttribute('nodeid'));
                if (!box) return;

                const computed = window.getComputedStyle(element);
                const rootNode = element.classList.contains('root') || element.getAttribute('nodeid') === 'pusat';
                const radius = 8;
                context.beginPath();
                if (typeof context.roundRect === 'function') {
                    context.roundRect(box.x, box.y, box.width, box.height, radius);
                } else {
                    const right = box.x + box.width;
                    const bottom = box.y + box.height;
                    context.moveTo(box.x + radius, box.y);
                    context.lineTo(right - radius, box.y);
                    context.quadraticCurveTo(right, box.y, right, box.y + radius);
                    context.lineTo(right, bottom - radius);
                    context.quadraticCurveTo(right, bottom, right - radius, bottom);
                    context.lineTo(box.x + radius, bottom);
                    context.quadraticCurveTo(box.x, bottom, box.x, bottom - radius);
                    context.lineTo(box.x, box.y + radius);
                    context.quadraticCurveTo(box.x, box.y, box.x + radius, box.y);
                }
                context.fillStyle = computed.backgroundColor && computed.backgroundColor !== 'rgba(0, 0, 0, 0)'
                    ? computed.backgroundColor
                    : (rootNode ? palette.primer : readToken('--kertas'));
                context.strokeStyle = computed.borderColor || readToken('--garis');
                context.lineWidth = 2;
                context.fill();
                context.stroke();

                const text = String(element.textContent || '').replace(/\s+/g, ' ').trim();
                if (!text) return;

                const fontSize = Math.max(12, Number.parseFloat(computed.fontSize) || 16);
                const fontWeight = computed.fontWeight || '400';
                context.font = `${fontWeight} ${fontSize}px "Atkinson Hyperlegible", sans-serif`;
                context.fillStyle = computed.color || (rootNode ? '#FFFFFF' : readToken('--tinta'));
                context.textAlign = 'center';
                context.textBaseline = 'middle';

                const maxWidth = Math.max(24, box.width - 20);
                const words = text.split(' ');
                const lines = [];
                let current = '';

                words.forEach((word) => {
                    const candidate = current ? `${current} ${word}` : word;
                    if (context.measureText(candidate).width <= maxWidth) {
                        current = candidate;
                        return;
                    }
                    if (current) lines.push(current);
                    current = '';
                    let piece = '';
                    Array.from(word).forEach((character) => {
                        if (context.measureText(piece + character).width > maxWidth && piece) {
                            lines.push(piece);
                            piece = character;
                        } else {
                            piece += character;
                        }
                    });
                    current = piece;
                });
                if (current) lines.push(current);

                const lineHeight = fontSize * 1.28;
                const visibleLines = lines.slice(0, Math.max(1, Math.floor((box.height - 10) / lineHeight)));
                if (lines.length > visibleLines.length && visibleLines.length) {
                    visibleLines[visibleLines.length - 1] = `${visibleLines[visibleLines.length - 1].replace(/[.…]+$/, '')}…`;
                }
                const firstY = box.y + (box.height - visibleLines.length * lineHeight) / 2 + lineHeight / 2;
                visibleLines.forEach((line, index) => {
                    context.fillText(line, box.x + box.width / 2, firstY + index * lineHeight, maxWidth);
                });
            });

            const blob = await new Promise((resolve) => exportCanvas.toBlob(resolve, 'image/png'));
            if (!blob) {
                setStatus('File PNG belum dapat dibuat. Coba kecilkan tampilan atau muat ulang kanvas.', 'error');
                return;
            }

            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = `mind-map-${mapId}.png`;
            document.body.appendChild(link);
            link.click();
            link.remove();
            URL.revokeObjectURL(url);
            setStatus('File PNG mind map sudah disiapkan.', 'saved');
        } catch (error) {
            setStatus(error?.message || 'PNG belum dapat dibuat. Coba lagi setelah kanvas selesai dimuat.', 'error');
        }
    }

    async function persist(finalize = false) {
        if (saving) {
            setStatus('Penyimpanan sedang berjalan. Tunggu sampai selesai sebelum menyimpan lagi.', 'dirty');
            return false;
        }
        if (conflicted) {
            setStatus('Selesaikan konflik tab terlebih dahulu. Muat ulang data server atau ekspor cadangan lokal.', 'error');
            return false;
        }
        saving = true;
        const snapshot = canonicalData();
        const snapshotText = JSON.stringify(snapshot);
        setStatus(finalize ? 'Menyimpan versi final…' : 'Menyimpan draf…', 'dirty');
        const endpoint = finalize ? config.finalizeUrl : config.saveUrl;
        try {
            const response = await fetch(endpoint, {
                method: finalize ? 'POST' : 'PUT',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ lock_version: lockVersion, data: snapshot }),
            });
            const payload = await response.json();
            if (response.status === 409 && payload.conflict) {
                conflicted = true;
                conflictMessage.hidden = false;
                conflictMessage.replaceChildren();
                const text = document.createElement('p');
                text.textContent = payload.message;
                const exportButton = document.createElement('button');
                exportButton.type = 'button';
                exportButton.className = 'ui-button ui-button--secondary';
                exportButton.textContent = 'Ekspor cadangan lokal';
                exportButton.addEventListener('click', () => downloadJson(canonicalData(), `cadangan-mind-map-${mapId}.json`));
                const reloadButton = document.createElement('button');
                reloadButton.type = 'button';
                reloadButton.className = 'ui-button ui-button--primary';
                reloadButton.textContent = 'Muat versi server';
                reloadButton.addEventListener('click', () => window.location.reload());
                conflictMessage.append(text, exportButton, reloadButton);
                setStatus('Ada perubahan dari tab lain. Penyimpanan otomatis dihentikan agar data tidak tertimpa.', 'error');
                return false;
            }
            if (!response.ok) {
                const firstError = payload.errors ? Object.values(payload.errors).flat()[0] : payload.message;
                throw new Error(firstError || 'Mind map belum dapat disimpan. Periksa kembali isinya.');
            }

            lockVersion = Number(payload.lock_version);
            finalVersion = Number(payload.versi);
            versionLabel.textContent = `Versi final: ${finalVersion}`;
            const unchanged = JSON.stringify(canonicalData()) === snapshotText;
            if (unchanged) {
                dirty = false;
                localStorage.removeItem(localKey);
                setStatus(payload.message, 'saved');
            } else {
                dirty = true;
                storeLocalDraft();
                setStatus('Versi yang dikirim tersimpan. Ada perubahan baru yang belum tersimpan.', 'dirty');
            }
            if (payload.finalized) loadVersions();
            if (payload.progress_completed) {
                setStatus('Semua mind map topik sudah difinalisasi. Langkah Mind Map selesai.', 'saved');
            }
            return true;
        } catch (error) {
            setStatus(error.message || 'Koneksi ke server terputus. Cadangan lokal tetap disimpan.', 'error');
            storeLocalDraft();
            return false;
        } finally {
            saving = false;
        }
    }

    async function loadVersions() {
        const container = editor.querySelector('[data-version-list]');
        container.textContent = 'Memuat riwayat versi…';
        try {
            const response = await fetch(config.versionsUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!response.ok) throw new Error('Riwayat versi belum dapat dibuka.');
            const payload = await response.json();
            container.replaceChildren();
            if (!payload.versions?.length) {
                container.textContent = 'Belum ada versi final.';
                return;
            }
            payload.versions.forEach((version) => {
                const item = document.createElement('article');
                item.className = 'mindmap-version-item';
                const label = document.createElement('p');
                const date = version.finalized_at ? new Date(version.finalized_at).toLocaleString('id-ID') : 'Waktu tidak tersedia';
                label.textContent = `Versi ${version.versi} · ${date}`;
                const restore = document.createElement('button');
                restore.type = 'button';
                restore.className = 'ui-button ui-button--secondary';
                restore.textContent = 'Pakai sebagai draf';
                restore.addEventListener('click', () => {
                    if (!window.confirm(`Muat versi ${version.versi} sebagai draf baru? Versi final tidak akan diubah.`)) return;
                    undoStack.push(canonicalData());
                    redoStack = [];
                    renderWithAccess(version.data);
                    updateDirtyState();
                    setStatus(`Versi ${version.versi} dimuat sebagai draf. Simpan untuk memperbarui kanvas.`, 'dirty');
                });
                item.append(label, restore);
                container.appendChild(item);
            });
        } catch (error) {
            container.textContent = error.message;
        }
    }

    function tryRestoreLocal(serverUpdatedAt) {
        let local;
        try { local = JSON.parse(localStorage.getItem(localKey) || 'null'); } catch (_) { local = null; }
        if (!local?.data) return false;
        const serverTime = serverUpdatedAt ? Date.parse(serverUpdatedAt) : 0;
        const localTime = local.savedAt ? Date.parse(local.savedAt) : 0;
        if (Number(local.baseLockVersion) === lockVersion && localTime > serverTime) {
            if (window.confirm('Ada draf lokal yang belum terkirim. Pulihkan draf dari perangkat ini?')) {
                renderWithAccess(local.data);
                updateDirtyState();
                setStatus('Draf lokal dipulihkan. Simpan untuk mengirimnya ke server.', 'dirty');
                return true;
            }
        } else if (Number(local.baseLockVersion) !== lockVersion) {
            conflictMessage.hidden = false;
            const text = document.createElement('p');
            text.textContent = 'Ada cadangan dari sesi sebelumnya dengan versi server yang berbeda. Ekspor cadangan sebelum memuat versi terbaru.';
            const exportButton = document.createElement('button');
            exportButton.type = 'button';
            exportButton.className = 'ui-button ui-button--secondary';
            exportButton.textContent = 'Ekspor cadangan lokal';
            exportButton.addEventListener('click', () => downloadJson(local.data, `cadangan-lokal-mind-map-${mapId}.json`));
            conflictMessage.replaceChildren(text, exportButton);
        }
        return false;
    }

    async function boot() {
        try {
            const response = await fetch(config.dataUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!response.ok) throw new Error('Data mind map belum dapat dimuat. Muat ulang halaman.');
            const payload = await response.json();
            lockVersion = Number(payload.lock_version || 0);
            finalVersion = Number(payload.versi || 0);
            versionLabel.textContent = `Versi final: ${finalVersion}`;
            renderWithAccess(payload.data || config.initialData);
            const restored = tryRestoreLocal(payload.updated_at);
            if (!restored) setStatus('Kanvas siap. Perubahan disimpan otomatis setiap 30 detik.', 'saved');
        } catch (error) {
            setStatus(error.message || 'jsMind belum dapat dimuat. Periksa dependensi lalu muat ulang.', 'error');
        }
    }

    function bindToolbar() {
        editor.querySelectorAll('[data-action]').forEach((button) => {
            button.addEventListener('click', () => {
                const action = button.dataset.action;
                if (action === 'add-child') createNode('child');
                if (action === 'add-sibling') createNode('sibling');
                if (action === 'edit') editSelected();
                if (action === 'delete') deleteSelected();
                if (action === 'undo') undo();
                if (action === 'redo') redo();
                if (action === 'zoom-in') { jm?.view?.zoom_in?.(); requestAnimationFrame(() => { applyTreeLayout(); drawRelations(); }); }
                if (action === 'zoom-out') { jm?.view?.zoom_out?.(); requestAnimationFrame(() => { applyTreeLayout(); drawRelations(); }); }
                if (action === 'save') persist(false);
                if (action === 'check-feedback') {
                    const snapshot = canonicalData();
                    window.dispatchEvent(new CustomEvent('mindmap:feedback:run', {
                        detail: {
                            data: snapshot,
                            lockVersion,
                            snapshotText: JSON.stringify(snapshot),
                        },
                    }));
                }
                if (action === 'finalize') {
                    if (window.confirm('Finalisasi mind map ini? Sistem akan menyimpan salinan versi final di riwayat.')) persist(true);
                }
                if (action === 'export') exportMap();
                if (action === 'export-png') exportPng();
                if (action === 'connect') {
                    linkMode = !linkMode;
                    linkOrigin = null;
                    button.setAttribute('aria-pressed', String(linkMode));
                    button.textContent = linkMode ? 'Pilih node pertama…' : 'Hubungkan dua node';
                    setStatus(linkMode ? 'Pilih dua node secara berurutan untuk membuat garis silang.' : 'Mode hubungkan dimatikan.', linkMode ? 'dirty' : 'saved');
                }
                if (action === 'load-versions') loadVersions();
            });
        });

        editor.querySelectorAll('[data-node-layout]').forEach((button) => {
            button.addEventListener('click', () => setNodeLayout(button.dataset.nodeLayout));
        });
        updateNodeLayoutButtons();
        colorSelect.addEventListener('change', () => changeBranchColor(colorSelect.value));
        editor.querySelectorAll('[data-keyword]').forEach((button) => {
            button.addEventListener('click', () => addKeyword(button.dataset.keyword || button.textContent.replace('+', '').trim()));
        });
    }

    function initLibrary() {
        jm = new jsMind({
            container: 'mindmap-canvas',
            theme: 'primary',
            mode: 'full',
            editable: true,
            support_html: false,
            log_level: 'error',
            view: {
                engine: 'canvas',
                line_width: 2.2,
                line_color: palette.primer,
                line_style: 'curved',
                draggable: true,
                zoom: { min: 0.5, max: 2.1, step: 0.1 },
                node_overflow: 'wrap',
            },
            layout: { hspace: 45, vspace: 26, pspace: 14, cousin_space: 18 },
            shortcut: { enable: false },
        });
        bindToolbar();
        boot();
        const resizeCanvas = () => {
            if (jm) jm.resize?.();
            requestAnimationFrame(() => {
                annotateNodes();
                applyTreeLayout();
                drawRelations();
            });
        };
        window.addEventListener('resize', resizeCanvas, { passive: true });
        // Scroll panel jsMind tidak selalu mem-bubble; tangkap pada fase capture.
        host.addEventListener('scroll', refreshRelationOverlay, { passive: true, capture: true });
        if (window.ResizeObserver) {
            const observer = new ResizeObserver(resizeCanvas);
            observer.observe(host);
        }
        window.setInterval(() => {
            if (dirty && !conflicted) persist(false);
        }, 30000);
        window.addEventListener('beforeunload', (event) => {
            if (!dirty) return;
            event.preventDefault();
            event.returnValue = '';
        });
        // Repaint cross-links after jsMind updates its node layout.
        const mutationObserver = new MutationObserver((records) => {
            const relevant = records.some((record) => !relationOverlay || (record.target !== relationOverlay && !relationOverlay.contains(record.target)));
            if (!relevant) return;
            requestAnimationFrame(() => {
                wireNodeAccess();
                annotateNodes();
                applyTreeLayout();
                drawRelations();
            });
        });
        // Tidak mengamati atribut style: layout vertikal sendiri mengubah left/top.
        // CharacterData menangkap perubahan label node setelah inline edit jsMind.
        mutationObserver.observe(host, {
            childList: true,
            characterData: true,
            subtree: true,
        });
    }

    window.addEventListener('mindmap:feedback:saved', (event) => {
        const detail = event.detail || {};
        if (Number.isFinite(Number(detail.lockVersion))) {
            lockVersion = Number(detail.lockVersion);
        }

        const snapshotStillCurrent = typeof detail.snapshotText === 'string'
            && JSON.stringify(canonicalData()) === detail.snapshotText;
        if (snapshotStillCurrent) {
            dirty = false;
            localStorage.removeItem(localKey);
            setStatus('Draf tersimpan dan pemeriksaan selesai.', 'saved');
        } else {
            dirty = true;
            storeLocalDraft();
            setStatus('Peta yang diperiksa sudah tersimpan. Ada perubahan baru yang belum diperiksa.', 'dirty');
        }
    });

    try {
        initLibrary();
    } catch (error) {
        setStatus('jsMind belum siap. Pastikan dependensi sudah dipasang dan aset Vite dibangun.', 'error');
    }
}
