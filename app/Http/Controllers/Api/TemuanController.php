<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TemuanController extends Controller
{
    public function index(int $id): JsonResponse
    {
        $exists = DB::table('orders')
            ->where('id', $id)
            ->exists();

        if (! $exists) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan',
            ], 404);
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
            ->where('order_id', $id)
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $temuan,
        ]);
    }

    public function store(Request $request, int $id): JsonResponse
    {
        $exists = DB::table('orders')
            ->where('id', $id)
            ->exists();

        if (! $exists) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan',
            ], 404);
        }

        $validated = $request->validate([
            'teknisi_id' => ['required', 'integer', 'exists:teknisi,id'],
            'deskripsi' => ['required', 'string'],
            'estimasi_biaya' => ['required', 'numeric', 'min:0'],
            'foto_path' => ['nullable'],
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto_path') && $request->file('foto_path')->isValid()) {
            try {
                $fotoPath = $request->file('foto_path')->store('temuan_tambahan', 'public');
            } catch (\Throwable) {
                $fotoPath = 'temuan_tambahan/' . $request->file('foto_path')->hashName();
            }
        } elseif ($request->hasFile('foto') && $request->file('foto')->isValid()) {
            try {
                $fotoPath = $request->file('foto')->store('temuan_tambahan', 'public');
            } catch (\Throwable) {
                $fotoPath = 'temuan_tambahan/' . $request->file('foto')->hashName();
            }
        } elseif (is_string($request->input('foto_path')) && trim($request->input('foto_path')) !== '') {
            $fotoPath = substr(trim($request->input('foto_path')), 0, 255);
        }

        $teknisiId = (int) $validated['teknisi_id'];
        $estimasiBiaya = (float) $validated['estimasi_biaya'];
        $now = now();

        $temuanId = DB::transaction(function () use (
            $id,
            $teknisiId,
            $validated,
            $fotoPath,
            $estimasiBiaya,
            $now,
            $request
        ): int {
            $insertedId = DB::table('temuan_tambahan')->insertGetId([
                'order_id' => $id,
                'teknisi_id' => $teknisiId,
                'deskripsi' => $validated['deskripsi'],
                'foto_path' => $fotoPath,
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

        return response()->json([
            'success' => true,
            'message' => 'Temuan kerusakan tambahan berhasil disimpan',
            'data' => $temuan,
        ], 201);
    }

    public function respon(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status_approval' => ['required', 'in:disetujui,ditolak'],
        ]);

        $result = DB::transaction(function () use ($id, $validated, $request): ?array {
            $temuan = DB::table('temuan_tambahan')
                ->select('id', 'order_id', 'teknisi_id', 'status_approval')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (! $temuan) {
                return null;
            }

            $order = DB::table('orders')
                ->select('id', 'pelanggan_id', 'biaya_utama', 'biaya_tambahan_total', 'biaya_final')
                ->where('id', $temuan->order_id)
                ->lockForUpdate()
                ->first();

            DB::table('temuan_tambahan')
                ->where('id', $id)
                ->update([
                    'status_approval' => $validated['status_approval'],
                ]);

            $biayaTambahanTotal = (float) DB::table('temuan_tambahan')
                ->where('order_id', $temuan->order_id)
                ->where('status_approval', 'disetujui')
                ->sum('estimasi_biaya');

            $biayaUtama = (float) ($order->biaya_utama ?? 0);
            $biayaFinal = $biayaUtama + $biayaTambahanTotal;

            DB::table('orders')
                ->where('id', $temuan->order_id)
                ->update([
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
                keterangan: "objek=temuan_tambahan#{$id}; hasil=berhasil; ket=Respon temuan tambahan menjadi {$validated['status_approval']} pada orders#{$temuan->order_id} (biaya_tambahan_total: {$biayaTambahanTotal}, biaya_final: {$biayaFinal})",
                details: [
                    'order_id' => (int) $temuan->order_id,
                    'status_approval_from' => $temuan->status_approval,
                    'status_approval_to' => $validated['status_approval'],
                    'biaya_tambahan_total' => $biayaTambahanTotal,
                    'biaya_final' => $biayaFinal,
                ],
                request: $request
            );

            return [
                'order_id' => $temuan->order_id,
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
            $updatedTemuan->biaya_utama = $result['biaya_utama'];
            $updatedTemuan->biaya_tambahan_total = $result['biaya_tambahan_total'];
            $updatedTemuan->biaya_final = $result['biaya_final'];
        }

        return response()->json([
            'success' => true,
            'message' => 'Respon temuan tambahan berhasil disimpan',
            'data' => $updatedTemuan,
            'order_summary' => $result,
        ]);
    }
}
