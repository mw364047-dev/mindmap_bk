<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("UPDATE revision_logs SET status = 'dikerjakan' WHERE status = 'ditinjau'");
        DB::statement("ALTER TABLE revision_logs MODIFY status ENUM('baru', 'dikerjakan', 'selesai') NOT NULL DEFAULT 'baru'");
    }

    public function down(): void
    {
        DB::statement("UPDATE revision_logs SET status = 'ditinjau' WHERE status = 'dikerjakan'");
        DB::statement("ALTER TABLE revision_logs MODIFY status ENUM('baru', 'ditinjau', 'selesai') NOT NULL DEFAULT 'baru'");
    }
};
