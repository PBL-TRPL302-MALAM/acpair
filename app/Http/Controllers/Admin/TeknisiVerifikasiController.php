<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TeknisiVerifikasiController extends Controller
{
    public function index(): View
    {
        $teknisiList = DB::table('teknisi')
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
            ->orderByRaw("FIELD(status_verifikasi, 'menunggu', 'disetujui', 'ditolak')")
            ->orderByDesc('id')
            ->get();

        $ringkasan = [
            'total' => $teknisiList->count(),
            'menunggu' => $teknisiList->where('status_verifikasi', 'menunggu')->count(),
            'disetujui' => $teknisiList->where('status_verifikasi', 'disetujui')->count(),
            'ditolak' => $teknisiList->where('status_verifikasi', 'ditolak')->count(),
        ];

        return view('admin.teknisi.index', [
            'teknisiList' => $teknisiList,
            'ringkasan' => $ringkasan,
        ]);
    }

    public function verifikasi(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'status_verifikasi' => ['required', 'in:disetujui,ditolak'],
        ]);

        $teknisi = DB::table('teknisi')
            ->select('id', 'nama', 'no_telepon', 'status_verifikasi')
            ->where('id', $id)
            ->first();

        if (! $teknisi) {
            return redirect()
                ->route('admin.teknisi.index')
                ->with('error', "Teknisi dengan ID #{$id} tidak ditemukan.");
        }

        $statusBaru = $validated['status_verifikasi'];
        $statusLama = $teknisi->status_verifikasi;

        DB::transaction(function () use ($id, $teknisi, $statusBaru, $statusLama): void {
            DB::table('teknisi')
                ->where('id', $id)
                ->update([
                    'status_verifikasi' => $statusBaru,
                ]);

            DB::table('activity_log')->insert([
                'aktor_tipe' => 'admin',
                'aktor_id' => 1,
                'aksi' => $statusBaru === 'disetujui'
                    ? 'verifikasi_teknisi_disetujui'
                    : 'verifikasi_teknisi_ditolak',
                'keterangan' => "objek=teknisi#{$id}; hasil=berhasil; ket=Status verifikasi teknisi {$teknisi->nama} ({$teknisi->no_telepon}) diubah dari {$statusLama} menjadi {$statusBaru}",
                'created_at' => now(),
            ]);
        });

        $label = $statusBaru === 'disetujui' ? 'disetujui' : 'ditolak';

        return redirect()
            ->route('admin.teknisi.index')
            ->with('success', "Teknisi {$teknisi->nama} berhasil {$label}.");
    }
}
