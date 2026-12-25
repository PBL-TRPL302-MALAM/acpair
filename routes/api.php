<?php

use App\Http\Controllers\Admin\TeknisiVerifikasiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LayananController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PelangganController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\TeknisiController;
use App\Http\Controllers\Api\TemuanController;
use App\Http\Controllers\Api\UnitAcController;
use App\Http\Middleware\ApiTokenAuthMiddleware;
use Illuminate\Support\Facades\Route;

// Endpoint Publik (katalog, pengaturan publik & autentikasi)
Route::get('/layanan', [LayananController::class, 'index']);
Route::get('/settings/qris', [SettingController::class, 'qris']);
Route::get('/settings/qris/image', [SettingController::class, 'qrisImage']);

Route::prefix('auth')->group(function (): void {
    Route::post('/otp/send', [AuthController::class, 'sendOtp'])
        ->middleware('throttle:15,1');
    Route::post('/otp/verify', [AuthController::class, 'verifyOtp'])
        ->middleware('throttle:15,1');
    Route::post('/reset-pin', [AuthController::class, 'resetPin'])
        ->middleware('throttle:5,1');
    Route::post('/pin/reset', [AuthController::class, 'resetPin'])
        ->middleware('throttle:5,1');
    Route::post('/register/pelanggan', [AuthController::class, 'registerPelanggan']);
    Route::post('/register/teknisi', [AuthController::class, 'registerTeknisi']);
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');
    Route::post('/logout', [AuthController::class, 'logout'])
        ->middleware(ApiTokenAuthMiddleware::class);
    Route::post('/teknisi/status', [AuthController::class, 'checkTeknisiStatus'])
        ->middleware('throttle:10,1');
});

// Endpoint onboarding teknisi sebelum disetujui (belum memiliki token aktif)
Route::prefix('teknisi')->group(function (): void {
    Route::post('/{id}/reapply', [TeknisiController::class, 'reapply'])
        ->middleware('throttle:5,1')
        ->whereNumber('id');
    Route::get('/{id}/status', [TeknisiController::class, 'status'])
        ->middleware('throttle:15,1')
        ->whereNumber('id');
});

// Foto profil pelanggan (diamankan oleh signed URL HMAC, Bearer token, atau session Admin di dalam controller)
Route::get('/pelanggan/{id}/foto-profil', [PelangganController::class, 'showFotoProfil'])
    ->whereNumber('id')
    ->name('api.pelanggan.foto-profil');
Route::get('/pelanggan/{id}/foto', [PelangganController::class, 'showFotoProfil'])
    ->whereNumber('id');

// Endpoint API Terproteksi Bearer Token
Route::middleware(ApiTokenAuthMiddleware::class)->group(function (): void {
    Route::get('/notifications', [NotificationController::class, 'index']);

    Route::prefix('pelanggan')->group(function (): void {
        Route::middleware(ApiTokenAuthMiddleware::class.':pelanggan')->group(function (): void {
            Route::get('/{id}/profil', [PelangganController::class, 'showProfil'])
                ->whereNumber('id');
            Route::match(['put', 'patch', 'post'], '/{id}/profil', [PelangganController::class, 'updateProfil'])
                ->whereNumber('id');
            Route::post('/{id}/foto-profil', [PelangganController::class, 'uploadFotoProfil'])
                ->whereNumber('id');
            Route::post('/{id}/foto', [PelangganController::class, 'uploadFotoProfil'])
                ->whereNumber('id');
            Route::get('/{id}/unit-ac', [UnitAcController::class, 'index'])
                ->whereNumber('id');
            Route::post('/{id}/unit-ac', [UnitAcController::class, 'store'])
                ->whereNumber('id');
            Route::get('/{id}/orders', [OrderController::class, 'indexByPelanggan'])
                ->whereNumber('id');
        });
    });

    Route::prefix('orders')->group(function (): void {
        Route::get('/available', [OrderController::class, 'available'])
            ->middleware(ApiTokenAuthMiddleware::class.':teknisi');
        Route::post('/', [OrderController::class, 'store'])
            ->middleware(ApiTokenAuthMiddleware::class.':pelanggan');
        Route::get('/{id}', [OrderController::class, 'show'])
            ->whereNumber('id');
        Route::get('/{id}/tracking', [OrderController::class, 'tracking'])
            ->whereNumber('id');
        Route::post('/{id}/terima', [OrderController::class, 'terima'])
            ->middleware(ApiTokenAuthMiddleware::class.':teknisi')
            ->whereNumber('id');
        Route::patch('/{id}/status', [OrderController::class, 'updateStatus'])
            ->whereNumber('id');
        Route::get('/{id}/temuan', [TemuanController::class, 'index'])
            ->whereNumber('id');
        Route::post('/{id}/temuan', [TemuanController::class, 'store'])
            ->middleware(ApiTokenAuthMiddleware::class.':teknisi')
            ->whereNumber('id');
        Route::post('/{id}/bayar', [OrderController::class, 'bayar'])
            ->whereNumber('id');
        Route::post('/{id}/rating', [OrderController::class, 'rating'])
            ->middleware(ApiTokenAuthMiddleware::class.':pelanggan')
            ->whereNumber('id');
    });

    Route::match(['patch', 'put', 'post'], '/temuan/{id}/respon', [TemuanController::class, 'respon'])
        ->middleware(ApiTokenAuthMiddleware::class.':pelanggan')
        ->whereNumber('id');

    Route::prefix('teknisi')
        ->middleware(ApiTokenAuthMiddleware::class.':teknisi')
        ->group(function (): void {
            Route::post('/{id}/dokumen', [TeknisiController::class, 'uploadDokumen'])
                ->whereNumber('id');
            Route::get('/{id}/dokumen/{index?}', [TeknisiVerifikasiController::class, 'dokumen'])
                ->whereNumber('id');
            Route::get('/{id}/profil', [TeknisiController::class, 'showProfil'])
                ->whereNumber('id');
            Route::match(['put', 'patch', 'post'], '/{id}/profil', [TeknisiController::class, 'updateProfil'])
                ->whereNumber('id');
            Route::match(['patch', 'post'], '/{id}/pin', [TeknisiController::class, 'updatePin'])
                ->middleware('throttle:5,1')
                ->whereNumber('id');
            Route::post('/{id}/ubah-pin', [TeknisiController::class, 'updatePin'])
                ->middleware('throttle:5,1')
                ->whereNumber('id');
            Route::get('/{id}/dashboard', [TeknisiController::class, 'dashboard'])
                ->whereNumber('id');
            Route::get('/{id}/orders', [TeknisiController::class, 'orders'])
                ->whereNumber('id');
            Route::get('/{id}/riwayat', [TeknisiController::class, 'riwayat'])
                ->whereNumber('id');
            Route::get('/{id}/rating', [TeknisiController::class, 'rating'])
                ->whereNumber('id');
            Route::patch('/{id}/status', [TeknisiController::class, 'updateStatus'])
                ->whereNumber('id');
        });
});
