<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class BadgeService
{
    public const FIRST_MINDMAP = 'mind_map_pertama';

    /** Simpan lencana untuk langkah yang baru selesai; indeks unik mencegah duplikasi. */
    public function awardStep(User $user, string $step): void
    {
        if (! array_key_exists($step, ProgressService::STEPS)) {
            return;
        }

        $this->insert($user, 'langkah_selesai_' . $step);
    }

    public function awardFirstMindMap(User $user): void
    {
        $this->insert($user, self::FIRST_MINDMAP);
    }

    /** Menyelaraskan lencana untuk progres lama ketika dashboard dibuka. */
    public function syncForDashboard(User $user, array $completedSteps, bool $hasFinalMindmap): void
    {
        $codes = [];
        foreach ($completedSteps as $step) {
            if (array_key_exists($step, ProgressService::STEPS)) {
                $codes[] = 'langkah_selesai_' . $step;
            }
        }

        if ($hasFinalMindmap) {
            $codes[] = self::FIRST_MINDMAP;
        }

        $existing = $user->badges()->whereIn('kode_lencana', $codes)->pluck('kode_lencana')->all();
        $missing = array_values(array_diff($codes, $existing));

        if ($missing === []) {
            return;
        }

        $now = now();
        DB::table('badges')->insertOrIgnore(array_map(
            fn (string $code) => [
                'user_id' => $user->id,
                'kode_lencana' => $code,
                'diperoleh_at' => $now,
            ],
            $missing
        ));
    }

    /** @return Collection<int, array{kode: string, judul: string, keterangan: string, ikon: string, diperoleh_at: mixed}> */
    public function forDashboard(User $user): Collection
    {
        $steps = ProgressService::STEPS;

        return $user->badges()
            ->orderBy('diperoleh_at')
            ->get()
            ->map(function ($badge) use ($steps) {
                if ($badge->kode_lencana === self::FIRST_MINDMAP) {
                    return [
                        'kode' => $badge->kode_lencana,
                        'judul' => 'Mind Map Pertama',
                        'keterangan' => 'Kamu sudah menyelesaikan mind map pertamamu.',
                        'ikon' => 'book-open',
                        'diperoleh_at' => $badge->diperoleh_at,
                    ];
                }

                $prefix = 'langkah_selesai_';
                $step = str_starts_with($badge->kode_lencana, $prefix)
                    ? substr($badge->kode_lencana, strlen($prefix))
                    : null;

                if (! $step || ! isset($steps[$step])) {
                    return null;
                }

                return [
                    'kode' => $badge->kode_lencana,
                    'judul' => 'Langkah Selesai',
                    'keterangan' => $steps[$step],
                    'ikon' => 'check-circle',
                    'diperoleh_at' => $badge->diperoleh_at,
                ];
            })
            ->filter()
            ->values();
    }

    private function insert(User $user, string $code): void
    {
        DB::table('badges')->insertOrIgnore([
            'user_id' => $user->id,
            'kode_lencana' => $code,
            'diperoleh_at' => now(),
        ]);
    }
}
