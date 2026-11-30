<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Services\HtmlSanitizer;
use App\Services\MindMapExampleDataService;
use App\Services\ProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class MateriController extends Controller
{
    public function show(Request $request, HtmlSanitizer $sanitizer, string $page = '1'): View|RedirectResponse
    {
        $materials = Material::query()
            ->where('aktif', true)
            ->where('tipe', 'materi')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get(['id', 'judul', 'isi', 'urutan']);

        if ($materials->isEmpty()) {
            return view('siswa.materi.show', [
                'material' => null,
                'page' => 0,
                'totalPages' => 0,
                'contentHtml' => null,
            ]);
        }

        $pageNumber = filter_var($page, FILTER_VALIDATE_INT);
        abort_if($pageNumber === false || $pageNumber < 1, 404);

        if ($pageNumber > $materials->count()) {
            return redirect()->route('siswa.materi.show', ['page' => $materials->count()]);
        }

        $material = $materials->get($pageNumber - 1);

        return view('siswa.materi.show', [
            'material' => $material,
            'page' => $pageNumber,
            'totalPages' => $materials->count(),
            'contentHtml' => $sanitizer->clean($material->isi),
        ]);
    }

    public function complete(Request $request, ProgressService $progress, string $page): RedirectResponse
    {
        $totalPages = Material::query()
            ->where('aktif', true)
            ->where('tipe', 'materi')
            ->count();

        abort_if($totalPages < 1, 404);
        abort_unless((int) $page === $totalPages, 403, 'Buka halaman materi terakhir untuk menyelesaikan langkah ini.');

        $progress->complete($request->user(), 'materi');

        return redirect()->route('siswa.contoh.show')
            ->with('status', 'Materi selesai dibaca. Sekarang kamu bisa melihat contoh mind map.');
    }

    public function example(
        Request $request,
        ProgressService $progress,
        MindMapExampleDataService $exampleData,
    ): View {
        $progress->assertAccessible($request->user(), 'contoh');

        $material = Material::query()
            ->where('aktif', true)
            ->where('tipe', 'contoh')
            ->whereNotNull('data_json')
            ->orderBy('urutan')
            ->orderBy('id')
            ->first();

        $mapData = null;
        $branches = [];
        $exampleError = null;

        if ($material) {
            try {
                $mapData = $exampleData->validate($material->data_json);
                $branches = $exampleData->branchExplanations($mapData);
            } catch (Throwable $exception) {
                report($exception);
                $exampleError = 'Contoh mind map belum dapat ditampilkan. Minta guru BK memeriksa data contoh.';
            }
        }

        return view('siswa.contoh.show', compact('material', 'mapData', 'branches', 'exampleError'));
    }

    public function completeExample(
        Request $request,
        ProgressService $progress,
        MindMapExampleDataService $exampleData,
    ): RedirectResponse {
        $progress->assertAccessible($request->user(), 'contoh');

        $material = Material::query()
            ->where('aktif', true)
            ->where('tipe', 'contoh')
            ->whereNotNull('data_json')
            ->orderBy('urutan')
            ->orderBy('id')
            ->first();

        abort_unless($material, 404, 'Contoh mind map belum tersedia.');

        try {
            $exampleData->validate($material->data_json);
        } catch (\InvalidArgumentException $exception) {
            report($exception);

            return redirect()->route('siswa.contoh.show')->withErrors([
                'contoh' => 'Contoh belum dapat ditandai selesai. Minta guru BK memeriksa data mind map.',
            ]);
        }

        $progress->complete($request->user(), 'contoh');

        return redirect()->route('siswa.dashboard')
            ->with('status', 'Contoh selesai dilihat. Progres belajarmu sudah tersimpan.');
    }
}
