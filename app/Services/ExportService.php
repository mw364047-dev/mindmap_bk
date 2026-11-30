<?php

namespace App\Services;

use App\Models\Mindmap;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ExportService
{
    public function __construct(private readonly MindmapDataService $mindmapData)
    {
    }

    public function downloadMindmapPdf(Mindmap $mindmap, User $student): Response
    {
        $student->loadMissing('studentProfile');

        $nickname = trim((string) $student->studentProfile?->nama_panggilan);
        if ($nickname === '') {
            $nameParts = preg_split('/\s+/u', trim((string) $student->name)) ?: [];
            $nickname = $nameParts[0] ?? 'Siswa';
        }

        $filename = 'mind-map-' . $mindmap->id . '-' . now()->format('Ymd') . '.pdf';

        return Pdf::loadView('exports.mindmap-pdf', [
            'nickname' => $nickname,
            'date' => now()->locale('id')->translatedFormat('d F Y'),
            'topicTitle' => $mindmap->topic?->judul ?? ($mindmap->data_json['pusat'] ?? 'Mind Map'),
            'data' => $mindmap->data_json ?? [],
            'relations' => $this->mindmapData->relationLabels($mindmap->data_json ?? []),
            'version' => $mindmap->versi,
        ])
            ->setPaper('a4', 'landscape')
            ->setOptions([
                'defaultFont' => 'DejaVu Sans',
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'isHtml5ParserEnabled' => true,
                'dpi' => 96,
            ])
            ->download(Str::slug(pathinfo($filename, PATHINFO_FILENAME)) . '.pdf');
    }
}
