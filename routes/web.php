<?php

use App\Http\Controllers\Admin\KelolaPermintaanController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Editor\TugasController;
use App\Http\Controllers\KalenderController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PermintaanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RepositoriController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    // Pengaturan akun sendiri — terbuka untuk semua peran, termasuk pimpinan.
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Kalender konten bersifat baca-saja (hanya GET), jadi aman dibuka untuk
    // semua peran yang login — termasuk pimpinan.
    Route::prefix('kalender')->name('kalender.')->group(function () {
        Route::get('/', [KalenderController::class, 'index'])->name('index');
    });
});

// Modul pengajuan permintaan — hanya untuk peran yang memang mengajukan desain:
//   - pemohon : pengguna layanan
//   - admin   : Ketua Tim Humas, juga pegawai yang bisa mengajukan untuk timnya
// Editor dan pimpinan sengaja TIDAK disertakan: editor mengerjakan pesanan
// lewat halaman Tugas Desain Saya, sedangkan pimpinan murni memantau.
Route::middleware(['auth', 'role:pemohon,admin'])->group(function () {
    Route::resource('permintaan', PermintaanController::class)->only(['index', 'create', 'store', 'show']);
    Route::patch('permintaan/{permintaan}/setujui', [PermintaanController::class, 'setujui'])->name('permintaan.setujui');
    Route::post('permintaan/{permintaan}/revisi', [PermintaanController::class, 'mintaRevisi'])->name('permintaan.revisi');
});

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('kelola-permintaan', [KelolaPermintaanController::class, 'index'])->name('kelola.index');
        Route::put('kelola-permintaan/{permintaan}', [KelolaPermintaanController::class, 'update'])->name('kelola.update');

        Route::get('pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
        Route::patch('pengguna/{user}', [PenggunaController::class, 'update'])->name('pengguna.update');
        Route::patch('pengguna/{user}/password', [PenggunaController::class, 'gantiPassword'])->name('pengguna.password');
    });

Route::middleware(['auth', 'role:editor'])
    ->prefix('editor')
    ->name('editor.')
    ->group(function () {
        Route::get('tugas', [TugasController::class, 'index'])->name('tugas.index');
        Route::get('tugas/{permintaan}', [TugasController::class, 'show'])->name('tugas.show');
        Route::post('tugas/{permintaan}/hasil', [TugasController::class, 'uploadHasil'])->name('tugas.upload');
    });

Route::middleware(['auth', 'role:admin,pimpinan'])
    ->group(function () {
        Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');
    });

Route::middleware(['auth', 'role:admin,editor'])
    ->prefix('repositori')
    ->name('repositori.')
    ->group(function () {
        Route::get('/', [RepositoriController::class, 'index'])->name('index');
        Route::post('/', [RepositoriController::class, 'store'])->name('store');
        Route::delete('{aset}', [RepositoriController::class, 'destroy'])->name('destroy');
    });

require __DIR__.'/auth.php';
