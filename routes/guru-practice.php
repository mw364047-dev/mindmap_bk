<?php

use App\Http\Controllers\Guru\SoalController;
use App\Http\Controllers\Guru\TopikController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:guru'])->prefix('guru')->name('guru.')->group(function () {
    Route::get('topik', [TopikController::class, 'index'])->name('topik.index');
    Route::get('topik/create', [TopikController::class, 'create'])->name('topik.create');
    Route::post('topik', [TopikController::class, 'store'])->name('topik.store');
    Route::get('topik/{topic}/edit', [TopikController::class, 'edit'])->name('topik.edit');
    Route::put('topik/{topic}', [TopikController::class, 'update'])->name('topik.update');
    Route::delete('topik/{topic}', [TopikController::class, 'destroy'])->name('topik.destroy');

    Route::get('topik/{topic}/soal', [SoalController::class, 'index'])->name('topik.soal.index');
    Route::get('topik/{topic}/soal/create/{tipe}', [SoalController::class, 'create'])
        ->where('tipe', 'topik|kata_kunci|cabang')->name('topik.soal.create');
    Route::post('topik/{topic}/soal/create/{tipe}', [SoalController::class, 'store'])
        ->where('tipe', 'topik|kata_kunci|cabang')->name('topik.soal.store');
    Route::get('topik/{topic}/soal/{question}/edit', [SoalController::class, 'edit'])->name('topik.soal.edit');
    Route::put('topik/{topic}/soal/{question}', [SoalController::class, 'update'])->name('topik.soal.update');
    Route::get('topik/{topic}/soal/{question}/preview', [SoalController::class, 'preview'])->name('topik.soal.preview');
    Route::delete('topik/{topic}/soal/{question}', [SoalController::class, 'destroy'])->name('topik.soal.destroy');
});
