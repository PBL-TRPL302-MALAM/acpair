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
            'foto_profil' => PelangganController::profilePhotoValidationRules(false),
            'foto' => PelangganController::profilePhotoValidationRules(false),
            'avatar' => PelangganController::profilePhotoValidationRules(false),
        ]);

        $now = now();

        $pelangganId = DB::transaction(function () use ($validated, $now, $request): int {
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

            $storedFotoPath = PelangganController::storeUploadedProfilePhoto($request, $id);
            if ($storedFotoPath !== null) {
                DB::table('pelanggan')
                    ->where('id', $id)
                    ->update(['foto_profil' => $storedFotoPath]);
            }

            AuditLogger::record(
                aktorTipe: 'pelanggan',
                aktorId: $id,
                aksi: 'register_pelanggan',
                eventType: AuditLogger::EVENT_DATA_INSERT,
                objectType: 'pelanggan',
                objectId: $id,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 201,
                keterangan: "objek=pelanggan#{$id}; hasil=berhasil; ket=Registrasi akun pelanggan baru ({$validated['no_telepon']})",
                details: [
                    'nama' => $validated['nama'],
                    'no_telepon' => $validated['no_telepon'],
                    'foto_profil_path' => $storedFotoPath,
                ],
                request: $request,
                createdAt: $now
            );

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

        if ($pelanggan) {
            PelangganController::attachFotoProfilAttributes($pelanggan, $request);
        }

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
            'no_telepon' => ['required', 'string', 'max:20'],
            'pin' => ['required', 'digits:6'],
            'domisili_kota' => ['nullable', 'string', 'max:100'],
            'kompetensi' => ['nullable', 'string'],
            'dokumen_verifikasi' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'dokumen_pendukung' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $existing = DB::table('teknisi')
            ->where('no_telepon', $validated['no_telepon'])
            ->first();

        if ($existing && $existing->status_verifikasi !== 'ditolak') {
            return response()->json([
                'success' => false,
                'message' => 'Nomor telepon sudah terdaftar.',
                'errors' => [
                    'no_telepon' => ['Nomor telepon sudah terdaftar.'],
                ],
            ], 422);
        }

        $uploaded = self::storeUploadedTeknisiDocuments($request);
        $primaryDokumen = $uploaded['primary'];
        $secondaryDokumen = $uploaded['secondary'];
        $now = now();

        if ($existing && $existing->status_verifikasi === 'ditolak') {
            $teknisiId = (int) $existing->id;
            $finalPrimary = $primaryDokumen ?? $existing->dokumen_verifikasi;

            DB::transaction(function () use ($teknisiId, $validated, $existing, $finalPrimary, $primaryDokumen, $secondaryDokumen, $now, $request): void {
                DB::table('teknisi')
                    ->where('id', $teknisiId)
                    ->update([
                        'pin_hash' => Hash::make($validated['pin']),
                        'nama' => $validated['nama'],
                        'domisili_kota' => $validated['domisili_kota'] ?? $existing->domisili_kota,
                        'kompetensi' => $validated['kompetensi'] ?? $existing->kompetensi,
                        'dokumen_verifikasi' => $finalPrimary,
                        'status_verifikasi' => 'menunggu',
                    ]);

                $ketExtra = self::buildDocumentLogSuffix($primaryDokumen, $secondaryDokumen);

                AuditLogger::record(
                    aktorTipe: 'teknisi',
                    aktorId: $teknisiId,
                    aksi: 'reapply_teknisi',
                    eventType: AuditLogger::EVENT_DATA_UPDATE,
                    objectType: 'teknisi',
                    objectId: $teknisiId,
                    result: AuditLogger::RESULT_SUCCESS,
                    statusCode: 200,
                    keterangan: "objek=teknisi#{$teknisiId}; hasil=berhasil; ket=Pengajuan ulang verifikasi teknisi ({$validated['no_telepon']}) status dikembalikan ke menunggu{$ketExtra}",
                    details: [
                        'nama' => $validated['nama'],
                        'no_telepon' => $validated['no_telepon'],
                        'domisili_kota' => $validated['domisili_kota'] ?? $existing->domisili_kota,
                        'status_verifikasi_from' => 'ditolak',
                        'status_verifikasi_to' => 'menunggu',
                        'dokumen_verifikasi' => $finalPrimary,
                        'dokumen_pendukung' => $secondaryDokumen,
                    ],
                    request: $request,
                    createdAt: $now
                );
            });

            $dokumenList = self::syncTeknisiDocumentJson($teknisiId, $finalPrimary, $secondaryDokumen);
            $teknisi = self::fetchTeknisiProfile($teknisiId, $secondaryDokumen, $dokumenList);

            return response()->json([
                'success' => true,
                'reapplied' => true,
                'status_verifikasi' => 'menunggu',
                'message' => 'Pengajuan ulang verifikasi teknisi berhasil, menunggu verifikasi Admin',
                'data' => $teknisi,
            ], 200);
        }

        $teknisiId = DB::transaction(function () use ($validated, $primaryDokumen, $secondaryDokumen, $now, $request): int {
            $id = DB::table('teknisi')->insertGetId([
                'no_telepon' => $validated['no_telepon'],
                'pin_hash' => Hash::make($validated['pin']),
                'nama' => $validated['nama'],
                'domisili_kota' => $validated['domisili_kota'] ?? null,
                'kompetensi' => $validated['kompetensi'] ?? null,
                'dokumen_verifikasi' => $primaryDokumen,
                'status_verifikasi' => 'menunggu',
                'status_ketersediaan' => 'offline',
                'latitude' => null,
                'longitude' => null,
                'rating_rata' => 0.0,
                'created_at' => $now,
            ]);

            $ketExtra = self::buildDocumentLogSuffix($primaryDokumen, $secondaryDokumen);

            AuditLogger::record(
                aktorTipe: 'teknisi',
                aktorId: $id,
                aksi: 'register_teknisi',
                eventType: AuditLogger::EVENT_DATA_INSERT,
                objectType: 'teknisi',
                objectId: $id,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 201,
                keterangan: "objek=teknisi#{$id}; hasil=berhasil; ket=Registrasi akun teknisi baru menunggu verifikasi ({$validated['no_telepon']}){$ketExtra}",
                details: [
                    'nama' => $validated['nama'],
                    'no_telepon' => $validated['no_telepon'],
                    'domisili_kota' => $validated['domisili_kota'] ?? null,
                    'status_verifikasi' => 'menunggu',
                    'dokumen_verifikasi' => $primaryDokumen,
                    'dokumen_pendukung' => $secondaryDokumen,
                ],
                request: $request,
                createdAt: $now
            );

            return $id;
        });

        $dokumenList = self::syncTeknisiDocumentJson($teknisiId, $primaryDokumen, $secondaryDokumen);
        $teknisi = self::fetchTeknisiProfile($teknisiId, $secondaryDokumen, $dokumenList);

        return response()->json([
            'success' => true,
            'status_verifikasi' => 'menunggu',
            'message' => 'Registrasi teknisi berhasil, menunggu verifikasi Admin',
            'data' => $teknisi,
        ], 201);
    }

    /**
     * Memindahkan file dokumen_verifikasi & dokumen_pendukung ke storage/app/private/verifikasi.
     *
     * @return array{primary: ?string, secondary: ?string}
     */
    public static function storeUploadedTeknisiDocuments(Request $request): array
    {
        $targetDir = storage_path('app/private/verifikasi');
        if (! file_exists($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $dokumenPath = null;
        if ($request->hasFile('dokumen_verifikasi')) {
            $file = $request->file('dokumen_verifikasi');
            if ($file->isValid()) {
                $filename = time() . '_1_' . $file->getClientOriginalName();
                $file->move($targetDir, $filename);
                $dokumenPath = 'verifikasi/' . $filename;
            }
        }

        $dokumenPendukungPath = null;
        if ($request->hasFile('dokumen_pendukung')) {
            $file2 = $request->file('dokumen_pendukung');
            if ($file2->isValid()) {
                $filename2 = time() . '_2_' . $file2->getClientOriginalName();
                $file2->move($targetDir, $filename2);
                $dokumenPendukungPath = 'verifikasi/' . $filename2;
            }
        }

        return [
            'primary' => $dokumenPath ?? $dokumenPendukungPath,
            'secondary' => ($dokumenPath !== null) ? $dokumenPendukungPath : null,
        ];
    }

    public static function buildDocumentLogSuffix(?string $primary, ?string $secondary): string
    {
        $suffix = '';
        if ($primary) {
            $suffix .= "; dokumen_verifikasi={$primary}";
        }
        if ($secondary) {
            $suffix .= "; dokumen_pendukung={$secondary}";
        }

        return $suffix;
    }

    /**
     * Menyimpan / memperbarui berkas JSON pendamping storage/app/private/dokumen_teknisi_{id}.json.
     *
     * @return array<int, string>
     */
    public static function syncTeknisiDocumentJson(int $teknisiId, ?string $primary, ?string $secondary): array
    {
        $privateDir = storage_path('app/private');
        if (! file_exists($privateDir)) {
            mkdir($privateDir, 0755, true);
        }

        $jsonPath = storage_path("app/private/dokumen_teknisi_{$teknisiId}.json");
        $legacyJsonPath = storage_path("app/dokumen_teknisi_{$teknisiId}.json");

        $existingData = null;
        if (file_exists($jsonPath)) {
            $existingData = json_decode((string) @file_get_contents($jsonPath), true);
        } elseif (file_exists($legacyJsonPath)) {
            $existingData = json_decode((string) @file_get_contents($legacyJsonPath), true);
        }

        $resolvedPrimary = $primary ?? (is_array($existingData) ? ($existingData['dokumen_verifikasi'] ?? null) : null);
        $resolvedSecondary = $secondary ?? (is_array($existingData) ? ($existingData['dokumen_pendukung'] ?? null) : null);
        $dokumenList = array_values(array_filter([$resolvedPrimary, $resolvedSecondary]));

        if (! empty($dokumenList)) {
            @file_put_contents(
                $jsonPath,
                json_encode([
                    'teknisi_id' => $teknisiId,
                    'dokumen_verifikasi' => $resolvedPrimary,
                    'dokumen_pendukung' => $resolvedSecondary,
                    'dokumen_list' => $dokumenList,
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
            );
        }

        return $dokumenList;
    }

    public static function fetchTeknisiProfile(int $teknisiId, ?string $secondaryDokumen = null, array $dokumenList = []): ?object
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
            ->where('id', $teknisiId)
            ->first();

        if ($teknisi) {
            $teknisi->dokumen_pendukung = $secondaryDokumen;
            $teknisi->dokumen_list = $dokumenList;
        }

        return $teknisi;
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
            AuditLogger::record(
                aktorTipe: $validated['role'],
                aktorId: null,
                aksi: 'login_gagal',
                eventType: AuditLogger::EVENT_LOGIN_FAILED,
                objectType: $table,
                objectId: null,
                result: AuditLogger::RESULT_FAILED,
                statusCode: 404,
                keterangan: "objek={$table}; hasil=gagal; ket=Login gagal karena nomor telepon ({$validated['no_telepon']}) belum terdaftar",
                details: [
                    'role' => $validated['role'],
                    'no_telepon' => $validated['no_telepon'],
                    'code' => 'NOT_REGISTERED',
                ],
                request: $request
            );

            return response()->json([
                'success' => false,
                'code' => 'NOT_REGISTERED',
                'message' => 'Nomor telepon belum terdaftar. Silakan daftar akun terlebih dahulu.',
            ], 404);
        }

        if (! Hash::check($validated['pin'], $user->pin_hash)) {
            AuditLogger::record(
                aktorTipe: $validated['role'],
                aktorId: (int) $user->id,
                aksi: 'login_gagal',
                eventType: AuditLogger::EVENT_LOGIN_FAILED,
                objectType: $table,
                objectId: (int) $user->id,
                result: AuditLogger::RESULT_FAILED,
                statusCode: 401,
                keterangan: "objek={$table}#{$user->id}; hasil=gagal; ket=Login gagal karena PIN tidak sesuai ({$validated['no_telepon']})",
                details: [
                    'role' => $validated['role'],
                    'no_telepon' => $validated['no_telepon'],
                    'code' => 'WRONG_PIN',
                ],
                request: $request
            );

            return response()->json([
                'success' => false,
                'code' => 'WRONG_PIN',
                'message' => 'PIN yang Anda masukkan salah.',
            ], 401);
        }

        if ($validated['role'] === 'teknisi' && $user->status_verifikasi !== 'disetujui') {
            $statusVerif = (string) ($user->status_verifikasi ?? 'menunggu');

            AuditLogger::record(
                aktorTipe: 'teknisi',
                aktorId: (int) $user->id,
                aksi: 'login_teknisi_ditolak',
                eventType: AuditLogger::EVENT_UNAUTHORIZED_ACTION,
                objectType: 'teknisi',
                objectId: (int) $user->id,
                result: AuditLogger::RESULT_DENIED,
                statusCode: 403,
                keterangan: "objek=teknisi#{$user->id}; hasil=ditolak; ket=Login teknisi ditolak karena status_verifikasi={$statusVerif} ({$user->no_telepon})",
                details: [
                    'no_telepon' => $user->no_telepon,
                    'status_verifikasi' => $statusVerif,
                    'code' => $statusVerif === 'ditolak' ? 'VERIFICATION_REJECTED' : 'PENDING_VERIFICATION',
                ],
                request: $request
            );

            return $this->unapprovedTeknisiResponse($user);
        }

        return $this->issueLoginSuccessResponse($user, $validated['role'], true, $request);
    }

    public function checkTeknisiStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'no_telepon' => ['required', 'string'],
            'pin' => ['required', 'digits:6'],
        ]);

        $user = DB::table('teknisi')
            ->where('no_telepon', $validated['no_telepon'])
            ->first();

        if (! $user) {
            AuditLogger::record(
                aktorTipe: 'teknisi',
                aktorId: null,
                aksi: 'login_gagal',
                eventType: AuditLogger::EVENT_LOGIN_FAILED,
                objectType: 'teknisi',
                objectId: null,
                result: AuditLogger::RESULT_FAILED,
                statusCode: 404,
                keterangan: "objek=teknisi; hasil=gagal; ket=Cek status login teknisi gagal karena nomor ({$validated['no_telepon']}) belum terdaftar",
                details: [
                    'no_telepon' => $validated['no_telepon'],
                    'code' => 'NOT_REGISTERED',
                ],
                request: $request
            );

            return response()->json([
                'success' => false,
                'code' => 'NOT_REGISTERED',
                'message' => 'Nomor telepon teknisi belum terdaftar.',
            ], 404);
        }

        if (! Hash::check($validated['pin'], $user->pin_hash)) {
            AuditLogger::record(
                aktorTipe: 'teknisi',
                aktorId: (int) $user->id,
                aksi: 'login_gagal',
                eventType: AuditLogger::EVENT_LOGIN_FAILED,
                objectType: 'teknisi',
                objectId: (int) $user->id,
                result: AuditLogger::RESULT_FAILED,
                statusCode: 401,
                keterangan: "objek=teknisi#{$user->id}; hasil=gagal; ket=Cek status login teknisi gagal karena PIN tidak sesuai ({$validated['no_telepon']})",
                details: [
                    'no_telepon' => $validated['no_telepon'],
                    'code' => 'WRONG_PIN',
                ],
                request: $request
            );

            return response()->json([
                'success' => false,
                'code' => 'WRONG_PIN',
                'message' => 'PIN yang Anda masukkan salah.',
            ], 401);
        }

        if ($user->status_verifikasi !== 'disetujui') {
            return $this->unapprovedTeknisiResponse($user, 200);
        }

        return $this->issueLoginSuccessResponse($user, 'teknisi', false, $request);
    }

    private function unapprovedTeknisiResponse(object $user, int $httpStatus = 403): JsonResponse
    {
        $statusVerif = (string) ($user->status_verifikasi ?? 'menunggu');

        if ($statusVerif === 'ditolak') {
            $alasanPenolakan = $this->getLatestRejectionReason((int) $user->id);
            $message = $alasanPenolakan
                ? "Verifikasi akun Anda ditolak: {$alasanPenolakan}"
                : 'Verifikasi akun Anda ditolak oleh Admin. Silakan hubungi tim AcPair.';

            return response()->json([
                'success' => $httpStatus === 200,
                'code' => 'VERIFICATION_REJECTED',
                'status_verifikasi' => 'ditolak',
                'teknisi_id' => $user->id,
                'nama' => $user->nama,
                'no_telepon' => $user->no_telepon,
                'alasan_penolakan' => $alasanPenolakan,
                'catatan' => $alasanPenolakan,
                'message' => $message,
                'data' => [
                    'id' => $user->id,
                    'teknisi_id' => $user->id,
                    'nama' => $user->nama,
                    'no_telepon' => $user->no_telepon,
                    'status_verifikasi' => 'ditolak',
                    'status_ketersediaan' => $user->status_ketersediaan ?? 'offline',
                    'alasan_penolakan' => $alasanPenolakan,
                ],
            ], $httpStatus);
        }

        return response()->json([
            'success' => $httpStatus === 200,
            'code' => 'PENDING_VERIFICATION',
            'status_verifikasi' => 'menunggu',
            'teknisi_id' => $user->id,
            'nama' => $user->nama,
            'no_telepon' => $user->no_telepon,
            'message' => 'Akun Anda masih menunggu verifikasi Admin.',
            'data' => [
                'id' => $user->id,
                'teknisi_id' => $user->id,
                'nama' => $user->nama,
                'no_telepon' => $user->no_telepon,
                'status_verifikasi' => 'menunggu',
                'status_ketersediaan' => $user->status_ketersediaan ?? 'offline',
            ],
        ], $httpStatus);
    }

    private function issueLoginSuccessResponse(object $user, string $role, bool $writeActivityLog = true, ?Request $request = null): JsonResponse
    {
        unset($user->pin_hash);

        if ($role === 'pelanggan') {
            PelangganController::attachFotoProfilAttributes($user, $request);
        }

        $token = Str::random(60);

        Cache::put("auth_token_{$token}", [
            'role' => $role,
            'user_id' => $user->id,
            'no_telepon' => $user->no_telepon,
            'nama' => $user->nama,
        ], now()->addDays(7));

        if ($writeActivityLog) {
            AuditLogger::record(
                aktorTipe: $role,
                aktorId: (int) $user->id,
                aksi: 'login',
                eventType: AuditLogger::EVENT_LOGIN_SUCCESS,
                objectType: $role,
                objectId: (int) $user->id,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 200,
                keterangan: "objek={$role}#{$user->id}; hasil=berhasil; ket=Login berhasil melalui REST API",
                details: [
                    'role' => $role,
                    'no_telepon' => $user->no_telepon,
                    'nama' => $user->nama,
                ],
                request: $request
            );
        }

        return response()->json([
            'success' => true,
            'status_verifikasi' => $user->status_verifikasi ?? 'disetujui',
            'token' => $token,
            'data' => $user,
        ]);
    }

    private function getLatestRejectionReason(int $teknisiId): ?string
    {
        $log = DB::table('activity_log')
            ->where(function ($q) use ($teknisiId): void {
                $q->where('keterangan', 'like', "objek=teknisi#{$teknisiId};%")
                    ->orWhere('keterangan', 'like', "%teknisi#{$teknisiId}%");
            })
            ->where('aksi', 'verifikasi_teknisi_ditolak')
            ->orderByDesc('id')
            ->first();

        if (! $log || empty($log->keterangan)) {
            return null;
        }

        if (preg_match('/\|\s*catatan=(.+)$/s', (string) $log->keterangan, $matches)) {
            return trim($matches[1]);
        }

        return null;
    }
}
