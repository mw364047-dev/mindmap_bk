<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\StorePracticeTopicRequest;
use App\Http\Requests\Guru\UpdatePracticeTopicRequest;
use App\Models\PracticeAnswer;
use App\Models\PracticeQuestion;
use App\Models\Mindmap;
use App\Models\PracticeTopic;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TopikController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', PracticeTopic::class);
        $user = $request->user();

        $query = PracticeTopic::query()
            ->where(function ($builder) use ($user) {
                $builder->where('pembuat_id', $user->id)
                    ->orWhereNull('pembuat_id')
                    ->orWhereHas('creator', fn ($creator) => $creator->where('role', 'admin'));
            })
            ->with(['creator:id,name,role', 'questions' => fn ($questions) => $questions->withCount('answers')])
            ->orderBy('tingkat')
            ->orderBy('judul');

        if ($request->filled('q')) {
            $search = trim((string) $request->query('q'));
            $query->where(function ($builder) use ($search) {
                $builder->where('judul', 'like', '%' . $search . '%')
                    ->orWhere('teks_materi', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('tingkat') && in_array((int) $request->query('tingkat'), [1, 2, 3], true)) {
            $query->where('tingkat', (int) $request->query('tingkat'));
        }

        if ($request->query('aktif') === '1') $query->where('aktif', true);
        if ($request->query('aktif') === '0') $query->where('aktif', false);

        $topics = $query->paginate(10)->withQueryString();

        return view('guru.topics.index', compact('topics'));
    }

    public function create(): View
    {
        $this->authorize('create', PracticeTopic::class);
        return view('guru.topics.create');
    }

    public function store(StorePracticeTopicRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validated();
        $data['aktif'] = $request->boolean('aktif');
        $data['pembuat_id'] = $request->user()->id;

        $topic = PracticeTopic::create($data);
        $logger->record('Topik latihan dibuat', $request->user()->id);

        return redirect()->route('guru.topik.soal.index', $topic)
            ->with('status', 'Topik berhasil dibuat. Lengkapi tiga jenis soal agar latihan siap digunakan.');
    }

    public function edit(PracticeTopic $topic): View
    {
        $this->authorize('update', $topic);
        return view('guru.topics.edit', compact('topic'));
    }

    public function update(UpdatePracticeTopicRequest $request, PracticeTopic $topic, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('update', $topic);
        $data = $request->validated();
        $data['aktif'] = $request->boolean('aktif');
        // pembuat_id tidak pernah diambil dari form dan tidak dapat dipindahkan.
        $topic->update($data);
        $logger->record('Topik latihan diperbarui', $request->user()->id);

        return redirect()->route('guru.topik.index')->with('status', 'Perubahan topik berhasil disimpan.');
    }

    public function destroy(PracticeTopic $topic, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('delete', $topic);

        $hasAnswers = $topic->questions()->whereHas('answers')->exists();
        $hasMindmaps = $topic->mindmaps()->exists();

        if ($hasAnswers || $hasMindmaps) {
            return back()->withErrors([
                'topic' => 'Topik tidak dapat dihapus karena sudah digunakan siswa. Nonaktifkan topik agar tidak dipakai pada latihan berikutnya.',
            ]);
        }

        $deleted = DB::transaction(function () use ($topic) {
            $locked = PracticeTopic::query()->lockForUpdate()->findOrFail($topic->id);
            $questionIds = PracticeQuestion::query()
                ->where('topic_id', $locked->id)
                ->lockForUpdate()
                ->pluck('id');
            $hasAnswers = $questionIds->isNotEmpty()
                && PracticeAnswer::query()->whereIn('question_id', $questionIds)->exists();
            $hasMindmaps = Mindmap::query()->where('topic_id', $locked->id)->lockForUpdate()->exists();

            if ($hasAnswers || $hasMindmaps) {
                return false;
            }

            $locked->delete(); // Soal ikut terhapus melalui FK cascade karena belum pernah dijawab.
            return true;
        });

        if (! $deleted) {
            return back()->withErrors([
                'topic' => 'Topik sudah digunakan siswa dan tidak dapat dihapus. Nonaktifkan topik agar tidak dipakai pada latihan berikutnya.',
            ]);
        }

        $logger->record('Topik latihan dihapus', auth()->id());
        return redirect()->route('guru.topik.index')->with('status', 'Topik berhasil dihapus.');
    }
}
