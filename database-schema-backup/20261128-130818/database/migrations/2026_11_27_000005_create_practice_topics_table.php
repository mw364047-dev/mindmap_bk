<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practice_topics', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 180);
            $table->longText('teks_materi');
            $table->unsignedTinyInteger('tingkat')->default(1);
            $table->foreignId('pembuat_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['aktif', 'tingkat']);
            $table->index('pembuat_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practice_topics');
    }
};
