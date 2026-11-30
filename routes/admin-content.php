<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\DataTrialController;
use App\Http\Controllers\Admin\FeedbackTemplateController;
use App\Http\Controllers\Admin\MaterialController;
use App\Http\Controllers\Admin\RevisionLogController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('materials/{material}/move/{direction}', [MaterialController::class, 'move'])
        ->where('direction', 'up|down')->name('materials.move');
    Route::patch('materials/{material}/status', [MaterialController::class, 'toggleStatus'])
        ->name('materials.status');
    Route::resource('materials', MaterialController::class)->except(['show']);

    Route::resource('feedback-templates', FeedbackTemplateController::class)->except(['show']);
    Route::resource('revision-logs', RevisionLogController::class)->except(['show']);

    Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');

    Route::get('data-uji-coba', [DataTrialController::class, 'index'])->name('data-trials.index');
    Route::delete('data-uji-coba', [DataTrialController::class, 'destroy'])->name('data-trials.destroy');
});
