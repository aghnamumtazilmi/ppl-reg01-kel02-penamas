<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - PENAMAS (Base Layout & Navigation)
|--------------------------------------------------------------------------
| Template dasar antarmuka, autentikasi sesi, dan navigasi modul.
|*/

// Autentikasi Pengguna (Login & Logout)
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Halaman Utama / Root Redirect
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('penamas.dashboard')
        : redirect()->route('login');
});

// Seluruh Menu Aplikasi (Dilindungi Autentikasi)
Route::middleware('auth')->group(function () {
    // 1. Dashboard (F-05 - PIC: Edwin Salman Hakim)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('penamas.dashboard');
    Route::get('/ringkasan', [DashboardController::class, 'index'])->name('dashboard');

    // 2. Pengguna (Placeholder - siap diisi PIC Kelola Pengguna)
    Route::get('/pengguna', fn() => view('pengguna.index'))->name('penamas.pengguna.index');

    // 3. Data Penerima (Placeholder - siap diisi PIC Penerima)
    Route::get('/penerima', fn() => view('penerima.index'))->name('penamas.penerima.index');

    // 4. Paket Bantuan (Placeholder - siap diisi PIC Paket Bantuan)
    Route::get('/paket-bantuan', fn() => view('paket-bantuan.index'))->name('penamas.paket-bantuan.index');

    // 5. Stok Bantuan (Placeholder - siap diisi PIC Stok Bantuan)
    Route::get('/stok', fn() => view('stok.index'))->name('penamas.stok.index');

    // 6. Riwayat Mutasi Stok (Placeholder - siap diisi PIC Riwayat Mutasi)
    Route::get('/stok/mutasi', fn() => view('stok.mutasi'))->name('penamas.stok.mutasi');

    // 7. Rencana Distribusi (Placeholder - siap diisi PIC Rencana Distribusi)
    Route::get('/distribusi', fn() => view('distribusi.index'))->name('penamas.distribusi.index');

    // 8. Penyaluran Bantuan (Placeholder - siap diisi PIC Penyaluran)
    Route::get('/penyaluran', fn() => view('penyaluran.index'))->name('penamas.penyaluran.index');

    // 9. Laporan (F-11 - PIC: Edwin Salman Hakim)
    Route::get('/laporan', [LaporanController::class, 'index'])->name('penamas.laporan.index');
});
