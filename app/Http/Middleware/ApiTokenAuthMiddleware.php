<?php

namespace App\Http\Middleware;

use App\Support\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenAuthMiddleware
{
    public function handle(Request $request, Closure $next, ?string $requiredRole = null): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return $this->unauthorized($request, 'Token autentikasi Bearer wajib disertakan.', 'MISSING_TOKEN');
        }

        $tokenData = Cache::get("auth_token_{$token}");

        if (! is_array($tokenData) || empty($tokenData['user_id']) || empty($tokenData['role'])) {
            return $this->unauthorized($request, 'Token autentikasi tidak valid atau telah kedaluwarsa.', 'INVALID_TOKEN');
        }

        $role = (string) $tokenData['role'];
        $userId = (int) $tokenData['user_id'];

        $pinResetAt = Cache::get("auth_pin_reset_at_{$role}_{$userId}");
        if ($pinResetAt !== null && (int) ($tokenData['issued_at'] ?? 0) <= (int) $pinResetAt) {
            Cache::forget("auth_token_{$token}");

            return $this->unauthorized($request, 'Sesi token tidak lagi valid setelah reset PIN. Silakan login ulang.', 'INVALID_TOKEN');
        }

        if ($requiredRole !== null && $role !== $requiredRole) {
            AuditLogger::record(
                aktorTipe: $role,
                aktorId: $userId,
                aksi: 'akses_api_ditolak',
                eventType: AuditLogger::EVENT_UNAUTHORIZED_ACTION,
                objectType: 'api',
                objectId: null,
                result: AuditLogger::RESULT_DENIED,
                statusCode: 403,
                keterangan: "objek=api; hasil=ditolak; ket=Role {$role} tidak diizinkan mengakses endpoint khusus {$requiredRole}",
                details: [
                    'required_role' => $requiredRole,
                    'actual_role' => $role,
                ],
                request: $request
            );

            return response()->json([
                'success' => false,
                'code' => 'FORBIDDEN_ROLE',
                'message' => 'Anda tidak memiliki izin akses untuk peran ini.',
            ], 403);
        }

        $request->attributes->set('auth_role', $role);
        $request->attributes->set('auth_user_id', $userId);
        $request->attributes->set('auth_token_data', $tokenData);

        return $next($request);
    }

    private function unauthorized(Request $request, string $message, string $code): Response
    {
        AuditLogger::record(
            aktorTipe: 'guest',
            aktorId: null,
            aksi: 'akses_api_ditolak',
            eventType: AuditLogger::EVENT_UNAUTHORIZED_ACTION,
            objectType: 'api',
            objectId: null,
            result: AuditLogger::RESULT_DENIED,
            statusCode: 401,
            keterangan: "objek=api; hasil=ditolak; ket={$message}",
            details: [
                'code' => $code,
            ],
            request: $request
        );

        return response()->json([
            'success' => false,
            'code' => $code,
            'message' => $message,
        ], 401);
    }
}
