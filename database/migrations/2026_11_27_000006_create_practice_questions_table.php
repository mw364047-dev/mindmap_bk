<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practice_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->constrained('practice_topics')->cascadeOnDelete();
            $table->enum('tipe', ['topik', 'kata_kunci', 'cabang']);
            $table->text('pertanyaan');
            $table->json('opsi')->nullable();
            $table->json('kunci_jawaban');
            $table->text('penjelasan')->nullable();
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->timestamps();

            $table->index(['topic_id', 'tipe']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practice_questions');
    }
};
