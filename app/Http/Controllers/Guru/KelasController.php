<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Mindmap;
use App\Models\Reflection;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\ClassMonitoringService;
use App\Services\ProgressService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KelasController extends Controller
{
    public function index(Request $request, ClassMonitoringService $monitoring): View
    {
        $this->authorize('viewAny', SchoolClass::class);

        $data = $monitoring->dashboardData($request->user());

        return view('dashboards.guru', $data);
    }

    public function show(SchoolClass $schoolClass, ClassMonitoringService $monitoring): View
    {
        $this->authorize('monitor', $schoolClass);

        $progress = $monitoring->progressForClass($schoolClass);

        return view('guru.classes.show', [
            'schoolClass' => $schoolClass,
            ...$progress,
        ]);
    }

    public function showStudent(
        SchoolClass $schoolClass,
        User $student
    ): View {
        $this->authorize('monitor', $schoolClass);
        abort_unless(
            $student->role === 'siswa'
            && (int) $student->studentProfile?->class_id === (int) $schoolClass->id,
            404
        );

        // Hanya ambil hasil yang secara eksplisit dibagikan siswa.
        $sharedMindmaps = Mindmap::query()
            ->with(['topic', 'user.studentProfile.schoolClass', 'teacherComments.guru'])
            ->where('user_id', $student->id)
            ->where('status', 'final')
            ->where('dibagikan', true)
            ->latest('updated_at')
            ->get();

        foreach ($sharedMindmaps as $mindmap) {
            $this->authorize('view', $mindmap);
        }

        $sharedReflections = Reflection::query()
            ->with(['mindmap.topic', 'user.studentProfile.schoolClass'])
            ->where('user_id', $student->id)
            ->where('dibagikan', true)
            ->whereHas('mindmap', fn ($query) => $query->where('status', 'final'))
            ->latest('updated_at')
            ->get();

        foreach ($sharedReflections as $reflection) {
            $this->authorize('view', $reflection);
        }

        return view('guru.classes.student', [
            'schoolClass' => $schoolClass,
            'student' => $student,
            'studentProfile' => $student->studentProfile,
            'sharedMindmaps' => $sharedMindmaps,
            'sharedReflections' => $sharedReflections,
            'hasSharedResults' => $sharedMindmaps->isNotEmpty() || $sharedReflections->isNotEmpty(),
        ]);
    }

    public function exportCsv(
        SchoolClass $schoolClass,
        ClassMonitoringService $monitoring
    ): StreamedResponse {
        $this->authorize('export', $schoolClass);

        $progress = $monitoring->progressForClass($schoolClass);
        $stepLabels = ProgressService::STEPS;
        $filename = 'rekap-' . Str::slug($schoolClass->nama_kelas) . '.csv';

        return response()->streamDownload(function () use ($progress, $stepLabels): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                return;
            }

            // BOM membantu Excel membaca CSV UTF-8 dengan benar.
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, array_merge(
                ['Kode responden'],
                array_values($stepLabels),
                ['Mind map dibagikan', 'Refleksi dibagikan']
            ), ',', '"', '');

            foreach ($progress['students'] as $row) {
                $statuses = [];
                foreach (array_keys($stepLabels) as $key) {
                    $statuses[] = $row['steps'][$key] ? 'Selesai' : 'Belum';
                }

                fputcsv($output, array_merge(
                    [$row['profile']->kode_responden],
                    $statuses,
                    [
                        $row['mindmap_shared'] ? 'Ya' : 'Tidak',
                        $row['reflection_shared'] ? 'Ya' : 'Tidak',
                    ]
                ), ',', '"', '');
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
