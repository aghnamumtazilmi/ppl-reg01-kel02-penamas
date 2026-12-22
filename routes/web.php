<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DistribusiController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PemantauanDistribusiController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PenerimaController;
use App\Http\Controllers\PenyaluranController;
use App\Http\Controllers\PaketBantuanController;
use App\Http\Controllers\StokBantuanController;
use App\Http\Controllers\StokMutasiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - PENAMAS (Sprint 1 Integration)
|--------------------------------------------------------------------------
| Template antarmuka terpadu Kravio UI, autentikasi sesi, dan integrasi
| seluruh modul anggota kelompok Sprint 1.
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

    // 1. Dashboard (PIC: Edwin Salman Hakim)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('penamas.dashboard');
    Route::get('/ringkasan', [DashboardController::class, 'index'])->name('dashboard');

    // 2. Resource route utama fitur Kelola Pengguna (F-01 - PIC: Riyan Saefuloh)
    Route::resource('users', UserController::class);
    Route::get('/pengguna', [UserController::class, 'index'])->name('penamas.pengguna.index');
    Route::get('/pengguna/create', [UserController::class, 'create'])->name('penamas.pengguna.create');
    Route::post('/pengguna', [UserController::class, 'store'])->name('penamas.pengguna.store');
    Route::get('/pengguna/{user}', [UserController::class, 'show'])->name('penamas.pengguna.show');
    Route::get('/pengguna/{user}/edit', [UserController::class, 'edit'])->name('penamas.pengguna.edit');
    Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('penamas.pengguna.update');
    Route::delete('/pengguna/{user}', [UserController::class, 'destroy'])->name('penamas.pengguna.destroy');

    // 3. Resource route Data Penerima Bantuan (F-02: PBI-004, PBI-005, PBI-006 - PIC: Zaki)
    Route::get('/penerima', [PenerimaController::class, 'index'])->name('penamas.penerima.index');
    Route::get('/data-penerima', fn() => redirect()->route('penamas.penerima.index'));
    Route::get('/penerima-index', [PenerimaController::class, 'index'])->name('penerima.index');
    Route::get('/penerima/import', [PenerimaController::class, 'importForm'])->name('penamas.penerima.import.form');
    Route::get('/penerima/import/template', [PenerimaController::class, 'downloadTemplate'])->name('penamas.penerima.import.template');
    Route::post('/penerima/import', [PenerimaController::class, 'import'])->name('penamas.penerima.import');
    Route::resource('penerima', PenerimaController::class)->except(['index']);

    // 4. Resource route Paket Bantuan (F-03 - PIC: Isaf Khiyar Musyaffa)
    Route::resource('paket-bantuan', PaketBantuanController::class)->names([
        'index' => 'penamas.paket-bantuan.index',
        'create' => 'penamas.paket-bantuan.create',
        'store' => 'penamas.paket-bantuan.store',
        'show' => 'penamas.paket-bantuan.show',
        'edit' => 'penamas.paket-bantuan.edit',
        'update' => 'penamas.paket-bantuan.update',
        'destroy' => 'penamas.paket-bantuan.destroy',
    ]);
    Route::resource('paket', PaketBantuanController::class);

    // 5. Stok Bantuan (F-04: Kelola Stok Barang di Gudang - Aghna Mumtaz Ilmi)
    Route::get('/stok', [StokBantuanController::class, 'index'])->name('penamas.stok.index');
    Route::get('/stok/create', [StokBantuanController::class, 'create'])->name('penamas.stok.create');
    Route::post('/stok', [StokBantuanController::class, 'store'])->name('penamas.stok.store');
    Route::delete('/stok/{id}', [StokBantuanController::class, 'destroy'])->name('penamas.stok.destroy');

    // Aliases kompatibilitas rute stok
    Route::get('/stok-bantuan', fn() => redirect()->route('penamas.stok.index'));
    Route::get('/stok/daftar', fn() => redirect()->route('penamas.stok.index'));
    Route::get('/stok/tambah', fn() => redirect()->route('penamas.stok.create'));
    Route::get('/stok-legacy', [StokBantuanController::class, 'index'])->name('stok.index');
    Route::get('/stok-legacy/create', [StokBantuanController::class, 'create'])->name('stok.create');
    Route::post('/stok-legacy', [StokBantuanController::class, 'store'])->name('stok.store');
    Route::delete('/stok-legacy/{id}', [StokBantuanController::class, 'destroy'])->name('stok.destroy');

    // 6. Riwayat Mutasi Stok (F-05 / F-06 - PIC: Helmi Arif Zulfikar)
    Route::get('/stok/mutasi', [StokMutasiController::class, 'index'])->name('penamas.stok.mutasi');
    Route::get('/stok-mutasi', [StokMutasiController::class, 'index'])->name('stok-mutasi.index');
    Route::get('/stok/mutasi/masuk', [StokMutasiController::class, 'create'])->name('stok-mutasi.create');
    Route::post('/stok/mutasi/masuk', [StokMutasiController::class, 'store'])->name('stok-mutasi.store');
    Route::get('/stok/mutasi/keluar', [StokMutasiController::class, 'createKeluar'])->name('stok-mutasi.create-keluar');
    Route::post('/stok/mutasi/keluar', [StokMutasiController::class, 'storeKeluar'])->name('stok-mutasi.store-keluar');

    // 7. Rencana Distribusi & Alur Pengajuan/Persetujuan (F-07 & F-08)
    Route::get('/distribusi', [DistribusiController::class, 'index'])->name('penamas.distribusi.index');
    Route::get('/distribusi/create', [DistribusiController::class, 'create'])->name('penamas.distribusi.create');
    Route::post('/distribusi', [DistribusiController::class, 'store'])->name('penamas.distribusi.store');
    Route::get('/distribusi/{distribusi}', [DistribusiController::class, 'show'])->name('penamas.distribusi.show');
    Route::delete('/distribusi/{distribusi}', [DistribusiController::class, 'destroy'])->name('penamas.distribusi.destroy');
    Route::post('/distribusi/{distribusi}/ajukan', [DistribusiController::class, 'ajukan'])->name('penamas.distribusi.ajukan');
    Route::post('/distribusi/{distribusi}/setujui', [DistribusiController::class, 'setujui'])->name('penamas.distribusi.setujui');
    Route::post('/distribusi/{distribusi}/tolak', [DistribusiController::class, 'tolak'])->name('penamas.distribusi.tolak');
    Route::post('/distribusi/{distribusi}/ajukan-kembali', [DistribusiController::class, 'ajukanKembali'])->name('penamas.distribusi.ajukan-kembali');

    // 8. Penyaluran Bantuan & Bukti Serah Terima (F-09 - PIC: Nayaka)
    Route::get('/penyaluran', [PenyaluranController::class, 'index'])->name('penamas.penyaluran.index');
    Route::get('/penyaluran-index', [PenyaluranController::class, 'index'])->name('penyaluran.index');
    Route::get('/penyaluran/{distribusi}', [PenyaluranController::class, 'show'])->name('penyaluran.show');
    Route::post('/penyaluran/{distribusi}/realisasi', [PenyaluranController::class, 'storeRealisasi'])->name('penyaluran.realisasi.store');
    Route::post('/penyaluran/{distribusi}/upload-foto', [PenyaluranController::class, 'uploadFoto'])->name('penyaluran.foto.upload');
    Route::delete('/penyaluran/{distribusi}/hapus-foto', [PenyaluranController::class, 'deleteFoto'])->name('penyaluran.foto.delete');

    // 8b. Pemantauan Status & Detail Penyaluran (F-12 / PBI-034, PBI-035, PBI-036 - PIC: Helmi Arif Zulfikar)
    Route::get('/pemantauan-distribusi', [PemantauanDistribusiController::class, 'index'])->name('penamas.pemantauan-distribusi.index');
    Route::get('/pemantauan-distribusi/{distribusi}', [PemantauanDistribusiController::class, 'show'])->name('penamas.pemantauan-distribusi.show');
    Route::delete('/pemantauan-distribusi/{distribusi}', [PemantauanDistribusiController::class, 'destroy'])->name('penamas.pemantauan-distribusi.destroy');

    // 9. Laporan (F-11 - PIC: Edwin Salman Hakim)
    Route::get('/laporan', [LaporanController::class, 'index'])->name('penamas.laporan.index');
});
