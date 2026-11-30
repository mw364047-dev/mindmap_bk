<?php

namespace Tests\Unit;

use App\Services\MindmapDataService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MindmapPerNodeDirectionTest extends TestCase
{
    public function test_keeps_different_directions_for_each_node(): void
    {
        $data = (new MindmapDataService())->normalize([
            'pusat' => 'Topik',
            'arah' => 'vertical',
            'cabang' => [
                ['id' => 'jadwal', 'label' => 'Jadwal', 'arah' => 'horizontal', 'anak' => [
                    ['id' => 'belajar', 'label' => 'Belajar', 'arah' => 'vertical', 'anak' => []],
                ]],
                ['id' => 'istirahat', 'label' => 'Istirahat', 'arah' => 'vertical', 'anak' => []],
            ],
            'relasi' => [['belajar', 'istirahat']],
        ]);

        self::assertSame('vertical', $data['arah']);
        self::assertSame('horizontal', $data['cabang'][0]['arah']);
        self::assertSame('vertical', $data['cabang'][0]['anak'][0]['arah']);
        self::assertSame('vertical', $data['cabang'][1]['arah']);
        self::assertSame([['belajar', 'istirahat']], $data['relasi']);
    }

    public function test_legacy_map_without_direction_defaults_each_node_to_vertical(): void
    {
        $data = (new MindmapDataService())->normalize([
            'pusat' => 'Topik lama',
            'cabang' => [['id' => 'a', 'label' => 'Cabang', 'anak' => [
                ['id' => 'a1', 'label' => 'Subcabang', 'anak' => []],
            ]]],
            'relasi' => [],
        ]);

        self::assertSame('vertical', $data['arah']);
        self::assertSame('vertical', $data['cabang'][0]['arah']);
        self::assertSame('vertical', $data['cabang'][0]['anak'][0]['arah']);
    }

    public function test_rejects_unknown_node_direction(): void
    {
        $this->expectException(ValidationException::class);
        (new MindmapDataService())->normalize([
            'pusat' => 'Topik',
            'cabang' => [['id' => 'a', 'label' => 'Cabang', 'arah' => 'diagonal', 'anak' => []]],
            'relasi' => [],
        ]);
    }
}
