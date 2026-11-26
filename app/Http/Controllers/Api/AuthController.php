<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function registerPelanggan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'no_telepon' => ['required', 'string', 'max:20', 'unique:pelanggan,no_telepon'],
            'pin' => ['required', 'digits:6'],
            'alamat_detail' => ['nullable', 'string'],
            'lokasi_lat' => ['nullable', 'numeric'],
            'lokasi_lng' => ['nullable', 'numeric'],
        ]);

        $now = now();

        $pelangganId = DB::transaction(function () use ($validated, $now): int {
            $id = DB::table('pelanggan')->insertGetId([
                'no_telepon' => $validated['no_telepon'],
                'pin_hash' => Hash::make($validated['pin']),
                'nama' => $validated['nama'],
                'foto_profil' => null,
                'alamat_detail' => $validated['alamat_detail'] ?? null,
                'lokasi_lat' => isset($validated['lokasi_lat']) ? (float) $validated['lokasi_lat'] : null,
                'lokasi_lng' => isset($validated['lokasi_lng']) ? (float) $validated['lokasi_lng'] : null,
                'created_at' => $now,
            ]);

            DB::table('activity_log')->insert([
                'aktor_tipe' => 'pelanggan',
                'aktor_id' => $id,
                'aksi' => 'register_pelanggan',
                'keterangan' => "objek=pelanggan#{$id}; hasil=berhasil; ket=Registrasi akun pelanggan baru ({$validated['no_telepon']})",
                'created_at' => $now,
            ]);

            return $id;
        });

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
            ->where('id', $pelangganId)
            ->first();

        return response()->json([
            'success' => true,
            'message' => 'Registrasi pelanggan berhasil',
            'data' => $pelanggan,
        ], 201);
    }

    public function registerTeknisi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'no_telepon' => ['required', 'string', 'max:20', 'unique:teknisi,no_telepon'],
            'pin' => ['required', 'digits:6'],
            'domisili_kota' => ['nullable', 'string', 'max:100'],
            'kompetensi' => ['nullable', 'string'],
            'dokumen_verifikasi' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $dokumenPath = null;
        if ($request->hasFile('dokumen_verifikasi')) {
            $file = $request->file('dokumen_verifikasi');
            if ($file->isValid()) {
                $targetDir = public_path('uploads/verifikasi');
                if (!file_exists($targetDir)) {
                    mkdir($targetDir, 0755, true);
                }
                $filename = time() . '_' . $file->getClientOriginalName();
                $file->move($targetDir, $filename);
                $dokumenPath = 'uploads/verifikasi/' . $filename;
            }
        }

        $now = now();

        $teknisiId = DB::transaction(function () use ($validated, $dokumenPath, $now): int {
            $id = DB::table('teknisi')->insertGetId([
                'no_telepon' => $validated['no_telepon'],
                'pin_hash' => Hash::make($validated['pin']),
                'nama' => $validated['nama'],
                'domisili_kota' => $validated['domisili_kota'] ?? null,
                'kompetensi' => $validated['kompetensi'] ?? null,
                'dokumen_verifikasi' => $dokumenPath,
                'status_verifikasi' => 'menunggu',
                'status_ketersediaan' => 'offline',
                'latitude' => null,
                'longitude' => null,
                'rating_rata' => 0.0,
                'created_at' => $now,
            ]);

            DB::table('activity_log')->insert([
                'aktor_tipe' => 'teknisi',
                'aktor_id' => $id,
                'aksi' => 'register_teknisi',
                'keterangan' => "objek=teknisi#{$id}; hasil=berhasil; ket=Registrasi akun teknisi baru menunggu verifikasi ({$validated['no_telepon']})",
                'created_at' => $now,
            ]);

            return $id;
        });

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
            ->where('id', $teknisiId)
            ->first();

        return response()->json([
            'success' => true,
            'message' => 'Registrasi teknisi berhasil, menunggu verifikasi Admin',
            'data' => $teknisi,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'no_telepon' => ['required', 'string'],
            'pin' => ['required', 'digits:6'],
            'role' => ['required', 'in:pelanggan,teknisi'],
        ]);

        $table = $validated['role'] === 'teknisi' ? 'teknisi' : 'pelanggan';

        $user = DB::table($table)
            ->where('no_telepon', $validated['no_telepon'])
            ->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'code' => 'NOT_REGISTERED',
                'message' => 'Nomor telepon belum terdaftar. Silakan daftar akun terlebih dahulu.',
            ], 404);
        }

        if (! Hash::check($validated['pin'], $user->pin_hash)) {
            return response()->json([
                'success' => false,
                'code' => 'WRONG_PIN',
                'message' => 'PIN yang Anda masukkan salah.',
            ], 401);
        }

        if ($validated['role'] === 'teknisi' && $user->status_verifikasi !== 'disetujui') {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda masih menunggu verifikasi Admin.',
            ], 403);
        }

        unset($user->pin_hash);

        $token = Str::random(60);

        Cache::put("auth_token_{$token}", [
            'role' => $validated['role'],
            'user_id' => $user->id,
            'no_telepon' => $user->no_telepon,
            'nama' => $user->nama,
        ], now()->addDays(7));

        DB::table('activity_log')->insert([
            'aktor_tipe' => $validated['role'],
            'aktor_id' => $user->id,
            'aksi' => 'login',
            'keterangan' => "objek={$validated['role']}#{$user->id}; hasil=berhasil; ket=Login berhasil melalui REST API",
            'created_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'token' => $token,
            'data' => $user,
        ]);
    }
}
