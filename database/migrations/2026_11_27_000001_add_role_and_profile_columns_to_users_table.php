<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->unique()->after('name');
            $table->enum('role', ['siswa', 'guru', 'admin'])->default('siswa')->after('password');
            $table->boolean('aktif')->default(true)->after('role');
            $table->timestamp('consent_at')->nullable()->after('aktif');
            $table->timestamp('last_login_at')->nullable()->after('consent_at');
            $table->index(['role', 'aktif']);
        });

        // PRD memperbolehkan email kosong; index unique bawaan Laravel tetap dipertahankan.
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
            $table->dropUnique(['username']);
            $table->dropIndex(['role', 'aktif']);
            $table->dropColumn(['username', 'role', 'aktif', 'consent_at', 'last_login_at']);
        });
    }
};
