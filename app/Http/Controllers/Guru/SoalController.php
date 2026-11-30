<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\StorePracticeQuestionRequest;
use App\Http\Requests\Guru\UpdatePracticeQuestionRequest;
use App\Models\PracticeAnswer;
use App\Models\PracticeQuestion;
use App\Models\PracticeTopic;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SoalController extends Controller
{
    private const TYPES = ['topik', 'kata_kunci', 'cabang'];

    public function index(PracticeTopic $topic): View
    {
        $this->authorize('view', $topic);
        $topic->load(['questions' => fn ($query) => $query->withCount('answers')->orderBy('urutan')]);

        $questionsByType = $topic->questions->keyBy('tipe');
        return view('guru.questions.index', compact('topic', 'questionsByType'));
    }

    public function create(PracticeTopic $topic, string $tipe): View|RedirectResponse
    {
        $this->authorize('create', [PracticeQuestion::class, $topic]);
        abort_unless(in_array($tipe, self::TYPES, true), 404);

        if ($topic->questions()->where('tipe', $tipe)->exists()) {
            return redirect()->route('guru.topik.soal.index', $topic)
                ->with('status', 'Soal jenis ini sudah tersedia. Pilih Ubah untuk memperbaikinya.');
        }

        $question = new PracticeQuestion(['tipe' => $tipe]);
        return view('guru.questions.form', compact('topic', 'question', 'tipe'));
    }

    public function store(StorePracticeQuestionRequest $request, PracticeTopic $topic, string $tipe, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('create', [PracticeQuestion::class, $topic]);
        abort_unless(in_array($tipe, self::TYPES, true), 404);

        $data = $request->validated();
        $data['urutan'] = array_search($tipe, self::TYPES, true) + 1;
        $data['topic_id'] = $topic->id;

        DB::transaction(function () use ($topic, $tipe, $data) {
            $lockedTopic = PracticeTopic::query()->lockForUpdate()->findOrFail($topic->id);
            if ($lockedTopic->questions()->where('tipe', $tipe)->exists()) {
                throw ValidationException::withMessages(['tipe' => 'Soal jenis ini sudah dibuat. Muat ulang daftar soal.']);
            }
            $lockedTopic->questions()->create($data);
        });

        $logger->record('Soal latihan dibuat', $request->user()->id);
        return redirect()->route('guru.topik.soal.index', $topic)->with('status', 'Soal berhasil disimpan. Pratinjau dapat dibuka dari daftar soal.');
    }

    public function edit(PracticeTopic $topic, PracticeQuestion $question): View
    {
        $this->ensureQuestionBelongsToTopic($topic, $question);
        $this->authorize('update', $question);

        return view('guru.questions.form', [
            'topic' => $topic,
            'question' => $question,
            'tipe' => $question->tipe,
        ]);
    }

    public function update(UpdatePracticeQuestionRequest $request, PracticeTopic $topic, PracticeQuestion $question, ActivityLogger $logger): RedirectResponse
    {
        $this->ensureQuestionBelongsToTopic($topic, $question);
        $this->authorize('update', $question);

        $data = $request->validated();
        $data['urutan'] = array_search($question->tipe, self::TYPES, true) + 1;
        unset($data['tipe']); // Jenis soal tidak dapat diganti saat edit.
        $question->update($data);

        $logger->record('Soal latihan diperbarui', $request->user()->id);
        return redirect()->route('guru.topik.soal.index', $topic)->with('status', 'Perubahan soal berhasil disimpan.');
    }

    public function preview(PracticeTopic $topic, PracticeQuestion $question): View
    {
        $this->ensureQuestionBelongsToTopic($topic, $question);
        $this->authorize('view', $question);

        return view('guru.questions.preview', compact('topic', 'question'));
    }

    public function destroy(PracticeTopic $topic, PracticeQuestion $question, ActivityLogger $logger): RedirectResponse
    {
        $this->ensureQuestionBelongsToTopic($topic, $question);
        $this->authorize('delete', $question);

        $deleted = DB::transaction(function () use ($question) {
            $locked = PracticeQuestion::query()->lockForUpdate()->findOrFail($question->id);
            if (PracticeAnswer::query()->where('question_id', $locked->id)->exists()) {
                return false;
            }
            $locked->delete();
            return true;
        });

        if (! $deleted) {
            return back()->withErrors(['question' => 'Soal tidak dapat dihapus karena sudah dijawab siswa. Ubah topik menjadi nonaktif jika tidak digunakan lagi.']);
        }
        $logger->record('Soal latihan dihapus', auth()->id());

        return redirect()->route('guru.topik.soal.index', $topic)->with('status', 'Soal berhasil dihapus.');
    }

    private function ensureQuestionBelongsToTopic(PracticeTopic $topic, PracticeQuestion $question): void
    {
        abort_unless((int) $question->topic_id === (int) $topic->id, 404);
    }
}
