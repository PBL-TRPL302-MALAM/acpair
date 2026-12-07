<?php

use App\Http\Controllers\Admin\TeknisiVerifikasiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LayananController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PelangganController;
use App\Http\Controllers\Api\TeknisiController;
use App\Http\Controllers\Api\TemuanController;
use App\Http\Controllers\Api\UnitAcController;
use Illuminate\Support\Facades\Route;

Route::get('/layanan', [LayananController::class, 'index']);
Route::get('/notifications', [NotificationController::class, 'index']);

Route::prefix('auth')->group(function (): void {
    Route::post('/register/pelanggan', [AuthController::class, 'registerPelanggan']);
    Route::post('/register/teknisi', [AuthController::class, 'registerTeknisi']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/teknisi/status', [AuthController::class, 'checkTeknisiStatus']);
});

Route::prefix('pelanggan')->group(function (): void {
    Route::get('/{id}/profil', [PelangganController::class, 'showProfil'])
        ->whereNumber('id');
    Route::match(['put', 'patch', 'post'], '/{id}/profil', [PelangganController::class, 'updateProfil'])
        ->whereNumber('id');
    Route::post('/{id}/foto-profil', [PelangganController::class, 'uploadFotoProfil'])
        ->whereNumber('id');
    Route::post('/{id}/foto', [PelangganController::class, 'uploadFotoProfil'])
        ->whereNumber('id');
    Route::get('/{id}/foto-profil', [PelangganController::class, 'showFotoProfil'])
        ->whereNumber('id')
        ->name('api.pelanggan.foto-profil');
    Route::get('/{id}/foto', [PelangganController::class, 'showFotoProfil'])
        ->whereNumber('id');
    Route::get('/{id}/unit-ac', [UnitAcController::class, 'index'])
        ->whereNumber('id');
    Route::post('/{id}/unit-ac', [UnitAcController::class, 'store'])
        ->whereNumber('id');
    Route::get('/{id}/orders', [OrderController::class, 'indexByPelanggan'])
        ->whereNumber('id');
});

Route::prefix('orders')->group(function (): void {
    Route::get('/available', [OrderController::class, 'available']);
    Route::post('/', [OrderController::class, 'store']);
    Route::get('/{id}', [OrderController::class, 'show'])
        ->whereNumber('id');
    Route::get('/{id}/tracking', [OrderController::class, 'tracking'])
        ->whereNumber('id');
    Route::post('/{id}/terima', [OrderController::class, 'terima'])
        ->whereNumber('id');
    Route::patch('/{id}/status', [OrderController::class, 'updateStatus'])
        ->whereNumber('id');
    Route::get('/{id}/temuan', [TemuanController::class, 'index'])
        ->whereNumber('id');
    Route::post('/{id}/temuan', [TemuanController::class, 'store'])
        ->whereNumber('id');
    Route::post('/{id}/bayar', [OrderController::class, 'bayar'])
        ->whereNumber('id');
    Route::post('/{id}/rating', [OrderController::class, 'rating'])
        ->whereNumber('id');
});

Route::match(['patch', 'put', 'post'], '/temuan/{id}/respon', [TemuanController::class, 'respon'])
    ->whereNumber('id');

Route::prefix('teknisi')->group(function (): void {
    Route::post('/{id}/reapply', [TeknisiController::class, 'reapply'])
        ->whereNumber('id');
    Route::post('/{id}/dokumen', [TeknisiController::class, 'uploadDokumen'])
        ->whereNumber('id');
    Route::get('/{id}/dokumen/{index?}', [TeknisiVerifikasiController::class, 'dokumen'])
        ->whereNumber('id');
    Route::get('/{id}/status', [TeknisiController::class, 'status'])
        ->whereNumber('id');
    Route::get('/{id}/profil', [TeknisiController::class, 'showProfil'])
        ->whereNumber('id');
    Route::match(['put', 'patch', 'post'], '/{id}/profil', [TeknisiController::class, 'updateProfil'])
        ->whereNumber('id');
    Route::match(['patch', 'post'], '/{id}/pin', [TeknisiController::class, 'updatePin'])
        ->whereNumber('id');
    Route::post('/{id}/ubah-pin', [TeknisiController::class, 'updatePin'])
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
