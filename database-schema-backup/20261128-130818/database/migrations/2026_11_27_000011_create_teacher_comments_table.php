<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mindmap_id')->constrained('mindmaps')->cascadeOnDelete();
            $table->foreignId('guru_id')->constrained('users')->cascadeOnDelete();
            $table->text('komentar');
            $table->timestamps();

            $table->index(['mindmap_id', 'created_at']);
            $table->index('guru_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_comments');
    }
};
