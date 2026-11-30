<?php

use App\Http\Controllers\Auth\StudentConsentController;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\Guru\SharedMindmapController;
use App\Http\Controllers\Guru\KelasController;
use App\Http\Controllers\Guru\KomentarController;
use App\Http\Controllers\Guru\ObservasiController;
use App\Http\Controllers\Guru\SusReportController as GuruSusReportController;
use App\Http\Controllers\Admin\SusReportController as AdminSusReportController;
use App\Http\Controllers\Siswa\SusController;
use App\Http\Controllers\Siswa\DashboardController as SiswaDashboardController;
use App\Http\Controllers\Siswa\MateriController as SiswaMateriController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Tujuan dashboard setelah login
|--------------------------------------------------------------------------
*/
Route::get('/dashboard', DashboardRedirectController::class)
    ->middleware('auth')
    ->name('dashboard');

/*
|--------------------------------------------------------------------------
| Area siswa
|--------------------------------------------------------------------------
|
| Route persetujuan sengaja berada di luar middleware "consent" agar siswa
| yang belum menyetujui tidak mengalami redirect berulang.
*/
Route::middleware(['auth', 'role:siswa'])
    ->prefix('siswa')
    ->name('siswa.')
    ->group(function () {
        Route::get('/persetujuan', [StudentConsentController::class, 'show'])
            ->name('consent.show');

        Route::post('/persetujuan', [StudentConsentController::class, 'accept'])
            ->name('consent.accept');
    });

Route::middleware(['auth', 'role:siswa', 'consent'])
    ->prefix('siswa')
    ->name('siswa.')
    ->group(function () {
        Route::get('/', [SiswaDashboardController::class, 'index'])->name('dashboard');
        Route::get('/petunjuk', [SiswaDashboardController::class, 'guide'])->name('petunjuk');
        Route::get('/angket-sus', [SusController::class, 'show'])->name('sus.show');
        Route::post('/angket-sus', [SusController::class, 'store'])->name('sus.store');
        Route::get('/langkah/{step}', [SiswaDashboardController::class, 'step'])
            ->where('step', '[a-z_]+')
            ->name('langkah.show');

        Route::get('/materi/{page?}', [SiswaMateriController::class, 'show'])
            ->whereNumber('page')
            ->name('materi.show');
        Route::post('/materi/{page}/selesai', [SiswaMateriController::class, 'complete'])
            ->whereNumber('page')
            ->name('materi.complete');

        Route::get('/contoh', [SiswaMateriController::class, 'example'])->name('contoh.show');
        Route::post('/contoh/selesai', [SiswaMateriController::class, 'completeExample'])->name('contoh.complete');
    });

/* Area guru BK. */
Route::middleware(['auth', 'role:guru'])
    ->prefix('guru')
    ->name('guru.')
    ->group(function () {
        Route::get('/', [KelasController::class, 'index'])->name('dashboard');
        Route::get('/rekap-sus', [GuruSusReportController::class, 'index'])->name('sus.index');
        Route::get('/rekap-sus.csv', [GuruSusReportController::class, 'export'])->name('sus.export');
        Route::get('/panduan-fasilitasi', fn () => view('guru.guide'))->name('panduan');
        Route::get('/kelas/{schoolClass}', [KelasController::class, 'show'])->whereNumber('schoolClass')->name('kelas.show');
        Route::get('/kelas/{schoolClass}/rekap.csv', [KelasController::class, 'exportCsv'])->whereNumber('schoolClass')->name('kelas.export');
        Route::get('/kelas/{schoolClass}/siswa/{student}', [KelasController::class, 'showStudent'])->whereNumber('schoolClass')->whereNumber('student')->name('kelas.siswa.show');
        Route::get('/kelas/{schoolClass}/siswa/{student}/observasi/{jenis}', [ObservasiController::class, 'show'])->whereNumber('schoolClass')->whereNumber('student')->where('jenis', 'observasi|telaah')->name('kelas.observasi.show');
        Route::put('/kelas/{schoolClass}/siswa/{student}/observasi/{jenis}', [ObservasiController::class, 'update'])->whereNumber('schoolClass')->whereNumber('student')->where('jenis', 'observasi|telaah')->name('kelas.observasi.update');
        Route::post('/mindmap/{mindmap}/komentar', [KomentarController::class, 'store'])->whereNumber('mindmap')->name('komentar.store');
        Route::put('/komentar/{comment}', [KomentarController::class, 'update'])->whereNumber('comment')->name('komentar.update');
        Route::delete('/komentar/{comment}', [KomentarController::class, 'destroy'])->whereNumber('comment')->name('komentar.destroy');
        Route::get('/berbagi/mindmap/{mindmap}', [SharedMindmapController::class, 'showMindmap'])
            ->whereNumber('mindmap')
            ->name('shared.mindmap.show');
        Route::get('/berbagi/refleksi/{reflection}', [SharedMindmapController::class, 'showReflection'])
            ->whereNumber('reflection')
            ->name('shared.reflection.show');
    });

/* Area admin. */
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::view('/', 'dashboards.admin')->name('dashboard');
        Route::get('/rekap-sus', [AdminSusReportController::class, 'index'])->name('sus.index');
        Route::put('/rekap-sus/batas-waktu', [AdminSusReportController::class, 'updateDeadline'])->name('sus.deadline.update');
        Route::get('/rekap-sus.csv', [AdminSusReportController::class, 'export'])->name('sus.export');
    });

// Modul tiga latihan siswa.
require __DIR__.'/siswa-latihan.php';
