<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mindmaps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('topic_id')->nullable()->constrained('practice_topics')->nullOnDelete();
            $table->json('data_json');
            $table->unsignedInteger('versi')->default(1);
            $table->enum('status', ['draf', 'final'])->default('draf');
            $table->boolean('dibagikan')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['dibagikan', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mindmaps');
    }
};
