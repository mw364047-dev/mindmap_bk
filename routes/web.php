<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
});
// Route autentikasi Breeze.
require __DIR__.'/auth.php';

// Route autentikasi dan area peran Mind Map BK.
require __DIR__.'/mindmap-bk.php';
// Route pratinjau pustaka komponen (khusus lingkungan local).
if (app()->environment('local')) {
    Route::view('/gaya', 'gaya')->name('gaya');
}

// CRUD akun, kelas, impor CSV, dan penggantian password sementara.
require __DIR__.'/admin.php';

// Modul pengelolaan konten admin Mind Map BK.
require __DIR__.'/admin-content.php';

// Fitur guru: pengelolaan topik dan soal latihan.
require __DIR__.'/guru-practice.php';

// Kanvas mind map siswa dan endpoint penyimpanan JSON.
require __DIR__.'/siswa-mindmap.php';

// Refleksi, ringkasan, izin berbagi, dan ekspor hasil belajar.
require __DIR__.'/siswa-refleksi.php';
