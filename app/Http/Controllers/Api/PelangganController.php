<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PelangganController extends Controller
{
    public function showProfil(int $id): JsonResponse
    {
        $pelanggan = DB::table('pelanggan')
            ->select(
                'id',
                'no_telepon',
                'nama',
                'foto_profil',
                'alamat_detail',
                'lokasi_lat',
                'lokasi_lng',
                'created_at'
            )
            ->where('id', $id)
            ->first();

        if (! $pelanggan) {
            return response()->json([
                'success' => false,
                'message' => 'Pelanggan tidak ditemukan',
            ], 404);
        }

        $pelanggan->total_unit_ac = DB::table('unit_ac')
            ->where('pelanggan_id', $id)
            ->count();

        $pelanggan->total_servis_selesai = DB::table('orders')
            ->where('pelanggan_id', $id)
            ->where('status', 'selesai')
            ->count();

        return response()->json([
            'success' => true,
            'data' => $pelanggan,
        ]);
    }

    public function updateProfil(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['sometimes', 'nullable', 'string', 'max:255'],
            'alamat_detail' => ['sometimes', 'nullable', 'string'],
            'lokasi_lat' => ['sometimes', 'nullable', 'numeric'],
            'lokasi_lng' => ['sometimes', 'nullable', 'numeric'],
        ]);

        $exists = DB::table('pelanggan')
            ->where('id', $id)
            ->exists();

        if (! $exists) {
            return response()->json([
                'success' => false,
                'message' => 'Pelanggan tidak ditemukan',
            ], 404);
        }

        $updateData = [];

        if (array_key_exists('nama', $validated) && $validated['nama'] !== null && $validated['nama'] !== '') {
            $updateData['nama'] = $validated['nama'];
        }

        if (array_key_exists('alamat_detail', $validated)) {
            $updateData['alamat_detail'] = $validated['alamat_detail'];
        }

        if (array_key_exists('lokasi_lat', $validated)) {
            $updateData['lokasi_lat'] = $validated['lokasi_lat'] !== null
                ? (float) $validated['lokasi_lat']
                : null;
        }

        if (array_key_exists('lokasi_lng', $validated)) {
            $updateData['lokasi_lng'] = $validated['lokasi_lng'] !== null
                ? (float) $validated['lokasi_lng']
                : null;
        }

        if ($updateData === []) {
            return response()->json([
                'success' => false,
                'message' => 'Minimal satu field profil harus dikirim untuk diperbarui',
            ], 422);
        }

        $kolomDiubah = implode(', ', array_keys($updateData));

        DB::transaction(function () use ($id, $updateData, $kolomDiubah, $request): void {
            DB::table('pelanggan')
                ->where('id', $id)
                ->update($updateData);

            AuditLogger::record(
                aktorTipe: 'pelanggan',
                aktorId: $id,
                aksi: 'update_profil_pelanggan',
                eventType: AuditLogger::EVENT_DATA_UPDATE,
                objectType: 'pelanggan',
                objectId: $id,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 200,
                keterangan: "objek=pelanggan#{$id}; hasil=berhasil; ket=Profil pelanggan diperbarui (kolom: {$kolomDiubah})",
                details: [
                    'updated_fields' => array_keys($updateData),
                ],
                request: $request
            );
        });

        $user = DB::table('pelanggan')
            ->select(
                'id',
                'no_telepon',
                'nama',
                'foto_profil',
                'alamat_detail',
                'lokasi_lat',
                'lokasi_lng',
                'created_at'
            )
            ->where('id', $id)
            ->first();

        return response()->json([
            'success' => true,
            'message' => 'Data berhasil disimpan',
            'data' => $user,
        ]);
    }
}
