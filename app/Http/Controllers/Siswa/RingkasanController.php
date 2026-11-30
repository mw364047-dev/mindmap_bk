<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Mindmap;
use App\Models\Reflection;
use App\Services\ExportService;
use App\Services\MindmapDataService;
use App\Services\PracticeService;
use App\Services\ProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class RingkasanController extends Controller
{
    public function show(
        Request $request,
        Mindmap $mindmap,
        ProgressService $progress,
        PracticeService $practice,
        MindmapDataService $mindmapData
    ): View|RedirectResponse {
        $this->authorize('view', $mindmap);
        abort_unless($mindmap->status === 'final', 403, 'Ringkasan tersedia setelah mind map difinalisasi.');

        $student = $request->user();
        $progress->assertAccessible($student, 'refleksi');

        $reflection = $mindmap->reflection;
        if (! $reflection || ! $this->reflectionIsComplete($reflection)) {
            return redirect()->route('siswa.refleksi.show', $mindmap)
                ->with('error', 'Lengkapi tiga bagian refleksi terlebih dahulu untuk membuka ringkasan.');
        }

        $this->authorize('view', $reflection);

        // Membuka ringkasan menandai kedua langkah selesai secara berurutan.
        DB::transaction(function () use ($progress, $student) {
            $progress->complete($student, 'refleksi');
            $progress->complete($student, 'ringkasan');
        }, 3);

        $mindmap->loadMissing('topic');
        $feedback = $mindmap->autoFeedbacks()->latest('created_at')->first();

        return view('siswa.ringkasan.show', [
            'mindmap' => $mindmap,
            'reflection' => $reflection,
            'teacherComments' => $mindmap->teacherComments()->with('guru')->get()->sortBy('created_at')->values(),
            'keywords' => $mindmap->topic
                ? $practice->keywordsForCanvas($student, $mindmap->topic)
                : [],
            'feedback' => $feedback,
            'feedbackMessages' => $this->feedbackMessages($feedback),
            'relations' => $mindmapData->relationLabels($mindmap->data_json ?? []),
        ]);
    }

    public function updateSharing(
        Request $request,
        Mindmap $mindmap,
        ProgressService $progress
    ): RedirectResponse {
        $this->authorize('update', $mindmap);
        abort_unless($mindmap->status === 'final', 403);
        abort_unless($progress->isCompleted($request->user(), 'ringkasan'), 403);

        $validated = $request->validate([
            'mindmap_dibagikan' => ['required', 'boolean'],
            'refleksi_dibagikan' => ['required', 'boolean'],
        ], [
            'mindmap_dibagikan.required' => 'Status berbagi mind map tidak terbaca.',
            'refleksi_dibagikan.required' => 'Status berbagi refleksi tidak terbaca.',
        ]);

        $reflection = $mindmap->reflection;
        abort_unless(
            $reflection
            && (int) $reflection->user_id === (int) $request->user()->id
            && $this->reflectionIsComplete($reflection),
            422
        );

        DB::transaction(function () use ($mindmap, $reflection, $validated) {
            $lockedMap = Mindmap::query()->whereKey($mindmap->id)->lockForUpdate()->firstOrFail();
            $lockedReflection = Reflection::query()
                ->whereKey($reflection->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedMap->dibagikan = (bool) $validated['mindmap_dibagikan'];
            $lockedMap->save();

            $lockedReflection->dibagikan = (bool) $validated['refleksi_dibagikan'];
            $lockedReflection->save();
        }, 3);

        return redirect()->route('siswa.ringkasan.show', $mindmap)
            ->with('status', 'Pengaturan berbagi diperbarui. Kamu bisa mematikannya kembali kapan saja.');
    }

    public function exportPdf(
        Request $request,
        Mindmap $mindmap,
        ProgressService $progress,
        ExportService $export
    ): Response {
        $this->authorize('view', $mindmap);
        abort_unless($mindmap->status === 'final', 403);
        abort_unless($progress->isCompleted($request->user(), 'ringkasan'), 403);

        return $export->downloadMindmapPdf($mindmap, $request->user());
    }

    private function reflectionIsComplete(Reflection $reflection): bool
    {
        return collect(['manfaat', 'kendala', 'rencana'])
            ->every(fn (string $field) => trim((string) $reflection->{$field}) !== '');
    }

    private function feedbackMessages($feedback): array
    {
        if (! $feedback || ! is_array($feedback->hasil_cek)) {
            return [];
        }

        return collect($feedback->hasil_cek)
            ->filter(fn ($item) => is_array($item) && ! ($item['terpenuhi'] ?? false))
            ->map(fn ($item) => (string) ($item['pesan'] ?? 'Periksa kembali bagian ini.'))
            ->take(3)
            ->values()
            ->all();
    }
}
