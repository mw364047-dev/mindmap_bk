<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Mindmap;
use App\Models\TeacherComment;
use App\Services\TeacherCommentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class KomentarController extends Controller
{
    public function store(
        Request $request,
        Mindmap $mindmap,
        TeacherCommentService $comments
    ): RedirectResponse {
        $this->authorize('view', $mindmap);

        $validated = $request->validate([
            'komentar' => ['required', 'string', 'min:2', 'max:2000'],
        ], [
            'komentar.required' => 'Tulis komentar sebelum menyimpan.',
            'komentar.max' => 'Komentar maksimal 2.000 karakter.',
        ]);

        $comments->create($mindmap, $request->user(), $validated['komentar']);

        return back()->with('status', 'Komentar berhasil ditambahkan. Siswa dapat membacanya di halaman Ringkasan.');
    }

    public function update(
        Request $request,
        TeacherComment $comment,
        TeacherCommentService $comments
    ): RedirectResponse {
        $this->authorize('update', $comment);

        $validated = $request->validate([
            'komentar' => ['required', 'string', 'min:2', 'max:2000'],
        ], [
            'komentar.required' => 'Tulis komentar sebelum menyimpan.',
            'komentar.max' => 'Komentar maksimal 2.000 karakter.',
        ]);

        $comments->update($comment, $validated['komentar']);

        return back()->with('status', 'Komentar berhasil diperbarui.');
    }

    public function destroy(TeacherComment $comment, TeacherCommentService $comments): RedirectResponse
    {
        $this->authorize('delete', $comment);
        $comments->delete($comment);

        return back()->with('status', 'Komentar berhasil dihapus.');
    }
}
