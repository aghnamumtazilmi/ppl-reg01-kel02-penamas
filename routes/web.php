<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PenyaluranController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - PENAMAS (Base Layout & Navigation)
|--------------------------------------------------------------------------
| Template dasar antarmuka, autentikasi sesi, dan placeholder navigasi
| untuk seluruh modul anggota kelompok.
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
    // 1. Dashboard
    Route::get('/dashboard', fn() => view('dashboard'))->name('penamas.dashboard');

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

    // 8. Penyaluran Bantuan & Sinkronisasi Stok Otomatis (F-09 & F-10)
    Route::get('/penyaluran', [PenyaluranController::class, 'index'])->name('penamas.penyaluran.index');
    Route::get('/penyaluran/{distribusi}', [PenyaluranController::class, 'show'])->name('penamas.penyaluran.show');
    Route::post('/penyaluran/{distribusi}', [PenyaluranController::class, 'store'])->name('penamas.penyaluran.store');

    // 9. Laporan (Placeholder - siap diisi PIC Laporan)
    Route::get('/laporan', fn() => view('laporan.index'))->name('penamas.laporan.index');
});
