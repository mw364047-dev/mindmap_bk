<?php

namespace Tests\Unit;

use App\Services\MindmapDataService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MindmapDataServiceTest extends TestCase
{
    public function test_normalizes_canonical_map_and_keeps_cross_relations(): void
    {
        $service = new MindmapDataService();
        $data = $service->normalize([
            'pusat' => 'Pengelolaan Waktu Belajar',
            'cabang' => [
                ['id' => 'a', 'label' => 'Jadwal', 'warna' => 'primer', 'anak' => [
                    ['id' => 'a1', 'label' => 'Waktu belajar', 'anak' => []],
                ]],
                ['id' => 'b', 'label' => 'Prioritas', 'warna' => 'aksen', 'anak' => []],
            ],
            'relasi' => [['a1', 'b']],
        ]);

        self::assertSame('Pengelolaan Waktu Belajar', $data['pusat']);
        self::assertSame('primer', $data['cabang'][0]['warna']);
        self::assertSame([['a1', 'b']], $data['relasi']);
    }

    public function test_strips_markup_and_normalizes_node_label(): void
    {
        $data = (new MindmapDataService())->normalize([
            'pusat' => '<strong>Belajar</strong>',
            'cabang' => [['id' => 'node1', 'label' => '<b>Jadwal</b>', 'anak' => []]],
            'relasi' => [],
        ]);

        self::assertSame('Belajar', $data['pusat']);
        self::assertSame('Jadwal', $data['cabang'][0]['label']);
    }

    public function test_rejects_relation_to_missing_node(): void
    {
        $this->expectException(ValidationException::class);
        (new MindmapDataService())->normalize([
            'pusat' => 'Topik',
            'cabang' => [['id' => 'node1', 'label' => 'Cabang', 'anak' => []]],
            'relasi' => [['node1', 'orphan']],
        ]);
    }

    public function test_rejects_labels_longer_than_sixty_characters(): void
    {
        $this->expectException(ValidationException::class);
        (new MindmapDataService())->normalize([
            'pusat' => 'Topik',
            'cabang' => [['id' => 'node1', 'label' => str_repeat('x', 61), 'anak' => []]],
            'relasi' => [],
        ]);
    }

    public function test_rejects_more_than_one_hundred_nodes(): void
    {
        $branches = [];
        for ($index = 1; $index <= 100; $index++) {
            $branches[] = ['id' => 'n' . $index, 'label' => 'Cabang ' . $index, 'anak' => []];
        }

        $this->expectException(ValidationException::class);
        (new MindmapDataService())->normalize([
            'pusat' => 'Topik',
            'cabang' => $branches,
            'relasi' => [],
        ]);
    }

    public function test_rejects_more_than_two_hundred_cross_relations(): void
    {
        $branches = [];
        for ($index = 1; $index <= 21; $index++) {
            $branches[] = ['id' => 'n' . $index, 'label' => 'Cabang ' . $index, 'anak' => []];
        }
        $relations = [];
        for ($index = 1; $index <= 21; $index++) {
            for ($other = $index + 1; $other <= 21; $other++) {
                $relations[] = ['n' . $index, 'n' . $other];
            }
        }

        $this->expectException(ValidationException::class);
        (new MindmapDataService())->normalize([
            'pusat' => 'Topik',
            'cabang' => $branches,
            'relasi' => $relations,
        ]);
    }
}
