<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLE = 'observation_sheets';
    private const OLD_INDEX = 'observation_sheets_guru_id_user_id_aspek_unique';
    private const NEW_INDEX = 'observation_sheets_owner_type_aspect_unique';

    public function up(): void
    {
        // MySQL melakukan commit pada DDL. Jika percobaan sebelumnya gagal
        // setelah kolom dibuat, jangan mencoba menambahkan kolom yang sama lagi.
        if (! Schema::hasColumn(self::TABLE, 'jenis')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->string('jenis', 20)->default('observasi')->after('user_id');
            });
        }

        // Buat indeks pengganti dalam ALTER terpisah. Indeks ini diawali
        // guru_id sehingga tetap dapat mendukung foreign key guru_id.
        if (! $this->indexExists(self::NEW_INDEX)) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->unique(
                    ['guru_id', 'user_id', 'jenis', 'aspek'],
                    self::NEW_INDEX
                );
            });
        }

        // Hanya hapus indeks lama setelah indeks pengganti benar-benar ada.
        if ($this->indexExists(self::NEW_INDEX) && $this->indexExists(self::OLD_INDEX)) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->dropUnique(self::OLD_INDEX);
            });
        }
    }

    public function down(): void
    {
        // Kembalikan indeks lama lebih dahulu agar foreign key guru_id
        // tetap memiliki indeks pendukung ketika indeks baru dihapus.
        if (! $this->indexExists(self::OLD_INDEX)) {
            $duplicates = DB::table(self::TABLE)
                ->select('guru_id', 'user_id', 'aspek')
                ->groupBy('guru_id', 'user_id', 'aspek')
                ->havingRaw('COUNT(*) > 1')
                ->exists();

            if ($duplicates) {
                throw new \RuntimeException(
                    'Rollback dibatalkan: terdapat baris dengan guru_id, user_id, dan aspek yang sama pada jenis berbeda.'
                );
            }

            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->unique(
                    ['guru_id', 'user_id', 'aspek'],
                    self::OLD_INDEX
                );
            });
        }

        if ($this->indexExists(self::NEW_INDEX)) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->dropUnique(self::NEW_INDEX);
            });
        }

        if (Schema::hasColumn(self::TABLE, 'jenis')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->dropColumn('jenis');
            });
        }
    }

    private function indexExists(string $indexName): bool
    {
        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', self::TABLE)
            ->where('index_name', $indexName)
            ->exists();
    }
};
