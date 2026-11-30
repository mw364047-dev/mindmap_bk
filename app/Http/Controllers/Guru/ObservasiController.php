<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\ObservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ObservasiController extends Controller
{
    public function show(
        Request $request,
        SchoolClass $schoolClass,
        User $student,
        string $jenis,
        ObservationService $observations
    ): View {
        $this->authorize('monitor', $schoolClass);
        $observations->assertStudentBelongsToClass($schoolClass, $student);
        abort_unless(array_key_exists($jenis, ObservationService::TYPES), 404);

        $oldItems = $request->session()->getOldInput('items');
        $items = is_array($oldItems)
            ? collect($oldItems)->map(fn (array $item) => (object) $item)
            : $observations->itemsFor($request->user(), $student, $jenis);
        $indices = $items->keys()->filter(fn ($key) => is_numeric($key))->map(fn ($key) => (int) $key);
        $nextIndex = $indices->isNotEmpty() ? $indices->max() + 1 : max(1, $items->count());

        return view('guru.observations.form', [
            'schoolClass' => $schoolClass,
            'student' => $student,
            'studentProfile' => $student->studentProfile,
            'jenis' => $jenis,
            'judulInstrumen' => ObservationService::TYPES[$jenis],
            'items' => $items,
            'nextIndex' => $nextIndex,
        ]);
    }

    public function update(
        Request $request,
        SchoolClass $schoolClass,
        User $student,
        string $jenis,
        ObservationService $observations
    ): RedirectResponse {
        $this->authorize('monitor', $schoolClass);
        $observations->assertStudentBelongsToClass($schoolClass, $student);
        abort_unless(array_key_exists($jenis, ObservationService::TYPES), 404);

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.aspek' => ['required', 'string', 'max:100', 'distinct', 'not_regex:/^\s*$/'],
            'items.*.hasil' => ['required', 'integer', 'between:1,4'],
            'items.*.catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'items.required' => 'Tambahkan sekurang-kurangnya satu aspek.',
            'items.min' => 'Tambahkan sekurang-kurangnya satu aspek.',
            'items.max' => 'Satu lembar memuat paling banyak 30 aspek.',
            'items.*.aspek.required' => 'Nama aspek wajib diisi.',
            'items.*.aspek.distinct' => 'Nama aspek tidak boleh berulang.',
            'items.*.aspek.not_regex' => 'Nama aspek tidak boleh hanya berisi spasi.',
            'items.*.hasil.required' => 'Pilih skala 1 sampai 4 untuk setiap aspek.',
            'items.*.hasil.between' => 'Skala hasil harus bernilai 1 sampai 4.',
        ]);

        $observations->save($request->user(), $schoolClass, $student, $jenis, $validated['items']);

        return redirect()->route('guru.kelas.observasi.show', [
            'schoolClass' => $schoolClass,
            'student' => $student,
            'jenis' => $jenis,
        ])->with('status', 'Lembar berhasil disimpan. Kamu dapat mengubahnya kembali.');
    }
}
