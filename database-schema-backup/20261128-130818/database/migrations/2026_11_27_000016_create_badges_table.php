<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('kode_lencana', 60);
            $table->timestamp('diperoleh_at')->useCurrent();

            $table->unique(['user_id', 'kode_lencana']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('badges');
    }
};
