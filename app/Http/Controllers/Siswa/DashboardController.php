<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Mindmap;
use App\Models\SusResponse;
use App\Services\BadgeService;
use App\Services\ProgressService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class DashboardController extends Controller
{
    public function index(Request $request, ProgressService $progress, BadgeService $badges): View
    {
        $student = $request->user();
        $state = $progress->snapshot($student);
        $hasFinalMindmap = Mindmap::query()->where('user_id', $student->id)->where('status', 'final')->exists();
        $badges->syncForDashboard($student, array_keys($state['completed']), $hasFinalMindmap);
        $nextKey = $state['next_key'];

        $continueUrl = match ($nextKey) {
            'materi' => route('siswa.materi.show', ['page' => 1]),
            'contoh' => route('siswa.contoh.show'),
            'mind_map', 'refleksi' => route('siswa.mindmap.index'),
            null => route('siswa.petunjuk'),
            default => route('siswa.langkah.show', ['step' => $nextKey]),
        };

        $continueDescription = match ($nextKey) {
            'materi' => 'Baca gagasan dasar penyusunan mind map, satu halaman dalam satu waktu.',
            'contoh' => 'Lihat contoh Pengelolaan Waktu Belajar sebelum mulai menyusun mind map sendiri.',
            'mind_map' => 'Susun cabang dari kata kunci yang sudah kamu pilih, lalu simpan mind map.',
            'refleksi' => 'Pilih mind map final untuk menulis refleksi dan membuka ringkasannya.',
            null => 'Semua langkah yang tersedia sudah selesai. Kamu bisa membuka petunjuk kapan saja.',
            default => 'Langkah ini belum tersedia pada bagian yang sedang dikerjakan. Progres sebelumnya tetap tersimpan.',
        };

        return view('dashboards.siswa', [
            'firstName' => Str::of(trim((string) $request->user()->name))->before(' ')->toString() ?: 'teman',
            'progressState' => $state,
            'continueUrl' => $continueUrl,
            'continueLabel' => $state['next_label'] ?? 'Selesai',
            'continueDescription' => $continueDescription,
            'earnedBadges' => $badges->forDashboard($student),
            'susAvailable' => $progress->isCompleted($student, 'ringkasan'),
            'susSubmitted' => SusResponse::query()->where('user_id', $student->id)->exists(),
        ]);
    }

    /** Halaman penanda untuk langkah lanjutan yang belum termasuk cakupan fitur ini. */
    public function step(Request $request, ProgressService $progress, string $step): View|RedirectResponse
    {
        abort_unless(array_key_exists($step, ProgressService::STEPS), 404);
        $progress->assertAccessible($request->user(), $step);

        if ($step === 'materi') {
            return redirect()->route('siswa.materi.show', ['page' => 1]);
        }

        if ($step === 'contoh') {
            return redirect()->route('siswa.contoh.show');
        }

        if (in_array($step, ['topik', 'kata_kunci', 'cabang'], true)) {
            return redirect()->route('siswa.latihan.index');
        }

        if ($step === 'mind_map') {
            return redirect()->route('siswa.mindmap.index');
        }

        return view('siswa.steps.unavailable', [
            'stepKey' => $step,
            'stepLabel' => ProgressService::STEPS[$step],
        ]);
    }

    public function guide(): View
    {
        return view('siswa.petunjuk');
    }
}
