<?php

use App\Http\Controllers\Siswa\MindmapController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:siswa', 'consent'])
    ->prefix('siswa/mindmap')
    ->name('siswa.mindmap.')
    ->group(function () {
        Route::get('/', [MindmapController::class, 'index'])->name('index');
        Route::get('/topik/{topic}', [MindmapController::class, 'editor'])->name('editor');
        Route::get('/{mindmap}/data', [MindmapController::class, 'data'])->name('data');
        Route::get('/{mindmap}/versi', [MindmapController::class, 'versions'])->name('versions');
        Route::post('/{mindmap}/periksa', [MindmapController::class, 'checkFeedback'])->name('feedback');
        Route::put('/{mindmap}', [MindmapController::class, 'update'])->name('update');
        Route::post('/{mindmap}/finalisasi', [MindmapController::class, 'finalize'])->name('finalize');
    });
