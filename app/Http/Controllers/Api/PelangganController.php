<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use App\Support\MediaStorage;
use Closure;
use finfo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class PelangganController extends Controller
{
    private const MAX_PROFILE_PHOTO_BYTES = 5 * 1024 * 1024; // 5 MB

    private const MIME_TO_EXTENSION = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const ALLOWED_PROFILE_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    public function showProfil(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->ensureOwner($request, 'pelanggan', $id, 'pelanggan')) {
            return $denied;
        }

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

        self::attachFotoProfilAttributes($pelanggan, $request);

        return response()->json([
            'success' => true,
            'data' => $pelanggan,
        ]);
    }

    public function updateProfil(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->ensureOwner($request, 'pelanggan', $id, 'pelanggan')) {
            return $denied;
        }

        $validated = $request->validate([
            'nama' => ['sometimes', 'nullable', 'string', 'max:255'],
            'alamat_detail' => ['sometimes', 'nullable', 'string'],
            'lokasi_lat' => ['sometimes', 'nullable', 'numeric'],
            'lokasi_lng' => ['sometimes', 'nullable', 'numeric'],
            'foto_profil' => self::profilePhotoValidationRules(false),
            'foto' => self::profilePhotoValidationRules(false),
            'avatar' => self::profilePhotoValidationRules(false),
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

        $storedFotoPath = self::storeUploadedProfilePhoto($request, $id);
        if ($storedFotoPath !== null) {
            $updateData['foto_profil'] = $storedFotoPath;
        }

        if ($updateData === []) {
            return response()->json([
                'success' => false,
                'message' => 'Minimal satu field profil harus dikirim untuk diperbarui',
            ], 422);
        }

        $kolomDiubah = implode(', ', array_keys($updateData));

        DB::transaction(function () use ($id, $updateData, $kolomDiubah, $storedFotoPath, $request): void {
            DB::table('pelanggan')
                ->where('id', $id)
                ->update($updateData);

            $ketFoto = $storedFotoPath !== null ? "; foto_profil={$storedFotoPath}" : '';

            AuditLogger::record(
                aktorTipe: 'pelanggan',
                aktorId: $id,
                aksi: 'update_profil_pelanggan',
                eventType: AuditLogger::EVENT_DATA_UPDATE,
                objectType: 'pelanggan',
                objectId: $id,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 200,
                keterangan: "objek=pelanggan#{$id}; hasil=berhasil; ket=Profil pelanggan diperbarui (kolom: {$kolomDiubah}){$ketFoto}",
                details: [
                    'updated_fields' => array_keys($updateData),
                    'foto_profil_path' => $storedFotoPath,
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

        if ($user) {
            $user->total_unit_ac = DB::table('unit_ac')
                ->where('pelanggan_id', $id)
                ->count();

            $user->total_servis_selesai = DB::table('orders')
                ->where('pelanggan_id', $id)
                ->where('status', 'selesai')
                ->count();

            self::attachFotoProfilAttributes($user, $request);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data berhasil disimpan',
            'data' => $user,
        ]);
    }

    public function uploadFotoProfil(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->ensureOwner($request, 'pelanggan', $id, 'pelanggan')) {
            return $denied;
        }

        $exists = DB::table('pelanggan')
            ->where('id', $id)
            ->exists();

        if (! $exists) {
            return response()->json([
                'success' => false,
                'message' => 'Pelanggan tidak ditemukan',
            ], 404);
        }

        $fileField = 'foto_profil';
        if (! $request->hasFile('foto_profil')) {
            if ($request->hasFile('foto')) {
                $fileField = 'foto';
            } elseif ($request->hasFile('avatar')) {
                $fileField = 'avatar';
            }
        }

        $request->validate([
            $fileField => self::profilePhotoValidationRules(true),
        ]);

        $storedFotoPath = self::storeUploadedProfilePhoto($request, $id);
        if ($storedFotoPath === null) {
            return response()->json([
                'success' => false,
                'message' => 'File foto profil tidak valid atau gagal diunggah.',
            ], 422);
        }

        DB::transaction(function () use ($id, $storedFotoPath, $request): void {
            DB::table('pelanggan')
                ->where('id', $id)
                ->update([
                    'foto_profil' => $storedFotoPath,
                ]);

            AuditLogger::record(
                aktorTipe: 'pelanggan',
                aktorId: $id,
                aksi: 'upload_foto_profil_pelanggan',
                eventType: AuditLogger::EVENT_DATA_UPDATE,
                objectType: 'pelanggan',
                objectId: $id,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 200,
                keterangan: "objek=pelanggan#{$id}; hasil=berhasil; ket=Foto profil pelanggan diperbarui; foto_profil={$storedFotoPath}",
                details: [
                    'foto_profil_path' => $storedFotoPath,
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

        if ($user) {
            $user->total_unit_ac = DB::table('unit_ac')
                ->where('pelanggan_id', $id)
                ->count();

            $user->total_servis_selesai = DB::table('orders')
                ->where('pelanggan_id', $id)
                ->where('status', 'selesai')
                ->count();

            self::attachFotoProfilAttributes($user, $request);
        }

        return response()->json([
            'success' => true,
            'message' => 'Foto profil pelanggan berhasil disimpan.',
            'data' => $user,
        ]);
    }

    public function showFotoProfil(Request $request, int $id): Response
    {
        $pelanggan = DB::table('pelanggan')
            ->select('id', 'nama', 'foto_profil')
            ->where('id', $id)
            ->first();

        if (! $pelanggan) {
            return response()->json([
                'success' => false,
                'message' => 'Pelanggan tidak ditemukan.',
            ], 404);
        }

        if ($request->filled('path') || $request->filled('file')) {
            $queryCandidate = (string) ($request->query('path') ?? $request->query('file') ?? '');
            if (str_contains($queryCandidate, '..') || str_contains($queryCandidate, "\0")) {
                $this->recordDeniedPhotoAccess($request, $id, 'invalid_query_path_traversal');

                return response()->json([
                    'success' => false,
                    'message' => 'Path foto profil tidak valid.',
                ], 403);
            }
        }

        $rawFotoPath = trim((string) ($pelanggan->foto_profil ?? ''));
        if ($rawFotoPath === '') {
            return response()->json([
                'success' => false,
                'message' => 'Foto profil pelanggan belum tersedia.',
            ], 404);
        }

        $relativeFile = self::normalizePrivateProfileFilename($rawFotoPath);
        if (
            $relativeFile === ''
            || str_contains($rawFotoPath, '..')
            || str_contains($relativeFile, '..')
            || str_contains($relativeFile, '/')
            || str_contains($relativeFile, "\0")
        ) {
            $this->recordDeniedPhotoAccess($request, $id, 'invalid_path_traversal');

            return response()->json([
                'success' => false,
                'message' => 'Path foto profil tidak valid.',
            ], 403);
        }

        $isAdmin = $request->hasSession() && $request->session()->has('admin_id');
        $authRole = $this->authRole($request);
        $authUserId = $this->authUserId($request);

        if (($authRole === null || $authUserId === null) && $request->bearerToken()) {
            $tokenData = Cache::get('auth_token_' . $request->bearerToken());
            if (is_array($tokenData) && ! empty($tokenData['role']) && ! empty($tokenData['user_id'])) {
                $authRole = (string) $tokenData['role'];
                $authUserId = (int) $tokenData['user_id'];
            }
        }

        $isOwnerPelanggan = $authRole === 'pelanggan' && $authUserId === $id;
        $isAssignedTeknisi = $authRole === 'teknisi'
            && $authUserId !== null
            && DB::table('orders')
                ->where('pelanggan_id', $id)
                ->where('teknisi_id', $authUserId)
                ->exists();

        $providedSig = (string) $request->query('sig', '');
        $expectedSig = self::buildFotoProfilSignature($id, $relativeFile);
        $hasValidSignature = $providedSig !== '' && hash_equals($expectedSig, $providedSig);

        if (! $isAdmin && ! $isOwnerPelanggan && ! $isAssignedTeknisi && ! $hasValidSignature) {
            $this->recordDeniedPhotoAccess($request, $id, 'unauthorized_profile_photo_access');

            return response()->json([
                'success' => false,
                'code' => 'FORBIDDEN_ACCESS',
                'message' => 'Anda tidak memiliki izin untuk mengakses foto profil ini.',
            ], 403);
        }

        $relativeStoragePath = 'profile/' . $relativeFile;
        $resolvedDisk = MediaStorage::resolvePrivateDiskFor($relativeStoragePath);

        if ($resolvedDisk !== null && ! MediaStorage::isLocalDriver($resolvedDisk)) {
            $fileBytes = Storage::disk($resolvedDisk)->get($relativeStoragePath);
            if (! is_string($fileBytes) || $fileBytes === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'File foto profil tidak dapat dibaca.',
                ], 404);
            }

            $mimeType = self::detectImageMimeFromBuffer($fileBytes);
            if ($mimeType === null) {
                $this->recordDeniedPhotoAccess($request, $id, 'disallowed_mime_type');

                return response()->json([
                    'success' => false,
                    'message' => 'Format file foto profil tidak diizinkan.',
                ], 403);
            }

            return MediaStorage::streamPrivateFile(
                $resolvedDisk,
                $relativeStoragePath,
                false,
                $relativeFile,
                [
                    'Content-Type' => $mimeType,
                    'Cache-Control' => 'private, max-age=3600',
                ]
            );
        }

        $profileBaseDir = self::ensurePrivateProfileDirectory();
        $candidatePath = $profileBaseDir . DIRECTORY_SEPARATOR . $relativeFile;

        if (! is_file($candidatePath)) {
            $legacyCandidates = [
                storage_path('app/private/' . ltrim(str_replace('\\', '/', $rawFotoPath), '/')),
                storage_path('app/public/profile/' . basename($relativeFile)),
                storage_path('app/public/' . ltrim(str_replace('\\', '/', $rawFotoPath), '/')),
                public_path('uploads/profile/' . basename($relativeFile)),
            ];

            foreach ($legacyCandidates as $legacyFile) {
                $realLegacy = is_file($legacyFile) ? realpath($legacyFile) : false;
                if ($realLegacy !== false && is_file($realLegacy)) {
                    $legacyBytes = @file_get_contents($realLegacy);
                    $legacyMime = is_string($legacyBytes) && $legacyBytes !== ''
                        ? self::detectImageMimeFromBuffer($legacyBytes)
                        : null;
                    if ($legacyMime !== null) {
                        @file_put_contents($candidatePath, $legacyBytes);
                        DB::table('pelanggan')
                            ->where('id', $id)
                            ->update(['foto_profil' => 'profile/' . basename($relativeFile)]);
                        break;
                    }
                }
            }
        }

        $profileRoot = realpath($profileBaseDir);
        $realFilePath = realpath($candidatePath);

        if ($profileRoot === false || $realFilePath === false || ! is_file($realFilePath)) {
            return response()->json([
                'success' => false,
                'message' => 'File foto profil tidak ditemukan di storage/app/private/profile.',
            ], 404);
        }

        $normalizedRoot = rtrim(str_replace('\\', '/', $profileRoot), '/') . '/';
        $normalizedFile = str_replace('\\', '/', $realFilePath);

        if (! str_starts_with($normalizedFile, $normalizedRoot)) {
            $this->recordDeniedPhotoAccess($request, $id, 'outside_private_profile_storage');

            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: File berada di luar storage/app/private/profile.',
            ], 403);
        }

        $fileBytes = @file_get_contents($realFilePath);
        if (! is_string($fileBytes) || $fileBytes === '') {
            return response()->json([
                'success' => false,
                'message' => 'File foto profil tidak dapat dibaca.',
            ], 404);
        }

        $mimeType = self::detectImageMimeFromBuffer($fileBytes);
        if ($mimeType === null) {
            $this->recordDeniedPhotoAccess($request, $id, 'disallowed_mime_type');

            return response()->json([
                'success' => false,
                'message' => 'Format file foto profil tidak diizinkan.',
            ], 403);
        }

        $headers = [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if (is_readable($realFilePath)) {
            return response()->file($realFilePath, $headers);
        }

        return response($fileBytes, 200, $headers);
    }

    /**
     * Aturan validasi aman untuk file gambar foto profil pelanggan (JPG/JPEG/PNG/WEBP, maks 5 MB).
     *
     * @return array<int, mixed>
     */
    public static function profilePhotoValidationRules(bool $required = false): array
    {
        return [
            $required ? 'required' : 'sometimes',
            ...($required ? [] : ['nullable']),
            'file',
            static function (string $attribute, mixed $value, Closure $fail): void {
                if ($value === null) {
                    return;
                }

                if (! $value instanceof UploadedFile || ! $value->isValid()) {
                    $fail("File {$attribute} tidak valid atau gagal diunggah.");

                    return;
                }

                $pathname = $value->getPathname();
                $bytes = $pathname !== '' && is_file($pathname)
                    ? @file_get_contents($pathname)
                    : false;

                if (! is_string($bytes) || $bytes === '') {
                    $fail("File {$attribute} kosong atau tidak dapat dibaca.");

                    return;
                }

                if (strlen($bytes) > self::MAX_PROFILE_PHOTO_BYTES) {
                    $fail("Ukuran file {$attribute} maksimal 5 MB.");

                    return;
                }

                $clientExt = strtolower((string) $value->getClientOriginalExtension());
                $forbiddenExts = ['php', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'sh', 'js', 'html', 'htm', 'svg'];
                if ($clientExt !== '' && in_array($clientExt, $forbiddenExts, true)) {
                    $fail("Ekstensi file {$attribute} tidak diizinkan.");

                    return;
                }

                if (self::detectImageMimeFromBuffer($bytes) === null) {
                    $fail("File {$attribute} harus berupa gambar berformat JPG, JPEG, PNG, atau WEBP yang valid.");
                }
            },
        ];
    }

    public static function detectImageMimeFromBuffer(string $bytes): ?string
    {
        if ($bytes === '') {
            return null;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $finfoMime = strtolower((string) $finfo->buffer($bytes));
        if (! in_array($finfoMime, self::ALLOWED_PROFILE_MIMES, true)) {
            return null;
        }

        $imageInfo = @getimagesizefromstring($bytes);
        if (
            ! is_array($imageInfo)
            || ($imageInfo[0] ?? 0) <= 0
            || ($imageInfo[1] ?? 0) <= 0
            || ! in_array(strtolower((string) ($imageInfo['mime'] ?? '')), self::ALLOWED_PROFILE_MIMES, true)
        ) {
            return null;
        }

        return strtolower((string) $imageInfo['mime']);
    }

    public static function ensurePrivateProfileDirectory(): string
    {
        $profileDir = storage_path('app/private/profile');
        if (! is_dir($profileDir)) {
            @mkdir($profileDir, 0755, true);
        }

        return $profileDir;
    }

    /**
     * Menyimpan file gambar foto profil pelanggan ke disk privat (profile/).
     */
    public static function storeUploadedProfilePhoto(Request $request, int $pelangganId): ?string
    {
        $file = $request->file('foto_profil')
            ?? $request->file('foto')
            ?? $request->file('avatar');

        if (! $file instanceof UploadedFile || ! $file->isValid()) {
            return null;
        }

        $pathname = $file->getPathname();
        $bytes = $pathname !== '' && is_file($pathname)
            ? @file_get_contents($pathname)
            : false;

        if (! is_string($bytes) || $bytes === '' || strlen($bytes) > self::MAX_PROFILE_PHOTO_BYTES) {
            throw new \RuntimeException('File foto profil kosong, tidak dapat dibaca, atau melebihi batas ukuran.');
        }

        $detectedMime = self::detectImageMimeFromBuffer($bytes);
        if ($detectedMime === null) {
            throw new \RuntimeException('Format file foto profil tidak valid.');
        }

        $ext = self::MIME_TO_EXTENSION[$detectedMime] ?? 'jpg';
        $safeFilename = 'pelanggan_' . $pelangganId . '_' . time() . '_' . Str::lower(Str::random(8)) . '.' . $ext;
        $relativePath = 'profile/' . $safeFilename;

        MediaStorage::putPrivateContents($relativePath, $bytes);

        return $relativePath;
    }

    /**
     * Menormalisasi nilai foto_profil menjadi nama file relatif terhadap storage/app/private/profile.
     */
    public static function normalizePrivateProfileFilename(string $rawPath): string
    {
        $clean = ltrim(str_replace('\\', '/', trim($rawPath)), '/');

        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            $parsedQuery = (string) parse_url($clean, PHP_URL_QUERY);
            parse_str($parsedQuery, $queryParams);
            if (! empty($queryParams['v']) && is_string($queryParams['v'])) {
                $clean = ltrim(str_replace('\\', '/', trim($queryParams['v'])), '/');
            } else {
                return '';
            }
        }

        $prefixes = [
            'storage/app/private/profile/',
            'storage/app/private/',
            'app/private/profile/',
            'app/private/',
            'private/profile/',
            'private/',
            'storage/app/public/profile/',
            'storage/app/public/',
            'public/uploads/profile/',
            'public/uploads/',
            'uploads/profile/',
            'uploads/',
            'storage/profile/',
            'storage/',
            'profile/',
        ];

        foreach ($prefixes as $prefix) {
            if (str_starts_with($clean, $prefix)) {
                $clean = substr($clean, strlen($prefix));
                break;
            }
        }

        return $clean;
    }

    public static function buildFotoProfilSignature(int $pelangganId, string $relativeFile): string
    {
        return hash_hmac('sha256', "foto_profil:{$pelangganId}:{$relativeFile}", (string) config('app.key'));
    }

    public static function buildFotoProfilUrl(int $pelangganId, ?string $rawFotoProfil, ?Request $request = null): ?string
    {
        if ($rawFotoProfil === null || trim($rawFotoProfil) === '') {
            return null;
        }

        $trimmed = trim($rawFotoProfil);
        $relativeFile = self::normalizePrivateProfileFilename($trimmed);
        if (
            $relativeFile === ''
            || str_contains($trimmed, '..')
            || str_contains($relativeFile, '..')
            || str_contains($relativeFile, '/')
        ) {
            return null;
        }

        $baseUrl = $request !== null
            ? $request->getSchemeAndHttpHost()
            : rtrim((string) config('app.url', 'http://127.0.0.1:8000'), '/');

        $sig = self::buildFotoProfilSignature($pelangganId, $relativeFile);

        return $baseUrl . '/api/pelanggan/' . $pelangganId . '/foto-profil?v=' . rawurlencode($relativeFile) . '&sig=' . $sig;
    }

    public static function attachFotoProfilAttributes(object $pelanggan, ?Request $request = null): object
    {
        $rawPath = isset($pelanggan->foto_profil) && $pelanggan->foto_profil !== null
            ? trim((string) $pelanggan->foto_profil)
            : '';

        if ($rawPath !== '') {
            $relativeFile = self::normalizePrivateProfileFilename($rawPath);
            $isValid = $relativeFile !== ''
                && ! str_contains($rawPath, '..')
                && ! str_contains($relativeFile, '..')
                && ! str_contains($relativeFile, '/');

            $normalizedStoredPath = $isValid ? ('profile/' . $relativeFile) : null;
            $resolvedUrl = $isValid
                ? self::buildFotoProfilUrl((int) $pelanggan->id, $normalizedStoredPath, $request)
                : null;

            $pelanggan->foto_profil = $resolvedUrl;
            $pelanggan->foto_profil_url = $resolvedUrl;
            $pelanggan->foto_profil_path = $normalizedStoredPath;
        } else {
            $pelanggan->foto_profil = null;
            $pelanggan->foto_profil_url = null;
            $pelanggan->foto_profil_path = null;
        }

        return $pelanggan;
    }

    private function recordDeniedPhotoAccess(Request $request, int $pelangganId, string $reason): void
    {
        $hasAdminSession = $request->hasSession() && $request->session()->has('admin_id');

        AuditLogger::record(
            aktorTipe: $hasAdminSession ? 'admin' : 'guest',
            aktorId: $hasAdminSession ? (int) $request->session()->get('admin_id') : null,
            aksi: 'akses_foto_profil_ditolak',
            eventType: AuditLogger::EVENT_UNAUTHORIZED_ACTION,
            objectType: 'pelanggan',
            objectId: $pelangganId,
            result: AuditLogger::RESULT_DENIED,
            statusCode: 403,
            keterangan: "objek=pelanggan#{$pelangganId}; hasil=ditolak; ket=Akses foto profil ditolak ({$reason})",
            details: [
                'reason' => $reason,
            ],
            request: $request
        );
    }
}
