<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revision_logs', function (Blueprint $table) {
            $table->id();
            $table->text('temuan');
            $table->string('sumber', 180)->nullable();
            $table->text('tindakan')->nullable();
            $table->enum('status', ['baru', 'ditinjau', 'selesai'])->default('baru');
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->date('tanggal');
            $table->timestamps();

            $table->index(['status', 'tanggal']);
            $table->index('dibuat_oleh');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revision_logs');
    }
};
