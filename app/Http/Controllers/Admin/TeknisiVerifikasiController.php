<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TeknisiVerifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $filter = (string) $request->query('filter', 'semua');
        $statusVerif = (string) $request->query('status_verifikasi', '');
        $search = trim((string) $request->query('q', ''));
        $kota = trim((string) $request->query('kota', ''));

        $allTeknisi = DB::table('teknisi')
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
            ->get();

        $completedPerTeknisi = DB::table('orders')
            ->select('teknisi_id', DB::raw('COUNT(*) as total_selesai'))
            ->whereNotNull('teknisi_id')
            ->where('status', 'selesai')
            ->groupBy('teknisi_id')
            ->pluck('total_selesai', 'teknisi_id');

        $activePerTeknisi = DB::table('orders')
            ->select('teknisi_id', DB::raw('COUNT(*) as total_aktif'))
            ->whereNotNull('teknisi_id')
            ->whereIn('status', ['diterima', 'menuju_lokasi', 'dikerjakan'])
            ->groupBy('teknisi_id')
            ->pluck('total_aktif', 'teknisi_id');

        $ulasanPerTeknisi = DB::table('rating_ulasan')
            ->select('teknisi_id', DB::raw('COUNT(*) as total_ulasan'))
            ->groupBy('teknisi_id')
            ->pluck('total_ulasan', 'teknisi_id');

        $totalUlasanGlobal = (int) DB::table('rating_ulasan')->count();
        $avgRatingRaw = (float) ($allTeknisi->where('rating_rata', '>', 0)->avg('rating_rata')
            ?? $allTeknisi->avg('rating_rata')
            ?? 0);

        $ringkasan = [
            'total' => $allTeknisi->count(),
            'online' => $allTeknisi->where('status_ketersediaan', 'online')->count(),
            'offline' => $allTeknisi->where('status_ketersediaan', 'offline')->count(),
            'menunggu' => $allTeknisi->where('status_verifikasi', 'menunggu')->count(),
            'disetujui' => $allTeknisi->where('status_verifikasi', 'disetujui')->count(),
            'ditolak' => $allTeknisi->where('status_verifikasi', 'ditolak')->count(),
            'rating_rata' => round($avgRatingRaw, 2),
            'total_ulasan' => $totalUlasanGlobal,
        ];

        $query = DB::table('teknisi')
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
            );

        if ($filter === 'online') {
            $query->where('status_ketersediaan', 'online');
        } elseif ($filter === 'offline') {
            $query->where('status_ketersediaan', 'offline');
        } elseif ($filter === 'menunggu') {
            $query->where('status_verifikasi', 'menunggu');
        }

        if (in_array($statusVerif, ['menunggu', 'disetujui', 'ditolak'], true)) {
            $query->where('status_verifikasi', $statusVerif);
        }

        if ($kota !== '') {
            $query->where('domisili_kota', $kota);
        }

        if ($search !== '') {
            $cleanId = ltrim(str_ireplace(['#TEK-', 'TEK-', 'TK-', '#'], '', $search), '0');
            $query->where(function ($q) use ($search, $cleanId): void {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('no_telepon', 'like', "%{$search}%")
                    ->orWhere('kompetensi', 'like', "%{$search}%")
                    ->orWhere('domisili_kota', 'like', "%{$search}%");
                if ($cleanId !== '' && ctype_digit($cleanId)) {
                    $q->orWhere('id', (int) $cleanId);
                }
            });
        }

        $teknisiList = $query
            ->orderByRaw("FIELD(status_verifikasi, 'menunggu', 'disetujui', 'ditolak')")
            ->orderByDesc('id')
            ->get()
            ->map(function (object $t) use ($completedPerTeknisi, $activePerTeknisi, $ulasanPerTeknisi): object {
                $t->pesanan_selesai = (int) ($completedPerTeknisi[$t->id] ?? 0);
                $t->pesanan_aktif = (int) ($activePerTeknisi[$t->id] ?? 0);
                $t->jumlah_ulasan = (int) ($ulasanPerTeknisi[$t->id] ?? 0);

                return $t;
            });

        $kotaOptions = $allTeknisi
            ->pluck('domisili_kota')
            ->filter(fn ($k) => $k !== null && trim((string) $k) !== '')
            ->unique()
            ->values();

        return view('admin.teknisi.index', [
            'teknisiList' => $teknisiList,
            'ringkasan' => $ringkasan,
            'filter' => $filter,
            'statusVerif' => $statusVerif,
            'search' => $search,
            'kota' => $kota,
            'kotaOptions' => $kotaOptions,
        ]);
    }

    public function show(int $id): View|RedirectResponse
    {
        $teknisi = DB::table('teknisi')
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
            ->where('id', $id)
            ->first();

        if (! $teknisi) {
            return redirect()
                ->route('admin.teknisi.index')
                ->with('error', "Teknisi dengan ID #{$id} tidak ditemukan.");
        }

        $pesananSelesai = DB::table('orders')
            ->where('teknisi_id', $id)
            ->where('status', 'selesai')
            ->count();

        $pesananAktif = DB::table('orders')
            ->where('teknisi_id', $id)
            ->whereIn('status', ['diterima', 'menuju_lokasi', 'dikerjakan'])
            ->count();

        $ulasanList = DB::table('rating_ulasan')
            ->join('pelanggan', 'rating_ulasan.pelanggan_id', '=', 'pelanggan.id')
            ->select(
                'rating_ulasan.id',
                'rating_ulasan.order_id',
                'rating_ulasan.skor',
                'rating_ulasan.ulasan',
                'rating_ulasan.created_at',
                'pelanggan.nama as nama_pelanggan'
            )
            ->where('rating_ulasan.teknisi_id', $id)
            ->orderByDesc('rating_ulasan.id')
            ->limit(5)
            ->get();

        $riwayatLog = DB::table('activity_log')
            ->where(function ($q) use ($id): void {
                $q->where(function ($sub) use ($id): void {
                    $sub->where('aktor_tipe', 'teknisi')->where('aktor_id', $id);
                })->orWhere('keterangan', 'like', "%teknisi#{$id}%");
            })
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $dokumenList = [];
        if (!empty($teknisi->dokumen_verifikasi)) {
            $rawPrimary = trim((string) $teknisi->dokumen_verifikasi);
            if (str_starts_with($rawPrimary, '[')) {
                $decoded = json_decode($rawPrimary, true);
                if (is_array($decoded)) {
                    foreach ($decoded as $item) {
                        if (is_string($item) && trim($item) !== '') {
                            $dokumenList[] = trim($item);
                        }
                    }
                }
            } elseif (str_contains($rawPrimary, '|')) {
                foreach (explode('|', $rawPrimary) as $part) {
                    if (trim($part) !== '') {
                        $dokumenList[] = trim($part);
                    }
                }
            } else {
                $dokumenList[] = $rawPrimary;
            }
        }

        $jsonDocFile = storage_path("app/dokumen_teknisi_{$id}.json");
        if (file_exists($jsonDocFile)) {
            $jsonContent = @json_decode((string) @file_get_contents($jsonDocFile), true);
            if (is_array($jsonContent)) {
                $candidates = [];
                if (!empty($jsonContent['dokumen_verifikasi']) && is_string($jsonContent['dokumen_verifikasi'])) {
                    $candidates[] = $jsonContent['dokumen_verifikasi'];
                }
                if (!empty($jsonContent['dokumen_pendukung']) && is_string($jsonContent['dokumen_pendukung'])) {
                    $candidates[] = $jsonContent['dokumen_pendukung'];
                }
                if (!empty($jsonContent['dokumen_list']) && is_array($jsonContent['dokumen_list'])) {
                    foreach ($jsonContent['dokumen_list'] as $d) {
                        if (is_string($d)) {
                            $candidates[] = $d;
                        }
                    }
                }
                foreach ($candidates as $cand) {
                    $cand = trim($cand);
                    if ($cand !== '' && !in_array($cand, $dokumenList, true)) {
                        $dokumenList[] = $cand;
                    }
                }
            }
        }

        foreach ($riwayatLog as $logItem) {
            $ket = (string) ($logItem->keterangan ?? '');
            if (preg_match('/dokumen_verifikasi=([^;\s]+)/', $ket, $m1)) {
                $doc1 = trim($m1[1]);
                if ($doc1 !== '' && !in_array($doc1, $dokumenList, true)) {
                    $dokumenList[] = $doc1;
                }
            }
            if (preg_match('/dokumen_pendukung=([^;\s]+)/', $ket, $m2)) {
                $doc2 = trim($m2[1]);
                if ($doc2 !== '' && !in_array($doc2, $dokumenList, true)) {
                    $dokumenList[] = $doc2;
                }
            }
        }

        $verifikasiTerakhir = DB::table('activity_log')
            ->where(function ($q) use ($id): void {
                $q->where('keterangan', 'like', "objek=teknisi#{$id};%")
                    ->orWhere('keterangan', 'like', "%teknisi#{$id}%");
            })
            ->whereIn('aksi', [
                'verifikasi_teknisi_disetujui',
                'verifikasi_teknisi_ditolak',
                'aktifkan_akun_teknisi',
                'nonaktifkan_akun_teknisi',
            ])
            ->orderByDesc('id')
            ->first();

        $catatanVerifikasiTerakhir = null;
        if ($verifikasiTerakhir && ! empty($verifikasiTerakhir->keterangan)) {
            if (preg_match('/\|\s*catatan=(.+)$/s', (string) $verifikasiTerakhir->keterangan, $mCat)) {
                $catatanVerifikasiTerakhir = trim($mCat[1]);
            }
        }

        return view('admin.teknisi.show', [
            'teknisi' => $teknisi,
            'dokumenList' => $dokumenList,
            'pesananSelesai' => $pesananSelesai,
            'pesananAktif' => $pesananAktif,
            'ulasanList' => $ulasanList,
            'riwayatLog' => $riwayatLog,
            'verifikasiTerakhir' => $verifikasiTerakhir,
            'catatanVerifikasiTerakhir' => $catatanVerifikasiTerakhir,
        ]);
    }

    public function verifikasi(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'status_verifikasi' => ['required', 'in:disetujui,ditolak'],
            'catatan' => ['nullable', 'string', 'max:500', 'required_if:status_verifikasi,ditolak'],
        ], [
            'catatan.required_if' => 'Alasan penolakan / catatan internal wajib diisi sebelum menolak teknisi.',
        ]);

        $catatanTrimmed = trim((string) ($validated['catatan'] ?? ''));
        if ($validated['status_verifikasi'] === 'ditolak' && $catatanTrimmed === '') {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors([
                    'catatan' => 'Alasan penolakan / catatan internal wajib diisi sebelum menolak teknisi.',
                ]);
        }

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
        $catatan = $catatanTrimmed !== ''
            ? ' | catatan=' . $catatanTrimmed
            : '';
        $adminId = (int) $request->session()->get('admin_id', 1);

        DB::transaction(function () use ($id, $teknisi, $statusBaru, $statusLama, $catatan, $adminId): void {
            DB::table('teknisi')
                ->where('id', $id)
                ->update([
                    'status_verifikasi' => $statusBaru,
                ]);

            DB::table('activity_log')->insert([
                'aktor_tipe' => 'admin',
                'aktor_id' => $adminId,
                'aksi' => $statusBaru === 'disetujui'
                    ? 'verifikasi_teknisi_disetujui'
                    : 'verifikasi_teknisi_ditolak',
                'keterangan' => "objek=teknisi#{$id}; hasil=berhasil; ket=Status verifikasi teknisi {$teknisi->nama} ({$teknisi->no_telepon}) diubah dari {$statusLama} menjadi {$statusBaru}{$catatan}",
                'created_at' => now(),
            ]);
        });

        $label = $statusBaru === 'disetujui' ? 'disetujui' : 'ditolak';
        $successMessage = $statusBaru === 'ditolak'
            ? "Verifikasi teknisi {$teknisi->nama} berhasil ditolak dan alasan penolakan telah dicatat."
            : "Status verifikasi teknisi {$teknisi->nama} berhasil {$label}.";

        if ($request->input('redirect_to') === 'show') {
            return redirect()
                ->route('admin.teknisi.show', $id)
                ->with('success', $successMessage);
        }

        return redirect()
            ->route('admin.teknisi.index')
            ->with('success', $successMessage);
    }

    public function toggleAkun(Request $request, int $id): RedirectResponse
    {
        $teknisi = DB::table('teknisi')
            ->select('id', 'nama', 'no_telepon', 'status_verifikasi', 'status_ketersediaan')
            ->where('id', $id)
            ->first();

        if (! $teknisi) {
            return redirect()
                ->route('admin.teknisi.index')
                ->with('error', "Teknisi dengan ID #{$id} tidak ditemukan.");
        }

        $willActivate = $teknisi->status_verifikasi !== 'disetujui';
        $statusBaru = $willActivate ? 'disetujui' : 'ditolak';
        $adminId = (int) $request->session()->get('admin_id', 1);

        DB::transaction(function () use ($id, $teknisi, $willActivate, $statusBaru, $adminId): void {
            $updateData = ['status_verifikasi' => $statusBaru];
            if (! $willActivate) {
                $updateData['status_ketersediaan'] = 'offline';
            }

            DB::table('teknisi')
                ->where('id', $id)
                ->update($updateData);

            DB::table('activity_log')->insert([
                'aktor_tipe' => 'admin',
                'aktor_id' => $adminId,
                'aksi' => $willActivate ? 'aktifkan_akun_teknisi' : 'nonaktifkan_akun_teknisi',
                'keterangan' => "objek=teknisi#{$id}; hasil=berhasil; ket=Akun teknisi {$teknisi->nama} ({$teknisi->no_telepon}) " . ($willActivate ? 'diaktifkan' : 'dinonaktifkan'),
                'created_at' => now(),
            ]);
        });

        $label = $willActivate ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.teknisi.index')
            ->with('success', "Akun teknisi {$teknisi->nama} berhasil {$label}.");
    }
}
