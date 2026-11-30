<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Mindmap;
use App\Models\Reflection;
use App\Services\ProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RefleksiController extends Controller
{
    public function show(Request $request, Mindmap $mindmap, ProgressService $progress): View
    {
        $this->authorize('view', $mindmap);
        abort_unless($mindmap->status === 'final', 403, 'Finalisasi mind map sebelum menulis refleksi.');

        $progress->assertAccessible($request->user(), 'refleksi');

        $reflection = $mindmap->reflection()->firstOrNew();
        abort_unless(
            ! $reflection->exists || (int) $reflection->user_id === (int) $request->user()->id,
            403
        );
        $reflection->user_id ??= $request->user()->id;
        $isComplete = $this->isComplete($reflection);

        return view('siswa.refleksi.show', [
            'mindmap' => $mindmap->loadMissing('topic'),
            'reflection' => $reflection,
            'isComplete' => $isComplete,
        ]);
    }

    public function update(Request $request, Mindmap $mindmap, ProgressService $progress): RedirectResponse
    {
        $this->authorize('update', $mindmap);
        abort_unless($mindmap->status === 'final', 403, 'Finalisasi mind map sebelum menyimpan refleksi.');

        $progress->assertAccessible($request->user(), 'refleksi');

        $validated = $request->validate([
            'manfaat' => ['nullable', 'string', 'max:2000'],
            'kendala' => ['nullable', 'string', 'max:2000'],
            'rencana' => ['nullable', 'string', 'max:2000'],
        ], [
            'manfaat.max' => 'Jawaban manfaat maksimal 2.000 karakter.',
            'kendala.max' => 'Jawaban kendala maksimal 2.000 karakter.',
            'rencana.max' => 'Jawaban rencana maksimal 2.000 karakter.',
        ]);

        $reflection = $mindmap->reflection()->firstOrNew();
        $wasExisting = $reflection->exists;
        abort_unless(
            ! $wasExisting || (int) $reflection->user_id === (int) $request->user()->id,
            403
        );
        $reflection->user_id = $request->user()->id;

        $contentChanged = collect(['manfaat', 'kendala', 'rencana'])
            ->contains(function (string $field) use ($reflection, $validated): bool {
                $before = trim((string) $reflection->{$field});
                $after = trim((string) ($validated[$field] ?? ''));

                return $before !== $after;
            });

        $reflection->fill($validated);
        if ($contentChanged && $wasExisting) {
            // Persetujuan sebelumnya tidak otomatis mencakup isi refleksi yang baru.
            $reflection->dibagikan = false;
        }
        $reflection->save();

        $message = $contentChanged && $wasExisting
            ? 'Refleksi diperbarui. Izin berbagi refleksi dimatikan agar kamu dapat memeriksanya kembali.'
            : ($this->isComplete($reflection)
                ? 'Refleksi tersimpan. Ringkasan belajarmu sudah bisa dibuka.'
                : 'Draf refleksi tersimpan. Kamu bisa melanjutkannya kapan saja.');

        return redirect()->route('siswa.refleksi.show', $mindmap)
            ->with('status', $message);
    }

    private function isComplete(Reflection $reflection): bool
    {
        return collect(['manfaat', 'kendala', 'rencana'])
            ->every(fn (string $field) => trim((string) $reflection->{$field}) !== '');
    }
}
