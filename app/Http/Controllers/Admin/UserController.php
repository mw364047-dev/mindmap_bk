<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use App\Http\Requests\Admin\ImportStudentsRequest;
use App\Http\Requests\Admin\StoreManagedUserRequest;
use App\Http\Requests\Admin\UpdateManagedUserRequest;
use App\Models\SchoolClass;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\StudentCsvImportService;
use App\Services\StudentProfileCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', User::class);

        $query = User::query()
            ->whereIn('role', ['guru', 'siswa'])
            ->with(['studentProfile.schoolClass', 'classesAsGuru']);

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (in_array($request->query('role'), ['guru', 'siswa'], true)) {
            $query->where('role', $request->query('role'));
        }

        if ($request->query('aktif') === '1') $query->where('aktif', true);
        if ($request->query('aktif') === '0') $query->where('aktif', false);

        $users = $query->orderBy('role')->orderBy('name')->paginate(15)->withQueryString();

        return response()->view('admin.users.index', compact('users'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function create(): View
    {
        $this->authorize('create', User::class);
        $classes = SchoolClass::orderBy('tahun_ajaran')->orderBy('nama_kelas')->get();
        return view('admin.users.create', compact('classes'));
    }

    public function store(StoreManagedUserRequest $request, StudentProfileCodeService $codeService): RedirectResponse
    {
        $this->authorize('create', User::class);
        $data = $request->validated();
        $temporaryPassword = Str::random(20);

        $user = DB::transaction(function () use ($data, $temporaryPassword, $codeService) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'] ?? null,
                'password' => $temporaryPassword,
                'role' => $data['role'],
                'aktif' => true,
                'must_change_password' => true,
            ]);

            if ($user->role === 'siswa') {
                StudentProfile::create([
                    'user_id' => $user->id,
                    'class_id' => $data['class_id'],
                    'kode_responden' => $codeService->next(),
                ]);
            }

            return $user;
        });

        app(ActivityLogger::class)->record('Akun pengguna dibuat');
        return redirect()->route('admin.users.index')->with('temporary_credentials', [
            'title' => 'Akun berhasil dibuat. Simpan password sementara berikut.',
            'accounts' => [[
                'name' => $user->name,
                'username' => $user->username,
                'password' => $temporaryPassword,
            ]],
        ]);
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);
        $user->load('studentProfile.schoolClass');
        $classes = SchoolClass::orderBy('tahun_ajaran')->orderBy('nama_kelas')->get();
        return view('admin.users.edit', compact('user', 'classes'));
    }

    public function update(UpdateManagedUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);
        $data = $request->validated();

        DB::transaction(function () use ($data, $user) {
            $user->update([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'] ?? null,
            ]);

            if ($user->role === 'siswa') {
                $user->studentProfile()->updateOrCreate(
                    ['user_id' => $user->id],
                    ['class_id' => $data['class_id']]
                );
            }
        });

        app(ActivityLogger::class)->record('Data akun diperbarui');
        return redirect()->route('admin.users.index')->with('status', 'Data akun berhasil diperbarui.');
    }

    public function toggleActive(User $user): RedirectResponse
    {
        if (auth()->id() === $user->id) {
            return back()->withErrors(['account' => 'Kamu tidak dapat menonaktifkan akun sendiri.']);
        }

        $this->authorize('toggleActive', $user);

        $user->forceFill(['aktif' => ! $user->aktif])->save();
        app(ActivityLogger::class)->record('Status akun pengguna diubah');

        return back()->with('status', $user->aktif
            ? 'Akun berhasil diaktifkan.'
            : 'Akun berhasil dinonaktifkan.');
    }

    public function resetPassword(User $user): RedirectResponse
    {
        $this->authorize('resetPassword', $user);
        $temporaryPassword = Str::random(20);

        $user->forceFill([
            'password' => $temporaryPassword,
            'must_change_password' => true,
        ])->save();

        app(ActivityLogger::class)->record('Password akun direset');
        return back()->with('temporary_credentials', [
            'title' => 'Password sementara dibuat. Tampilkan kepada pemilik akun satu kali.',
            'accounts' => [[
                'name' => $user->name,
                'username' => $user->username,
                'password' => $temporaryPassword,
            ]],
        ]);
    }

    public function destroy(User $user): RedirectResponse
    {
        if (auth()->id() === $user->id) {
            return back()->withErrors(['account' => 'Admin tidak dapat menghapus akun sendiri.']);
        }

        $this->authorize('delete', $user);
        $user->delete();
        app(ActivityLogger::class)->record('Akun pengguna dihapus');

        return redirect()->route('admin.users.index')->with('status', 'Akun berhasil dihapus. Data terkait mengikuti aturan foreign key database.');
    }

    public function importForm(): View
    {
        $this->authorize('create', User::class);
        return view('admin.users.import');
    }

    public function import(ImportStudentsRequest $request, StudentCsvImportService $importer): RedirectResponse
    {
        $this->authorize('create', User::class);
        $result = $importer->import($request->file('csv_file')->getRealPath());
        app(ActivityLogger::class)->recordCsvImport((int) ($result['created'] ?? 0), (int) ($result['failed_count'] ?? count($result['failed'] ?? [])));

        return redirect()->route('admin.users.index')->with('import_result', $result);
    }

    public function downloadTemplate(): StreamedResponse
    {
        $this->authorize('create', User::class);

        return response()->streamDownload(function () {
            echo "\xEF\xBB\xBF" . "nama;username;kelas\r\n";
        }, 'template-impor-siswa.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
