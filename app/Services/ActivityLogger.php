<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ActivityLogger
{
    /** Simpan aksi umum tanpa nama siswa, isi mind map, atau isi refleksi. */
    public function record(string $action, ?int $userId = null): void
    {
        $safeAction = Str::limit(trim(strip_tags($action)), 180, '');

        if ($safeAction === '') {
            return;
        }

        ActivityLog::create([
            'user_id' => $userId ?? Auth::id(),
            'aksi' => $safeAction,
            'waktu' => now(),
        ]);
    }

    public function recordCsvImport(int $successCount, int $failedCount): void
    {
        // Hanya jumlah agregat; tidak menyimpan baris CSV atau identitas siswa.
        $this->record(sprintf(
            'Impor siswa CSV diproses: %d berhasil, %d perlu diperiksa',
            max(0, $successCount),
            max(0, $failedCount)
        ));
    }
}
