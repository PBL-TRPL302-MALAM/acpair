<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AuditLogger
{
    public const EVENT_LOGIN_SUCCESS = 'LOGIN_SUCCESS';
    public const EVENT_LOGIN_FAILED = 'LOGIN_FAILED';
    public const EVENT_LOGOUT = 'LOGOUT';
    public const EVENT_DATA_INSERT = 'DATA_INSERT';
    public const EVENT_DATA_UPDATE = 'DATA_UPDATE';
    public const EVENT_UNAUTHORIZED_ACTION = 'UNAUTHORIZED_ACTION';

    public const RESULT_SUCCESS = 'SUCCESS';
    public const RESULT_FAILED = 'FAILED';
    public const RESULT_DENIED = 'DENIED';

    /**
     * Daftar kata kunci field sensitif yang tidak boleh pernah dicatat ke audit log.
     *
     * @var array<int, string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_hash',
        'password_confirmation',
        'pass',
        'passwd',
        'pin',
        'pin_hash',
        'token',
        'access_token',
        'refresh_token',
        'auth_token',
        'bearer',
        'secret',
        'client_secret',
        'api_key',
        'apikey',
        'authorization',
        'credential',
        'credentials',
        'private_key',
        'cookie',
        'session_id',
        '_token',
    ];

    /**
     * Mencatat entri audit trail standar (Who-What-When-Where-Result) ke tabel activity_log
     * sekaligus mempertahankan kolom lama (aktor_tipe, aktor_id, aksi, keterangan) agar
     * fitur existing tetap berjalan normal.
     *
     * @param array<string, mixed> $details
     */
    public static function record(
        string $aktorTipe,
        ?int $aktorId,
        string $aksi,
        string $eventType,
        ?string $objectType = null,
        string|int|null $objectId = null,
        string $result = self::RESULT_SUCCESS,
        int $statusCode = 200,
        ?string $keterangan = null,
        array $details = [],
        ?Request $request = null,
        Carbon|string|null $createdAt = null
    ): void {
        $req = $request ?? (app()->bound('request') ? request() : null);

        $routePath = null;
        $method = null;
        $ipAddress = null;

        if ($req instanceof Request) {
            $path = trim($req->path(), '/');
            $routePath = $path === '' ? '/' : '/' . $path;
            $method = strtoupper($req->method());
            $ipAddress = $req->ip();

            $routeName = $req->route()?->getName();
            if ($routeName && ! array_key_exists('route_name', $details)) {
                $details['route_name'] = $routeName;
            }
        }

        $sanitizedDetails = self::sanitizeDetails($details);
        $encodedDetails = $sanitizedDetails !== []
            ? json_encode($sanitizedDetails, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : null;

        $safeKeterangan = $keterangan !== null
            ? self::sanitizeText($keterangan)
            : null;

        DB::table('activity_log')->insert([
            'aktor_tipe' => self::truncate($aktorTipe !== '' ? $aktorTipe : 'system', 20),
            'aktor_id' => $aktorId,
            'aksi' => self::truncate($aksi, 100),
            'event_type' => self::truncate(strtoupper($eventType), 60),
            'object_type' => $objectType !== null ? self::truncate($objectType, 100) : null,
            'object_id' => $objectId !== null ? self::truncate((string) $objectId, 100) : null,
            'route' => $routePath !== null ? self::truncate($routePath, 255) : null,
            'method' => $method !== null ? self::truncate($method, 10) : null,
            'result' => self::truncate(strtoupper($result), 30),
            'status_code' => $statusCode,
            'ip_address' => $ipAddress !== null ? self::truncate($ipAddress, 45) : null,
            'details' => $encodedDetails,
            'keterangan' => $safeKeterangan,
            'created_at' => $createdAt ?? now(),
        ]);
    }

    /**
     * Menghapus secara rekursif seluruh key sensitif (password, pin, token, secret, dsb.)
     * agar tidak pernah tersimpan di kolom JSON `details`.
     *
     * @param array<string|int, mixed> $data
     * @return array<string|int, mixed>
     */
    public static function sanitizeDetails(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && self::isSensitiveKey($key)) {
                continue;
            }

            if (is_array($value)) {
                $clean[$key] = self::sanitizeDetails($value);
            } elseif (is_object($value)) {
                $clean[$key] = self::sanitizeDetails((array) $value);
            } elseif (is_string($value)) {
                $clean[$key] = self::sanitizeText($value);
            } elseif (is_scalar($value) || $value === null) {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }

    private static function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower(trim($key));

        if (in_array($normalized, self::SENSITIVE_KEYS, true)) {
            return true;
        }

        if (preg_match('/(^|_)(pin|pass|password|passwd|token|secret|apikey|api_key|bearer|authorization|credential|private_key|cookie|session_id)(_|$)/', $normalized)) {
            return true;
        }

        foreach (['password', 'passwd', 'token', 'secret', 'api_key', 'apikey', 'authorization', 'credential', 'private_key'] as $substr) {
            if (str_contains($normalized, $substr)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Mencegah kebocoran pola rahasia (password/pin/token/secret) pada teks keterangan.
     */
    private static function sanitizeText(string $text): string
    {
        return (string) preg_replace(
            '/\b(password|password_hash|pin|pin_hash|token|access_token|refresh_token|secret|api_key|authorization)\s*([:=])\s*([^\s;,|]+)/i',
            '$1$2[REDACTED]',
            $text
        );
    }

    private static function truncate(string $value, int $maxLength): string
    {
        return mb_substr($value, 0, $maxLength);
    }
}
