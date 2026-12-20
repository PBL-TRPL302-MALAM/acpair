<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->session()->has('admin_id')) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $admin = DB::table('admin')
            ->select('id', 'username', 'password_hash', 'nama')
            ->where('username', $validated['username'])
            ->first();

        if (! $admin || ! Hash::check($validated['password'], $admin->password_hash)) {
            AuditLogger::record(
                aktorTipe: $admin ? 'admin' : 'guest',
                aktorId: $admin ? (int) $admin->id : null,
                aksi: 'login_admin_gagal',
                eventType: AuditLogger::EVENT_LOGIN_FAILED,
                objectType: 'admin',
                objectId: $admin ? (int) $admin->id : null,
                result: AuditLogger::RESULT_FAILED,
                statusCode: 401,
                keterangan: "objek=admin; hasil=gagal; ket=Percobaan login admin gagal untuk username {$validated['username']}",
                details: [
                    'username' => $validated['username'],
                    'reason' => $admin ? 'invalid_password' : 'username_not_found',
                ],
                request: $request
            );

            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' => 'Username atau password yang Anda masukkan tidak sesuai.',
                ]);
        }

        $request->session()->regenerate();
        $request->session()->put([
            'admin_id' => $admin->id,
            'admin_nama' => $admin->nama,
            'admin_username' => $admin->username,
        ]);

        AuditLogger::record(
            aktorTipe: 'admin',
            aktorId: (int) $admin->id,
            aksi: 'login_admin',
            eventType: AuditLogger::EVENT_LOGIN_SUCCESS,
            objectType: 'admin',
            objectId: (int) $admin->id,
            result: AuditLogger::RESULT_SUCCESS,
            statusCode: 200,
            keterangan: "objek=admin#{$admin->id}; hasil=berhasil; ket=Admin {$admin->nama} ({$admin->username}) berhasil login ke portal Web Admin",
            details: [
                'username' => $admin->username,
                'nama' => $admin->nama,
            ],
            request: $request
        );

        return redirect()
            ->route('admin.dashboard')
            ->with('success', "Selamat datang kembali, {$admin->nama}!");
    }

    public function logout(Request $request): RedirectResponse
    {
        $adminId = $request->session()->get('admin_id');
        $adminNama = $request->session()->get('admin_nama', 'Admin');
        $adminUsername = $request->session()->get('admin_username');

        if ($adminId) {
            AuditLogger::record(
                aktorTipe: 'admin',
                aktorId: (int) $adminId,
                aksi: 'logout_admin',
                eventType: AuditLogger::EVENT_LOGOUT,
                objectType: 'admin',
                objectId: (int) $adminId,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 200,
                keterangan: "objek=admin#{$adminId}; hasil=berhasil; ket=Admin {$adminNama} keluar dari portal Web Admin",
                details: [
                    'username' => $adminUsername,
                    'nama' => $adminNama,
                ],
                request: $request
            );
        }

        $request->session()->forget(['admin_id', 'admin_nama', 'admin_username']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('admin.login')
            ->with('success', 'Anda telah keluar dari portal AcPair Admin.');
    }

    public function showProfile(Request $request): View|RedirectResponse
    {
        $adminId = $request->session()->get('admin_id');
        $admin = DB::table('admin')
            ->select('id', 'username', 'nama')
            ->where('id', $adminId)
            ->first();

        if (! $admin) {
            $request->session()->forget(['admin_id', 'admin_nama', 'admin_username']);

            return redirect()
                ->route('admin.login')
                ->with('error', 'Sesi Admin tidak valid. Silakan masuk kembali.');
        }

        return view('admin.profile', [
            'admin' => $admin,
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal harus terdiri dari 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak sesuai.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
        ]);

        $adminId = $request->session()->get('admin_id');
        $admin = DB::table('admin')
            ->select('id', 'username', 'password_hash', 'nama')
            ->where('id', $adminId)
            ->first();

        if (! $admin) {
            $request->session()->forget(['admin_id', 'admin_nama', 'admin_username']);

            return redirect()
                ->route('admin.login')
                ->with('error', 'Sesi Admin tidak valid. Silakan masuk kembali.');
        }

        if (! Hash::check($validated['current_password'], $admin->password_hash)) {
            AuditLogger::record(
                aktorTipe: 'admin',
                aktorId: (int) $admin->id,
                aksi: 'ganti_password_admin_gagal',
                eventType: AuditLogger::EVENT_UNAUTHORIZED_ACTION,
                objectType: 'admin',
                objectId: (int) $admin->id,
                result: AuditLogger::RESULT_FAILED,
                statusCode: 422,
                keterangan: "objek=admin#{$admin->id}; hasil=gagal; ket=Gagal ganti password admin karena password saat ini tidak sesuai",
                details: [
                    'username' => $admin->username,
                    'reason' => 'invalid_current_password',
                ],
                request: $request
            );

            return back()->withErrors([
                'current_password' => 'Password saat ini yang Anda masukkan tidak sesuai.',
            ]);
        }

        DB::table('admin')
            ->where('id', $admin->id)
            ->update([
                'password_hash' => Hash::make($validated['password']),
            ]);

        $request->session()->regenerate();

        AuditLogger::record(
            aktorTipe: 'admin',
            aktorId: (int) $admin->id,
            aksi: 'ganti_password_admin',
            eventType: AuditLogger::EVENT_DATA_UPDATE,
            objectType: 'admin',
            objectId: (int) $admin->id,
            result: AuditLogger::RESULT_SUCCESS,
            statusCode: 200,
            keterangan: "objek=admin#{$admin->id}; hasil=berhasil; ket=Admin {$admin->nama} ({$admin->username}) berhasil mengganti password",
            details: [
                'username' => $admin->username,
                'nama' => $admin->nama,
            ],
            request: $request
        );

        return redirect()
            ->route('admin.profile')
            ->with('success', 'Password Admin berhasil diperbarui.');
    }
}
