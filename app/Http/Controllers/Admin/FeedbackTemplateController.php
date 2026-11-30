<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFeedbackTemplateRequest;
use App\Http\Requests\Admin\UpdateFeedbackTemplateRequest;
use App\Models\FeedbackTemplate;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FeedbackTemplateController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', FeedbackTemplate::class);
        $templates = FeedbackTemplate::query()->orderBy('aturan_no')->paginate(15);
        return view('admin.feedback-templates.index', compact('templates'));
    }

    public function create(): View
    {
        $this->authorize('create', FeedbackTemplate::class);
        $usedRules = FeedbackTemplate::query()->pluck('aturan_no')->map(fn ($no) => (int) $no)->all();
        $availableRules = array_values(array_diff(range(1, 8), $usedRules));
        return view('admin.feedback-templates.create', compact('availableRules'));
    }

    public function store(StoreFeedbackTemplateRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('create', FeedbackTemplate::class);
        FeedbackTemplate::create([
            'aturan_no' => $request->validated('aturan_no'),
            'pesan' => $request->validated('pesan'),
            'aktif' => $request->boolean('aktif'),
        ]);
        $logger->record('Template umpan balik dibuat');

        return redirect()->route('admin.feedback-templates.index')->with('status', 'Template umpan balik berhasil dibuat.');
    }

    public function edit(FeedbackTemplate $feedbackTemplate): View
    {
        $this->authorize('update', $feedbackTemplate);
        return view('admin.feedback-templates.edit', ['template' => $feedbackTemplate]);
    }

    public function update(UpdateFeedbackTemplateRequest $request, FeedbackTemplate $feedbackTemplate, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('update', $feedbackTemplate);
        $feedbackTemplate->update([
            'aturan_no' => $request->validated('aturan_no'),
            'pesan' => $request->validated('pesan'),
            'aktif' => $request->boolean('aktif'),
        ]);
        $logger->record('Template umpan balik diperbarui');

        return redirect()->route('admin.feedback-templates.index')->with('status', 'Template umpan balik berhasil diperbarui.');
    }

    public function destroy(FeedbackTemplate $feedbackTemplate, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('delete', $feedbackTemplate);
        $feedbackTemplate->delete();
        $logger->record('Template umpan balik dihapus');

        return redirect()->route('admin.feedback-templates.index')->with('status', 'Template dihapus. Aturan tersebut belum memiliki pesan sampai dibuat kembali.');
    }
}
