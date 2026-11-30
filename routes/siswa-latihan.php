<?php

use App\Http\Controllers\Siswa\LatihanController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:siswa', 'consent'])
    ->prefix('siswa')
    ->name('siswa.')
    ->group(function () {
        Route::get('/latihan', [LatihanController::class, 'index'])->name('latihan.index');

        Route::get('/latihan/{topic}/{type}', [LatihanController::class, 'show'])
            ->whereIn('type', ['topik', 'kata_kunci', 'cabang'])
            ->name('latihan.show');

        Route::post('/latihan/{topic}/{type}', [LatihanController::class, 'store'])
            ->whereIn('type', ['topik', 'kata_kunci', 'cabang'])
            ->name('latihan.answer');

        Route::get('/latihan/{topic}/kata-kunci-kanvas', [LatihanController::class, 'canvasKeywords'])
            ->name('latihan.canvas-keywords');
    });
