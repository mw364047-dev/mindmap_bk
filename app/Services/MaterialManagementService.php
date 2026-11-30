<?php

namespace App\Services;

use App\Models\Material;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MaterialManagementService
{
    public function __construct(
        private readonly HtmlSanitizer $sanitizer,
        private readonly MindMapExampleDataService $exampleData,
    ) {
    }

    public function create(array $data, User $actor): Material
    {
        return DB::transaction(function () use ($data, $actor) {
            $next = $this->nextOrder($data['tipe']);

            return Material::create([
                'judul' => $data['judul'],
                'isi' => $this->sanitizer->clean($data['isi']),
                'data_json' => $this->normalizeExampleData($data),
                'urutan' => $next,
                'tipe' => $data['tipe'],
                'dibuat_oleh' => $actor->id,
                'aktif' => (bool) ($data['aktif'] ?? true),
            ]);
        });
    }

    public function update(Material $material, array $data): Material
    {
        return DB::transaction(function () use ($material, $data) {
            $material = Material::query()->lockForUpdate()->findOrFail($material->id);
            $newType = $data['tipe'];
            $order = $material->urutan;

            if ($newType !== $material->tipe) {
                $order = $this->nextOrder($newType);
            }

            $material->update([
                'judul' => $data['judul'],
                'isi' => $this->sanitizer->clean($data['isi']),
                'data_json' => $this->normalizeExampleData($data),
                'tipe' => $newType,
                'urutan' => $order,
                'aktif' => (bool) ($data['aktif'] ?? false),
            ]);

            return $material->refresh();
        });
    }

    public function move(Material $material, string $direction): bool
    {
        return DB::transaction(function () use ($material, $direction) {
            $current = Material::query()->lockForUpdate()->findOrFail($material->id);
            $query = Material::query()->where('tipe', $current->tipe);

            $neighborQuery = (clone $query)->where('id', '<>', $current->id);

            if ($direction === 'up') {
                $neighbor = $neighborQuery->where('urutan', '<', $current->urutan)
                    ->orderByDesc('urutan')->lockForUpdate()->first();
            } else {
                $neighbor = $neighborQuery->where('urutan', '>', $current->urutan)
                    ->orderBy('urutan')->lockForUpdate()->first();
            }

            if (! $neighbor) {
                return false;
            }

            $max = (int) (clone $query)->max('urutan');
            if ($max >= 65535) {
                throw ValidationException::withMessages([
                    'urutan' => 'Urutan materi sudah mencapai batas. Periksa data materi terlebih dahulu.',
                ]);
            }

            $temporary = $max + 1;
            $currentOrder = $current->urutan;
            $neighborOrder = $neighbor->urutan;

            // Kolom memiliki unique(tipe, urutan), jadi gunakan posisi sementara.
            $current->update(['urutan' => $temporary]);
            $neighbor->update(['urutan' => $currentOrder]);
            $current->update(['urutan' => $neighborOrder]);

            return true;
        });
    }

    public function delete(Material $material): void
    {
        if ($material->aktif) {
            throw ValidationException::withMessages([
                'material' => 'Nonaktifkan materi terlebih dahulu sebelum menghapusnya.',
            ]);
        }

        $material->delete();
    }

    private function normalizeExampleData(array $data): ?array
    {
        if (($data['tipe'] ?? null) !== 'contoh') {
            return null;
        }

        return $this->exampleData->decodeAndValidate((string) ($data['data_json'] ?? ''));
    }

    private function nextOrder(string $type): int
    {
        $max = (int) Material::query()->where('tipe', $type)->lockForUpdate()->max('urutan');
        $next = $max + 1;

        if ($next > 65535) {
            throw ValidationException::withMessages([
                'urutan' => 'Jumlah materi untuk jenis ini sudah mencapai batas.',
            ]);
        }

        return $next;
    }
}
