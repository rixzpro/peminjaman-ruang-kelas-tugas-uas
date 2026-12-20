<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ManagerController;
use App\Http\Controllers\ScheduleImportController;
use Illuminate\Support\Facades\Route;

// Papan ketersediaan publik: tanpa akun, tanpa nama peminjam.
Route::get('/', [BoardController::class, 'index'])->name('board');
Route::get('/papan', [BoardController::class, 'index'])->name('board.alias');
Route::get('/ketersediaan', [BoardController::class, 'slots'])->name('ketersediaan');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'show'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login']);
});

Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/peminjaman', [BookingController::class, 'index'])->name('peminjaman.index');
    Route::post('/peminjaman', [BookingController::class, 'store'])->name('peminjaman.store');
    Route::post('/peminjaman/{booking}/batal', [BookingController::class, 'cancel'])->name('peminjaman.cancel');

    Route::get('/kelola', [ManagerController::class, 'index'])->name('kelola.index');
    Route::post('/kelola/{booking}/setujui', [ManagerController::class, 'approve'])->name('kelola.approve');
    Route::post('/kelola/{booking}/tolak', [ManagerController::class, 'reject'])->name('kelola.reject');

    Route::get('/impor-jadwal', [ScheduleImportController::class, 'index'])->name('impor.index');
    Route::post('/impor-jadwal', [ScheduleImportController::class, 'import'])->name('impor.store');
});