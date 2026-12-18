<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KegiatanController;
use App\Http\Controllers\PembayaranKegiatanController;
use App\Http\Controllers\PembayaranSppController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\TabunganController;
use App\Http\Controllers\TagihanSppController;
use App\Http\Controllers\StatusPembayaranController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1') // maksimal 5 percobaan per menit
        ->name('login.proses');
});

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Data Siswa
    Route::patch('/siswa/{siswa}/nonaktifkan', [SiswaController::class, 'nonaktifkan'])->name('siswa.nonaktifkan');
    Route::resource('siswa', SiswaController::class);

    // Pembayaran SPP
    Route::get('/spp', [PembayaranSppController::class, 'index'])->name('spp.index');
    Route::get('/spp/bayar', [PembayaranSppController::class, 'create'])->name('spp.create');
    Route::post('/spp', [PembayaranSppController::class, 'store'])->name('spp.store');
    Route::patch('/spp/{pembayaranSpp}/batal', [PembayaranSppController::class, 'batal'])->name('spp.batal');
    Route::get('/spp/tagihan/buat', [TagihanSppController::class, 'create'])->name('spp.tagihan.create');
    Route::post('/spp/tagihan', [TagihanSppController::class, 'store'])->name('spp.tagihan.store');

    // Tabungan
    Route::get('/tabungan', [TabunganController::class, 'index'])->name('tabungan.index');
    Route::get('/tabungan/{siswa}', [TabunganController::class, 'show'])->name('tabungan.show');
    Route::get('/tabungan/{siswa}/setoran', [TabunganController::class, 'createSetoran'])->name('tabungan.setoran.create');
    Route::post('/tabungan/{siswa}/setoran', [TabunganController::class, 'storeSetoran'])->name('tabungan.setoran.store');
    Route::post('/tabungan/transaksi/{transaksi}/koreksi', [TabunganController::class, 'koreksi'])->name('tabungan.koreksi');

    // Pembayaran Pertandingan dan Ujian: kode sama, dibedakan oleh awalan URL (/pertandingan, /ujian)
    foreach (['pertandingan', 'ujian'] as $slug) {
        Route::prefix($slug)->name($slug.'.')->group(function () {
            Route::get('/', [PembayaranKegiatanController::class, 'index'])->name('index');
            Route::get('/bayar', [PembayaranKegiatanController::class, 'create'])->name('create');
            Route::post('/', [PembayaranKegiatanController::class, 'store'])->name('store');
            Route::patch('/pembayaran/{pembayaranKegiatan}/batal', [PembayaranKegiatanController::class, 'batal'])->name('batal');

            Route::get('/kegiatan/buat', [KegiatanController::class, 'create'])->name('kegiatan.create');
            Route::post('/kegiatan', [KegiatanController::class, 'store'])->name('kegiatan.store');
            Route::get('/kegiatan/{kegiatan}/ubah', [KegiatanController::class, 'edit'])->name('kegiatan.edit');
            Route::put('/kegiatan/{kegiatan}', [KegiatanController::class, 'update'])->name('kegiatan.update');
            Route::delete('/kegiatan/{kegiatan}', [KegiatanController::class, 'destroy'])->name('kegiatan.destroy');
        });
    }

    // Status Pembayaran
    Route::get('/status-pembayaran', [StatusPembayaranController::class, 'index'])->name('status.index');
});