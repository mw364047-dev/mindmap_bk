<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('langkah', 60);
            $table->timestamp('selesai_at')->nullable();

            $table->unique(['user_id', 'langkah']);
            $table->index(['user_id', 'selesai_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('progress');
    }
};
