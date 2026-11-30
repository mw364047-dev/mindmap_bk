<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Services\SusReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SusReportController extends Controller
{
    public function index(Request $request, SusReportService $reports): View
    {
        return view('guru.sus.index', [
            'report' => $reports->forTeacher($request->user()),
        ]);
    }

    public function export(Request $request, SusReportService $reports): StreamedResponse
    {
        $summary = $reports->forTeacher($request->user());

        return $reports->downloadCsv(
            $summary,
            'rekap-sus-kelas-ampu-' . now()->format('Ymd-His') . '.csv'
        );
    }
}
