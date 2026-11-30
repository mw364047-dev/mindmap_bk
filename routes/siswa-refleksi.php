<?php

use App\Http\Controllers\Siswa\RefleksiController;
use App\Http\Controllers\Siswa\RingkasanController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:siswa', 'consent'])
    ->prefix('siswa')
    ->name('siswa.')
    ->group(function () {
        Route::get('/refleksi/{mindmap}', [RefleksiController::class, 'show'])
            ->whereNumber('mindmap')
            ->name('refleksi.show');
        Route::put('/refleksi/{mindmap}', [RefleksiController::class, 'update'])
            ->whereNumber('mindmap')
            ->name('refleksi.update');

        Route::get('/ringkasan/{mindmap}', [RingkasanController::class, 'show'])
            ->whereNumber('mindmap')
            ->name('ringkasan.show');
        Route::post('/ringkasan/{mindmap}/berbagi', [RingkasanController::class, 'updateSharing'])
            ->whereNumber('mindmap')
            ->name('ringkasan.sharing');
        Route::get('/ringkasan/{mindmap}/pdf', [RingkasanController::class, 'exportPdf'])
            ->whereNumber('mindmap')
            ->name('ringkasan.pdf');
    });
