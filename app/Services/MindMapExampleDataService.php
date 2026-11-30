<?php

namespace App\Services;

use InvalidArgumentException;

/** Validasi dan pembacaan data pohon jsMind untuk materi contoh. */
class MindMapExampleDataService
{
    public function decodeAndValidate(string $json): array
    {
        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new InvalidArgumentException('Data mind map harus berupa JSON yang valid.');
        }

        return $this->validate($data);
    }

    public function validate(mixed $data): array
    {
        if (! is_array($data)
            || ($data['format'] ?? null) !== 'node_tree'
            || ! isset($data['data'])
            || ! is_array($data['data'])) {
            throw new InvalidArgumentException('Gunakan format jsMind node_tree dengan bagian data sebagai simpul utama.');
        }

        $root = $data['data'];
        if (! $this->validText($root['id'] ?? null) || ! $this->validText($root['topic'] ?? null)) {
            throw new InvalidArgumentException('Simpul utama harus memiliki id dan topic.');
        }

        $branches = $root['children'] ?? null;
        if (! is_array($branches) || count($branches) < 1) {
            throw new InvalidArgumentException('Tambahkan sedikitnya satu cabang utama pada data mind map.');
        }

        if (count($branches) > 12) {
            throw new InvalidArgumentException('Contoh dibatasi sampai 12 cabang utama.');
        }

        $nodeCount = 1;
        $ids = [$root['id'] => true];

        foreach ($branches as $branch) {
            $this->validateNode($branch, $ids, $nodeCount, true);
        }

        if ($nodeCount > 100) {
            throw new InvalidArgumentException('Contoh dibatasi sampai 100 simpul agar mudah dibuka di HP sekolah.');
        }

        return $data;
    }

    /** @return array<int, array{id:string, topic:string, description:string}> */
    public function branchExplanations(array $data): array
    {
        $branches = $data['data']['children'] ?? [];

        return array_map(static function (array $branch): array {
            return [
                'id' => (string) $branch['id'],
                'topic' => (string) $branch['topic'],
                'description' => (string) $branch['data']['description'],
            ];
        }, $branches);
    }

    private function validateNode(mixed $node, array &$ids, int &$nodeCount, bool $isMainBranch = false): void
    {
        if (! is_array($node)
            || ! $this->validText($node['id'] ?? null)
            || ! $this->validText($node['topic'] ?? null)) {
            throw new InvalidArgumentException('Setiap simpul harus memiliki id dan topic berupa teks.');
        }

        $id = (string) $node['id'];
        if (isset($ids[$id])) {
            throw new InvalidArgumentException('Setiap simpul harus memiliki id yang berbeda.');
        }
        $ids[$id] = true;
        $nodeCount++;

        if ($isMainBranch && ! $this->validText($node['data']['description'] ?? null)) {
            throw new InvalidArgumentException('Setiap cabang utama harus memiliki penjelasan singkat pada data.description.');
        }

        $children = $node['children'] ?? [];
        if (! is_array($children)) {
            throw new InvalidArgumentException('Daftar children pada simpul harus berupa array.');
        }

        foreach ($children as $child) {
            $this->validateNode($child, $ids, $nodeCount);
        }
    }

    private function validText(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '';
    }
}
