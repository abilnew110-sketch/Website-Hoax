<?php

use App\Http\Controllers\AdminLaporanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuktiController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KasusController;
use App\Http\Controllers\KomentarController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PenggunaController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/cek', [HomeController::class, 'cek'])
    ->middleware('throttle:10,1')->name('cek');

// Masuk / daftar / keluar
// Nama route 'login' dipakai Laravel untuk mengalihkan tamu yang belum login.
Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.proses');
Route::get('/daftar', [AuthController::class, 'showDaftar'])->name('daftar');
Route::post('/daftar', [AuthController::class, 'daftar'])->name('daftar.proses');
// Lupa password
Route::get('/lupa-password', [PasswordResetController::class, 'showLupa'])->name('password.request');
Route::post('/lupa-password', [PasswordResetController::class, 'kirimLink'])
    ->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-password/{peran}/{token}', [PasswordResetController::class, 'showReset'])
    ->whereIn('peran', ['admin', 'pengguna'])->name('password.reset');
Route::post('/reset-password/{peran}', [PasswordResetController::class, 'reset'])
    ->whereIn('peran', ['admin', 'pengguna'])->middleware('throttle:5,1')->name('password.update');

Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

// Halaman per peran
Route::middleware('auth:admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminLaporanController::class, 'index'])->name('dashboard');
    Route::get('/laporan/{laporan}', [AdminLaporanController::class, 'show'])->name('laporan.show');
    Route::put('/laporan/{laporan}', [AdminLaporanController::class, 'update'])->name('laporan.update');
    Route::post('/laporan/{laporan}/nilai-isi', [AdminLaporanController::class, 'nilaiIsi'])
        ->middleware('throttle:10,1')->name('laporan.isi');
});
Route::get('/dashboard', [PenggunaController::class, 'index'])
    ->middleware('auth:pengguna')->name('pengguna.dashboard');

// Pengaturan akun (admin maupun pengguna)
Route::middleware('auth:admin,pengguna')->prefix('pengaturan')->group(function () {
    Route::get('/', [PengaturanController::class, 'index'])->name('pengaturan');
    Route::put('/profil', [PengaturanController::class, 'updateProfil'])->name('pengaturan.profil');
    Route::put('/password', [PengaturanController::class, 'updatePassword'])
        ->middleware('throttle:5,1')->name('pengaturan.password');
    Route::delete('/akun', [PengaturanController::class, 'hapusAkun'])
        ->middleware('throttle:5,1')->name('pengaturan.hapus');
});

// Kasus dan diskusi dapat dibaca publik.
Route::get('/kasus', [KasusController::class, 'index'])->name('kasus.index');
Route::get('/kasus/{laporan}', [KasusController::class, 'show'])->name('kasus.show');
Route::get('/bukti/{bukti}', [BuktiController::class, 'tampil'])->name('bukti.tampil');

// Hanya akun terdaftar (pengguna atau admin) yang dapat mengubah diskusi.
Route::middleware('auth:pengguna,admin')->group(function () {
    Route::post('/kasus/{laporan}/komentar', [KomentarController::class, 'store'])
        ->middleware('throttle:10,1')->name('komentar.store');
    Route::post('/komentar/{komentar}/suka', [KomentarController::class, 'toggleLike'])
        ->name('komentar.like');
    Route::delete('/komentar/{komentar}', [KomentarController::class, 'destroy'])->name('komentar.destroy');
});
