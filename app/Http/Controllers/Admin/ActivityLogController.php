<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', ActivityLog::class);

        // Tidak mengambil isi mind map/refleksi atau data profil siswa.
        $logs = ActivityLog::query()
            ->select(['id', 'user_id', 'aksi', 'waktu'])
            ->orderByDesc('waktu')
            ->paginate(25)
            ->withQueryString();

        return view('admin.activity-logs.index', compact('logs'));
    }
}
