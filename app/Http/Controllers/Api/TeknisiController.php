<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use App\Support\OrderBroadcastService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class TeknisiController extends Controller
{
    public function showProfil(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->ensureOwner($request, 'teknisi', $id, 'teknisi')) {
            return $denied;
        }

        $teknisi = DB::table('teknisi')
            ->select(
                'id',
                'no_telepon',
                'nama',
                'domisili_kota',
                'kompetensi',
                'dokumen_verifikasi',
                'foto_kamera_depan',
                'dokumen_ktp',
                'dokumen_sertifikat',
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

        $jumlahUlasan = DB::table('rating_ulasan')
            ->where('teknisi_id', $id)
            ->count();
        $ratingRata = (float) ($teknisi->rating_rata ?? 0.0);
        if ($jumlahUlasan > 0) {
            $avgSkor = round((float) DB::table('rating_ulasan')
                ->where('teknisi_id', $id)
                ->avg('skor'), 1);
            if ($avgSkor > 0 && $ratingRata !== $avgSkor) {
                DB::table('teknisi')
                    ->where('id', $id)
                    ->update(['rating_rata' => $avgSkor]);
                $ratingRata = $avgSkor;
            }
        }
        $teknisi->rating_rata = $ratingRata;
        $teknisi->jumlah_ulasan = $jumlahUlasan;
        $teknisi->jumlah_proses = DB::table('orders')
            ->where('teknisi_id', $id)
            ->whereIn('status', ['diterima', 'menuju_lokasi', 'dikerjakan'])
            ->count();
        $teknisi->jumlah_selesai = DB::table('orders')
            ->where('teknisi_id', $id)
            ->where('status', 'selesai')
            ->count();

        return response()->json([
            'success' => true,
            'data' => $teknisi,
        ]);
    }

    public function updateProfil(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->ensureOwner($request, 'teknisi', $id, 'teknisi')) {
            return $denied;
        }

        $teknisi = DB::table('teknisi')
            ->where('id', $id)
            ->first();

        if (! $teknisi) {
            return response()->json([
                'success' => false,
                'message' => 'Teknisi tidak ditemukan',
            ], 404);
        }

        $validated = $request->validate([
            'nama' => ['sometimes', 'nullable', 'string', 'max:255'],
            'no_telepon' => [
                'sometimes',
                'nullable',
                'string',
                'max:20',
                Rule::unique('teknisi', 'no_telepon')->ignore($id),
            ],
            'domisili_kota' => ['sometimes', 'nullable', 'string', 'max:100'],
            'kompetensi' => ['sometimes', 'nullable', 'string'],
            'foto_kamera_depan' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'dokumen_ktp' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'dokumen_verifikasi' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'dokumen_sertifikat' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf', 'max:5120'],
            'dokumen_pendukung' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf', 'max:5120'],
        ]);

        $uploaded = AuthController::storeUploadedTeknisiDocuments($request);
        $fotoKameraDepan = $uploaded['foto_kamera_depan'];
        $primaryDokumen = $uploaded['primary'];
        $secondaryDokumen = $uploaded['secondary'];

        $updateData = [];

        if (array_key_exists('nama', $validated) && $validated['nama'] !== null && trim((string) $validated['nama']) !== '') {
            $updateData['nama'] = trim((string) $validated['nama']);
        }

        if (array_key_exists('no_telepon', $validated) && $validated['no_telepon'] !== null && trim((string) $validated['no_telepon']) !== '') {
            $updateData['no_telepon'] = trim((string) $validated['no_telepon']);
        }

        if (array_key_exists('domisili_kota', $validated) && $validated['domisili_kota'] !== null) {
            $updateData['domisili_kota'] = trim((string) $validated['domisili_kota']);
        }

        if (array_key_exists('kompetensi', $validated) && $validated['kompetensi'] !== null) {
            $updateData['kompetensi'] = trim((string) $validated['kompetensi']);
        }

        if ($fotoKameraDepan !== null) {
            $updateData['foto_kamera_depan'] = $fotoKameraDepan;
        }

        if ($primaryDokumen !== null) {
            $updateData['dokumen_verifikasi'] = $primaryDokumen;
            $updateData['dokumen_ktp'] = $primaryDokumen;
        }

        if ($secondaryDokumen !== null) {
            $updateData['dokumen_sertifikat'] = $secondaryDokumen;
        }

        if ($updateData === []) {
            return response()->json([
                'success' => false,
                'message' => 'Minimal satu field profil harus dikirim untuk diperbarui',
            ], 422);
        }

        $kolomDiubah = implode(', ', array_keys($updateData));

        DB::transaction(function () use ($id, $updateData, $kolomDiubah, $fotoKameraDepan, $primaryDokumen, $secondaryDokumen, $request): void {
            if ($updateData !== []) {
                DB::table('teknisi')
                    ->where('id', $id)
                    ->update($updateData);
            }

            $ketExtra = AuthController::buildDocumentLogSuffix($primaryDokumen, $secondaryDokumen, $fotoKameraDepan);

            AuditLogger::record(
                aktorTipe: 'teknisi',
                aktorId: $id,
                aksi: 'update_profil_teknisi',
                eventType: AuditLogger::EVENT_DATA_UPDATE,
                objectType: 'teknisi',
                objectId: $id,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 200,
                keterangan: "objek=teknisi#{$id}; hasil=berhasil; ket=Profil teknisi diperbarui (kolom: {$kolomDiubah}){$ketExtra}",
                details: [
                    'updated_fields' => array_keys($updateData),
                    'foto_kamera_depan' => $fotoKameraDepan,
                    'dokumen_ktp' => $primaryDokumen,
                    'dokumen_verifikasi' => $primaryDokumen,
                    'dokumen_sertifikat' => $secondaryDokumen,
                    'dokumen_pendukung' => $secondaryDokumen,
                ],
                request: $request
            );
        });

        $finalFotoKameraDepan = $fotoKameraDepan ?? ($teknisi->foto_kamera_depan ?? null);
        $finalPrimary = $primaryDokumen ?? ($teknisi->dokumen_ktp ?? $teknisi->dokumen_verifikasi);
        $finalSertifikat = $secondaryDokumen ?? ($teknisi->dokumen_sertifikat ?? null);
        $dokumenList = AuthController::syncTeknisiDocumentJson($id, $finalPrimary, $finalSertifikat, $finalFotoKameraDepan);
        $updated = AuthController::fetchTeknisiProfile($id, $finalSertifikat, $dokumenList);

        if ($updated) {
            $updated->rating_rata = (float) ($updated->rating_rata ?? 0.0);
            $updated->jumlah_ulasan = DB::table('rating_ulasan')
                ->where('teknisi_id', $id)
                ->count();
        }

        return response()->json([
            'success' => true,
            'message' => 'Data dan dokumen profil teknisi berhasil diperbarui.',
            'data' => $updated,
        ]);
    }

    public function updatePin(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->ensureOwner($request, 'teknisi', $id, 'teknisi')) {
            return $denied;
        }

        $teknisi = DB::table('teknisi')
            ->select('id', 'no_telepon', 'pin_hash')
            ->where('id', $id)
            ->first();

        if (! $teknisi) {
            return response()->json([
                'success' => false,
                'message' => 'Teknisi tidak ditemukan',
            ], 404);
        }

        $currentPin = (string) ($request->input('pin_lama')
            ?? $request->input('current_pin')
            ?? $request->input('old_pin')
            ?? '');
        $newPin = (string) ($request->input('pin_baru')
            ?? $request->input('new_pin')
            ?? $request->input('pin')
            ?? '');

        if (! preg_match('/^\d{6}$/', trim($currentPin))) {
            return response()->json([
                'success' => false,
                'message' => 'PIN saat ini wajib terdiri dari 6 digit angka.',
            ], 422);
        }

        if (! preg_match('/^\d{6}$/', trim($newPin))) {
            return response()->json([
                'success' => false,
                'message' => 'PIN baru wajib terdiri dari 6 digit angka.',
            ], 422);
        }

        if (! Hash::check(trim($currentPin), $teknisi->pin_hash)) {
            return response()->json([
                'success' => false,
                'message' => 'PIN saat ini yang Anda masukkan tidak sesuai.',
            ], 422);
        }

        if (trim($newPin) === trim($currentPin)) {
            return response()->json([
                'success' => false,
                'message' => 'PIN baru tidak boleh sama dengan PIN saat ini.',
            ], 422);
        }

        DB::transaction(function () use ($id, $teknisi, $newPin, $request): void {
            DB::table('teknisi')
                ->where('id', $id)
                ->update([
                    'pin_hash' => Hash::make(trim($newPin)),
                ]);

            AuditLogger::record(
                aktorTipe: 'teknisi',
                aktorId: $id,
                aksi: 'ubah_pin_teknisi',
                eventType: AuditLogger::EVENT_DATA_UPDATE,
                objectType: 'teknisi',
                objectId: $id,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 200,
                keterangan: "objek=teknisi#{$id}; hasil=berhasil; ket=PIN keamanan teknisi ({$teknisi->no_telepon}) diperbarui",
                details: [
                    'no_telepon' => $teknisi->no_telepon,
                ],
                request: $request
            );
        });

        AuthController::revokeUserAuthTokens('teknisi', $id);

        return response()->json([
            'success' => true,
            'message' => 'PIN keamanan akun berhasil diperbarui. Silakan login ulang dengan PIN baru.',
        ]);
    }
    public function reapply(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['nullable', 'string', 'max:255'],
            'pin' => ['nullable', 'digits:6'],
            'pin_lama' => ['nullable', 'digits:6'],
            'current_pin' => ['nullable', 'digits:6'],
            'pin_baru' => ['nullable', 'digits:6'],
            'new_pin' => ['nullable', 'digits:6'],
            'domisili_kota' => ['nullable', 'string', 'max:100'],
            'kompetensi' => ['nullable', 'string'],
            'foto_kamera_depan' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'dokumen_ktp' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'dokumen_verifikasi' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'dokumen_sertifikat' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf', 'max:5120'],
            'dokumen_pendukung' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf', 'max:5120'],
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

        if (! $this->authenticateTeknisiReapply($request, $teknisi, $validated)) {
            AuditLogger::record(
                aktorTipe: 'teknisi',
                aktorId: $id,
                aksi: 'reapply_teknisi_ditolak',
                eventType: AuditLogger::EVENT_UNAUTHORIZED_ACTION,
                objectType: 'teknisi',
                objectId: $id,
                result: AuditLogger::RESULT_DENIED,
                statusCode: 401,
                keterangan: "objek=teknisi#{$id}; hasil=ditolak; ket=Autentikasi pengajuan ulang verifikasi teknisi gagal (token/PIN tidak valid)",
                details: [
                    'reason' => 'invalid_authentication',
                ],
                request: $request
            );

            return response()->json([
                'success' => false,
                'code' => 'UNAUTHENTICATED',
                'message' => 'Autentikasi gagal. Sertakan PIN akun yang sesuai atau token teknisi yang valid.',
            ], 401);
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
        $fotoKameraDepan = $uploaded['foto_kamera_depan'];
        $primaryDokumen = $uploaded['primary'];
        $secondaryDokumen = $uploaded['secondary'];

        $finalFotoKameraDepan = $fotoKameraDepan ?? ($teknisi->foto_kamera_depan ?? null);
        $finalPrimary = $primaryDokumen ?? ($teknisi->dokumen_ktp ?? $teknisi->dokumen_verifikasi);
        $finalSertifikat = $secondaryDokumen ?? ($teknisi->dokumen_sertifikat ?? null);

        $updateData = [
            'nama' => isset($validated['nama']) && trim($validated['nama']) !== '' ? trim($validated['nama']) : $teknisi->nama,
            'domisili_kota' => $validated['domisili_kota'] ?? $teknisi->domisili_kota,
            'kompetensi' => $validated['kompetensi'] ?? $teknisi->kompetensi,
            'foto_kamera_depan' => $finalFotoKameraDepan,
            'dokumen_ktp' => $finalPrimary,
            'dokumen_verifikasi' => $finalPrimary,
            'dokumen_sertifikat' => $finalSertifikat,
            'status_verifikasi' => 'menunggu',
        ];

        $newPin = $validated['pin_baru']
            ?? $validated['new_pin']
            ?? ((! empty($validated['pin_lama']) || ! empty($validated['current_pin'])) ? ($validated['pin'] ?? null) : null);

        if (! empty($newPin)) {
            $updateData['pin_hash'] = Hash::make($newPin);
        }

        DB::transaction(function () use ($id, $teknisi, $updateData, $finalFotoKameraDepan, $finalPrimary, $finalSertifikat, $fotoKameraDepan, $primaryDokumen, $secondaryDokumen, $request): void {
            DB::table('teknisi')
                ->where('id', $id)
                ->update($updateData);

            $ketExtra = AuthController::buildDocumentLogSuffix($primaryDokumen, $secondaryDokumen, $fotoKameraDepan);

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
                    'foto_kamera_depan' => $finalFotoKameraDepan,
                    'dokumen_ktp' => $finalPrimary,
                    'dokumen_verifikasi' => $finalPrimary,
                    'dokumen_sertifikat' => $finalSertifikat,
                    'dokumen_pendukung' => $finalSertifikat,
                ],
                request: $request
            );
        });

        if (! empty($newPin)) {
            AuthController::revokeUserAuthTokens('teknisi', $id);
        }

        $dokumenList = AuthController::syncTeknisiDocumentJson($id, $finalPrimary, $finalSertifikat, $finalFotoKameraDepan);
        $updated = AuthController::fetchTeknisiProfile($id, $finalSertifikat, $dokumenList);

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
        if ($denied = $this->ensureOwner($request, 'teknisi', $id, 'teknisi')) {
            return $denied;
        }

        $request->validate([
            'foto_kamera_depan' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'dokumen_ktp' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'dokumen_verifikasi' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'dokumen_sertifikat' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf', 'max:5120'],
            'dokumen_pendukung' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf', 'max:5120'],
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
        $fotoKameraDepan = $uploaded['foto_kamera_depan'];
        $primaryDokumen = $uploaded['primary'];
        $secondaryDokumen = $uploaded['secondary'];

        if (! $fotoKameraDepan && ! $primaryDokumen && ! $secondaryDokumen) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada file dokumen yang diunggah.',
            ], 422);
        }

        $finalFotoKameraDepan = $fotoKameraDepan ?? ($teknisi->foto_kamera_depan ?? null);
        $finalPrimary = $primaryDokumen ?? ($teknisi->dokumen_ktp ?? $teknisi->dokumen_verifikasi);
        $finalSertifikat = $secondaryDokumen ?? ($teknisi->dokumen_sertifikat ?? null);

        DB::transaction(function () use ($id, $teknisi, $finalFotoKameraDepan, $finalPrimary, $finalSertifikat, $fotoKameraDepan, $primaryDokumen, $secondaryDokumen, $request): void {
            DB::table('teknisi')
                ->where('id', $id)
                ->update([
                    'foto_kamera_depan' => $finalFotoKameraDepan,
                    'dokumen_ktp' => $finalPrimary,
                    'dokumen_verifikasi' => $finalPrimary,
                    'dokumen_sertifikat' => $finalSertifikat,
                ]);

            $ketExtra = AuthController::buildDocumentLogSuffix($primaryDokumen, $secondaryDokumen, $fotoKameraDepan);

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
                    'foto_kamera_depan' => $finalFotoKameraDepan,
                    'dokumen_ktp' => $finalPrimary,
                    'dokumen_verifikasi' => $finalPrimary,
                    'dokumen_sertifikat' => $finalSertifikat,
                    'dokumen_pendukung' => $finalSertifikat,
                ],
                request: $request
            );
        });

        $dokumenList = AuthController::syncTeknisiDocumentJson($id, $finalPrimary, $finalSertifikat, $finalFotoKameraDepan);
        $updated = AuthController::fetchTeknisiProfile($id, $finalSertifikat, $dokumenList);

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
                'foto_kamera_depan',
                'dokumen_ktp',
                'dokumen_sertifikat',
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
            return response()->json([
                'success' => true,
                'status_verifikasi' => 'disetujui',
                'teknisi_id' => $teknisi->id,
                'message' => 'Akun teknisi telah disetujui. Silakan login untuk mendapatkan token sesi.',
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

    public function dashboard(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->ensureOwner($request, 'teknisi', $id, 'teknisi')) {
            return $denied;
        }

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

        $radiusKm = OrderBroadcastService::resolveRadiusKm(
            $request->query('radius_km') ?? $request->input('radius_km')
        );
        $overrideLat = $request->query('latitude') ?? $request->query('lat');
        $overrideLng = $request->query('longitude') ?? $request->query('lng');

        $jumlahProsesQuery = DB::table('orders')->where('orders.teknisi_id', $id);
        OrderBroadcastService::applyBlockingOrderFilter($jumlahProsesQuery);
        $jumlahProses = $jumlahProsesQuery->count();

        $jumlahSelesai = DB::table('orders')
            ->where('orders.teknisi_id', $id)
            ->where('orders.status', 'selesai')
            ->whereExists(function ($sub): void {
                $sub->select(DB::raw(1))
                    ->from('pembayaran')
                    ->whereColumn('pembayaran.order_id', 'orders.id')
                    ->where('pembayaran.status', 'settlement');
            })
            ->count();

        $jumlahUlasan = DB::table('rating_ulasan')
            ->where('teknisi_id', $id)
            ->count();
        $teknisiRatingRata = (float) ($teknisi->rating_rata ?? 0.0);
        if ($jumlahUlasan > 0) {
            $avgSkor = round((float) DB::table('rating_ulasan')
                ->where('teknisi_id', $id)
                ->avg('skor'), 1);
            if ($avgSkor > 0 && $teknisiRatingRata !== $avgSkor) {
                DB::table('teknisi')
                    ->where('id', $id)
                    ->update(['rating_rata' => $avgSkor]);
                $teknisiRatingRata = $avgSkor;
            }
        }
        $teknisi->rating_rata = $teknisiRatingRata;
        $teknisi->jumlah_ulasan = $jumlahUlasan;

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
            $order->foto_profil_pelanggan = PelangganController::buildFotoProfilUrl(
                (int) ($order->pelanggan_id ?? 0),
                $order->foto_profil_pelanggan ?? null,
                app()->bound('request') ? request() : null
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

            $temuanList = TemuanController::fetchByOrderId((int) $order->id);
            $order->temuan_tambahan = $temuanList;
            $order->temuan = $temuanList;

            return $order;
        };

        $effectiveTechLat = OrderBroadcastService::hasValidCoordinates($overrideLat, $overrideLng)
            ? (float) $overrideLat
            : ($teknisi->latitude ?? null);
        $effectiveTechLng = OrderBroadcastService::hasValidCoordinates($overrideLat, $overrideLng)
            ? (float) $overrideLng
            : ($teknisi->longitude ?? null);

        if (
            $teknisi->status_ketersediaan === 'online'
            && $teknisi->status_verifikasi === 'disetujui'
            && $jumlahProses === 0
        ) {
            $pesananTersediaQuery = DB::table('orders')
                ->leftJoin('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
                ->leftJoin('layanan', 'orders.layanan_id', '=', 'layanan.id')
                ->leftJoin('unit_ac', 'orders.unit_ac_id', '=', 'unit_ac.id')
                ->leftJoin('rating_ulasan', 'rating_ulasan.order_id', '=', 'orders.id')
                ->select($orderColumns)
                ->where('orders.status', 'menunggu_teknisi')
                ->whereNull('orders.teknisi_id');

            OrderBroadcastService::applyScheduleVisibilityFilter($pesananTersediaQuery, 'orders');

            $rawPesananTersedia = $pesananTersediaQuery
                ->orderByDesc('orders.id')
                ->get()
                ->map($formatOrder);
        } else {
            $rawPesananTersedia = collect();
        }

        $pesananTersedia = OrderBroadcastService::filterAndSortOrdersForTeknisi(
            $teknisi,
            $rawPesananTersedia,
            $radiusKm,
            $overrideLat,
            $overrideLng
        );

        $jumlahPesananMasuk = $pesananTersedia->count();

        $pesananAktifQuery = DB::table('orders')
            ->leftJoin('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->leftJoin('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('unit_ac', 'orders.unit_ac_id', '=', 'unit_ac.id')
            ->leftJoin('rating_ulasan', 'rating_ulasan.order_id', '=', 'orders.id')
            ->select($orderColumns)
            ->where('orders.teknisi_id', $id);
        OrderBroadcastService::applyBlockingOrderFilter($pesananAktifQuery);

        $pesananAktif = $pesananAktifQuery
            ->orderByDesc('orders.id')
            ->get()
            ->map($formatOrder)
            ->map(static fn (object $o): object => OrderBroadcastService::attachDistanceToOrder(
                $o,
                $effectiveTechLat,
                $effectiveTechLng,
                $radiusKm
            ));

        $riwayatPesananQuery = DB::table('orders')
            ->leftJoin('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->leftJoin('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('unit_ac', 'orders.unit_ac_id', '=', 'unit_ac.id')
            ->leftJoin('rating_ulasan', 'rating_ulasan.order_id', '=', 'orders.id')
            ->select($orderColumns)
            ->where('orders.teknisi_id', $id);
        OrderBroadcastService::applyCompletedHistoryFilter($riwayatPesananQuery);

        $riwayatPesanan = $riwayatPesananQuery
            ->orderByDesc('orders.id')
            ->get()
            ->map($formatOrder);

        return response()->json([
            'success' => true,
            'data' => [
                'teknisi' => $teknisi,
                'rating_rata' => $teknisiRatingRata,
                'jumlah_ulasan' => $jumlahUlasan,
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

    public function orders(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->ensureOwner($request, 'teknisi', $id, 'teknisi')) {
            return $denied;
        }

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

        $jumlahUlasan = DB::table('rating_ulasan')
            ->where('teknisi_id', $id)
            ->count();
        $teknisiRatingRata = (float) ($teknisi->rating_rata ?? 0.0);
        if ($jumlahUlasan > 0) {
            $avgSkor = round((float) DB::table('rating_ulasan')
                ->where('teknisi_id', $id)
                ->avg('skor'), 1);
            if ($avgSkor > 0 && $teknisiRatingRata !== $avgSkor) {
                DB::table('teknisi')
                    ->where('id', $id)
                    ->update(['rating_rata' => $avgSkor]);
                $teknisiRatingRata = $avgSkor;
            }
        }
        $teknisi->rating_rata = $teknisiRatingRata;
        $teknisi->jumlah_ulasan = $jumlahUlasan;

        $jumlahProsesQuery = DB::table('orders')->where('orders.teknisi_id', $id);
        OrderBroadcastService::applyBlockingOrderFilter($jumlahProsesQuery);
        $jumlahProses = $jumlahProsesQuery->count();

        $jumlahSelesai = DB::table('orders')
            ->where('orders.teknisi_id', $id)
            ->where('orders.status', 'selesai')
            ->whereExists(function ($sub): void {
                $sub->select(DB::raw(1))
                    ->from('pembayaran')
                    ->whereColumn('pembayaran.order_id', 'orders.id')
                    ->where('pembayaran.status', 'settlement');
            })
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
            $order->foto_profil_pelanggan = PelangganController::buildFotoProfilUrl(
                (int) ($order->pelanggan_id ?? 0),
                $order->foto_profil_pelanggan ?? null,
                app()->bound('request') ? request() : null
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

            $temuanList = TemuanController::fetchByOrderId((int) $order->id);
            $order->temuan_tambahan = $temuanList;
            $order->temuan = $temuanList;

            return $order;
        };

        $pesananAktifQuery = DB::table('orders')
            ->leftJoin('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->leftJoin('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('unit_ac', 'orders.unit_ac_id', '=', 'unit_ac.id')
            ->leftJoin('rating_ulasan', 'rating_ulasan.order_id', '=', 'orders.id')
            ->select($orderColumns)
            ->where('orders.teknisi_id', $id);
        OrderBroadcastService::applyBlockingOrderFilter($pesananAktifQuery);

        $pesananAktif = $pesananAktifQuery
            ->orderByDesc('orders.id')
            ->get()
            ->map($formatOrder);

        $riwayatPesananQuery = DB::table('orders')
            ->leftJoin('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->leftJoin('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('unit_ac', 'orders.unit_ac_id', '=', 'unit_ac.id')
            ->leftJoin('rating_ulasan', 'rating_ulasan.order_id', '=', 'orders.id')
            ->select($orderColumns)
            ->where('orders.teknisi_id', $id);
        OrderBroadcastService::applyCompletedHistoryFilter($riwayatPesananQuery);

        $riwayatPesanan = $riwayatPesananQuery
            ->orderByDesc('orders.id')
            ->get()
            ->map($formatOrder);

        return response()->json([
            'success' => true,
            'message' => 'Data pesanan teknisi berhasil diambil',
            'data' => [
                'teknisi' => $teknisi,
                'rating_rata' => $teknisiRatingRata,
                'jumlah_ulasan' => $jumlahUlasan,
                'jumlah_proses' => $jumlahProses,
                'jumlah_selesai' => $jumlahSelesai,
                'pesanan_aktif' => $pesananAktif,
                'riwayat_pesanan' => $riwayatPesanan,
                'riwayat' => $riwayatPesanan,
            ],
        ]);
    }

    public function riwayat(Request $request, int $id): JsonResponse
    {
        return $this->orders($request, $id);
    }

    public function rating(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->ensureOwner($request, 'teknisi', $id, 'teknisi')) {
            return $denied;
        }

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
            ->get()
            ->map(static function (object $item): object {
                $item->foto_profil_pelanggan = PelangganController::buildFotoProfilUrl(
                    (int) ($item->pelanggan_id ?? 0),
                    $item->foto_profil_pelanggan ?? null,
                    app()->bound('request') ? request() : null
                );

                return $item;
            });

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
        if ($denied = $this->ensureOwner($request, 'teknisi', $id, 'teknisi')) {
            return $denied;
        }

        $validated = $request->validate([
            'status_ketersediaan' => ['required', 'in:online,offline,nonaktif'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'order_id' => ['nullable', 'integer'],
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
        $now = now();

        $requestedOrderId = isset($validated['order_id']) ? (int) $validated['order_id'] : null;

        $trackingResult = DB::transaction(function () use (
            $id,
            $updateData,
            $previousStatus,
            $validated,
            $requestedOrderId,
            $coordInfo,
            $now,
            $request
        ): array {
            DB::table('teknisi')
                ->where('id', $id)
                ->update($updateData);

            $trackingLogged = false;
            $loggedOrderIds = [];
            $skippedOrders = [];
            $orderNotFoundOrUnassigned = false;

            if (
                isset($updateData['latitude'], $updateData['longitude'])
                && OrderBroadcastService::hasValidCoordinates($updateData['latitude'], $updateData['longitude'])
            ) {
                if ($requestedOrderId !== null) {
                    $targetOrder = DB::table('orders')
                        ->select('id', 'status')
                        ->where('id', $requestedOrderId)
                        ->where('teknisi_id', $id)
                        ->first();

                    if (! $targetOrder) {
                        $orderNotFoundOrUnassigned = true;
                    } elseif (OrderBroadcastService::isTrackableOrderStatus((string) $targetOrder->status)) {
                        DB::table('tracking_log')->insert([
                            'order_id' => (int) $targetOrder->id,
                            'latitude' => (float) $updateData['latitude'],
                            'longitude' => (float) $updateData['longitude'],
                            'waktu' => $now,
                        ]);
                        $trackingLogged = true;
                        $loggedOrderIds[] = (int) $targetOrder->id;
                    } else {
                        $skippedOrders[] = [
                            'order_id' => (int) $targetOrder->id,
                            'status' => (string) $targetOrder->status,
                        ];
                    }
                } else {
                    $candidateOrders = DB::table('orders')
                        ->select('id', 'status')
                        ->where('teknisi_id', $id)
                        ->whereIn('status', OrderBroadcastService::ACTIVE_ORDER_STATUSES)
                        ->get();

                    foreach ($candidateOrders as $candidateOrder) {
                        if (OrderBroadcastService::isTrackableOrderStatus((string) $candidateOrder->status)) {
                            DB::table('tracking_log')->insert([
                                'order_id' => (int) $candidateOrder->id,
                                'latitude' => (float) $updateData['latitude'],
                                'longitude' => (float) $updateData['longitude'],
                                'waktu' => $now,
                            ]);
                            $trackingLogged = true;
                            $loggedOrderIds[] = (int) $candidateOrder->id;
                        } else {
                            $skippedOrders[] = [
                                'order_id' => (int) $candidateOrder->id,
                                'status' => (string) $candidateOrder->status,
                            ];
                        }
                    }
                }
            }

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
                    'tracking_logged' => $trackingLogged,
                    'logged_order_ids' => $loggedOrderIds,
                    'skipped_orders' => $skippedOrders,
                ],
                request: $request,
                createdAt: $now
            );

            return [
                'tracking_logged' => $trackingLogged,
                'logged_order_ids' => $loggedOrderIds,
                'skipped_orders' => $skippedOrders,
                'order_not_found_or_unassigned' => $orderNotFoundOrUnassigned,
            ];
        });

        $teknisi->status_ketersediaan = $validated['status_ketersediaan'];
        if (array_key_exists('latitude', $updateData)) {
            $teknisi->latitude = $updateData['latitude'];
        }
        if (array_key_exists('longitude', $updateData)) {
            $teknisi->longitude = $updateData['longitude'];
        }

        $message = 'Status ketersediaan teknisi berhasil diperbarui';
        $responsePayload = [
            'success' => true,
            'message' => $message,
            'tracking_logged' => $trackingResult['tracking_logged'],
            'data' => $teknisi,
        ];

        if ($trackingResult['order_not_found_or_unassigned']) {
            $responsePayload['message'] = "Status ketersediaan teknisi berhasil diperbarui. Titik tracking tidak disimpan karena order #{$requestedOrderId} tidak ditemukan atau bukan milik teknisi ini.";
            $responsePayload['tracking_skipped_reason'] = 'ORDER_NOT_FOUND_OR_UNASSIGNED';
        } elseif (! $trackingResult['tracking_logged'] && $trackingResult['skipped_orders'] !== []) {
            $firstSkipped = $trackingResult['skipped_orders'][0];
            $responsePayload['message'] = "Status ketersediaan teknisi berhasil diperbarui. Titik tracking tidak disimpan karena order #{$firstSkipped['order_id']} sudah berstatus {$firstSkipped['status']}.";
            $responsePayload['tracking_skipped_reason'] = 'ORDER_STATUS_NOT_TRACKABLE';
            $responsePayload['skipped_orders'] = $trackingResult['skipped_orders'];
        } elseif ($trackingResult['skipped_orders'] !== []) {
            $responsePayload['skipped_orders'] = $trackingResult['skipped_orders'];
        }

        return response()->json($responsePayload);
    }

    /**
     * Memverifikasi kepemilikan akun teknisi saat reapply melalui Bearer token aktif atau PIN akun.
     *
     * @param  array<string, mixed>  $validated
     */
    private function authenticateTeknisiReapply(Request $request, object $teknisi, array $validated): bool
    {
        $bearerToken = $request->bearerToken();
        if (is_string($bearerToken) && $bearerToken !== '') {
            $tokenData = Cache::get("auth_token_{$bearerToken}");
            if (
                is_array($tokenData)
                && ($tokenData['role'] ?? null) === 'teknisi'
                && (int) ($tokenData['user_id'] ?? 0) === (int) $teknisi->id
            ) {
                $pinResetAt = Cache::get("auth_pin_reset_at_teknisi_{$teknisi->id}");
                if ($pinResetAt === null || (int) ($tokenData['issued_at'] ?? 0) > (int) $pinResetAt) {
                    return true;
                }
            }
        }

        $authPin = (string) ($validated['pin_lama']
            ?? $validated['current_pin']
            ?? $validated['pin']
            ?? '');

        if ($authPin === '' || empty($teknisi->pin_hash)) {
            return false;
        }

        return Hash::check(trim($authPin), (string) $teknisi->pin_hash);
    }
}
