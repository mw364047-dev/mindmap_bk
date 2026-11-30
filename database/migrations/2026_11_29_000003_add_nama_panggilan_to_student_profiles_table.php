<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('student_profiles', 'nama_panggilan')) {
            Schema::table('student_profiles', function (Blueprint $table) {
                $table->string('nama_panggilan', 60)->nullable()->after('kode_responden');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('student_profiles', 'nama_panggilan')) {
            Schema::table('student_profiles', function (Blueprint $table) {
                $table->dropColumn('nama_panggilan');
            });
        }
    }
};
