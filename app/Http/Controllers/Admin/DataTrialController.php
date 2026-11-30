<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClearTrialDataRequest;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DataTrialController extends Controller
{
    public function index(): View
    {
        $this->authorize('admin-data-maintenance-view');

        // Hanya menghitung jumlah baris. Admin tidak pernah mengambil data_json,
        // manfaat, kendala, atau rencana refleksi.
        $counts = [
            'mindmaps' => DB::table('mindmaps')->count(),
            'reflections' => DB::table('reflections')->count(),
            'practice_answers' => DB::table('practice_answers')->count(),
        ];

        return view('admin.data-trials.index', compact('counts'));
    }

    public function destroy(ClearTrialDataRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('admin-data-maintenance-clear');

        $deleted = DB::transaction(function () {
            $counts = [
                'mindmaps' => DB::table('mindmaps')->count(),
                'reflections' => DB::table('reflections')->count(),
                'practice_answers' => DB::table('practice_answers')->count(),
            ];

            // Hapus refleksi lebih dulu, lalu mind map (cascade ke feedback/komentar),
            // dan jawaban latihan. Tidak membaca isi kolom privat.
            DB::table('reflections')->delete();
            DB::table('mindmaps')->delete();
            DB::table('practice_answers')->delete();

            return $counts;
        });

        $logger->record(sprintf(
            'Data uji coba dihapus: %d mind map, %d refleksi, %d jawaban',
            $deleted['mindmaps'],
            $deleted['reflections'],
            $deleted['practice_answers']
        ));

        return redirect()->route('admin.data-trials.index')
            ->with('status', 'Data uji coba berhasil dihapus. Materi, akun, kelas, dan template tetap tersimpan.');
    }
}
