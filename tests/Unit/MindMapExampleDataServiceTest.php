<?php

namespace Tests\Unit;

use App\Services\MindMapExampleDataService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MindMapExampleDataServiceTest extends TestCase
{
    public function test_valid_jsmind_tree_and_branch_descriptions_are_accepted(): void
    {
        $service = new MindMapExampleDataService();
        $data = [
            'format' => 'node_tree',
            'data' => [
                'id' => 'root',
                'topic' => 'Pengelolaan Waktu Belajar',
                'children' => [
                    [
                        'id' => 'jadwal',
                        'topic' => 'Menyusun jadwal',
                        'data' => ['description' => 'Catat kegiatan belajar.'],
                        'children' => [['id' => 'daftar', 'topic' => 'Daftar kegiatan']],
                    ],
                ],
            ],
        ];

        $validated = $service->validate($data);
        $branches = $service->branchExplanations($validated);

        self::assertSame('root', $validated['data']['id']);
        self::assertSame('Menyusun jadwal', $branches[0]['topic']);
        self::assertSame('Catat kegiatan belajar.', $branches[0]['description']);
    }

    public function test_invalid_json_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MindMapExampleDataService())->decodeAndValidate('{bukan json}');
    }

    public function test_main_branch_without_explanation_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MindMapExampleDataService())->validate([
            'format' => 'node_tree',
            'data' => [
                'id' => 'root',
                'topic' => 'Topik',
                'children' => [['id' => 'branch', 'topic' => 'Cabang']],
            ],
        ]);
    }
}
