<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('admin_id')) {
            return redirect()
                ->route('admin.login')
                ->with('error', 'Silakan masuk menggunakan akun Admin terlebih dahulu.');
        }

        return $next($request);
    }
}
