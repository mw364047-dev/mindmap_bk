<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Mindmap;
use App\Models\MindmapVersion;
use App\Models\PracticeTopic;
use App\Models\User;
use App\Services\BadgeService;
use App\Services\FeedbackService;
use App\Services\MindmapDataService;
use App\Services\PracticeService;
use App\Services\ProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MindmapController extends Controller
{
    public function __construct(
        private readonly MindmapDataService $dataService,
        private readonly PracticeService $practice,
        private readonly ProgressService $progress,
        private readonly BadgeService $badges,
    ) {
    }

    public function index(Request $request): View
    {
        $student = $request->user();
        $this->authorize('viewAny', Mindmap::class);
        $this->progress->assertAccessible($student, 'mind_map');

        $topics = PracticeTopic::query()
            ->where('aktif', true)
            ->orderBy('tingkat')
            ->orderBy('id')
            ->get();

        $maps = Mindmap::query()
            ->where('user_id', $student->id)
            ->whereIn('topic_id', $topics->pluck('id'))
            ->get()
            ->keyBy('topic_id');

        $cards = $topics->map(function (PracticeTopic $topic) use ($maps, $student) {
            return [
                'topic' => $topic,
                'mindmap' => $maps->get($topic->id),
                'keywords' => $this->practice->keywordsForCanvas($student, $topic),
            ];
        });

        return view('siswa.mindmap.index', [
            'cards' => $cards,
            'finalizedCount' => $cards->filter(fn ($card) => $card['mindmap']?->status === 'final')->count(),
            'topicCount' => $cards->count(),
            'mindmapProgressCompleted' => $this->progress->isCompleted($student, 'mind_map'),
        ]);
    }

    public function editor(PracticeTopic $topic, Request $request): View
    {
        abort_unless($topic->aktif, 404);
        $student = $request->user();
        $this->progress->assertAccessible($student, 'mind_map');
        $this->authorize('create', Mindmap::class);

        // Kunci baris akun siswa agar dua tab tidak membuat peta awal ganda.
        $mindmap = DB::transaction(function () use ($student, $topic) {
            User::query()->whereKey($student->id)->lockForUpdate()->firstOrFail();

            return Mindmap::query()->firstOrCreate(
                ['user_id' => $student->id, 'topic_id' => $topic->id],
                [
                    'data_json' => $this->dataService->empty($topic->judul),
                    'versi' => 0,
                    'lock_version' => 0,
                    'status' => 'draf',
                    'dibagikan' => false,
                ]
            );
        }, 3);

        $this->authorize('view', $mindmap);

        return view('siswa.mindmap.editor', [
            'topic' => $topic,
            'mindmap' => $mindmap,
            'latestFeedback' => $mindmap->autoFeedbacks()->orderByDesc('id')->first(),
            'keywords' => $this->practice->keywordsForCanvas($student, $topic),
            'routes' => [
                'data' => route('siswa.mindmap.data', $mindmap),
                'save' => route('siswa.mindmap.update', $mindmap),
                'finalize' => route('siswa.mindmap.finalize', $mindmap),
                'versions' => route('siswa.mindmap.versions', $mindmap),
                'feedback' => route('siswa.mindmap.feedback', $mindmap),
                'back' => route('siswa.mindmap.index'),
            ],
        ]);
    }

    /** Endpoint JSON untuk mengambil data kanvas milik siswa yang sedang login. */
    public function data(Mindmap $mindmap, Request $request): JsonResponse
    {
        $this->authorize('view', $mindmap);

        return response()->json([
            'id' => $mindmap->id,
            'data' => $mindmap->data_json ?: $this->dataService->empty($mindmap->topic?->judul ?? 'Mind Map'),
            'status' => $mindmap->status,
            'versi' => $mindmap->versi,
            'lock_version' => $mindmap->lock_version ?? 0,
            'updated_at' => $mindmap->updated_at?->toISOString(),
            'finalized_at' => $mindmap->versions()->latest('versi')->value('finalized_at'),
        ]);
    }

    /**
     * Simpan snapshot kanvas terbaru dan periksa struktur dalam satu transaksi.
     * Pemeriksaan tidak bergantung pada draf autosave yang mungkin masih berjalan.
     */
    public function checkFeedback(Mindmap $mindmap, Request $request, FeedbackService $feedback): JsonResponse
    {
        $this->authorize('update', $mindmap);

        $validated = $request->validate([
            'lock_version' => ['required', 'integer', 'min:0'],
            'data' => ['required', 'array'],
        ], [
            'lock_version.required' => 'Versi kanvas tidak terbaca. Muat ulang halaman sebelum memeriksa.',
            'data.required' => 'Isi kanvas belum terbaca. Periksa kembali mind map.',
            'data.array' => 'Format mind map belum valid.',
        ]);
        $normalized = $this->dataService->normalize($validated['data']);

        $result = DB::transaction(function () use ($mindmap, $validated, $normalized, $feedback, $request) {
            $locked = Mindmap::query()->whereKey($mindmap->id)->lockForUpdate()->firstOrFail();
            $this->authorize('update', $locked);

            if ((int) ($locked->lock_version ?? 0) !== (int) $validated['lock_version']) {
                return [
                    'conflict' => true,
                    'current' => [
                        'lock_version' => (int) ($locked->lock_version ?? 0),
                        'updated_at' => $locked->updated_at?->toISOString(),
                    ],
                ];
            }

            $dataChanged = $locked->data_json !== $normalized;
            if ($dataChanged) {
                $locked->data_json = $normalized;
                $locked->lock_version = (int) ($locked->lock_version ?? 0) + 1;
                // Pemeriksaan pada peta yang diedit membatalkan status final sebelumnya.
                $locked->status = 'draf';
                $locked->dibagikan = false;
                $locked->reflection()->update(['dibagikan' => false]);
                $locked->save();
            }

            // checkAndStore membaca record Mindmap yang sama setelah snapshot terbaru disimpan.
            $feedbackResult = $feedback->checkAndStore($locked->fresh(), $request->user());

            return [
                'conflict' => false,
                'feedback' => $feedbackResult,
                'lock_version' => (int) ($locked->lock_version ?? 0),
                'data_changed' => $dataChanged,
                'updated_at' => $locked->updated_at?->toISOString(),
            ];
        }, 3);

        if ($result['conflict']) {
            return response()->json([
                'saved' => false,
                'conflict' => true,
                'message' => 'Kanvas berubah di tab lain. Muat ulang untuk mengambil versi terbaru sebelum memeriksa lagi.',
                'current' => $result['current'],
            ], 409);
        }

        return response()->json($result['feedback'] + [
            'saved' => true,
            'lock_version' => $result['lock_version'],
            'data_changed' => $result['data_changed'],
            'updated_at' => $result['updated_at'],
        ]);
    }

    /** Simpan draf dengan optimistic locking agar dua tab tidak saling menimpa. */
    public function update(Mindmap $mindmap, Request $request): JsonResponse
    {
        $this->authorize('update', $mindmap);
        return $this->persist($mindmap, $request, false);
    }

    /** Finalisasi membuat snapshot versi yang tidak berubah. */
    public function finalize(Mindmap $mindmap, Request $request): JsonResponse
    {
        $this->authorize('update', $mindmap);
        return $this->persist($mindmap, $request, true);
    }

    public function versions(Mindmap $mindmap): JsonResponse
    {
        $this->authorize('view', $mindmap);

        return response()->json([
            'versions' => $mindmap->versions()->get()->map(fn (MindmapVersion $version) => [
                'versi' => $version->versi,
                'data' => $version->data_json,
                'finalized_at' => $version->finalized_at?->toISOString(),
            ])->values(),
        ]);
    }

    private function persist(Mindmap $mindmap, Request $request, bool $finalize): JsonResponse
    {
        $validated = $request->validate([
            'lock_version' => ['required', 'integer', 'min:0'],
            'data' => ['required', 'array'],
        ], [
            'lock_version.required' => 'Kunci penyimpanan tidak terbaca. Muat ulang kanvas.',
            'data.required' => 'Isi mind map belum terbaca. Periksa kembali kanvas.',
            'data.array' => 'Format mind map belum valid.',
        ]);

        $normalized = $this->dataService->normalize($validated['data']);
        $result = DB::transaction(function () use ($mindmap, $validated, $normalized, $finalize) {
            $locked = Mindmap::query()->whereKey($mindmap->id)->lockForUpdate()->firstOrFail();
            $this->authorize('update', $locked);

            if ((int) ($locked->lock_version ?? 0) !== (int) $validated['lock_version']) {
                return [
                    'conflict' => true,
                    'current' => [
                        'data' => $locked->data_json,
                        'lock_version' => $locked->lock_version ?? 0,
                        'versi' => $locked->versi,
                        'status' => $locked->status,
                        'updated_at' => $locked->updated_at?->toISOString(),
                    ],
                ];
            }

            $dataChanged = $locked->data_json !== $normalized;
            $locked->data_json = $normalized;
            $locked->lock_version = (int) ($locked->lock_version ?? 0) + 1;

            if ($dataChanged) {
                $locked->dibagikan = false;
                $locked->reflection()->update(['dibagikan' => false]);
            }

            if ($finalize) {
                $locked->versi = (int) $locked->versi + 1;
                $locked->status = 'final';
                $locked->dibagikan = false;
            } elseif ($dataChanged || $locked->status !== 'final') {
                $locked->status = 'draf';
                $locked->dibagikan = false;
            }

            $locked->save();

            if ($finalize) {
                MindmapVersion::query()->create([
                    'mindmap_id' => $locked->id,
                    'versi' => $locked->versi,
                    'data_json' => $normalized,
                    'finalized_at' => now(),
                ]);
            }

            return ['conflict' => false, 'mindmap' => $locked->fresh()];
        }, 3);

        if ($result['conflict']) {
            return response()->json([
                'saved' => false,
                'conflict' => true,
                'message' => 'Kanvas ini berubah di tab lain. Perubahan lokal tetap disimpan di perangkat ini. Muat ulang untuk melihat versi terbaru.',
                'current' => $result['current'],
            ], 409);
        }

        /** @var Mindmap $saved */
        $saved = $result['mindmap'];
        if ($finalize) {
            if ($saved->status === 'final') {
                $this->badges->awardFirstMindMap($request->user());
            }
            $this->syncMindmapProgress($request->user());
        }

        return response()->json([
            'saved' => true,
            'finalized' => $finalize,
            'id' => $saved->id,
            'data' => $saved->data_json,
            'status' => $saved->status,
            'versi' => $saved->versi,
            'lock_version' => $saved->lock_version,
            'updated_at' => $saved->updated_at?->toISOString(),
            'message' => $finalize
                ? 'Mind map sudah difinalisasi dan masuk ke riwayat versi.'
                : 'Draf mind map tersimpan.',
            'progress_completed' => $finalize && $this->progress->isCompleted($request->user(), 'mind_map'),
        ]);
    }

    private function syncMindmapProgress(User $student): void
    {
        if (! $this->progress->isCompleted($student, 'cabang')) {
            return;
        }

        $topicIds = PracticeTopic::query()->where('aktif', true)->pluck('id');
        if ($topicIds->isEmpty()) {
            return;
        }

        $allFinal = $topicIds->every(fn ($topicId) => Mindmap::query()
            ->where('user_id', $student->id)
            ->where('topic_id', $topicId)
            ->where('status', 'final')
            ->exists());

        if ($allFinal) {
            $this->progress->complete($student, 'mind_map');
        }
    }
}
