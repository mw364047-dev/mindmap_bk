<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use App\Http\Requests\Admin\StoreSchoolClassRequest;
use App\Http\Requests\Admin\UpdateSchoolClassRequest;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ClassController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', SchoolClass::class);
        $classes = SchoolClass::query()
            ->with('guru')
            ->withCount('studentProfiles')
            ->orderByDesc('tahun_ajaran')
            ->orderBy('nama_kelas')
            ->paginate(15);

        return view('admin.classes.index', compact('classes'));
    }

    public function create(): View
    {
        $this->authorize('create', SchoolClass::class);
        $teachers = User::where('role', 'guru')->where('aktif', true)->orderBy('name')->get();
        return view('admin.classes.create', compact('teachers'));
    }

    public function store(StoreSchoolClassRequest $request): RedirectResponse
    {
        $this->authorize('create', SchoolClass::class);
        SchoolClass::create($request->validated());
        app(ActivityLogger::class)->record('Kelas dibuat');

        return redirect()->route('admin.classes.index')->with('status', 'Kelas berhasil dibuat.');
    }

    public function edit(SchoolClass $class): View
    {
        $this->authorize('update', $class);
        $teachers = User::where('role', 'guru')->where('aktif', true)->orderBy('name')->get();
        return view('admin.classes.edit', ['schoolClass' => $class, 'teachers' => $teachers]);
    }

    public function update(UpdateSchoolClassRequest $request, SchoolClass $class): RedirectResponse
    {
        $this->authorize('update', $class);
        $class->update($request->validated());
        app(ActivityLogger::class)->record('Data kelas diperbarui');

        return redirect()->route('admin.classes.index')->with('status', 'Data kelas berhasil diperbarui.');
    }

    public function destroy(SchoolClass $class): RedirectResponse
    {
        $this->authorize('delete', $class);
        $class->delete(); // FK student_profiles.class_id memakai SET NULL.
        app(ActivityLogger::class)->record('Kelas dihapus');

        return redirect()->route('admin.classes.index')->with('status', 'Kelas dihapus. Akun dan profil siswa tetap ada; penempatan kelas dikosongkan.');
    }
}
