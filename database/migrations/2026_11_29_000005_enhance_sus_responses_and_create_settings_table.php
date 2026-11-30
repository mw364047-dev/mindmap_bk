<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasDuplicateResponses = DB::table('sus_responses')
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicateResponses) {
            throw new RuntimeException(
                'Migration SUS dibatalkan: ada siswa dengan lebih dari satu respons. Periksa dan arsipkan duplikasi secara manual sebelum menjalankan migration kembali.'
            );
        }

        if (! $this->indexExists('sus_responses_user_id_unique')) {
            Schema::table('sus_responses', function (Blueprint $table) {
                $table->unique('user_id', 'sus_responses_user_id_unique');
            });
        }

        // Skor SUS dapat berakhir dengan .5. Kolom integer lama akan
        // menghilangkan nilai pecahan, sehingga perlu disimpan sebagai DECIMAL.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE sus_responses MODIFY skor_total DECIMAL(5,1) UNSIGNED NOT NULL DEFAULT 0');
        }

        if (! Schema::hasTable('sus_settings')) {
            Schema::create('sus_settings', function (Blueprint $table) {
                $table->id();
                $table->timestamp('batas_pengisian_at')->nullable();
                $table->foreignId('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sus_settings');

        if ($this->indexExists('sus_responses_user_id_unique')) {
            Schema::table('sus_responses', function (Blueprint $table) {
                $table->dropUnique('sus_responses_user_id_unique');
            });
        }

        // skor_total sengaja tetap DECIMAL agar nilai SUS pecahan yang sudah
        // tersimpan tidak rusak ketika migration ini di-rollback.
    }

    private function indexExists(string $indexName): bool
    {
        if (DB::getDriverName() !== 'mysql') {
            return false;
        }

        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', 'sus_responses')
            ->where('index_name', $indexName)
            ->exists();
    }
};
