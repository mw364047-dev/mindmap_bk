<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRevisionLogRequest;
use App\Http\Requests\Admin\UpdateRevisionLogRequest;
use App\Models\RevisionLog;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RevisionLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', RevisionLog::class);
        $query = RevisionLog::query()->orderByDesc('tanggal')->orderByDesc('id');
        if (in_array($request->query('status'), ['baru', 'dikerjakan', 'selesai'], true)) {
            $query->where('status', $request->query('status'));
        }
        $revisionLogs = $query->paginate(15)->withQueryString();
        return view('admin.revision-logs.index', compact('revisionLogs'));
    }

    public function create(): View
    {
        $this->authorize('create', RevisionLog::class);
        return view('admin.revision-logs.create');
    }

    public function store(StoreRevisionLogRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('create', RevisionLog::class);
        RevisionLog::create($request->validated() + ['dibuat_oleh' => $request->user()->id]);
        $logger->record('Catatan revisi produk dibuat');
        return redirect()->route('admin.revision-logs.index')->with('status', 'Catatan revisi berhasil dibuat.');
    }

    public function edit(RevisionLog $revisionLog): View
    {
        $this->authorize('update', $revisionLog);
        return view('admin.revision-logs.edit', compact('revisionLog'));
    }

    public function update(UpdateRevisionLogRequest $request, RevisionLog $revisionLog, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('update', $revisionLog);
        $revisionLog->update($request->validated());
        $logger->record('Catatan revisi produk diperbarui');
        return redirect()->route('admin.revision-logs.index')->with('status', 'Catatan revisi berhasil diperbarui.');
    }

    public function destroy(RevisionLog $revisionLog, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('delete', $revisionLog);
        $revisionLog->delete();
        $logger->record('Catatan revisi produk dihapus');
        return redirect()->route('admin.revision-logs.index')->with('status', 'Catatan revisi berhasil dihapus.');
    }
}
