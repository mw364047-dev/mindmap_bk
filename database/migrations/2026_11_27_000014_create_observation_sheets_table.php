<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('observation_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('aspek', 100);
            $table->unsignedTinyInteger('hasil');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['guru_id', 'user_id', 'aspek']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('observation_sheets');
    }
};
