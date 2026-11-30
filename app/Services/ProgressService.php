<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Progress belajar siswa. Kunci langkah disimpan stabil agar data tidak
 * bergantung pada judul tampilan yang dapat berubah.
 */
class ProgressService
{
    public function __construct(private readonly BadgeService $badges)
    {
    }

    public const STEPS = [
        'materi' => 'Materi',
        'contoh' => 'Contoh',
        'topik' => 'Topik',
        'kata_kunci' => 'Kata Kunci',
        'cabang' => 'Cabang',
        'mind_map' => 'Mind Map',
        'refleksi' => 'Refleksi',
        'ringkasan' => 'Ringkasan',
    ];

    /** Ringkasan progres berurutan untuk dashboard dan navigasi siswa. */
    public function snapshot(User $user): array
    {
        $saved = $user->progressEntries()
            ->whereNotNull('selesai_at')
            ->whereIn('langkah', array_keys(self::STEPS))
            ->pluck('langkah')
            ->all();

        $completed = array_fill_keys($saved, true);
        $completedCount = 0;

        foreach (array_keys(self::STEPS) as $key) {
            if (! isset($completed[$key])) {
                break;
            }

            $completedCount++;
        }

        $keys = array_keys(self::STEPS);
        $nextKey = $keys[$completedCount] ?? null;

        return [
            'labels' => self::STEPS,
            'completed' => $completed,
            'completed_count' => $completedCount,
            'total' => count(self::STEPS),
            // Komponen x-ui.steps menggunakan nomor langkah mulai dari 1.
            'current_index' => $completedCount + 1,
            'next_key' => $nextKey,
            'next_label' => $nextKey ? self::STEPS[$nextKey] : null,
        ];
    }

    public function isCompleted(User $user, string $step): bool
    {
        return $user->progressEntries()
            ->where('langkah', $step)
            ->whereNotNull('selesai_at')
            ->exists();
    }

    /**
     * Cegah akses langsung ke langkah yang belum terbuka.
     * Langkah pertama selalu dapat dibuka; langkah berikutnya mensyaratkan
     * penyelesaian langkah tepat sebelumnya.
     */
    public function assertAccessible(User $user, string $step): void
    {
        $keys = array_keys(self::STEPS);
        $index = array_search($step, $keys, true);

        abort_if($index === false, 404);

        if ($index === 0) {
            return;
        }

        $previousStep = $keys[$index - 1];

        if (! $this->isCompleted($user, $previousStep)) {
            throw new HttpException(403, 'Selesaikan langkah sebelumnya terlebih dahulu.');
        }
    }

    /**
     * Simpan penyelesaian sekali saja. Unique(user_id, langkah) pada tabel
     * progress dan insertOrIgnore membuat POST berulang tetap idempotent.
     */
    public function complete(User $user, string $step): void
    {
        $this->assertAccessible($user, $step);

        abort_unless(array_key_exists($step, self::STEPS), 404);

        $updated = DB::table('progress')
            ->where('user_id', $user->id)
            ->where('langkah', $step)
            ->whereNull('selesai_at')
            ->update(['selesai_at' => now()]);

        if ($updated === 0) {
            // insertOrIgnore menangani dua permintaan pertama yang datang
            // bersamaan; unique(user_id, langkah) menjaga satu baris per langkah.
            DB::table('progress')->insertOrIgnore([
                'user_id' => $user->id,
                'langkah' => $step,
                'selesai_at' => now(),
            ]);
        }

        $this->badges->awardStep($user, $step);
    }
}
