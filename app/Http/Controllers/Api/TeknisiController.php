<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TeknisiController extends Controller
{
    public function reapply(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['nullable', 'string', 'max:255'],
            'pin' => ['nullable', 'digits:6'],
            'domisili_kota' => ['nullable', 'string', 'max:100'],
            'kompetensi' => ['nullable', 'string'],
            'dokumen_verifikasi' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'dokumen_pendukung' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $teknisi = DB::table('teknisi')
            ->where('id', $id)
            ->first();

        if (! $teknisi) {
            return response()->json([
                'success' => false,
                'message' => 'Teknisi tidak ditemukan',
            ], 404);
        }

        if ($teknisi->status_verifikasi !== 'ditolak') {
            AuditLogger::record(
                aktorTipe: 'teknisi',
                aktorId: $id,
                aksi: 'reapply_teknisi_ditolak',
                eventType: AuditLogger::EVENT_UNAUTHORIZED_ACTION,
                objectType: 'teknisi',
                objectId: $id,
                result: AuditLogger::RESULT_DENIED,
                statusCode: 422,
                keterangan: "objek=teknisi#{$id}; hasil=ditolak; ket=Pengajuan ulang verifikasi teknisi ditolak karena status_verifikasi saat ini {$teknisi->status_verifikasi}",
                details: [
                    'status_verifikasi' => $teknisi->status_verifikasi,
                    'reason' => 'status_not_rejected',
                ],
                request: $request
            );

            return response()->json([
                'success' => false,
                'message' => 'Pengajuan ulang hanya dapat dilakukan jika status verifikasi ditolak.',
            ], 422);
        }

        $uploaded = AuthController::storeUploadedTeknisiDocuments($request);
        $primaryDokumen = $uploaded['primary'];
        $secondaryDokumen = $uploaded['secondary'];
        $finalPrimary = $primaryDokumen ?? $teknisi->dokumen_verifikasi;

        $updateData = [
            'nama' => isset($validated['nama']) && trim($validated['nama']) !== '' ? trim($validated['nama']) : $teknisi->nama,
            'domisili_kota' => $validated['domisili_kota'] ?? $teknisi->domisili_kota,
            'kompetensi' => $validated['kompetensi'] ?? $teknisi->kompetensi,
            'dokumen_verifikasi' => $finalPrimary,
            'status_verifikasi' => 'menunggu',
        ];

        if (! empty($validated['pin'])) {
            $updateData['pin_hash'] = Hash::make($validated['pin']);
        }

        DB::transaction(function () use ($id, $teknisi, $updateData, $finalPrimary, $primaryDokumen, $secondaryDokumen, $request): void {
            DB::table('teknisi')
                ->where('id', $id)
                ->update($updateData);

            $ketExtra = AuthController::buildDocumentLogSuffix($primaryDokumen, $secondaryDokumen);

            AuditLogger::record(
                aktorTipe: 'teknisi',
                aktorId: $id,
                aksi: 'reapply_teknisi',
                eventType: AuditLogger::EVENT_DATA_UPDATE,
                objectType: 'teknisi',
                objectId: $id,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 200,
                keterangan: "objek=teknisi#{$id}; hasil=berhasil; ket=Pengajuan ulang verifikasi teknisi ({$teknisi->no_telepon}) status dikembalikan ke menunggu{$ketExtra}",
                details: [
                    'no_telepon' => $teknisi->no_telepon,
                    'status_verifikasi_from' => 'ditolak',
                    'status_verifikasi_to' => 'menunggu',
                    'dokumen_verifikasi' => $finalPrimary,
                    'dokumen_pendukung' => $secondaryDokumen,
                ],
                request: $request
            );
        });

        $dokumenList = AuthController::syncTeknisiDocumentJson($id, $finalPrimary, $secondaryDokumen);
        $updated = AuthController::fetchTeknisiProfile($id, $secondaryDokumen, $dokumenList);

        return response()->json([
            'success' => true,
            'reapplied' => true,
            'status_verifikasi' => 'menunggu',
            'message' => 'Pengajuan ulang verifikasi berhasil dikirim, menunggu peninjauan Admin.',
            'data' => $updated,
        ]);
    }

    public function uploadDokumen(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'dokumen_verifikasi' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'dokumen_pendukung' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $teknisi = DB::table('teknisi')
            ->where('id', $id)
            ->first();

        if (! $teknisi) {
            return response()->json([
                'success' => false,
                'message' => 'Teknisi tidak ditemukan',
            ], 404);
        }

        $uploaded = AuthController::storeUploadedTeknisiDocuments($request);
        $primaryDokumen = $uploaded['primary'];
        $secondaryDokumen = $uploaded['secondary'];

        if (! $primaryDokumen && ! $secondaryDokumen) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada file dokumen yang diunggah.',
            ], 422);
        }

        $finalPrimary = $primaryDokumen ?? $teknisi->dokumen_verifikasi;

        DB::transaction(function () use ($id, $teknisi, $finalPrimary, $primaryDokumen, $secondaryDokumen, $request): void {
            DB::table('teknisi')
                ->where('id', $id)
                ->update([
                    'dokumen_verifikasi' => $finalPrimary,
                ]);

            $ketExtra = AuthController::buildDocumentLogSuffix($primaryDokumen, $secondaryDokumen);

            AuditLogger::record(
                aktorTipe: 'teknisi',
                aktorId: $id,
                aksi: 'upload_dokumen_teknisi',
                eventType: AuditLogger::EVENT_DATA_UPDATE,
                objectType: 'teknisi',
                objectId: $id,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 200,
                keterangan: "objek=teknisi#{$id}; hasil=berhasil; ket=Unggah dokumen verifikasi teknisi ({$teknisi->no_telepon}){$ketExtra}",
                details: [
                    'no_telepon' => $teknisi->no_telepon,
                    'dokumen_verifikasi' => $finalPrimary,
                    'dokumen_pendukung' => $secondaryDokumen,
                ],
                request: $request
            );
        });

        $dokumenList = AuthController::syncTeknisiDocumentJson($id, $finalPrimary, $secondaryDokumen);
        $updated = AuthController::fetchTeknisiProfile($id, $secondaryDokumen, $dokumenList);

        return response()->json([
            'success' => true,
            'message' => 'Dokumen verifikasi teknisi berhasil disimpan.',
            'data' => $updated,
        ]);
    }

    public function status(int $id): JsonResponse
    {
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

        $statusVerif = (string) ($teknisi->status_verifikasi ?? 'menunggu');

        if ($statusVerif === 'disetujui') {
            $token = Str::random(60);
            Cache::put("auth_token_{$token}", [
                'role' => 'teknisi',
                'user_id' => $teknisi->id,
                'no_telepon' => $teknisi->no_telepon,
                'nama' => $teknisi->nama,
            ], now()->addDays(7));

            return response()->json([
                'success' => true,
                'status_verifikasi' => 'disetujui',
                'teknisi_id' => $teknisi->id,
                'token' => $token,
                'message' => 'Akun teknisi telah disetujui.',
                'data' => $teknisi,
            ]);
        }

        if ($statusVerif === 'ditolak') {
            $alasanPenolakan = null;
            $log = DB::table('activity_log')
                ->where(function ($q) use ($id): void {
                    $q->where('keterangan', 'like', "objek=teknisi#{$id};%")
                        ->orWhere('keterangan', 'like', "%teknisi#{$id}%");
                })
                ->where('aksi', 'verifikasi_teknisi_ditolak')
                ->orderByDesc('id')
                ->first();

            if ($log && ! empty($log->keterangan) && preg_match('/\|\s*catatan=(.+)$/s', (string) $log->keterangan, $m)) {
                $alasanPenolakan = trim($m[1]);
            }

            $message = $alasanPenolakan
                ? "Verifikasi akun Anda ditolak: {$alasanPenolakan}"
                : 'Verifikasi akun Anda ditolak oleh Admin. Silakan hubungi tim AcPair.';

            return response()->json([
                'success' => true,
                'status_verifikasi' => 'ditolak',
                'teknisi_id' => $teknisi->id,
                'alasan_penolakan' => $alasanPenolakan,
                'catatan' => $alasanPenolakan,
                'message' => $message,
                'data' => $teknisi,
            ]);
        }

        return response()->json([
            'success' => true,
            'status_verifikasi' => 'menunggu',
            'teknisi_id' => $teknisi->id,
            'message' => 'Akun Anda masih menunggu verifikasi Admin.',
            'data' => $teknisi,
        ]);
    }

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

        $jumlahPesananMasuk = $teknisi->status_ketersediaan === 'nonaktif'
            ? 0
            : DB::table('orders')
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

        $pesananTersedia = $teknisi->status_ketersediaan === 'nonaktif'
            ? collect()
            : DB::table('orders')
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
            'status_ketersediaan' => ['required', 'in:online,offline,nonaktif'],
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

        if ($teknisi->status_ketersediaan === 'nonaktif') {
            AuditLogger::record(
                aktorTipe: 'teknisi',
                aktorId: $id,
                aksi: 'update_status_ketersediaan_ditolak',
                eventType: AuditLogger::EVENT_UNAUTHORIZED_ACTION,
                objectType: 'teknisi',
                objectId: $id,
                result: AuditLogger::RESULT_DENIED,
                statusCode: 403,
                keterangan: "objek=teknisi#{$id}; hasil=ditolak; ket=Perubahan status ke {$validated['status_ketersediaan']} ditolak karena akun teknisi sedang dinonaktifkan Admin",
                details: [
                    'requested_status' => $validated['status_ketersediaan'],
                    'current_status' => 'nonaktif',
                    'code' => 'ACCOUNT_DEACTIVATED',
                ],
                request: $request
            );

            return response()->json([
                'success' => false,
                'code' => 'ACCOUNT_DEACTIVATED',
                'status_ketersediaan' => 'nonaktif',
                'message' => 'Akun teknisi Anda sedang dinonaktifkan oleh Admin dan tidak dapat diubah menjadi Online.',
                'data' => $teknisi,
            ], 403);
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

        DB::transaction(function () use ($id, $updateData, $previousStatus, $validated, $coordInfo, $request): void {
            DB::table('teknisi')
                ->where('id', $id)
                ->update($updateData);

            AuditLogger::record(
                aktorTipe: 'teknisi',
                aktorId: $id,
                aksi: 'update_status_ketersediaan',
                eventType: AuditLogger::EVENT_DATA_UPDATE,
                objectType: 'teknisi',
                objectId: $id,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 200,
                keterangan: "objek=teknisi#{$id}; hasil=berhasil; ket=Status ketersediaan diubah dari {$previousStatus} menjadi {$validated['status_ketersediaan']}{$coordInfo}",
                details: [
                    'status_ketersediaan_from' => $previousStatus,
                    'status_ketersediaan_to' => $validated['status_ketersediaan'],
                    'latitude' => $updateData['latitude'] ?? null,
                    'longitude' => $updateData['longitude'] ?? null,
                ],
                request: $request
            );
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
