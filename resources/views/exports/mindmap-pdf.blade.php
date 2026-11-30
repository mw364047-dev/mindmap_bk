<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Mind Map - {{ $nickname }}</title>
    <style>
        @page { margin: 24px 28px; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            color: #1D2B2A;
            background: #F7F3EA;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10pt;
            line-height: 1.45;
        }
        .sheet-header {
            border-bottom: 2px solid #1D2B2A;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .eyebrow { margin: 0 0 4px; color: #4A5B59; font-size: 8pt; font-weight: bold; letter-spacing: 1px; }
        h1 { margin: 0 0 8px; font-size: 19pt; }
        .meta { width: 100%; border-collapse: collapse; }
        .meta td { padding: 2px 18px 2px 0; font-size: 9pt; }
        .meta strong { color: #0F5C57; }
        .root-wrap { text-align: center; padding: 4px 0 14px; }
        .root-node {
            display: inline-block;
            max-width: 70%;
            padding: 9px 18px;
            border: 2px solid #1D2B2A;
            border-radius: 8px;
            background: #0F5C57;
            color: #FFFFFF;
            font-size: 13pt;
            font-weight: bold;
        }
        .branch-grid { width: 100%; border-collapse: separate; border-spacing: 8px 0; table-layout: fixed; }
        .branch-cell { width: auto; vertical-align: top; padding: 0; }
        .branch-card {
            padding: 9px;
            border: 1.5px solid #1D2B2A;
            border-top-width: 4px;
            border-radius: 7px;
            background: #EFE8D8;
            page-break-inside: avoid;
        }
        .branch-label { margin: 0 0 7px; font-size: 10pt; font-weight: bold; overflow-wrap: anywhere; }
        .branch-primer { border-top-color: #0F5C57; }
        .branch-aksen { border-top-color: #D9622B; }
        .branch-stabilo { border-top-color: #B38A00; }
        .branch-sukses { border-top-color: #2F7D4F; }
        .branch-info { border-top-color: #2A6F97; }
        .node-list { margin: 0 0 0 10px; padding: 0 0 0 13px; border-left: 1px solid #4A5B59; }
        .node-list li { margin: 4px 0; padding-left: 3px; page-break-inside: avoid; }
        .node-label { display: inline; overflow-wrap: anywhere; }
        .node-children { margin-top: 3px; padding-left: 13px; border-left: 1px solid #B8B1A2; }
        .node-children li { font-size: 9pt; }
        .empty { padding: 14px; border: 1px dashed #4A5B59; border-radius: 7px; color: #4A5B59; text-align: center; }
        .footer { margin-top: 18px; padding-top: 7px; border-top: 1px solid #4A5B59; color: #4A5B59; font-size: 8pt; }
    </style>
</head>
<body>
    <header class="sheet-header">
        <p class="eyebrow">MIND MAP INTERAKTIF BK · KELAS X</p>
        <h1>{{ $topicTitle }}</h1>
        <table class="meta">
            <tr>
                <td><strong>Nama panggilan:</strong> {{ $nickname }}</td>
                <td><strong>Tanggal ekspor:</strong> {{ $date }}</td>
                <td><strong>Versi final:</strong> {{ $version }}</td>
            </tr>
        </table>
    </header>

    <div class="root-wrap">
        <div class="root-node">{{ $data['pusat'] ?? $topicTitle }}</div>
    </div>

    @if (!empty($data['cabang']) && is_array($data['cabang']))
        <table class="branch-grid">
            <tr>
                @foreach ($data['cabang'] as $branch)
                    @php
                        $color = in_array($branch['warna'] ?? 'primer', ['primer', 'aksen', 'stabilo', 'sukses', 'info'], true)
                            ? ($branch['warna'] ?? 'primer')
                            : 'primer';
                    @endphp
                    <td class="branch-cell">
                        <div class="branch-card branch-{{ $color }}">
                            <p class="branch-label">{{ $branch['label'] ?? 'Cabang' }}</p>
                            @if (!empty($branch['anak']) && is_array($branch['anak']))
                                <ul class="node-list">
                                    @foreach ($branch['anak'] as $node)
                                        @include('exports.partials.mindmap-node', ['node' => $node])
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </td>
                @endforeach
            </tr>
        </table>
    @else
        <div class="empty">Belum ada cabang pada mind map ini.</div>
    @endif

    @if (!empty($relations))
        <section class="relations">
            <p class="branch-label">Hubungan antargagasan</p>
            <ul class="node-list">
                @foreach ($relations as $relation)
                    <li>{{ $relation['dari'] }} berkaitan dengan {{ $relation['ke'] }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    <footer class="footer">
        Dokumen ini dibuat dari mind map final milik siswa. Isinya tidak digunakan untuk memberi peringkat atau label pada siswa.
    </footer>
</body>
</html>
