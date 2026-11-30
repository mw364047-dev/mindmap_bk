<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\PracticeAnswer;
use App\Models\PracticeQuestion;
use App\Models\PracticeTopic;
use App\Models\User;
use App\Services\PracticeService;
use App\Services\ProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LatihanController extends Controller
{
    public function __construct(private readonly PracticeService $practice)
    {
    }

    /** Daftar topik aktif dan status tiga latihan milik siswa yang sedang login. */
    public function index(Request $request)
    {
        $student = $request->user();
        $this->assertLearningStepAccessible($student, 'topik');

        $topics = PracticeTopic::query()
            ->where('aktif', true)
            ->with(['questions' => function ($query) use ($student) {
                $query->whereIn('tipe', PracticeService::TYPES)
                    ->with(['answers' => fn ($answers) => $answers->where('user_id', $student->id)]);
            }])
            ->orderBy('tingkat')
            ->orderBy('id')
            ->get();

        $topicCards = $topics->map(function (PracticeTopic $topic) {
            $questions = $topic->questions->keyBy('tipe');
            $statuses = [];
            foreach (PracticeService::TYPES as $type) {
                $question = $questions->get($type);
                $answer = $question?->answers?->first();
                $done = false;

                if ($question && is_array($answer?->jawaban)) {
                    if ($type === 'topik') {
                        $done = $this->practice->topikIsCorrect($question, $answer->jawaban['pilihan'] ?? null);
                    } elseif ($type === 'kata_kunci') {
                        $done = array_key_exists('kata_kunci', $answer->jawaban);
                    } else {
                        $done = array_key_exists('kelompok', $answer->jawaban)
                            && $this->practice->evaluateBranches($question, $answer->jawaban['kelompok'])['complete'];
                    }
                }

                $statuses[$type] = [
                    'question' => $question,
                    'done' => $done,
                    'answer' => $answer,
                ];
            }

            $firstOpen = 'topik';
            if (($statuses['topik']['done'] ?? false) && ! ($statuses['kata_kunci']['done'] ?? false)) {
                $firstOpen = 'kata_kunci';
            } elseif (($statuses['topik']['done'] ?? false) && ($statuses['kata_kunci']['done'] ?? false) && ! ($statuses['cabang']['done'] ?? false)) {
                $firstOpen = 'cabang';
            } elseif (($statuses['topik']['done'] ?? false) && ($statuses['kata_kunci']['done'] ?? false) && ($statuses['cabang']['done'] ?? false)) {
                $firstOpen = 'cabang';
            }

            return [
                'topic' => $topic,
                'statuses' => $statuses,
                'first_open' => $firstOpen,
                'available' => collect(PracticeService::TYPES)->every(fn ($type) => $questions->has($type)),
                'completed' => collect(PracticeService::TYPES)->every(fn ($type) => $statuses[$type]['done'] ?? false),
            ];
        });

        return view('siswa.latihan.index', [
            'topicCards' => $topicCards,
            'totalTopics' => $topicCards->count(),
            'completedTopics' => $topicCards->where('completed', true)->count(),
        ]);
    }

    /** Menampilkan satu jenis latihan untuk satu topik. */
    public function show(PracticeTopic $topic, string $type, Request $request)
    {
        abort_unless($topic->aktif, 404);
        abort_unless(in_array($type, PracticeService::TYPES, true), 404);
        $this->assertLearningStepAccessible($request->user(), $type);

        $question = $topic->questions()->where('tipe', $type)->firstOrFail();
        $issues = $this->practice->readinessIssues($question);

        if ($type === 'kata_kunci' && ! $this->practice->canOpenKeywordStep($request->user(), $topic)) {
            return redirect()->route('siswa.latihan.show', [$topic, 'topik'])
                ->with('status', 'Selesaikan pilihan topik utama terlebih dahulu.');
        }

        if ($type === 'cabang') {
            $keywordQuestion = $topic->questions()->where('tipe', 'kata_kunci')->first();
            if (! $this->practice->canOpenKeywordStep($request->user(), $topic)) {
                return redirect()->route('siswa.latihan.show', [$topic, 'topik'])
                    ->with('status', 'Selesaikan pilihan topik utama terlebih dahulu.');
            }
            if (! $keywordQuestion || ! $this->practice->hasAnswer($request->user(), $keywordQuestion)) {
                return redirect()->route('siswa.latihan.show', [$topic, 'kata_kunci'])
                    ->with('status', 'Pilih kata kunci terlebih dahulu sebelum mengelompokkan cabang.');
            }
        }

        $savedAnswer = PracticeAnswer::query()
            ->where('user_id', $request->user()->id)
            ->where('question_id', $question->id)
            ->first();

        $nextType = match ($type) {
            'topik' => 'kata_kunci',
            'kata_kunci' => 'cabang',
            default => null,
        };

        $branchGroups = $type === 'cabang' ? $this->practice->branchGroupLabels($question) : [];
        $canvasKeywords = $this->practice->keywordsForCanvas($request->user(), $topic);

        return view('siswa.latihan.show', [
            'topic' => $topic,
            'question' => $question,
            'type' => $type,
            'issues' => $issues,
            'savedAnswer' => $savedAnswer?->jawaban ?? [],
            'branchGroups' => $branchGroups,
            'canvasKeywords' => $canvasKeywords,
            'nextType' => $nextType,
            'practice' => $this->practice,
        ]);
    }

    /** Simpan jawaban terbaru dengan AJAX; unique key tetap menjadi pengaman terakhir. */
    public function store(PracticeTopic $topic, string $type, Request $request): JsonResponse
    {
        abort_unless($topic->aktif, 404);
        abort_unless(in_array($type, PracticeService::TYPES, true), 404);
        $this->assertLearningStepAccessible($request->user(), $type);

        $question = $topic->questions()->where('tipe', $type)->firstOrFail();
        $issues = $this->practice->readinessIssues($question);
        if ($issues !== []) {
            return response()->json(['message' => $issues[0]], 422);
        }

        $student = $request->user();
        $explanation = trim((string) ($question->penjelasan ?? ''));

        // Periksa urutan di server juga; membuka endpoint POST langsung tidak boleh melompati tahap.
        if ($type === 'kata_kunci' && ! $this->practice->canOpenKeywordStep($student, $topic)) {
            return response()->json(['message' => 'Selesaikan pilihan topik utama terlebih dahulu.'], 403);
        }
        if ($type === 'cabang') {
            $keywordQuestion = $topic->questions()->where('tipe', 'kata_kunci')->first();
            if (! $this->practice->canOpenKeywordStep($student, $topic)) {
                return response()->json(['message' => 'Selesaikan pilihan topik utama terlebih dahulu.'], 403);
            }
            if (! $keywordQuestion || ! $this->practice->hasAnswer($student, $keywordQuestion)) {
                return response()->json(['message' => 'Pilih kata kunci terlebih dahulu sebelum mengelompokkan cabang.'], 403);
            }
        }

        if ($type === 'topik') {
            $validKeys = array_keys($question->opsi);
            $validated = $request->validate([
                'pilihan' => ['required', 'string', 'in:' . implode(',', $validKeys)],
            ], [
                'pilihan.required' => 'Pilih satu jawaban sebelum menyimpan.',
                'pilihan.in' => 'Pilih satu dari empat pilihan yang tersedia.',
            ]);

            $choice = strtoupper($validated['pilihan']);
            $correct = $this->practice->topikIsCorrect($question, $choice);
            $answerPayload = ['pilihan' => $choice];

            $this->saveAnswer($student->id, $question, $answerPayload);
            $this->syncLearningProgress($student, $type);

            return response()->json([
                'saved' => true,
                'benar' => $correct,
                'penjelasan' => $explanation,
                'pesan' => $correct
                    ? 'Pilihanmu sesuai dengan gagasan utama. Kamu bisa lanjut ke kata kunci.'
                    : 'Jawabanmu sudah tersimpan. Baca penjelasannya, lalu coba pilih lagi.',
                'next_url' => $correct ? route('siswa.latihan.show', [$topic, 'kata_kunci']) : null,
            ]);
        }

        if ($type === 'kata_kunci') {
            $validated = $request->validate([
                'kata_kunci' => ['required', 'array', 'min:1', 'max:8'],
                'kata_kunci.*' => ['required', 'string', 'max:100'],
            ], [
                'kata_kunci.required' => 'Pilih sedikitnya satu kata dari bacaan.',
                'kata_kunci.min' => 'Pilih sedikitnya satu kata dari bacaan.',
                'kata_kunci.max' => 'Pilih maksimal delapan kata kunci.',
                'kata_kunci.*.string' => 'Pilihan kata perlu berupa teks.',
            ]);

            $evaluation = $this->practice->evaluateKeywords($question, $validated['kata_kunci']);
            if (count($evaluation['selected']) !== count($validated['kata_kunci'])) {
                throw ValidationException::withMessages([
                    'kata_kunci' => 'Pilih kata yang tersedia pada bacaan dan hindari pilihan yang sama dua kali.',
                ]);
            }
            if (count($evaluation['selected']) > 8) {
                throw ValidationException::withMessages(['kata_kunci' => 'Pilih maksimal delapan kata kunci.']);
            }

            $answerPayload = ['kata_kunci' => $evaluation['selected']];
            $this->saveAnswer($student->id, $question, $answerPayload);
            $this->syncLearningProgress($student, $type);

            return response()->json([
                'saved' => true,
                'kata_kunci' => $evaluation['selected'],
                'ditemukan' => $evaluation['found'],
                'jumlah_acuan' => $evaluation['total'],
                'pesan' => sprintf('%d dari %d kata acuan sudah kamu temukan.', $evaluation['found'], $evaluation['total']),
                'next_url' => route('siswa.latihan.show', [$topic, 'cabang']),
            ]);
        }

        $validated = $request->validate([
            'kelompok' => ['required', 'array'],
        ], [
            'kelompok.required' => 'Susun kata kunci ke kelompok yang tersedia sebelum menyimpan.',
            'kelompok.array' => 'Susunan kelompok belum terbaca. Coba susun kembali.',
        ]);

        $groups = $validated['kelompok'];
        $labels = $this->practice->branchGroupLabels($question);
        $allowedGroupKeys = array_map(fn ($label) => $this->practice->normalize($label), $labels);
        $allowedWords = array_map(fn ($word) => $this->practice->normalize((string) $word), $question->opsi);
        $seenGroupNames = [];

        foreach ($groups as $label => $words) {
            if (! is_string($label) || ! in_array($this->practice->normalize($label), $allowedGroupKeys, true)) {
                throw ValidationException::withMessages(['kelompok' => 'Pilih kelompok yang tersedia pada latihan.']);
            }
            $normalizedLabel = $this->practice->normalize($label);
            if (isset($seenGroupNames[$normalizedLabel])) {
                throw ValidationException::withMessages(['kelompok' => 'Nama kelompok tidak boleh berulang.']);
            }
            $seenGroupNames[$normalizedLabel] = true;

            if (! is_array($words)) {
                throw ValidationException::withMessages(['kelompok' => 'Isi setiap kelompok dengan daftar kata.']);
            }
            $seenWords = [];
            foreach ($words as $word) {
                if (! is_string($word) || ! in_array($this->practice->normalize($word), $allowedWords, true)) {
                    throw ValidationException::withMessages(['kelompok' => 'Gunakan kata yang tersedia dalam latihan.']);
                }
                $normalizedWord = $this->practice->normalize($word);
                if (isset($seenWords[$normalizedWord])) {
                    throw ValidationException::withMessages(['kelompok' => 'Satu kelompok tidak perlu memuat kata yang sama dua kali.']);
                }
                $seenWords[$normalizedWord] = true;
            }
        }

        $evaluation = $this->practice->evaluateBranches($question, $groups);
        $placedCount = array_sum(array_map('count', $evaluation['groups']));
        if ($placedCount < 1) {
            throw ValidationException::withMessages(['kelompok' => 'Masukkan sedikitnya satu kata ke kelompok sebelum menyimpan.']);
        }
        $this->saveAnswer($student->id, $question, ['kelompok' => $evaluation['groups']]);
        $this->syncLearningProgress($student, $type);

        return response()->json([
            'saved' => true,
            'sesuai' => $evaluation['complete'],
            'kelompok_sesuai' => $evaluation['matched'],
            'jumlah_kelompok' => $evaluation['total'],
            'detail_kelompok' => $evaluation['details'],
            'pesan' => $evaluation['complete']
                ? 'Susunanmu cocok dengan salah satu pengelompokan acuan. Jawaban sudah tersimpan.'
                : sprintf('%d dari %d kelompok sudah sesuai dengan acuan. Kamu bisa meninjau susunannya lagi.', $evaluation['matched'], $evaluation['total']),
            'kata_kunci_kanvas' => $this->practice->keywordsForCanvas($student, $topic),
            'next_url' => route('siswa.latihan.index'),
        ]);
    }

    /** Endpoint JSON kecil untuk mengambil ulang pilihan kata kunci pada Prompt 10/kanvas. */
    public function canvasKeywords(PracticeTopic $topic, Request $request): JsonResponse
    {
        abort_unless($topic->aktif, 404);

        return response()->json([
            'topic_id' => $topic->id,
            'kata_kunci' => $this->practice->keywordsForCanvas($request->user(), $topic),
        ]);
    }


    /**
     * Jembatan opsional ke dashboard delapan langkah dari fitur sebelumnya.
     * Jika ProgressService belum terpasang, halaman latihan tetap berjalan mandiri.
     */
    private function assertLearningStepAccessible(User $student, string $step): void
    {
        // Tahap latihan berjalan per topik, bukan mengunci semua siswa pada satu
        // tahap global. Prasyarat lokal Kata Kunci (Topik benar pada topik ini)
        // dan Cabang (jawaban Kata Kunci pada topik ini) diperiksa di show/store.
        // ProgressService tetap dipakai untuk membuka Topik setelah Contoh selesai,
        // dan syncLearningProgress() tetap menyelesaikan tahap global setelah
        // seluruh topik pada tahap tersebut selesai.
        if (in_array($step, ['kata_kunci', 'cabang'], true)) {
            return;
        }

        if (class_exists(ProgressService::class)) {
            app(ProgressService::class)->assertAccessible($student, $step);
        }
    }

    /** Tandai Topik/Kata Kunci/Cabang setelah semua topik aktif dengan tiga soal selesai. */
    private function syncLearningProgress(User $student, string $step): void
    {
        if (! class_exists(ProgressService::class) || ! in_array($step, PracticeService::TYPES, true)) {
            return;
        }

        $progress = app(ProgressService::class);
        $previous = match ($step) {
            'topik' => 'contoh',
            'kata_kunci' => 'topik',
            'cabang' => 'kata_kunci',
        };

        if (! $progress->isCompleted($student, $previous)) {
            return;
        }

        $topicsQuery = PracticeTopic::query()->where('aktif', true);
        foreach (PracticeService::TYPES as $requiredType) {
            $topicsQuery->whereHas('questions', fn ($query) => $query->where('tipe', $requiredType));
        }
        $topics = $topicsQuery->get();
        if ($topics->isEmpty()) {
            return;
        }

        $allCompleted = $topics->every(function (PracticeTopic $topic) use ($student, $step): bool {
            $question = $topic->questions()->where('tipe', $step)->first();
            if (! $question) {
                return false;
            }

            $answer = PracticeAnswer::query()
                ->where('user_id', $student->id)
                ->where('question_id', $question->id)
                ->first()?->jawaban;
            if (! is_array($answer)) {
                return false;
            }

            if ($step === 'topik') {
                return $this->practice->topikIsCorrect($question, $answer['pilihan'] ?? null);
            }

            if ($step === 'kata_kunci') {
                return isset($answer['kata_kunci']) && is_array($answer['kata_kunci']) && $answer['kata_kunci'] !== [];
            }

            return isset($answer['kelompok'])
                && is_array($answer['kelompok'])
                && $this->practice->evaluateBranches($question, $answer['kelompok'])['complete'];
        });

        if ($allCompleted) {
            $progress->complete($student, $step);
        }
    }

    private function saveAnswer(int $userId, PracticeQuestion $question, array $payload): PracticeAnswer
    {
        return DB::transaction(function () use ($userId, $question, $payload) {
            // Kunci baris soal untuk menserialkan dua request bersamaan untuk siswa/soal yang sama.
            PracticeQuestion::query()->whereKey($question->id)->lockForUpdate()->firstOrFail();

            return PracticeAnswer::query()->updateOrCreate(
                ['user_id' => $userId, 'question_id' => $question->id],
                ['jawaban' => $payload]
            );
        }, 3);
    }
}
