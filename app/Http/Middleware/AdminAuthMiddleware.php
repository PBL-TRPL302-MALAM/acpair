<?php

namespace App\Http\Middleware;

use App\Support\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('admin_id')) {
            AuditLogger::record(
                aktorTipe: 'guest',
                aktorId: null,
                aksi: 'akses_admin_ditolak',
                eventType: AuditLogger::EVENT_UNAUTHORIZED_ACTION,
                objectType: 'admin_portal',
                objectId: null,
                result: AuditLogger::RESULT_DENIED,
                statusCode: 403,
                keterangan: 'objek=admin_portal; hasil=ditolak; ket=Percobaan akses halaman admin tanpa autentikasi',
                details: [
                    'reason' => 'unauthenticated_admin_session',
                ],
                request: $request
            );

            return redirect()
                ->route('admin.login')
                ->with('error', 'Silakan masuk menggunakan akun Admin terlebih dahulu.');
        }

        return $next($request);
    }
}
