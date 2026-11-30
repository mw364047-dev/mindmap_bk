<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reflections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('mindmap_id')->unique()->constrained('mindmaps')->cascadeOnDelete();
            $table->text('manfaat')->nullable();
            $table->text('kendala')->nullable();
            $table->text('rencana')->nullable();
            $table->boolean('dibagikan')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'dibagikan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reflections');
    }
};
