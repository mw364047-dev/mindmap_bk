<?php

use App\Http\Controllers\Admin\ClassController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\ForcedPasswordController;
use Illuminate\Support\Facades\Route;

// Semua rute di file ini hanya untuk admin aktif.
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('users/template.csv', [UserController::class, 'downloadTemplate'])->name('users.template');
    Route::get('users/import', [UserController::class, 'importForm'])->name('users.import.form');
    Route::post('users/import', [UserController::class, 'import'])->name('users.import');
    Route::patch('users/{user}/status', [UserController::class, 'toggleActive'])->name('users.status');
    Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');

    Route::resource('users', UserController::class)->except(['show']);
    Route::resource('classes', ClassController::class)->except(['show']);
});

// Penggantian password sementara. Middleware web akan memaksa semua akun terkait ke halaman ini.
Route::middleware('auth')->group(function () {
    Route::get('/password/force-change', [ForcedPasswordController::class, 'edit'])->name('password.force.edit');
    Route::put('/password/force-change', [ForcedPasswordController::class, 'update'])->name('password.force.update');
});
