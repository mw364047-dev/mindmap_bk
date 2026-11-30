<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 180);
            $table->longText('isi');
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->enum('tipe', ['materi', 'contoh'])->default('materi');
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['tipe', 'urutan']);
            $table->index(['aktif', 'tipe']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};
