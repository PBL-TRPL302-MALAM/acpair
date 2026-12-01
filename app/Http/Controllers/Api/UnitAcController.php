<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UnitAcController extends Controller
{
    public function index(int $id): JsonResponse
    {
        $exists = DB::table('pelanggan')
            ->where('id', $id)
            ->exists();

        if (! $exists) {
            return response()->json([
                'success' => false,
                'message' => 'Pelanggan tidak ditemukan',
            ], 404);
        }

        $units = DB::table('unit_ac')
            ->select(
                'id',
                'pelanggan_id',
                'jenis_ac',
                'merek',
                'kapasitas_pk',
                'catatan'
            )
            ->where('pelanggan_id', $id)
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $units,
        ]);
    }

    public function store(Request $request, int $id): JsonResponse
    {
        $exists = DB::table('pelanggan')
            ->where('id', $id)
            ->exists();

        if (! $exists) {
            return response()->json([
                'success' => false,
                'message' => 'Pelanggan tidak ditemukan',
            ], 404);
        }

        $validated = $request->validate([
            'jenis_ac' => ['required', 'string', 'max:50'],
            'merek' => ['required', 'string', 'max:50'],
            'kapasitas_pk' => ['required', 'string', 'max:20'],
            'catatan' => ['nullable', 'string'],
        ]);

        $unitId = DB::transaction(function () use ($id, $validated, $request): int {
            $insertedId = DB::table('unit_ac')->insertGetId([
                'pelanggan_id' => $id,
                'jenis_ac' => $validated['jenis_ac'],
                'merek' => $validated['merek'],
                'kapasitas_pk' => $validated['kapasitas_pk'],
                'catatan' => $validated['catatan'] ?? null,
            ]);

            AuditLogger::record(
                aktorTipe: 'pelanggan',
                aktorId: $id,
                aksi: 'tambah_unit_ac',
                eventType: AuditLogger::EVENT_DATA_INSERT,
                objectType: 'unit_ac',
                objectId: $insertedId,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 201,
                keterangan: "objek=unit_ac#{$insertedId}; hasil=berhasil; ket=Menambahkan unit AC baru ({$validated['jenis_ac']} - {$validated['merek']} {$validated['kapasitas_pk']})",
                details: [
                    'pelanggan_id' => $id,
                    'jenis_ac' => $validated['jenis_ac'],
                    'merek' => $validated['merek'],
                    'kapasitas_pk' => $validated['kapasitas_pk'],
                ],
                request: $request
            );

            return $insertedId;
        });

        $unitAc = DB::table('unit_ac')
            ->select(
                'id',
                'pelanggan_id',
                'jenis_ac',
                'merek',
                'kapasitas_pk',
                'catatan'
            )
            ->where('id', $unitId)
            ->first();

        return response()->json([
            'success' => true,
            'message' => 'Unit AC berhasil ditambahkan',
            'data' => $unitAc,
        ], 201);
    }
}
