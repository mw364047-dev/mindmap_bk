<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

/**
 * Canonical JSON contract for student mind maps.
 * Shape: {pusat: string, cabang: [{id,label,warna,anak:[]}], relasi:[[id,id]]}
 */
class MindmapDataService
{
    public const PALETTE = ['primer', 'aksen', 'stabilo', 'sukses', 'info'];
    public const DIRECTIONS = ['vertical', 'horizontal'];
    public const ROOT_ID = 'pusat';
    public const MAX_NODES = 100;
    public const MAX_DEPTH = 10;
    public const MAX_LABEL = 60;
    public const MAX_RELATIONS = 200;

    public function empty(string $center): array
    {
        return [
            'pusat' => $this->sanitizeLabel($center),
            'arah' => 'vertical',
            'cabang' => [],
            'relasi' => [],
        ];
    }

    /** @throws ValidationException */
    public function normalize(array $input): array
    {
        $errors = [];
        $center = $this->sanitizeLabel($input['pusat'] ?? '');
        if ($center === '') {
            $errors['data.pusat'] = 'Tuliskan topik utama mind map terlebih dahulu.';
        } elseif ($this->length($center) > self::MAX_LABEL) {
            $errors['data.pusat'] = 'Topik utama maksimal 60 karakter.';
        }

        $rootDirection = $input['arah'] ?? 'vertical';
        if (! is_string($rootDirection) || ! in_array($rootDirection, self::DIRECTIONS, true)) {
            $errors['data.arah'] = 'Arah cabang topik utama harus vertikal atau horizontal.';
            $rootDirection = 'vertical';
        }

        $branchesInput = $input['cabang'] ?? null;
        if (! is_array($branchesInput) || ! array_is_list($branchesInput)) {
            $errors['data.cabang'] = 'Daftar cabang belum terbaca. Coba muat ulang kanvas.';
            $branchesInput = [];
        }

        $seen = [self::ROOT_ID => true];
        $nodeCount = 1;
        $branches = [];
        foreach ($branchesInput as $index => $branch) {
            if ($nodeCount >= self::MAX_NODES) {
                $errors['data.cabang'] = 'Mind map dapat memuat maksimal 100 node, termasuk topik utama.';
                break;
            }
            $branches[] = $this->normalizeNode(
                $branch,
                1,
                'primer',
                $seen,
                $nodeCount,
                $errors,
                "data.cabang.{$index}"
            );
        }

        if ($nodeCount > self::MAX_NODES) {
            $errors['data.cabang'] = 'Mind map dapat memuat maksimal 100 node, termasuk topik utama.';
        }

        $relationsInput = $input['relasi'] ?? [];
        if (! is_array($relationsInput) || ! array_is_list($relationsInput)) {
            $errors['data.relasi'] = 'Daftar garis penghubung belum terbaca.';
            $relationsInput = [];
        }

        $relations = [];
        $relationKeys = [];
        if (count($relationsInput) > self::MAX_RELATIONS) {
            $errors['data.relasi'] = 'Mind map dapat memuat maksimal 200 garis penghubung.';
            $relationsInput = array_slice($relationsInput, 0, self::MAX_RELATIONS);
        }
        foreach ($relationsInput as $index => $pair) {
            if (! is_array($pair) || ! array_is_list($pair) || count($pair) !== 2) {
                $errors["data.relasi.{$index}"] = 'Satu garis harus menghubungkan tepat dua node.';
                continue;
            }

            [$from, $to] = $pair;
            if (! is_string($from) || ! is_string($to) || ! isset($seen[$from], $seen[$to]) || $from === $to) {
                $errors["data.relasi.{$index}"] = 'Garis menghubungkan node yang tidak tersedia.';
                continue;
            }

            $sorted = [$from, $to];
            sort($sorted, SORT_STRING);
            $key = implode('|', $sorted);
            if (isset($relationKeys[$key])) {
                continue;
            }
            $relationKeys[$key] = true;
            $relations[] = [$from, $to];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'pusat' => $center,
            'arah' => $rootDirection,
            'cabang' => array_values($branches),
            'relasi' => array_values($relations),
        ];
    }

    private function normalizeNode(
        mixed $node,
        int $depth,
        string $inheritedColor,
        array &$seen,
        int &$nodeCount,
        array &$errors,
        string $path
    ): array {
        if (! is_array($node)) {
            $errors[$path] = 'Data node tidak terbaca.';
            return ['id' => 'invalid-' . $nodeCount, 'label' => '', 'warna' => $inheritedColor, 'arah' => 'vertical', 'anak' => []];
        }

        if ($depth > self::MAX_DEPTH) {
            $errors[$path . '.anak'] = 'Kedalaman cabang maksimal 10 tingkat.';
            return ['id' => 'depth-limit-' . $nodeCount, 'label' => '', 'warna' => $inheritedColor, 'arah' => 'vertical', 'anak' => []];
        }
        if ($nodeCount >= self::MAX_NODES) {
            $errors['data.cabang'] = 'Mind map dapat memuat maksimal 100 node, termasuk topik utama.';
            return ['id' => 'node-limit-' . $nodeCount, 'label' => '', 'warna' => $inheritedColor, 'arah' => 'vertical', 'anak' => []];
        }

        $id = $node['id'] ?? null;
        if (! is_string($id) || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,63}$/', $id) || isset($seen[$id])) {
            $errors[$path . '.id'] = 'Identitas node tidak valid atau digunakan lebih dari sekali.';
            $id = 'invalid-' . $nodeCount;
        }
        $seen[$id] = true;
        $nodeCount++;

        $label = $this->sanitizeLabel($node['label'] ?? '');
        if ($label === '') {
            $errors[$path . '.label'] = 'Setiap node perlu memiliki teks.';
        } elseif ($this->length($label) > self::MAX_LABEL) {
            $errors[$path . '.label'] = 'Teks setiap node maksimal 60 karakter.';
        }

        $color = $node['warna'] ?? $inheritedColor;
        if (! is_string($color) || ! in_array($color, self::PALETTE, true)) {
            $errors[$path . '.warna'] = 'Warna cabang harus dipilih dari palet yang tersedia.';
            $color = $inheritedColor;
        }

        $direction = $node['arah'] ?? 'vertical';
        if (! is_string($direction) || ! in_array($direction, self::DIRECTIONS, true)) {
            $errors[$path . '.arah'] = 'Arah anak node harus vertikal atau horizontal.';
            $direction = 'vertical';
        }

        $childrenInput = $node['anak'] ?? [];
        if (! is_array($childrenInput) || ! array_is_list($childrenInput)) {
            $errors[$path . '.anak'] = 'Daftar sub-cabang belum terbaca.';
            $childrenInput = [];
        }

        $children = [];
        foreach ($childrenInput as $index => $child) {
            if ($nodeCount >= self::MAX_NODES) {
                $errors['data.cabang'] = 'Mind map dapat memuat maksimal 100 node, termasuk topik utama.';
                break;
            }
            $children[] = $this->normalizeNode(
                $child,
                $depth + 1,
                $color,
                $seen,
                $nodeCount,
                $errors,
                $path . '.anak.' . $index
            );
        }

        return ['id' => $id, 'label' => $label, 'warna' => $color, 'arah' => $direction, 'anak' => array_values($children)];
    }

    /**
     * Ubah pasangan ID relasi silang menjadi label yang bisa dibaca di ringkasan/PDF.
     *
     * @return array<int, array{dari: string, ke: string}>
     */
    public function relationLabels(array $data): array
    {
        $labels = [
            self::ROOT_ID => (string) ($data['pusat'] ?? 'Topik utama'),
        ];

        $walk = function (array $nodes) use (&$walk, &$labels): void {
            foreach ($nodes as $node) {
                if (! is_array($node)) {
                    continue;
                }

                $id = (string) ($node['id'] ?? '');
                if ($id !== '') {
                    $labels[$id] = (string) ($node['label'] ?? '');
                }

                $children = $node['anak'] ?? [];
                if (is_array($children)) {
                    $walk($children);
                }
            }
        };

        $walk(is_array($data['cabang'] ?? null) ? $data['cabang'] : []);

        $relations = [];
        foreach (($data['relasi'] ?? []) as $pair) {
            if (! is_array($pair) || count($pair) < 2) {
                continue;
            }

            $from = (string) ($pair[0] ?? '');
            $to = (string) ($pair[1] ?? '');
            if ($from === '' || $to === '' || ! isset($labels[$from], $labels[$to])) {
                continue;
            }

            $relations[] = [
                'dari' => $labels[$from],
                'ke' => $labels[$to],
            ];
        }

        return $relations;
    }

    private function sanitizeLabel(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = strip_tags($value);
        $value = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $value) ?? $value;
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);

        return $value;
    }

    private function length(string $value): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }
        $matched = preg_match_all('/./us', $value, $unused);
        return $matched === false ? strlen($value) : $matched;
    }
}
