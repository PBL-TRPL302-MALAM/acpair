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

        $teknisiRatingRata = (float) ($teknisi->rating_rata ?? 0.0);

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
            'pelanggan.foto_profil as foto_profil_pelanggan',
            'layanan.nama_layanan',
            'layanan.harga as harga_layanan',
            'unit_ac.jenis_ac',
            'unit_ac.merek',
            'unit_ac.kapasitas_pk',
            'rating_ulasan.id as rating_id',
            'rating_ulasan.skor',
            'rating_ulasan.ulasan',
            'rating_ulasan.created_at as rating_created_at',
        ];

        $formatOrder = static function (object $order) use ($teknisiRatingRata): object {
            $order->biaya_final = (float) (
                $order->biaya_final
                ?? $order->biaya_utama
                ?? $order->harga_layanan
                ?? 0
            );
            $order->estimasi_biaya = $order->biaya_final;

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

            $order->skor = $order->skor !== null ? (int) $order->skor : null;
            $order->ulasan = $order->ulasan !== null ? (string) $order->ulasan : null;
            $order->sudah_dinilai = $order->skor !== null;
            $order->rating_rata = $teknisiRatingRata;

            if ($order->skor !== null) {
                $order->rating = (object) [
                    'id' => $order->rating_id,
                    'skor' => $order->skor,
                    'ulasan' => $order->ulasan,
                    'created_at' => $order->rating_created_at,
                ];
            } else {
                $order->rating = null;
            }

            return $order;
        };

        $pesananTersedia = DB::table('orders')
            ->leftJoin('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->leftJoin('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('unit_ac', 'orders.unit_ac_id', '=', 'unit_ac.id')
            ->leftJoin('rating_ulasan', 'rating_ulasan.order_id', '=', 'orders.id')
            ->select($orderColumns)
            ->where('orders.status', 'menunggu_teknisi')
            ->orderByDesc('orders.id')
            ->get()
            ->map($formatOrder);

        $pesananAktif = DB::table('orders')
            ->leftJoin('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->leftJoin('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('unit_ac', 'orders.unit_ac_id', '=', 'unit_ac.id')
            ->leftJoin('rating_ulasan', 'rating_ulasan.order_id', '=', 'orders.id')
            ->select($orderColumns)
            ->where('orders.teknisi_id', $id)
            ->whereIn('orders.status', ['diterima', 'menuju_lokasi', 'dikerjakan'])
            ->orderByDesc('orders.id')
            ->get()
            ->map($formatOrder);

        $riwayatPesanan = DB::table('orders')
            ->leftJoin('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->leftJoin('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('unit_ac', 'orders.unit_ac_id', '=', 'unit_ac.id')
            ->leftJoin('rating_ulasan', 'rating_ulasan.order_id', '=', 'orders.id')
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
                'rating_rata' => $teknisiRatingRata,
                'jumlah_pesanan_masuk' => $jumlahPesananMasuk,
                'jumlah_proses' => $jumlahProses,
                'jumlah_selesai' => $jumlahSelesai,
                'pesanan_tersedia' => $pesananTersedia,
                'pesanan_aktif' => $pesananAktif,
                'riwayat_pesanan' => $riwayatPesanan,
                'riwayat' => $riwayatPesanan,
            ],
        ]);
    }

    public function orders(int $id): JsonResponse
    {
        $teknisi = DB::table('teknisi')
            ->select('id', 'nama', 'rating_rata', 'status_ketersediaan')
            ->where('id', $id)
            ->first();

        if (! $teknisi) {
            return response()->json([
                'success' => false,
                'message' => 'Teknisi tidak ditemukan',
            ], 404);
        }

        $teknisiRatingRata = (float) ($teknisi->rating_rata ?? 0.0);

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
            'pelanggan.foto_profil as foto_profil_pelanggan',
            'layanan.nama_layanan',
            'layanan.harga as harga_layanan',
            'unit_ac.jenis_ac',
            'unit_ac.merek',
            'unit_ac.kapasitas_pk',
            'rating_ulasan.id as rating_id',
            'rating_ulasan.skor',
            'rating_ulasan.ulasan',
            'rating_ulasan.created_at as rating_created_at',
        ];

        $formatOrder = static function (object $order) use ($teknisiRatingRata): object {
            $order->biaya_final = (float) (
                $order->biaya_final
                ?? $order->biaya_utama
                ?? $order->harga_layanan
                ?? 0
            );
            $order->estimasi_biaya = $order->biaya_final;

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

            $order->skor = $order->skor !== null ? (int) $order->skor : null;
            $order->ulasan = $order->ulasan !== null ? (string) $order->ulasan : null;
            $order->sudah_dinilai = $order->skor !== null;
            $order->rating_rata = $teknisiRatingRata;

            if ($order->skor !== null) {
                $order->rating = (object) [
                    'id' => $order->rating_id,
                    'skor' => $order->skor,
                    'ulasan' => $order->ulasan,
                    'created_at' => $order->rating_created_at,
                ];
            } else {
                $order->rating = null;
            }

            return $order;
        };

        $pesananAktif = DB::table('orders')
            ->leftJoin('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->leftJoin('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('unit_ac', 'orders.unit_ac_id', '=', 'unit_ac.id')
            ->leftJoin('rating_ulasan', 'rating_ulasan.order_id', '=', 'orders.id')
            ->select($orderColumns)
            ->where('orders.teknisi_id', $id)
            ->whereIn('orders.status', ['diterima', 'menuju_lokasi', 'dikerjakan'])
            ->orderByDesc('orders.id')
            ->get()
            ->map($formatOrder);

        $riwayatPesanan = DB::table('orders')
            ->leftJoin('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->leftJoin('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('unit_ac', 'orders.unit_ac_id', '=', 'unit_ac.id')
            ->leftJoin('rating_ulasan', 'rating_ulasan.order_id', '=', 'orders.id')
            ->select($orderColumns)
            ->where('orders.teknisi_id', $id)
            ->whereIn('orders.status', ['selesai', 'dibatalkan'])
            ->orderByDesc('orders.id')
            ->get()
            ->map($formatOrder);

        return response()->json([
            'success' => true,
            'message' => 'Data pesanan teknisi berhasil diambil',
            'data' => [
                'teknisi' => $teknisi,
                'rating_rata' => $teknisiRatingRata,
                'jumlah_proses' => $jumlahProses,
                'jumlah_selesai' => $jumlahSelesai,
                'pesanan_aktif' => $pesananAktif,
                'riwayat_pesanan' => $riwayatPesanan,
                'riwayat' => $riwayatPesanan,
            ],
        ]);
    }

    public function riwayat(int $id): JsonResponse
    {
        return $this->orders($id);
    }

    public function rating(int $id): JsonResponse
    {
        $teknisi = DB::table('teknisi')
            ->select('id', 'nama', 'rating_rata')
            ->where('id', $id)
            ->first();

        if (! $teknisi) {
            return response()->json([
                'success' => false,
                'message' => 'Teknisi tidak ditemukan',
            ], 404);
        }

        $avgSkor = (float) DB::table('rating_ulasan')
            ->where('teknisi_id', $id)
            ->avg('skor');
        $ratingRata = round($avgSkor, 1);

        if ((float) ($teknisi->rating_rata ?? 0) !== $ratingRata && $ratingRata > 0) {
            DB::table('teknisi')
                ->where('id', $id)
                ->update(['rating_rata' => $ratingRata]);
            $teknisi->rating_rata = $ratingRata;
        }

        $totalUlasan = DB::table('rating_ulasan')
            ->where('teknisi_id', $id)
            ->count();

        $daftarRating = DB::table('rating_ulasan')
            ->leftJoin('pelanggan', 'rating_ulasan.pelanggan_id', '=', 'pelanggan.id')
            ->leftJoin('orders', 'rating_ulasan.order_id', '=', 'orders.id')
            ->leftJoin('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->select(
                'rating_ulasan.id',
                'rating_ulasan.order_id',
                'rating_ulasan.pelanggan_id',
                'rating_ulasan.teknisi_id',
                'rating_ulasan.skor',
                'rating_ulasan.ulasan',
                'rating_ulasan.created_at',
                'pelanggan.nama as nama_pelanggan',
                'pelanggan.foto_profil as foto_profil_pelanggan',
                'layanan.nama_layanan'
            )
            ->where('rating_ulasan.teknisi_id', $id)
            ->orderByDesc('rating_ulasan.created_at')
            ->orderByDesc('rating_ulasan.id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar rating dan ulasan teknisi berhasil diambil',
            'data' => [
                'teknisi_id' => $id,
                'nama_teknisi' => $teknisi->nama,
                'rating_rata' => (float) ($teknisi->rating_rata ?? $ratingRata),
                'total_ulasan' => $totalUlasan,
                'jumlah_ulasan' => $totalUlasan,
                'ratings' => $daftarRating,
                'rating_ulasan' => $daftarRating,
                'riwayat_ulasan' => $daftarRating,
                'daftar_ulasan' => $daftarRating,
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
