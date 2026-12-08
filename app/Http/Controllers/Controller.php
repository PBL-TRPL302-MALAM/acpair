<?php

namespace App\Http\Controllers;

use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    protected function authUserId(Request $request): ?int
    {
        $id = $request->attributes->get('auth_user_id');

        return $id !== null ? (int) $id : null;
    }

    protected function authRole(Request $request): ?string
    {
        $role = $request->attributes->get('auth_role');

        return is_string($role) && $role !== '' ? $role : null;
    }

    protected function forbiddenResponse(
        Request $request,
        string $objectType,
        string|int|null $objectId = null,
        string $reason = 'ownership_mismatch',
        string $message = 'Anda tidak memiliki izin untuk mengakses atau mengubah data ini.'
    ): JsonResponse {
        AuditLogger::record(
            aktorTipe: $this->authRole($request) ?? 'guest',
            aktorId: $this->authUserId($request),
            aksi: 'akses_data_ditolak',
            eventType: AuditLogger::EVENT_UNAUTHORIZED_ACTION,
            objectType: $objectType,
            objectId: $objectId,
            result: AuditLogger::RESULT_DENIED,
            statusCode: 403,
            keterangan: "objek={$objectType}" . ($objectId !== null ? "#{$objectId}" : '') . "; hasil=ditolak; ket=Akses ditolak ({$reason})",
            details: [
                'reason' => $reason,
            ],
            request: $request
        );

        return response()->json([
            'success' => false,
            'code' => 'FORBIDDEN_ACCESS',
            'message' => $message,
        ], 403);
    }

    protected function ensureOwner(
        Request $request,
        string $expectedRole,
        int $ownerId,
        string $objectType,
        string|int|null $objectId = null
    ): ?JsonResponse {
        if ($this->authRole($request) === $expectedRole && $this->authUserId($request) === $ownerId) {
            return null;
        }

        return $this->forbiddenResponse($request, $objectType, $objectId ?? $ownerId);
    }
}
