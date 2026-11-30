<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auto_feedbacks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mindmap_id')->constrained('mindmaps')->cascadeOnDelete();
            $table->json('hasil_cek');
            $table->unsignedTinyInteger('jumlah_terpenuhi')->default(0);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['mindmap_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auto_feedbacks');
    }
};
