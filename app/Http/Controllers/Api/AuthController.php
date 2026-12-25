<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OtpMailService;
use App\Support\AuditLogger;
use App\Support\MediaStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    private const OTP_TTL_SECONDS = 300;
    private const OTP_COOLDOWN_SECONDS = 60;
    private const OTP_MAX_ATTEMPTS = 5;
    private const OTP_LOCK_SECONDS = 300;
    private const OTP_VERIFIED_TOKEN_TTL_SECONDS = 900;

    public function sendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'role' => ['nullable', 'in:pelanggan,teknisi'],
            'purpose' => ['nullable', 'in:register,reset_pin'],
            'resend' => ['nullable', 'boolean'],
        ], [
            'email.required' => 'Email wajib diisi untuk mengirim kode OTP.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = strtolower(trim((string) $validated['email']));
        $role = (string) ($validated['role'] ?? 'pelanggan');
        $purpose = (string) ($validated['purpose'] ?? 'register');
        $isResend = (bool) ($validated['resend'] ?? false);
        $table = $role === 'teknisi' ? 'teknisi' : 'pelanggan';

        if ($purpose === 'reset_pin') {
            $accountExists = DB::table($table)->where('email', $email)->exists();
            if (! $accountExists) {
                return response()->json([
                    'success' => false,
                    'code' => 'EMAIL_NOT_FOUND',
                    'message' => 'Email belum terdaftar pada akun tersebut.',
                ], 404);
            }
        } else {
            $alreadyRegistered = DB::table($table)
                ->where('email', $email)
                ->when($role === 'teknisi', fn ($q) => $q->where('status_verifikasi', '!=', 'ditolak'))
                ->exists();
            if ($alreadyRegistered) {
                return response()->json([
                    'success' => false,
                    'code' => 'EMAIL_ALREADY_REGISTERED',
                    'message' => 'Email sudah terdaftar.',
                ], 422);
            }
        }

        $nowTs = now()->timestamp;
        $cacheKey = self::otpCacheKey($purpose, $role, $email);
        $lockKey = self::otpLockCacheKey($purpose, $role, $email);

        $lockedUntil = (int) Cache::get($lockKey, 0);
        if ($lockedUntil > $nowTs) {
            $lockRemaining = $lockedUntil - $nowTs;

            return response()->json([
                'success' => false,
                'code' => 'OTP_LOCKED',
                'message' => "Terlalu banyak percobaan OTP salah. Tunggu {$lockRemaining} detik sebelum meminta kode OTP baru.",
                'data' => [
                    'email' => $email,
                    'role' => $role,
                    'purpose' => $purpose,
                    'ttl_seconds' => 0,
                    'cooldown_seconds' => $lockRemaining,
                    'lock_seconds' => $lockRemaining,
                    'attempts_remaining' => 0,
                ],
            ], 429);
        }

        $existing = Cache::get($cacheKey);
        if (is_array($existing)) {
            $expiresAt = (int) ($existing['expires_at'] ?? 0);
            $cooldownUntil = (int) ($existing['cooldown_until'] ?? 0);
            $attempts = (int) ($existing['attempts'] ?? 0);
            $maxAttempts = (int) ($existing['max_attempts'] ?? self::OTP_MAX_ATTEMPTS);

            $ttlRemaining = max(0, $expiresAt - $nowTs);
            $cooldownRemaining = max(0, $cooldownUntil - $nowTs);

            // Idempoten / reusable: selama belum expired & belum lewat batas percobaan,
            // jangan me-regenerate OTP baru ketika layar dibuka ulang atau masih dalam cooldown.
            if ($ttlRemaining > 0 && $attempts < $maxAttempts && (! $isResend || $cooldownRemaining > 0)) {
                return response()->json([
                    'success' => true,
                    'reused' => true,
                    'message' => $cooldownRemaining > 0 && $isResend
                        ? "Tunggu {$cooldownRemaining} detik sebelum mengirim ulang kode OTP."
                        : 'Kode OTP masih aktif. Silakan periksa email Anda.',
                    'data' => [
                        'email' => $email,
                        'role' => $role,
                        'purpose' => $purpose,
                        'ttl_seconds' => $ttlRemaining,
                        'cooldown_seconds' => $cooldownRemaining,
                        'attempts_remaining' => max(0, $maxAttempts - $attempts),
                        'expires_at' => now()->setTimestamp($expiresAt)->toIso8601String(),
                    ],
                ]);
            }

            if ($attempts >= $maxAttempts && $cooldownRemaining > 0) {
                return response()->json([
                    'success' => false,
                    'code' => 'OTP_COOLDOWN_ACTIVE',
                    'message' => "Batas percobaan tercapai. Tunggu {$cooldownRemaining} detik sebelum meminta kode OTP baru.",
                    'data' => [
                        'email' => $email,
                        'role' => $role,
                        'purpose' => $purpose,
                        'ttl_seconds' => $ttlRemaining,
                        'cooldown_seconds' => $cooldownRemaining,
                        'attempts_remaining' => 0,
                    ],
                ], 429);
            }
        }

        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = $nowTs + self::OTP_TTL_SECONDS;
        $cooldownUntil = $nowTs + self::OTP_COOLDOWN_SECONDS;

        $mailResult = OtpMailService::sendOtp(
            email: $email,
            otpCode: $otpCode,
            ttlMinutes: (int) (self::OTP_TTL_SECONDS / 60),
            role: $role,
            purpose: $purpose,
        );

        if (! ($mailResult['ok'] ?? false)) {
            $errorPayload = [
                'success' => false,
                'code' => $mailResult['code'] ?? 'OTP_MAIL_DELIVERY_FAILED',
                'message' => $mailResult['message'] ?? 'Gagal mengirim kode OTP ke email.',
            ];

            if (app()->environment('local') && ! empty($mailResult['debug'])) {
                $errorPayload['debug'] = $mailResult['debug'];
            }

            return response()->json($errorPayload, (int) ($mailResult['status'] ?? 502));
        }

        Cache::put($cacheKey, [
            'email' => $email,
            'role' => $role,
            'purpose' => $purpose,
            'code_hash' => Hash::make($otpCode),
            'attempts' => 0,
            'max_attempts' => self::OTP_MAX_ATTEMPTS,
            'created_at' => $nowTs,
            'last_sent_at' => $nowTs,
            'expires_at' => $expiresAt,
            'cooldown_until' => $cooldownUntil,
        ], now()->addSeconds(self::OTP_TTL_SECONDS));

        return response()->json([
            'success' => true,
            'reused' => false,
            'message' => 'Kode OTP berhasil dikirim ke email Anda.',
            'data' => [
                'email' => $email,
                'role' => $role,
                'purpose' => $purpose,
                'ttl_seconds' => self::OTP_TTL_SECONDS,
                'cooldown_seconds' => self::OTP_COOLDOWN_SECONDS,
                'attempts_remaining' => self::OTP_MAX_ATTEMPTS,
                'expires_at' => now()->setTimestamp($expiresAt)->toIso8601String(),
            ],
        ]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'otp' => ['required_without:code', 'nullable', 'digits:6'],
            'code' => ['required_without:otp', 'nullable', 'digits:6'],
            'role' => ['nullable', 'in:pelanggan,teknisi'],
            'purpose' => ['nullable', 'in:register,reset_pin'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'otp.required_without' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus terdiri dari 6 digit.',
            'code.required_without' => 'Kode OTP wajib diisi.',
            'code.digits' => 'Kode OTP harus terdiri dari 6 digit.',
        ]);

        $email = strtolower(trim((string) $validated['email']));
        $role = (string) ($validated['role'] ?? 'pelanggan');
        $purpose = (string) ($validated['purpose'] ?? 'register');
        $inputCode = (string) ($validated['otp'] ?? $validated['code'] ?? '');
        $nowTs = now()->timestamp;
        $cacheKey = self::otpCacheKey($purpose, $role, $email);
        $lockKey = self::otpLockCacheKey($purpose, $role, $email);

        $lockedUntil = (int) Cache::get($lockKey, 0);
        if ($lockedUntil > $nowTs) {
            $lockRemaining = $lockedUntil - $nowTs;

            return response()->json([
                'success' => false,
                'code' => 'OTP_LOCKED',
                'message' => "Verifikasi OTP terkunci sementara karena terlalu banyak percobaan salah. Coba lagi dalam {$lockRemaining} detik.",
                'data' => [
                    'email' => $email,
                    'role' => $role,
                    'purpose' => $purpose,
                    'ttl_seconds' => 0,
                    'cooldown_seconds' => $lockRemaining,
                    'lock_seconds' => $lockRemaining,
                    'attempts_remaining' => 0,
                ],
            ], 429);
        }

        $record = Cache::get($cacheKey);
        if (! is_array($record)) {
            return response()->json([
                'success' => false,
                'code' => 'OTP_EXPIRED',
                'message' => 'Kode OTP tidak ditemukan atau sudah kedaluwarsa. Silakan minta kode baru.',
                'data' => [
                    'email' => $email,
                    'role' => $role,
                    'purpose' => $purpose,
                    'ttl_seconds' => 0,
                    'cooldown_seconds' => 0,
                    'attempts_remaining' => 0,
                ],
            ], 422);
        }

        $expiresAt = (int) ($record['expires_at'] ?? 0);
        $cooldownUntil = (int) ($record['cooldown_until'] ?? 0);
        $attempts = (int) ($record['attempts'] ?? 0);
        $maxAttempts = (int) ($record['max_attempts'] ?? self::OTP_MAX_ATTEMPTS);

        $ttlRemaining = max(0, $expiresAt - $nowTs);
        $cooldownRemaining = max(0, $cooldownUntil - $nowTs);

        if ($ttlRemaining <= 0) {
            Cache::forget($cacheKey);

            return response()->json([
                'success' => false,
                'code' => 'OTP_EXPIRED',
                'message' => 'Kode OTP sudah kedaluwarsa. Silakan minta kode baru.',
                'data' => [
                    'email' => $email,
                    'role' => $role,
                    'purpose' => $purpose,
                    'ttl_seconds' => 0,
                    'cooldown_seconds' => 0,
                    'attempts_remaining' => 0,
                ],
            ], 422);
        }

        if ($attempts >= $maxAttempts) {
            return response()->json([
                'success' => false,
                'code' => 'OTP_MAX_ATTEMPTS',
                'message' => 'Batas percobaan verifikasi OTP telah tercapai. Silakan minta kode OTP baru.',
                'data' => [
                    'email' => $email,
                    'role' => $role,
                    'purpose' => $purpose,
                    'ttl_seconds' => $ttlRemaining,
                    'cooldown_seconds' => $cooldownRemaining,
                    'attempts_remaining' => 0,
                ],
            ], 429);
        }

        if (! Hash::check($inputCode, (string) ($record['code_hash'] ?? ''))) {
            $attempts++;
            $record['attempts'] = $attempts;

            if ($attempts >= $maxAttempts) {
                Cache::forget($cacheKey);
                $lockUntil = $nowTs + self::OTP_LOCK_SECONDS;
                Cache::put($lockKey, $lockUntil, now()->addSeconds(self::OTP_LOCK_SECONDS));

                return response()->json([
                    'success' => false,
                    'code' => 'OTP_LOCKED',
                    'message' => 'Batas percobaan OTP (5 kali) terlampaui. Akun dikunci sementara selama ' . self::OTP_LOCK_SECONDS . ' detik.',
                    'data' => [
                        'email' => $email,
                        'role' => $role,
                        'purpose' => $purpose,
                        'ttl_seconds' => 0,
                        'cooldown_seconds' => self::OTP_LOCK_SECONDS,
                        'lock_seconds' => self::OTP_LOCK_SECONDS,
                        'attempts_remaining' => 0,
                    ],
                ], 429);
            }

            Cache::put($cacheKey, $record, now()->addSeconds($ttlRemaining));

            return response()->json([
                'success' => false,
                'code' => 'OTP_INVALID',
                'message' => 'Kode OTP tidak sesuai.',
                'data' => [
                    'email' => $email,
                    'role' => $role,
                    'purpose' => $purpose,
                    'ttl_seconds' => $ttlRemaining,
                    'cooldown_seconds' => $cooldownRemaining,
                    'attempts_remaining' => max(0, $maxAttempts - $attempts),
                ],
            ], 422);
        }

        Cache::forget($cacheKey);
        Cache::forget($lockKey);

        $verifiedToken = Str::random(64);
        $verifiedExpiresAt = $nowTs + self::OTP_VERIFIED_TOKEN_TTL_SECONDS;

        Cache::put(self::otpVerifiedCacheKey($verifiedToken), [
            'email' => $email,
            'role' => $role,
            'purpose' => $purpose,
            'verified_at' => $nowTs,
            'expires_at' => $verifiedExpiresAt,
        ], now()->addSeconds(self::OTP_VERIFIED_TOKEN_TTL_SECONDS));

        $verifiedMessage = $role === 'teknisi' && $purpose === 'register'
            ? 'Email berhasil diverifikasi. Lanjutkan pendaftaran untuk menunggu verifikasi berkas oleh Admin.'
            : 'Email berhasil diverifikasi.';

        return response()->json([
            'success' => true,
            'message' => $verifiedMessage,
            'email_verified' => true,
            'otp_verified_token' => $verifiedToken,
            'data' => [
                'email' => $email,
                'role' => $role,
                'purpose' => $purpose,
                'email_verified' => true,
                'siap_menerima_order' => false,
                'otp_verified_token' => $verifiedToken,
                'ttl_seconds' => self::OTP_VERIFIED_TOKEN_TTL_SECONDS,
                'cooldown_seconds' => 0,
            ],
        ]);
    }

    public function resetPin(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'role' => ['nullable', 'in:pelanggan,teknisi'],
            'otp_verified_token' => ['required', 'string'],
            'pin' => ['required_without:pin_baru', 'nullable', 'digits:6'],
            'pin_baru' => ['required_without:pin', 'nullable', 'digits:6'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'otp_verified_token.required' => 'Bukti verifikasi OTP wajib disertakan.',
            'pin.required_without' => 'PIN baru wajib diisi.',
            'pin.digits' => 'PIN baru harus terdiri dari 6 digit angka.',
            'pin_baru.required_without' => 'PIN baru wajib diisi.',
            'pin_baru.digits' => 'PIN baru harus terdiri dari 6 digit angka.',
        ]);

        $email = strtolower(trim((string) $validated['email']));
        $role = (string) ($validated['role'] ?? 'pelanggan');
        $newPin = (string) ($validated['pin'] ?? $validated['pin_baru'] ?? '');

        if (! self::validateOtpVerifiedToken((string) $validated['otp_verified_token'], $email, $role, 'reset_pin')) {
            return response()->json([
                'success' => false,
                'code' => 'OTP_VERIFICATION_REQUIRED',
                'message' => 'Token verifikasi OTP untuk reset PIN tidak valid, sudah kedaluwarsa, atau tidak cocok.',
                'errors' => [
                    'otp_verified_token' => ['Token verifikasi OTP tidak valid atau sudah kedaluwarsa.'],
                ],
            ], 422);
        }

        $table = $role === 'teknisi' ? 'teknisi' : 'pelanggan';
        $user = DB::table($table)
            ->select('id', 'no_telepon', 'email', 'nama')
            ->where('email', $email)
            ->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'code' => 'EMAIL_NOT_FOUND',
                'message' => 'Akun dengan email tersebut tidak ditemukan.',
            ], 404);
        }

        DB::transaction(function () use ($table, $user, $role, $newPin, $email, $request): void {
            DB::table($table)
                ->where('id', $user->id)
                ->update([
                    'pin_hash' => Hash::make($newPin),
                ]);

            AuditLogger::record(
                aktorTipe: $role,
                aktorId: (int) $user->id,
                aksi: 'reset_pin',
                eventType: AuditLogger::EVENT_DATA_UPDATE,
                objectType: $role,
                objectId: (int) $user->id,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 200,
                keterangan: "objek={$role}#{$user->id}; hasil=berhasil; ket=Reset PIN melalui OTP email ({$email})",
                details: [
                    'role' => $role,
                    'email' => $email,
                    'no_telepon' => $user->no_telepon,
                ],
                request: $request
            );
        });

        self::revokeUserAuthTokens($role, (int) $user->id);
        Cache::forget(self::otpVerifiedCacheKey((string) $validated['otp_verified_token']));

        return response()->json([
            'success' => true,
            'message' => 'PIN berhasil diatur ulang. Silakan login menggunakan nomor telepon dan PIN baru Anda.',
        ]);
    }

    private static function otpCacheKey(string $purpose, string $role, string $email): string
    {
        return 'otp_reg_' . hash('sha256', $purpose . '|' . $role . '|' . strtolower(trim($email)));
    }

    private static function otpLockCacheKey(string $purpose, string $role, string $email): string
    {
        return 'otp_lock_' . hash('sha256', $purpose . '|' . $role . '|' . strtolower(trim($email)));
    }

    public static function normalizePhoneNumber(string $rawPhone): string
    {
        $digits = preg_replace('/[^0-9]/', '', trim($rawPhone)) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    /**
     * @return array<int, string>
     */
    public static function phoneLookupCandidates(string $rawPhone): array
    {
        $trimmed = trim($rawPhone);
        $normalized = self::normalizePhoneNumber($trimmed);
        $candidates = [$trimmed, $normalized];

        if (str_starts_with($normalized, '62') && strlen($normalized) > 2) {
            $candidates[] = '0' . substr($normalized, 2);
        }

        return array_values(array_unique(array_filter($candidates, fn (string $v): bool => $v !== '')));
    }

    private static function otpVerifiedCacheKey(string $token): string
    {
        return 'otp_verified_' . $token;
    }

    private static function validateOtpVerifiedToken(string $token, string $email, string $role, string $purpose = 'register'): bool
    {
        $payload = Cache::get(self::otpVerifiedCacheKey($token));
        if (! is_array($payload)) {
            return false;
        }

        $normalizedEmail = strtolower(trim($email));
        $expiresAt = (int) ($payload['expires_at'] ?? 0);

        return ($payload['email'] ?? null) === $normalizedEmail
            && ($payload['role'] ?? null) === $role
            && ($payload['purpose'] ?? 'register') === $purpose
            && $expiresAt > now()->timestamp;
    }

    public static function trackUserAuthToken(string $role, int $userId, string $token): void
    {
        $indexKey = "user_auth_tokens_{$role}_{$userId}";
        $tokens = Cache::get($indexKey, []);
        if (! is_array($tokens)) {
            $tokens = [];
        }
        $tokens[] = $token;
        $tokens = array_values(array_unique(array_slice($tokens, -20)));
        Cache::put($indexKey, $tokens, now()->addDays(7));
    }

    public static function revokeUserAuthTokens(string $role, int $userId): void
    {
        Cache::put("auth_pin_reset_at_{$role}_{$userId}", now()->timestamp, now()->addDays(7));

        $indexKey = "user_auth_tokens_{$role}_{$userId}";
        $tokens = Cache::get($indexKey, []);
        if (is_array($tokens)) {
            foreach ($tokens as $oldToken) {
                if (is_string($oldToken) && $oldToken !== '') {
                    Cache::forget("auth_token_{$oldToken}");
                }
            }
        }
        Cache::forget($indexKey);
    }

    public function registerPelanggan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'no_telepon' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('pelanggan', 'email')],
            'otp_verified_token' => ['required', 'string'],
            'pin' => ['required', 'digits:6'],
            'alamat_detail' => ['nullable', 'string'],
            'lokasi_lat' => ['nullable', 'numeric'],
            'lokasi_lng' => ['nullable', 'numeric'],
            'foto_profil' => PelangganController::profilePhotoValidationRules(false),
            'foto' => PelangganController::profilePhotoValidationRules(false),
            'avatar' => PelangganController::profilePhotoValidationRules(false),
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'otp_verified_token.required' => 'Verifikasi OTP email wajib diselesaikan sebelum mendaftar.',
        ]);

        $normalizedPhone = self::normalizePhoneNumber((string) $validated['no_telepon']);
        if ($normalizedPhone === '' || DB::table('pelanggan')->whereIn('no_telepon', self::phoneLookupCandidates((string) $validated['no_telepon']))->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor telepon sudah terdaftar atau tidak valid.',
                'errors' => [
                    'no_telepon' => ['Nomor telepon sudah terdaftar atau tidak valid.'],
                ],
            ], 422);
        }

        $normalizedEmail = strtolower(trim((string) $validated['email']));
        if (! self::validateOtpVerifiedToken((string) $validated['otp_verified_token'], $normalizedEmail, 'pelanggan')) {
            return response()->json([
                'success' => false,
                'code' => 'OTP_VERIFICATION_REQUIRED',
                'message' => 'Token verifikasi OTP tidak valid, sudah kedaluwarsa, atau tidak cocok dengan email.',
                'errors' => [
                    'otp_verified_token' => ['Token verifikasi OTP tidak valid atau sudah kedaluwarsa.'],
                ],
            ], 422);
        }

        $now = now();

        $pelangganId = DB::transaction(function () use ($validated, $normalizedPhone, $normalizedEmail, $now, $request): int {
            $id = DB::table('pelanggan')->insertGetId([
                'no_telepon' => $normalizedPhone,
                'email' => $normalizedEmail,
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
                    'email' => $normalizedEmail,
                    'foto_profil_path' => $storedFotoPath,
                ],
                request: $request,
                createdAt: $now
            );

            return $id;
        });

        Cache::forget(self::otpVerifiedCacheKey((string) $validated['otp_verified_token']));

        $pelanggan = DB::table('pelanggan')
            ->select(
                'id',
                'no_telepon',
                'email',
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
            'email' => ['required', 'email:rfc', 'max:255'],
            'otp_verified_token' => ['required', 'string'],
            'pin' => ['required', 'digits:6'],
            'domisili_kota' => ['nullable', 'string', 'max:100'],
            'kompetensi' => ['nullable', 'string'],
            'foto_kamera_depan' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'dokumen_ktp' => ['required_without:dokumen_verifikasi', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'dokumen_verifikasi' => ['required_without:dokumen_ktp', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'dokumen_sertifikat' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf', 'max:5120'],
            'dokumen_pendukung' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf', 'max:5120'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'otp_verified_token.required' => 'Verifikasi OTP email wajib diselesaikan sebelum mendaftar.',
            'foto_kamera_depan.required' => 'Foto kamera depan wajib diunggah untuk verifikasi teknisi.',
            'foto_kamera_depan.image' => 'Foto kamera depan harus berupa file gambar yang valid.',
            'foto_kamera_depan.mimes' => 'Foto kamera depan harus berformat JPG, JPEG, PNG, atau WEBP.',
            'foto_kamera_depan.max' => 'Ukuran foto kamera depan maksimal 5 MB.',
            'dokumen_ktp.required_without' => 'Foto KTP wajib diunggah untuk verifikasi teknisi.',
            'dokumen_ktp.image' => 'Foto KTP harus berupa file gambar yang valid.',
            'dokumen_ktp.mimes' => 'Foto KTP harus berformat JPG, JPEG, PNG, atau WEBP.',
            'dokumen_ktp.max' => 'Ukuran foto KTP maksimal 5 MB.',
            'dokumen_verifikasi.required_without' => 'Foto KTP wajib diunggah untuk verifikasi teknisi.',
            'dokumen_verifikasi.image' => 'Foto KTP harus berupa file gambar yang valid.',
            'dokumen_verifikasi.mimes' => 'Foto KTP harus berformat JPG, JPEG, PNG, atau WEBP.',
            'dokumen_verifikasi.max' => 'Ukuran foto KTP maksimal 5 MB.',
            'dokumen_sertifikat.mimes' => 'Sertifikat harus berformat JPG, JPEG, PNG, WEBP, atau PDF.',
            'dokumen_sertifikat.max' => 'Ukuran file sertifikat maksimal 5 MB.',
            'dokumen_pendukung.mimes' => 'Sertifikat harus berformat JPG, JPEG, PNG, WEBP, atau PDF.',
            'dokumen_pendukung.max' => 'Ukuran file sertifikat maksimal 5 MB.',
        ]);

        $normalizedEmail = strtolower(trim((string) $validated['email']));
        if (! self::validateOtpVerifiedToken((string) $validated['otp_verified_token'], $normalizedEmail, 'teknisi')) {
            return response()->json([
                'success' => false,
                'code' => 'OTP_VERIFICATION_REQUIRED',
                'message' => 'Token verifikasi OTP tidak valid, sudah kedaluwarsa, atau tidak cocok dengan email.',
                'errors' => [
                    'otp_verified_token' => ['Token verifikasi OTP tidak valid atau sudah kedaluwarsa.'],
                ],
            ], 422);
        }

        $normalizedPhone = self::normalizePhoneNumber((string) $validated['no_telepon']);
        if ($normalizedPhone === '') {
            return response()->json([
                'success' => false,
                'message' => 'Nomor telepon tidak valid.',
                'errors' => [
                    'no_telepon' => ['Nomor telepon tidak valid.'],
                ],
            ], 422);
        }

        $existing = DB::table('teknisi')
            ->whereIn('no_telepon', self::phoneLookupCandidates((string) $validated['no_telepon']))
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

        $emailConflict = DB::table('teknisi')
            ->where('email', $normalizedEmail)
            ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
            ->exists();

        if ($emailConflict) {
            return response()->json([
                'success' => false,
                'message' => 'Email sudah terdaftar.',
                'errors' => [
                    'email' => ['Email sudah terdaftar.'],
                ],
            ], 422);
        }

        $uploaded = self::storeUploadedTeknisiDocuments($request);
        $fotoKameraDepan = $uploaded['foto_kamera_depan'];
        $primaryDokumen = $uploaded['primary'];
        $secondaryDokumen = $uploaded['secondary'];
        $now = now();

        if ($existing && $existing->status_verifikasi === 'ditolak') {
            $teknisiId = (int) $existing->id;
            $finalFotoKameraDepan = $fotoKameraDepan ?? ($existing->foto_kamera_depan ?? null);
            $finalPrimary = $primaryDokumen ?? ($existing->dokumen_ktp ?? $existing->dokumen_verifikasi);
            $finalSertifikat = $secondaryDokumen ?? ($existing->dokumen_sertifikat ?? null);

            DB::transaction(function () use ($teknisiId, $validated, $normalizedEmail, $existing, $finalFotoKameraDepan, $finalPrimary, $finalSertifikat, $fotoKameraDepan, $primaryDokumen, $secondaryDokumen, $now, $request): void {
                DB::table('teknisi')
                    ->where('id', $teknisiId)
                    ->update([
                        'email' => $normalizedEmail,
                        'pin_hash' => Hash::make($validated['pin']),
                        'nama' => $validated['nama'],
                        'domisili_kota' => $validated['domisili_kota'] ?? $existing->domisili_kota,
                        'kompetensi' => $validated['kompetensi'] ?? $existing->kompetensi,
                        'dokumen_verifikasi' => $finalPrimary,
                        'foto_kamera_depan' => $finalFotoKameraDepan,
                        'dokumen_ktp' => $finalPrimary,
                        'dokumen_sertifikat' => $finalSertifikat,
                        'status_verifikasi' => 'menunggu',
                    ]);

                $ketExtra = self::buildDocumentLogSuffix($primaryDokumen, $secondaryDokumen, $fotoKameraDepan);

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
                        'foto_kamera_depan' => $finalFotoKameraDepan,
                        'dokumen_ktp' => $finalPrimary,
                        'dokumen_verifikasi' => $finalPrimary,
                        'dokumen_sertifikat' => $finalSertifikat,
                        'dokumen_pendukung' => $finalSertifikat,
                    ],
                    request: $request,
                    createdAt: $now
                );
            });

            Cache::forget(self::otpVerifiedCacheKey((string) $validated['otp_verified_token']));

            $dokumenList = self::syncTeknisiDocumentJson($teknisiId, $finalPrimary, $finalSertifikat, $finalFotoKameraDepan);
            $teknisi = self::fetchTeknisiProfile($teknisiId, $finalSertifikat, $dokumenList);

            return response()->json([
                'success' => true,
                'reapplied' => true,
                'status_verifikasi' => 'menunggu',
                'message' => 'Pengajuan ulang verifikasi teknisi berhasil, menunggu verifikasi Admin',
                'data' => $teknisi,
            ], 200);
        }

        $teknisiId = DB::transaction(function () use ($validated, $normalizedPhone, $normalizedEmail, $fotoKameraDepan, $primaryDokumen, $secondaryDokumen, $now, $request): int {
            $id = DB::table('teknisi')->insertGetId([
                'no_telepon' => $normalizedPhone,
                'email' => $normalizedEmail,
                'pin_hash' => Hash::make($validated['pin']),
                'nama' => $validated['nama'],
                'domisili_kota' => $validated['domisili_kota'] ?? null,
                'kompetensi' => $validated['kompetensi'] ?? null,
                'dokumen_verifikasi' => $primaryDokumen,
                'foto_kamera_depan' => $fotoKameraDepan,
                'dokumen_ktp' => $primaryDokumen,
                'dokumen_sertifikat' => $secondaryDokumen,
                'status_verifikasi' => 'menunggu',
                'status_ketersediaan' => 'offline',
                'latitude' => null,
                'longitude' => null,
                'rating_rata' => 0.0,
                'created_at' => $now,
            ]);

            $ketExtra = self::buildDocumentLogSuffix($primaryDokumen, $secondaryDokumen, $fotoKameraDepan);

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
                    'foto_kamera_depan' => $fotoKameraDepan,
                    'dokumen_ktp' => $primaryDokumen,
                    'dokumen_verifikasi' => $primaryDokumen,
                    'dokumen_sertifikat' => $secondaryDokumen,
                    'dokumen_pendukung' => $secondaryDokumen,
                ],
                request: $request,
                createdAt: $now
            );

            return $id;
        });

        Cache::forget(self::otpVerifiedCacheKey((string) $validated['otp_verified_token']));

        $dokumenList = self::syncTeknisiDocumentJson($teknisiId, $primaryDokumen, $secondaryDokumen, $fotoKameraDepan);
        $teknisi = self::fetchTeknisiProfile($teknisiId, $secondaryDokumen, $dokumenList);

        return response()->json([
            'success' => true,
            'email_verified' => true,
            'status_verifikasi' => 'menunggu',
            'siap_menerima_order' => false,
            'message' => 'Email terverifikasi dan registrasi teknisi berhasil. Akun masih menunggu persetujuan berkas oleh Admin sebelum dapat menerima order.',
            'data' => $teknisi,
        ], 201);
    }

    /**
     * Memindahkan file foto kamera depan, KTP, dan sertifikat ke disk privat (verifikasi/).
     *
     * @return array{foto_kamera_depan: ?string, ktp: ?string, sertifikat: ?string, primary: ?string, secondary: ?string}
     */
    public static function storeUploadedTeknisiDocuments(Request $request): array
    {
        $storePrivateFile = static function (string $field, string $prefix) use ($request): ?string {
            if (! $request->hasFile($field)) {
                return null;
            }
            $file = $request->file($field);
            if (! $file || ! $file->isValid()) {
                return null;
            }
            $ext = strtolower((string) ($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin'));
            $safeExt = preg_replace('/[^a-z0-9]/', '', $ext) ?: 'bin';
            $filename = time() . '_' . $prefix . '_' . Str::lower(Str::random(10)) . '.' . $safeExt;

            return MediaStorage::storePrivateFile($file, 'verifikasi', $filename);
        };

        $fotoKameraDepanPath = $storePrivateFile('foto_kamera_depan', 'selfie');
        $ktpPath = $storePrivateFile('dokumen_ktp', 'ktp') ?? $storePrivateFile('dokumen_verifikasi', 'ktp');
        $sertifikatPath = $storePrivateFile('dokumen_sertifikat', 'sertifikat') ?? $storePrivateFile('dokumen_pendukung', 'sertifikat');

        return [
            'foto_kamera_depan' => $fotoKameraDepanPath,
            'ktp' => $ktpPath,
            'sertifikat' => $sertifikatPath,
            'primary' => $ktpPath,
            'secondary' => $sertifikatPath,
        ];
    }

    public static function buildDocumentLogSuffix(?string $primary, ?string $secondary, ?string $fotoKameraDepan = null): string
    {
        $suffix = '';
        if ($fotoKameraDepan) {
            $suffix .= "; foto_kamera_depan={$fotoKameraDepan}";
        }
        if ($primary) {
            $suffix .= "; dokumen_verifikasi={$primary}";
        }
        if ($secondary) {
            $suffix .= "; dokumen_pendukung={$secondary}";
        }

        return $suffix;
    }

    /**
     * Menyimpan / memperbarui berkas JSON pendamping dokumen_teknisi_{id}.json di disk privat.
     *
     * @return array<int, string>
     */
    public static function syncTeknisiDocumentJson(int $teknisiId, ?string $primary, ?string $secondary, ?string $fotoKameraDepan = null): array
    {
        $jsonRelativePath = "dokumen_teknisi_{$teknisiId}.json";
        $jsonPath = storage_path("app/private/{$jsonRelativePath}");
        $legacyJsonPath = storage_path("app/{$jsonRelativePath}");

        $existingData = null;
        $existingDisk = MediaStorage::resolvePrivateDiskFor($jsonRelativePath);
        if ($existingDisk !== null) {
            $rawJson = \Illuminate\Support\Facades\Storage::disk($existingDisk)->get($jsonRelativePath);
            if (is_string($rawJson)) {
                $existingData = json_decode($rawJson, true);
            }
        } elseif (file_exists($jsonPath)) {
            $existingData = json_decode((string) @file_get_contents($jsonPath), true);
        } elseif (file_exists($legacyJsonPath)) {
            $existingData = json_decode((string) @file_get_contents($legacyJsonPath), true);
        }

        $resolvedSelfie = $fotoKameraDepan ?? (is_array($existingData) ? ($existingData['foto_kamera_depan'] ?? null) : null);
        $resolvedPrimary = $primary ?? (is_array($existingData) ? ($existingData['dokumen_ktp'] ?? $existingData['dokumen_verifikasi'] ?? null) : null);
        $resolvedSecondary = $secondary ?? (is_array($existingData) ? ($existingData['dokumen_sertifikat'] ?? $existingData['dokumen_pendukung'] ?? null) : null);
        $dokumenList = array_values(array_filter([$resolvedPrimary, $resolvedSecondary]));

        if (! empty($dokumenList) || $resolvedSelfie !== null) {
            $encoded = json_encode([
                'teknisi_id' => $teknisiId,
                'foto_kamera_depan' => $resolvedSelfie,
                'dokumen_ktp' => $resolvedPrimary,
                'dokumen_sertifikat' => $resolvedSecondary,
                'dokumen_verifikasi' => $resolvedPrimary,
                'dokumen_pendukung' => $resolvedSecondary,
                'dokumen_list' => $dokumenList,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

            if (is_string($encoded)) {
                MediaStorage::putPrivateContents($jsonRelativePath, $encoded);
            }
        }

        return $dokumenList;
    }

    public static function fetchTeknisiProfile(int $teknisiId, ?string $secondaryDokumen = null, array $dokumenList = []): ?object
    {
        $teknisi = DB::table('teknisi')
            ->select(
                'id',
                'no_telepon',
                'email',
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
            ->where('id', $teknisiId)
            ->first();

        if ($teknisi) {
            $teknisi->dokumen_pendukung = $secondaryDokumen ?? ($teknisi->dokumen_sertifikat ?? null);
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
            ->whereIn('no_telepon', self::phoneLookupCandidates((string) $validated['no_telepon']))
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
            ->whereIn('no_telepon', self::phoneLookupCandidates((string) $validated['no_telepon']))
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
            'email_verified' => ! empty($user->email),
            'status_verifikasi' => 'menunggu',
            'siap_menerima_order' => false,
            'teknisi_id' => $user->id,
            'nama' => $user->nama,
            'no_telepon' => $user->no_telepon,
            'message' => 'Email Anda sudah terverifikasi, namun akun teknisi masih menunggu persetujuan berkas oleh Admin sebelum dapat menerima order.',
            'data' => [
                'id' => $user->id,
                'teknisi_id' => $user->id,
                'nama' => $user->nama,
                'no_telepon' => $user->no_telepon,
                'email_verified' => ! empty($user->email),
                'status_verifikasi' => 'menunggu',
                'siap_menerima_order' => false,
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
            'issued_at' => now()->timestamp,
        ], now()->addDays(7));
        self::trackUserAuthToken($role, (int) $user->id, $token);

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

    public function logout(Request $request): JsonResponse
    {
        $token = $request->bearerToken();
        $role = $request->attributes->get('auth_role');
        $userId = $request->attributes->get('auth_user_id');

        if ($token) {
            Cache::forget("auth_token_{$token}");

            if (is_string($role) && $role !== '' && $userId !== null) {
                $indexKey = "user_auth_tokens_{$role}_{$userId}";
                $tokens = Cache::get($indexKey, []);
                if (is_array($tokens)) {
                    $remaining = array_values(array_filter(
                        $tokens,
                        static fn ($t) => is_string($t) && $t !== '' && $t !== $token
                    ));
                    if ($remaining === []) {
                        Cache::forget($indexKey);
                    } else {
                        Cache::put($indexKey, $remaining, now()->addDays(7));
                    }
                }
            }
        }

        if (is_string($role) && $role !== '' && $userId !== null) {
            AuditLogger::record(
                aktorTipe: $role,
                aktorId: (int) $userId,
                aksi: 'logout',
                eventType: AuditLogger::EVENT_LOGOUT,
                objectType: $role,
                objectId: (int) $userId,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 200,
                keterangan: "objek={$role}#{$userId}; hasil=berhasil; ket=Logout berhasil melalui REST API",
                details: [
                    'role' => $role,
                ],
                request: $request
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out',
        ], 200);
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
