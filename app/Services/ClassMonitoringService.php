<?php

namespace App\Services;

use App\Models\Mindmap;
use App\Models\Reflection;
use App\Models\SchoolClass;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Mengambil data pemantauan kelas dengan query terkelompok agar tidak terjadi
 * N+1 pada tabel progres siswa.
 */
class ClassMonitoringService
{
    public function dashboardData(User $teacher): array
    {
        $classes = SchoolClass::query()
            ->where('guru_id', $teacher->id)
            ->withCount('studentProfiles')
            ->orderBy('nama_kelas')
            ->get();

        if ($classes->isEmpty()) {
            return ['classes' => collect(), 'recentShares' => collect()];
        }

        $classIds = $classes->modelKeys();
        $counts = DB::table('progress as p')
            ->join('student_profiles as sp', 'sp.user_id', '=', 'p.user_id')
            ->whereIn('sp.class_id', $classIds)
            ->whereIn('p.langkah', array_keys(ProgressService::STEPS))
            ->whereNotNull('p.selesai_at')
            ->groupBy('sp.class_id', 'p.langkah')
            ->select('sp.class_id', 'p.langkah', DB::raw('COUNT(DISTINCT p.user_id) as jumlah'))
            ->get()
            ->groupBy('class_id');

        $summaries = $classes->map(function (SchoolClass $schoolClass) use ($counts): array {
            $byStep = $counts->get($schoolClass->id, collect())->keyBy('langkah');
            $stepCounts = [];

            foreach (ProgressService::STEPS as $key => $label) {
                $stepCounts[$key] = (int) ($byStep->get($key)?->jumlah ?? 0);
            }

            return [
                'class' => $schoolClass,
                'student_count' => (int) $schoolClass->student_profiles_count,
                'step_counts' => $stepCounts,
            ];
        });

        $recentShares = Mindmap::query()
            ->with(['topic', 'user.studentProfile.schoolClass'])
            ->where('status', 'final')
            ->where('dibagikan', true)
            ->where('updated_at', '>=', now()->subDays(7))
            ->whereHas('user.studentProfile.schoolClass', fn ($query) => $query->where('guru_id', $teacher->id))
            ->latest('updated_at')
            ->limit(12)
            ->get();

        return ['classes' => $summaries, 'recentShares' => $recentShares];
    }

    /**
     * Matriks status satu kelas. Progres siswa dan status berbagi dimuat
     * secara massal; tidak ada query per baris siswa.
     */
    public function progressForClass(SchoolClass $schoolClass): array
    {
        $students = StudentProfile::query()
            ->where('class_id', $schoolClass->id)
            ->with(['user.progressEntries' => function ($query): void {
                $query->whereIn('langkah', array_keys(ProgressService::STEPS));
            }])
            ->orderBy('kode_responden')
            ->get();

        $studentIds = $students->pluck('user_id')->all();
        $sharedMindmapIds = empty($studentIds)
            ? collect()
            : Mindmap::query()
                ->whereIn('user_id', $studentIds)
                ->where('status', 'final')
                ->where('dibagikan', true)
                ->pluck('user_id')
                ->unique()
                ->flip();

        $recentMindmapIds = empty($studentIds)
            ? collect()
            : Mindmap::query()
                ->whereIn('user_id', $studentIds)
                ->where('status', 'final')
                ->where('dibagikan', true)
                ->where('updated_at', '>=', now()->subDays(7))
                ->pluck('user_id')
                ->unique()
                ->flip();

        $sharedReflectionIds = empty($studentIds)
            ? collect()
            : Reflection::query()
                ->whereIn('user_id', $studentIds)
                ->where('dibagikan', true)
                ->whereHas('mindmap', fn ($query) => $query->where('status', 'final'))
                ->pluck('user_id')
                ->unique()
                ->flip();

        $stepCounts = array_fill_keys(array_keys(ProgressService::STEPS), 0);
        $rows = $students->map(function (StudentProfile $profile) use (
            $sharedMindmapIds,
            $recentMindmapIds,
            $sharedReflectionIds,
            &$stepCounts
        ): array {
            $completedKeys = $profile->user->progressEntries
                ->whereNotNull('selesai_at')
                ->pluck('langkah')
                ->all();
            $completedLookup = array_fill_keys($completedKeys, true);
            $steps = [];

            foreach (ProgressService::STEPS as $key => $label) {
                $isComplete = isset($completedLookup[$key]);
                $steps[$key] = $isComplete;
                if ($isComplete) {
                    $stepCounts[$key]++;
                }
            }

            return [
                'profile' => $profile,
                'steps' => $steps,
                'mindmap_shared' => $sharedMindmapIds->has($profile->user_id),
                'mindmap_new' => $recentMindmapIds->has($profile->user_id),
                'reflection_shared' => $sharedReflectionIds->has($profile->user_id),
            ];
        });

        return [
            'students' => $rows,
            'stepCounts' => $stepCounts,
            'stepLabels' => ProgressService::STEPS,
            'studentCount' => $students->count(),
        ];
    }
}
