<?php

namespace App\Services;

use App\Models\StudentProfile;

class StudentProfileCodeService
{
    /**
     * Membuat kode S001, S002, dan seterusnya.
     * Panggil di dalam transaksi database agar lockForUpdate melindungi urutan.
     */
    public function next(): string
    {
        $profiles = StudentProfile::query()
            ->select(['id', 'kode_responden'])
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $max = 0;
        foreach ($profiles as $profile) {
            if (preg_match('/^S(\d+)$/i', (string) $profile->kode_responden, $matches)) {
                $max = max($max, (int) $matches[1]);
            }
        }

        return 'S' . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }
}
