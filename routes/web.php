<?php

use App\Http\Controllers\Admin\TeknisiVerifikasiController;
use Illuminate\Support\Facades\Route;

// Arahkan halaman utama langsung ke panel verifikasi teknisi
Route::redirect('/', '/admin/teknisi');

// Web Admin: Verifikasi Teknisi
Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/teknisi', [TeknisiVerifikasiController::class, 'index'])
        ->name('teknisi.index');
    Route::post('/teknisi/{id}/verifikasi', [TeknisiVerifikasiController::class, 'verifikasi'])
        ->whereNumber('id')
        ->name('teknisi.verifikasi');
});