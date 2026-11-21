<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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

        DB::table('activity_log')->insert([
            'aktor_tipe' => 'admin',
            'aktor_id' => $admin->id,
            'aksi' => 'login_admin',
            'keterangan' => "objek=admin#{$admin->id}; hasil=berhasil; ket=Admin {$admin->nama} ({$admin->username}) berhasil login ke portal Web Admin",
            'created_at' => now(),
        ]);

        return redirect()
            ->route('admin.dashboard')
            ->with('success', "Selamat datang kembali, {$admin->nama}!");
    }

    public function logout(Request $request): RedirectResponse
    {
        $adminId = $request->session()->get('admin_id');
        $adminNama = $request->session()->get('admin_nama', 'Admin');

        if ($adminId) {
            DB::table('activity_log')->insert([
                'aktor_tipe' => 'admin',
                'aktor_id' => (int) $adminId,
                'aksi' => 'logout_admin',
                'keterangan' => "objek=admin#{$adminId}; hasil=berhasil; ket=Admin {$adminNama} keluar dari portal Web Admin",
                'created_at' => now(),
            ]);
        }

        $request->session()->forget(['admin_id', 'admin_nama', 'admin_username']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('admin.login')
            ->with('success', 'Anda telah keluar dari portal AcPair Admin.');
    }
}
