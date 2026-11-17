<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// 1. Allowed - Baca Layanan
Route::get('/test-layanan', function () {
    return DB::table('layanan')->get();
});

// 2. Allowed - Buat Order
Route::get('/test-order-insert', function () {
    $id = DB::table('orders')->insertGetId([
        'pelanggan_id' => 1,
        'layanan_id' => 1,
        'lokasi_lat' => 1.1189,
        'lokasi_lng' => 104.0041,
        'alamat_detail' => 'Tiban Sekupang Batam',
        'jadwal' => now(),
        'status' => 'menunggu_teknisi',
        'biaya_utama' => 150000.00,
        'created_at' => now()
    ]);
    return response()->json(['status' => 'success', 'order_id' => $id]);
});

// 3. Allowed - Update Status Order
Route::get('/test-order-update', function () {
    DB::table('orders')->where('id', 1)->update(['status' => 'diterima']);
    return response()->json(['status' => 'success', 'message' => 'Status pesanan berhasil diupdate']);
});

// 4. Forbidden - Coba Hapus Order (Error 1142)
Route::get('/test-order-delete', function () {
    return DB::table('orders')->where('id', 1)->delete();
});

// 5. Forbidden - Coba Drop Tabel (Error 1142)
Route::get('/test-table-drop', function () {
    return DB::statement('DROP TABLE tracking_log');
});

// 6. LUARAN 13: Transaksi Atomik Multi-Tabel (ACID)
Route::get('/test-transaksi', function () {
    DB::transaction(function () {
        // Langkah 1: Update status temuan tambahan
        DB::table('temuan_tambahan')->where('id', 1)->update([
            'status_approval' => 'disetujui'
        ]);

        // Langkah 2: Akumulasi kalkulasi biaya pesanan di tabel orders
        DB::table('orders')->where('id', 1)->update([
            'biaya_tambahan_total' => 150000.00,
            'biaya_final' => 300000.00
        ]);

        // Langkah 3: Catat log forensik ke activity_log secara bersamaan
        DB::table('activity_log')->insert([
            'aktor_tipe' => 'pelanggan',
            'aktor_id' => 1,
            'aksi' => 'temuan_disetujui',
            'keterangan' => 'objek=temuan#1; hasil=berhasil; ket=Persetujuan biaya perbaikan tambahan',
            'created_at' => now()
        ]);
    });

    return response()->json([
        'status' => 'success',
        'message' => 'Transaksi atomik ACID berhasil: status temuan diupdate, tagihan orders dihitung, dan audit log dicatat serentak.'
    ]);
});

// 7. LUARAN 15: Concurrent Access / Pessimistic Locking (Rebutan Order Teknisi)
Route::get('/test-terima-order/{teknisi_id}', function ($teknisi_id) {
    return DB::transaction(function () use ($teknisi_id) {
        // Mengunci baris pesanan secara eksklusif di level database
        $order = DB::table('orders')->where('id', 1)->lockForUpdate()->first();

        if (!$order) {
            return response()->json(['status' => 'error', 'message' => 'Pesanan tidak ditemukan'], 404);
        }

        // Validasi ketersediaan: Jika sudah diambil teknisi lain, tolak transaksi
        if ($order->status !== 'menunggu_teknisi') {
            return response()->json([
                'status' => 'rejected',
                'message' => "Order #1 sudah diambil oleh teknisi lain! (Status terkini: {$order->status})"
            ], 409);
        }

        // Teknisi tercepat mengunci dan memperbarui order
        DB::table('orders')->where('id', 1)->update([
            'teknisi_id' => $teknisi_id,
            'status' => 'diterima'
        ]);

        return response()->json([
            'status' => 'success',
            'message' => "Selamat, Teknisi ID {$teknisi_id} berhasil mengunci dan menerima Order #1!"
        ]);
    });
});

// 8. Rute Pembantu: Reset Data Uji (Agar bisa didemokan berulang kali saat rekaman)
Route::get('/test-reset-data', function () {
    DB::table('orders')->where('id', 1)->update([
        'teknisi_id' => null,
        'status' => 'menunggu_teknisi',
        'biaya_tambahan_total' => 0.00,
        'biaya_final' => 150000.00
    ]);
    DB::table('temuan_tambahan')->where('id', 1)->update([
        'status_approval' => 'menunggu'
    ]);
    return response()->json(['status' => 'success', 'message' => 'Data berhasil direset ke status awal.']);
});