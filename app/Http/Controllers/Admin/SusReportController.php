<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SusSetting;
use App\Services\SusReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SusReportController extends Controller
{
    public function index(SusReportService $reports): View
    {
        return view('admin.sus.index', [
            'report' => $reports->forAdmin(),
            'setting' => SusSetting::current(),
        ]);
    }

    public function updateDeadline(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'batas_pengisian_at' => ['nullable', 'date'],
        ], [
            'batas_pengisian_at.date' => 'Masukkan tanggal dan waktu batas pengisian yang benar.',
        ]);

        $setting = SusSetting::current();
        $setting->batas_pengisian_at = filled($validated['batas_pengisian_at'] ?? null)
            ? Carbon::parse($validated['batas_pengisian_at'])
            : null;
        $setting->diubah_oleh = $request->user()->id;
        $setting->save();

        return redirect()->route('admin.sus.index')
            ->with('status', $setting->batas_pengisian_at
                ? 'Batas pengisian angket berhasil diperbarui.'
                : 'Batas waktu dihapus. Pengisian dan perubahan jawaban kembali dibuka.');
    }

    public function export(SusReportService $reports): StreamedResponse
    {
        return $reports->downloadCsv(
            $reports->forAdmin(),
            'rekap-sus-seluruh-kelas-' . now()->format('Ymd-His') . '.csv'
        );
    }
}
