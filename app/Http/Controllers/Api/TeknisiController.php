<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TeknisiController extends Controller
{
    public function dashboard(int $id): JsonResponse
    {
        $teknisi = DB::table('teknisi')
            ->select(
                'id',
                'nama',
                'domisili_kota',
                'kompetensi',
                'status_ketersediaan',
                'rating_rata'
            )
            ->where('id', $id)
            ->first();

        if (! $teknisi) {
            return response()->json([
                'success' => false,
                'message' => 'Teknisi tidak ditemukan',
            ], 404);
        }

        $jumlahPesananMasuk = DB::table('orders')
            ->where('status', 'menunggu_teknisi')
            ->count();

        $jumlahProses = DB::table('orders')
            ->where('teknisi_id', $id)
            ->whereIn('status', ['diterima', 'menuju_lokasi', 'dikerjakan'])
            ->count();

        $jumlahSelesai = DB::table('orders')
            ->where('teknisi_id', $id)
            ->where('status', 'selesai')
            ->count();

        $orderColumns = [
            'orders.id',
            'orders.pelanggan_id',
            'orders.teknisi_id',
            'orders.unit_ac_id',
            'orders.layanan_id',
            'orders.lokasi_lat',
            'orders.lokasi_lng',
            'orders.alamat_detail',
            'orders.jadwal',
            'orders.status',
            'orders.metode_pembayaran',
            'orders.biaya_utama',
            'orders.biaya_tambahan_total',
            'orders.biaya_final',
            'orders.created_at',
            'pelanggan.nama as nama_pelanggan',
            'pelanggan.no_telepon as no_telepon_pelanggan',
            'layanan.nama_layanan',
            'layanan.harga as harga_layanan',
            'unit_ac.jenis_ac',
            'unit_ac.merek',
            'unit_ac.kapasitas_pk',
        ];

        $formatOrder = static function (object $order): object {
            $order->estimasi_biaya = (float) (
                $order->biaya_final
                ?? $order->biaya_utama
                ?? $order->harga_layanan
                ?? 0
            );

            $pembayaran = DB::table('pembayaran')
                ->select('id', 'status', 'transaction_id')
                ->where('order_id', $order->id)
                ->orderByDesc('id')
                ->first();

            $hasSettlement = $pembayaran && $pembayaran->status === 'settlement';
            if (! $hasSettlement) {
                $hasSettlement = DB::table('pembayaran')
                    ->where('order_id', $order->id)
                    ->where('status', 'settlement')
                    ->exists();
            }

            $order->status_pembayaran = $hasSettlement ? 'settlement' : 'belum_lunas';
            $order->transaction_id = $pembayaran?->transaction_id;

            $rating = DB::table('rating_ulasan')
                ->select('id', 'skor', 'ulasan', 'created_at')
                ->where('order_id', $order->id)
                ->first();

            $order->sudah_dinilai = (bool) $rating;
            $order->rating = $rating;

            return $order;
        };

        $pesananTersedia = DB::table('orders')
            ->join('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->join('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('unit_ac', 'orders.unit_ac_id', '=', 'unit_ac.id')
            ->select($orderColumns)
            ->where('orders.status', 'menunggu_teknisi')
            ->orderByDesc('orders.id')
            ->get()
            ->map($formatOrder);

        $pesananAktif = DB::table('orders')
            ->join('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->join('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('unit_ac', 'orders.unit_ac_id', '=', 'unit_ac.id')
            ->select($orderColumns)
            ->where('orders.teknisi_id', $id)
            ->whereIn('orders.status', ['diterima', 'menuju_lokasi', 'dikerjakan'])
            ->orderByDesc('orders.id')
            ->get()
            ->map($formatOrder);

        $riwayatPesanan = DB::table('orders')
            ->join('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->join('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('unit_ac', 'orders.unit_ac_id', '=', 'unit_ac.id')
            ->select($orderColumns)
            ->where('orders.teknisi_id', $id)
            ->whereIn('orders.status', ['selesai', 'dibatalkan'])
            ->orderByDesc('orders.id')
            ->get()
            ->map($formatOrder);

        return response()->json([
            'success' => true,
            'data' => [
                'teknisi' => $teknisi,
                'jumlah_pesanan_masuk' => $jumlahPesananMasuk,
                'jumlah_proses' => $jumlahProses,
                'jumlah_selesai' => $jumlahSelesai,
                'pesanan_tersedia' => $pesananTersedia,
                'pesanan_aktif' => $pesananAktif,
                'riwayat_pesanan' => $riwayatPesanan,
            ],
        ]);
    }

    public function orders(int $id): JsonResponse
    {
        $exists = DB::table('teknisi')->where('id', $id)->exists();
        if (! $exists) {
            return response()->json([
                'success' => false,
                'message' => 'Teknisi tidak ditemukan',
            ], 404);
        }

        $jumlahProses = DB::table('orders')
            ->where('teknisi_id', $id)
            ->whereIn('status', ['diterima', 'menuju_lokasi', 'dikerjakan'])
            ->count();

        $jumlahSelesai = DB::table('orders')
            ->where('teknisi_id', $id)
            ->where('status', 'selesai')
            ->count();

        $orderColumns = [
            'orders.id',
            'orders.pelanggan_id',
            'orders.teknisi_id',
            'orders.unit_ac_id',
            'orders.layanan_id',
            'orders.lokasi_lat',
            'orders.lokasi_lng',
            'orders.alamat_detail',
            'orders.jadwal',
            'orders.status',
            'orders.metode_pembayaran',
            'orders.biaya_utama',
            'orders.biaya_tambahan_total',
            'orders.biaya_final',
            'orders.created_at',
            'pelanggan.nama as nama_pelanggan',
            'pelanggan.no_telepon as no_telepon_pelanggan',
            'layanan.nama_layanan',
            'layanan.harga as harga_layanan',
            'unit_ac.jenis_ac',
            'unit_ac.merek',
            'unit_ac.kapasitas_pk',
        ];

        $formatOrder = static function (object $order): object {
            $order->estimasi_biaya = (float) ($order->biaya_final ?? $order->biaya_utama ?? $order->harga_layanan ?? 0);

            $pembayaran = DB::table('pembayaran')
                ->select('id', 'status', 'transaction_id')
                ->where('order_id', $order->id)
                ->orderByDesc('id')
                ->first();

            $hasSettlement = $pembayaran && $pembayaran->status === 'settlement';
            if (! $hasSettlement) {
                $hasSettlement = DB::table('pembayaran')
                    ->where('order_id', $order->id)
                    ->where('status', 'settlement')
                    ->exists();
            }

            $order->status_pembayaran = $hasSettlement ? 'settlement' : 'belum_lunas';
            $order->transaction_id = $pembayaran?->transaction_id;

            $rating = DB::table('rating_ulasan')
                ->select('id', 'skor', 'ulasan', 'created_at')
                ->where('order_id', $order->id)
                ->first();

            $order->sudah_dinilai = (bool) $rating;
            $order->rating = $rating;

            return $order;
        };

        $pesananAktif = DB::table('orders')
            ->join('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->join('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('unit_ac', 'orders.unit_ac_id', '=', 'unit_ac.id')
            ->select($orderColumns)
            ->where('orders.teknisi_id', $id)
            ->whereIn('orders.status', ['diterima', 'menuju_lokasi', 'dikerjakan'])
            ->orderByDesc('orders.id')
            ->get()
            ->map($formatOrder);

        $riwayatPesanan = DB::table('orders')
            ->join('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->join('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('unit_ac', 'orders.unit_ac_id', '=', 'unit_ac.id')
            ->select($orderColumns)
            ->where('orders.teknisi_id', $id)
            ->whereIn('orders.status', ['selesai', 'dibatalkan'])
            ->orderByDesc('orders.id')
            ->get()
            ->map($formatOrder);

        return response()->json([
            'success' => true,
            'data' => [
                'jumlah_proses' => $jumlahProses,
                'jumlah_selesai' => $jumlahSelesai,
                'pesanan_aktif' => $pesananAktif,
                'riwayat_pesanan' => $riwayatPesanan,
            ],
        ]);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status_ketersediaan' => ['required', 'in:online,offline'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $teknisi = DB::table('teknisi')
            ->select(
                'id',
                'no_telepon',
                'nama',
                'domisili_kota',
                'kompetensi',
                'dokumen_verifikasi',
                'status_verifikasi',
                'status_ketersediaan',
                'latitude',
                'longitude',
                'rating_rata',
                'created_at'
            )
            ->where('id', $id)
            ->first();

        if (! $teknisi) {
            return response()->json([
                'success' => false,
                'message' => 'Teknisi tidak ditemukan',
            ], 404);
        }

        $previousStatus = $teknisi->status_ketersediaan;

        $updateData = [
            'status_ketersediaan' => $validated['status_ketersediaan'],
        ];

        if (array_key_exists('latitude', $validated) && $validated['latitude'] !== null) {
            $updateData['latitude'] = (float) $validated['latitude'];
        }

        if (array_key_exists('longitude', $validated) && $validated['longitude'] !== null) {
            $updateData['longitude'] = (float) $validated['longitude'];
        }

        $coordInfo = isset($updateData['latitude'], $updateData['longitude'])
            ? " (koordinat: {$updateData['latitude']}, {$updateData['longitude']})"
            : '';

        DB::transaction(function () use ($id, $updateData, $previousStatus, $validated, $coordInfo): void {
            DB::table('teknisi')
                ->where('id', $id)
                ->update($updateData);

            DB::table('activity_log')->insert([
                'aktor_tipe' => 'teknisi',
                'aktor_id' => $id,
                'aksi' => 'update_status_ketersediaan',
                'keterangan' => "objek=teknisi#{$id}; hasil=berhasil; ket=Status ketersediaan diubah dari {$previousStatus} menjadi {$validated['status_ketersediaan']}{$coordInfo}",
                'created_at' => now(),
            ]);
        });

        $teknisi->status_ketersediaan = $validated['status_ketersediaan'];
        if (array_key_exists('latitude', $updateData)) {
            $teknisi->latitude = $updateData['latitude'];
        }
        if (array_key_exists('longitude', $updateData)) {
            $teknisi->longitude = $updateData['longitude'];
        }

        return response()->json([
            'success' => true,
            'message' => 'Status ketersediaan teknisi berhasil diperbarui',
            'data' => $teknisi,
        ]);
    }
}
