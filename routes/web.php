<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminPortalController;
use App\Http\Controllers\Admin\QrisSettingController;
use App\Http\Controllers\Admin\TeknisiVerifikasiController;
use App\Http\Controllers\Api\PelangganController;
use App\Http\Controllers\LandingController;
use App\Http\Middleware\AdminAuthMiddleware;
use Illuminate\Support\Facades\Route;

// Arahkan halaman utama ke landing page publik AcPair
Route::redirect('/', '/acpair');
Route::get('/acpair', [LandingController::class, 'index'])->name('landing');

Route::prefix('admin')->name('admin.')->group(function (): void {
    // Rute Autentikasi Admin (Publik)
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.submit');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

    // Seluruh rute portal Admin (termasuk berkas privat) dilindungi oleh session middleware AdminAuthMiddleware
    Route::middleware(AdminAuthMiddleware::class)->group(function (): void {
        Route::get('/teknisi/{id}/dokumen/{index?}', [TeknisiVerifikasiController::class, 'dokumen'])
            ->whereNumber('id')
            ->name('teknisi.dokumen');
        Route::get('/teknisi/{id}/verifikasi-berkas/{jenis}', [TeknisiVerifikasiController::class, 'berkasVerifikasi'])
            ->whereNumber('id')
            ->whereIn('jenis', ['foto_kamera_depan', 'ktp', 'sertifikat'])
            ->name('teknisi.verifikasi-berkas');
        Route::get('/pelanggan/{id}/foto-profil', [PelangganController::class, 'showFotoProfil'])
            ->whereNumber('id')
            ->name('pelanggan.foto-profil');

        Route::get('/dashboard', [AdminPortalController::class, 'dashboard'])
            ->name('dashboard');

        // Profil & Keamanan Admin
        Route::get('/profil', [AdminAuthController::class, 'showProfile'])
            ->name('profile');
        Route::put('/profil/password', [AdminAuthController::class, 'updatePassword'])
            ->name('profile.password');

        // Manajemen Teknisi & Detail Verifikasi
        Route::get('/teknisi', [TeknisiVerifikasiController::class, 'index'])
            ->name('teknisi.index');
        Route::get('/teknisi/{id}', [TeknisiVerifikasiController::class, 'show'])
            ->whereNumber('id')
            ->name('teknisi.show');
        Route::post('/teknisi/{id}/verifikasi', [TeknisiVerifikasiController::class, 'verifikasi'])
            ->whereNumber('id')
            ->name('teknisi.verifikasi');
        Route::post('/teknisi/{id}/toggle-akun', [TeknisiVerifikasiController::class, 'toggleAkun'])
            ->whereNumber('id')
            ->name('teknisi.toggleAkun');

        // Manajemen Pelanggan (F021)
        Route::get('/pelanggan', [AdminPortalController::class, 'pelanggan'])
            ->name('pelanggan.index');

        // Manajemen Pesanan & Detail Pesanan
        Route::get('/pesanan', [AdminPortalController::class, 'pesanan'])
            ->name('pesanan.index');
        Route::get('/pesanan/{id}', [AdminPortalController::class, 'pesananShow'])
            ->whereNumber('id')
            ->name('pesanan.show');

        // Manajemen Layanan & Harga (tanpa DELETE)
        Route::get('/layanan', [AdminPortalController::class, 'layanan'])
            ->name('layanan.index');
        Route::post('/layanan', [AdminPortalController::class, 'storeLayanan'])
            ->name('layanan.store');
        Route::put('/layanan/{id}', [AdminPortalController::class, 'updateLayanan'])
            ->whereNumber('id')
            ->name('layanan.update');

        // Transaksi Pembayaran (F024) & Laporan Kinerja Teknisi (F025)
        Route::get('/transaksi', [AdminPortalController::class, 'transaksi'])
            ->name('transaksi.index');
        Route::get('/transaksi/{id}', [AdminPortalController::class, 'transaksiShow'])
            ->whereNumber('id')
            ->name('transaksi.show');
        Route::get('/transaksi/{id}/bukti', [AdminPortalController::class, 'transaksiBukti'])
            ->whereNumber('id')
            ->name('transaksi.bukti');
        Route::get('/laporan', [AdminPortalController::class, 'laporan'])
            ->name('laporan.index');

        // Pengaturan QRIS Dinamis
        Route::get('/pengaturan-qris', [QrisSettingController::class, 'index'])
            ->name('qris.index');
        Route::get('/pengaturan-qris/gambar', [QrisSettingController::class, 'image'])
            ->name('qris.image');
        Route::post('/pengaturan-qris', [QrisSettingController::class, 'update'])
            ->name('qris.update');
        Route::delete('/pengaturan-qris', [QrisSettingController::class, 'destroy'])
            ->name('qris.destroy');
    });
});
