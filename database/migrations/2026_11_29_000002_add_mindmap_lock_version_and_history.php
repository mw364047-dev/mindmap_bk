<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('mindmaps', 'lock_version')) {
            Schema::table('mindmaps', function (Blueprint $table) {
                $table->unsignedInteger('lock_version')->default(0)->after('versi');
            });
        }

        if (! Schema::hasTable('mindmap_versions')) {
            Schema::create('mindmap_versions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('mindmap_id')->constrained('mindmaps')->cascadeOnDelete();
                $table->unsignedInteger('versi');
                $table->json('data_json');
                $table->timestamp('finalized_at');
                $table->timestamps();
                $table->unique(['mindmap_id', 'versi']);
            });
        }

        // Pindahkan snapshot final yang sudah ada agar riwayat lama tetap dapat dilihat.
        DB::table('mindmaps')
            ->where('status', 'final')
            ->orderBy('id')
            ->get()
            ->each(function ($mindmap) {
                $timestamp = $mindmap->updated_at ?: now();
                DB::table('mindmap_versions')->updateOrInsert(
                    ['mindmap_id' => $mindmap->id, 'versi' => $mindmap->versi],
                    [
                        'data_json' => $mindmap->data_json,
                        'finalized_at' => $timestamp,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ]
                );
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('mindmap_versions');

        if (Schema::hasColumn('mindmaps', 'lock_version')) {
            Schema::table('mindmaps', function (Blueprint $table) {
                $table->dropColumn('lock_version');
            });
        }
    }
};
