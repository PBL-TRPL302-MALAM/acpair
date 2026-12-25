<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use App\Support\MediaStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TemuanController extends Controller
{
    public function index(Request $request, int $id): JsonResponse
    {
        $order = DB::table('orders')
            ->select('id', 'pelanggan_id', 'teknisi_id')
            ->where('id', $id)
            ->first();

        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan',
            ], 404);
        }

        $authRole = $this->authRole($request);
        $authUserId = $this->authUserId($request);
        $isAuthorized = ($authRole === 'pelanggan' && (int) $order->pelanggan_id === $authUserId)
            || ($authRole === 'teknisi' && (int) ($order->teknisi_id ?? 0) === $authUserId);

        if (! $isAuthorized) {
            return $this->forbiddenResponse($request, 'orders', $id);
        }

        $temuan = self::fetchByOrderId($id);

        return response()->json([
            'success' => true,
            'data' => $temuan,
        ]);
    }

    /**
     * Mengambil daftar temuan tambahan terbaru langsung dari database untuk sebuah pesanan.
     *
     * @return array<int, object>
     */
    public static function fetchByOrderId(int $orderId): array
    {
        return DB::table('temuan_tambahan')
            ->select(
                'id',
                'order_id',
                'teknisi_id',
                'deskripsi',
                'foto_path',
                'estimasi_biaya',
                'status_approval',
                'status_pembayaran',
                'created_at'
            )
            ->where('order_id', $orderId)
            ->orderBy('id')
            ->get()
            ->map(static function (object $item): object {
                $item->id = (int) $item->id;
                $item->order_id = (int) $item->order_id;
                $item->teknisi_id = $item->teknisi_id !== null ? (int) $item->teknisi_id : null;
                $item->estimasi_biaya = (float) ($item->estimasi_biaya ?? 0);
                $item->status_approval = (string) ($item->status_approval ?: 'menunggu');
                $item->status_pembayaran = (string) ($item->status_pembayaran ?: 'belum_dibayar');
                $item->foto_url = MediaStorage::publicUrl($item->foto_path ?? null);

                return $item;
            })
            ->all();
    }

    public function store(Request $request, int $id): JsonResponse
    {
        $order = DB::table('orders')
            ->select('id', 'teknisi_id')
            ->where('id', $id)
            ->first();

        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan',
            ], 404);
        }

        if ($denied = $this->ensureOwner($request, 'teknisi', (int) ($order->teknisi_id ?? 0), 'orders', $id)) {
            return $denied;
        }

        $fotoPathRules = $request->hasFile('foto_path')
            ? PelangganController::profilePhotoValidationRules(false)
            : ['nullable', 'string', 'max:255'];

        $validated = $request->validate([
            'teknisi_id' => ['required', 'integer', 'exists:teknisi,id'],
            'deskripsi' => ['required', 'string'],
            'estimasi_biaya' => ['required', 'numeric', 'min:0'],
            'foto_path' => $fotoPathRules,
            'foto' => PelangganController::profilePhotoValidationRules(false),
        ]);

        if ((int) $validated['teknisi_id'] !== $this->authUserId($request)) {
            return $this->forbiddenResponse($request, 'temuan_tambahan', $id, 'teknisi_id_mismatch');
        }

        $uploadedFile = null;
        if ($request->hasFile('foto_path')) {
            $uploadedFile = $request->file('foto_path');
        } elseif ($request->hasFile('foto')) {
            $uploadedFile = $request->file('foto');
        }

        if ($uploadedFile !== null && ! $uploadedFile->isValid()) {
            return response()->json([
                'success' => false,
                'code' => 'INVALID_UPLOAD_FILE',
                'message' => 'File foto temuan yang diunggah tidak valid atau gagal diterima server.',
            ], 422);
        }

        if ($uploadedFile === null && is_string($request->input('foto_path')) && trim($request->input('foto_path')) !== '') {
            return response()->json([
                'success' => false,
                'code' => 'INVALID_FOTO_PATH',
                'message' => 'Foto temuan harus diunggah sebagai file yang valid, bukan path string.',
            ], 422);
        }

        $teknisiId = (int) $validated['teknisi_id'];
        $estimasiBiaya = (float) $validated['estimasi_biaya'];
        $now = now();
        $storedFotoPath = null;

        try {
            $temuanId = DB::transaction(function () use (
                $id,
                $teknisiId,
                $validated,
                $uploadedFile,
                $estimasiBiaya,
                $now,
                $request,
                &$storedFotoPath
            ): int {
                if ($uploadedFile !== null) {
                    $storedFotoPath = MediaStorage::storePublicFile($uploadedFile, 'temuan_tambahan');
                }

                $insertedId = DB::table('temuan_tambahan')->insertGetId([
                    'order_id' => $id,
                    'teknisi_id' => $teknisiId,
                    'deskripsi' => $validated['deskripsi'],
                    'foto_path' => $storedFotoPath,
                    'estimasi_biaya' => $estimasiBiaya,
                    'status_approval' => 'menunggu',
                    'status_pembayaran' => 'belum_dibayar',
                    'created_at' => $now,
                ]);

                AuditLogger::record(
                    aktorTipe: 'teknisi',
                    aktorId: $teknisiId,
                    aksi: 'tambah_temuan_tambahan',
                    eventType: AuditLogger::EVENT_DATA_INSERT,
                    objectType: 'temuan_tambahan',
                    objectId: $insertedId,
                    result: AuditLogger::RESULT_SUCCESS,
                    statusCode: 201,
                    keterangan: "objek=temuan_tambahan#{$insertedId}; hasil=berhasil; ket=Menambahkan temuan kerusakan tambahan pada orders#{$id} (estimasi_biaya: {$estimasiBiaya})",
                    details: [
                        'order_id' => $id,
                        'teknisi_id' => $teknisiId,
                        'estimasi_biaya' => $estimasiBiaya,
                        'status_approval' => 'menunggu',
                    ],
                    request: $request,
                    createdAt: $now
                );

                return $insertedId;
            });
        } catch (\Throwable $e) {
            if ($storedFotoPath !== null) {
                MediaStorage::deletePublic($storedFotoPath);
            }

            report($e);

            return response()->json([
                'success' => false,
                'code' => 'TEMUAN_STORE_FAILED',
                'message' => 'Gagal menyimpan temuan atau mengunggah foto ke storage.',
            ], 500);
        }

        $temuan = DB::table('temuan_tambahan')
            ->select(
                'id',
                'order_id',
                'teknisi_id',
                'deskripsi',
                'foto_path',
                'estimasi_biaya',
                'status_approval',
                'status_pembayaran',
                'created_at'
            )
            ->where('id', $temuanId)
            ->first();

        if ($temuan) {
            $temuan->foto_url = MediaStorage::publicUrl($temuan->foto_path ?? null);
        }

        return response()->json([
            'success' => true,
            'message' => 'Temuan kerusakan tambahan berhasil disimpan',
            'data' => $temuan,
        ], 201);
    }

    public function respon(Request $request, int $id): JsonResponse
    {
        if (! $request->has('status_approval') && $request->has('status')) {
            $request->merge([
                'status_approval' => $request->input('status'),
            ]);
        }

        $validated = $request->validate([
            'status_approval' => ['required', 'string', 'in:disetujui,ditolak'],
        ]);

        $newStatus = strtolower(trim($validated['status_approval']));
        $authUserId = $this->authUserId($request);

        $result = DB::transaction(function () use ($id, $newStatus, $authUserId, $request): ?array {
            $temuan = DB::table('temuan_tambahan')
                ->select('id', 'order_id', 'teknisi_id', 'estimasi_biaya', 'status_approval', 'status_pembayaran')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (! $temuan) {
                return null;
            }

            $order = DB::table('orders')
                ->leftJoin('layanan', 'orders.layanan_id', '=', 'layanan.id')
                ->select(
                    'orders.id',
                    'orders.pelanggan_id',
                    'orders.biaya_utama',
                    'orders.biaya_tambahan_total',
                    'orders.biaya_final',
                    'layanan.harga as harga_layanan'
                )
                ->where('orders.id', $temuan->order_id)
                ->lockForUpdate()
                ->first();

            if (! $order || (int) $order->pelanggan_id !== $authUserId) {
                return ['forbidden' => true];
            }

            $temuanUpdate = [
                'status_approval' => $newStatus,
            ];
            if ($newStatus === 'ditolak' && $temuan->status_pembayaran !== 'sudah_dibayar') {
                $temuanUpdate['status_pembayaran'] = 'belum_dibayar';
            }

            DB::table('temuan_tambahan')
                ->where('id', $id)
                ->update($temuanUpdate);

            $biayaTambahanTotal = (float) DB::table('temuan_tambahan')
                ->where('order_id', $temuan->order_id)
                ->where('status_approval', 'disetujui')
                ->sum('estimasi_biaya');

            $biayaUtama = (float) ($order->biaya_utama ?? $order->harga_layanan ?? 0);
            $biayaFinal = $biayaUtama + $biayaTambahanTotal;

            DB::table('orders')
                ->where('id', $temuan->order_id)
                ->update([
                    'biaya_utama' => $biayaUtama,
                    'biaya_tambahan_total' => $biayaTambahanTotal,
                    'biaya_final' => $biayaFinal,
                ]);

            AuditLogger::record(
                aktorTipe: 'pelanggan',
                aktorId: isset($order->pelanggan_id) ? (int) $order->pelanggan_id : null,
                aksi: 'respon_temuan_tambahan',
                eventType: AuditLogger::EVENT_DATA_UPDATE,
                objectType: 'temuan_tambahan',
                objectId: $id,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 200,
                keterangan: "objek=temuan_tambahan#{$id}; hasil=berhasil; ket=Respon temuan tambahan menjadi {$newStatus} pada orders#{$temuan->order_id} (biaya_tambahan_total: {$biayaTambahanTotal}, biaya_final: {$biayaFinal})",
                details: [
                    'order_id' => (int) $temuan->order_id,
                    'teknisi_id' => $temuan->teknisi_id !== null ? (int) $temuan->teknisi_id : null,
                    'pelanggan_id' => isset($order->pelanggan_id) ? (int) $order->pelanggan_id : null,
                    'estimasi_biaya' => (float) ($temuan->estimasi_biaya ?? 0),
                    'status_approval_from' => $temuan->status_approval,
                    'status_approval_to' => $newStatus,
                    'biaya_tambahan_total' => $biayaTambahanTotal,
                    'biaya_final' => $biayaFinal,
                ],
                request: $request
            );

            return [
                'order_id' => (int) $temuan->order_id,
                'biaya_utama' => $biayaUtama,
                'biaya_tambahan_total' => $biayaTambahanTotal,
                'biaya_final' => $biayaFinal,
            ];
        });

        if ($result === null) {
            return response()->json([
                'success' => false,
                'message' => 'Data temuan tambahan tidak ditemukan',
            ], 404);
        }

        if (! empty($result['forbidden'])) {
            return $this->forbiddenResponse($request, 'temuan_tambahan', $id);
        }

        $updatedTemuan = DB::table('temuan_tambahan')
            ->select(
                'id',
                'order_id',
                'teknisi_id',
                'deskripsi',
                'foto_path',
                'estimasi_biaya',
                'status_approval',
                'status_pembayaran',
                'created_at'
            )
            ->where('id', $id)
            ->first();

        if ($updatedTemuan) {
            $updatedTemuan->id = (int) $updatedTemuan->id;
            $updatedTemuan->order_id = (int) $updatedTemuan->order_id;
            $updatedTemuan->teknisi_id = $updatedTemuan->teknisi_id !== null ? (int) $updatedTemuan->teknisi_id : null;
            $updatedTemuan->estimasi_biaya = (float) ($updatedTemuan->estimasi_biaya ?? 0);
            $updatedTemuan->status_approval = (string) ($updatedTemuan->status_approval ?: 'menunggu');
            $updatedTemuan->status_pembayaran = (string) ($updatedTemuan->status_pembayaran ?: 'belum_dibayar');
            $updatedTemuan->biaya_utama = $result['biaya_utama'];
            $updatedTemuan->biaya_tambahan_total = $result['biaya_tambahan_total'];
            $updatedTemuan->biaya_final = $result['biaya_final'];
            $updatedTemuan->foto_url = MediaStorage::publicUrl($updatedTemuan->foto_path ?? null);
        }

        return response()->json([
            'success' => true,
            'message' => 'Respon temuan tambahan berhasil disimpan',
            'data' => $updatedTemuan,
            'order_summary' => $result,
        ]);
    }
}
