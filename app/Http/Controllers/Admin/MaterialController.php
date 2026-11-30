<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMaterialRequest;
use App\Http\Requests\Admin\UpdateMaterialRequest;
use App\Models\Material;
use App\Services\ActivityLogger;
use App\Services\MaterialManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class MaterialController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Material::class);

        $query = Material::query()->orderBy('tipe')->orderBy('urutan');
        if ($request->filled('q')) {
            $search = trim((string) $request->query('q'));
            $query->where(function ($builder) use ($search) {
                $builder->where('judul', 'like', '%' . $search . '%')
                    ->orWhere('isi', 'like', '%' . $search . '%');
            });
        }
        if (in_array($request->query('tipe'), ['materi', 'contoh'], true)) {
            $query->where('tipe', $request->query('tipe'));
        }
        if ($request->query('aktif') === '1') $query->where('aktif', true);
        if ($request->query('aktif') === '0') $query->where('aktif', false);

        $materials = $query->paginate(15)->withQueryString();
        return view('admin.materials.index', compact('materials'));
    }

    public function create(): View
    {
        $this->authorize('create', Material::class);
        return view('admin.materials.create');
    }

    public function store(StoreMaterialRequest $request, MaterialManagementService $service, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('create', Material::class);
        $data = $request->validated();
        $data['aktif'] = $request->boolean('aktif');
        $service->create($data, $request->user());
        $logger->record('Materi atau contoh dibuat');

        return redirect()->route('admin.materials.index')->with('status', 'Materi berhasil dibuat.');
    }

    public function edit(Material $material): View
    {
        $this->authorize('update', $material);
        return view('admin.materials.edit', compact('material'));
    }

    public function update(UpdateMaterialRequest $request, Material $material, MaterialManagementService $service, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('update', $material);
        $data = $request->validated();
        $data['aktif'] = $request->boolean('aktif');
        $service->update($material, $data);
        $logger->record('Materi atau contoh diperbarui');

        return redirect()->route('admin.materials.index')->with('status', 'Perubahan materi berhasil disimpan.');
    }

    public function toggleStatus(Material $material, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('update', $material);
        $material->update(['aktif' => ! $material->aktif]);
        $logger->record('Status materi atau contoh diubah');

        return back()->with('status', $material->aktif ? 'Materi diaktifkan.' : 'Materi dinonaktifkan.');
    }

    public function move(Request $request, Material $material, string $direction, MaterialManagementService $service, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('update', $material);
        if (! in_array($direction, ['up', 'down'], true)) {
            abort(404);
        }

        $moved = $service->move($material, $direction);
        if ($moved) {
            $logger->record('Urutan materi diperbarui');
        }

        return back()->with('status', $moved ? 'Urutan materi diperbarui.' : 'Materi sudah berada di posisi terdekat.');
    }

    public function destroy(Material $material, MaterialManagementService $service, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('delete', $material);
        $service->delete($material);
        $logger->record('Materi atau contoh dihapus');

        return redirect()->route('admin.materials.index')->with('status', 'Materi berhasil dihapus.');
    }
}
