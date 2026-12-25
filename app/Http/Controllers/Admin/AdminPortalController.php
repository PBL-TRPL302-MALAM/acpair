<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use App\Support\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AdminPortalController extends Controller
{
    public function dashboard(): View
    {
        $totalPesanan = DB::table('orders')->count();
        $pesananSelesai = DB::table('orders')->where('status', 'selesai')->count();
        $pesananProses = DB::table('orders')
            ->whereIn('status', ['menunggu_teknisi', 'diterima', 'menuju_lokasi', 'dikerjakan'])
            ->count();

        $totalTeknisi = DB::table('teknisi')->count();
        $teknisiOnline = DB::table('teknisi')->where('status_ketersediaan', 'online')->count();
        $teknisiMenunggu = DB::table('teknisi')->where('status_verifikasi', 'menunggu')->count();

        $totalPelanggan = DB::table('pelanggan')->count();

        $totalPendapatan = (float) DB::table('pembayaran')
            ->where('status', 'settlement')
            ->sum('jumlah');

        $pesananTerbaru = DB::table('orders')
            ->join('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->join('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('teknisi', 'orders.teknisi_id', '=', 'teknisi.id')
            ->leftJoin('unit_ac', 'orders.unit_ac_id', '=', 'unit_ac.id')
            ->select(
                'orders.id',
                'orders.pelanggan_id',
                'orders.teknisi_id',
                'orders.alamat_detail',
                'orders.jadwal',
                'orders.status',
                'orders.metode_pembayaran',
                'orders.biaya_utama',
                'orders.biaya_tambahan_total',
                'orders.biaya_final',
                'orders.created_at',
                'pelanggan.nama as nama_pelanggan',
                'pelanggan.no_telepon as no_telepon_pelanggan',
                'layanan.nama_layanan',
                'layanan.harga as harga_layanan',
                'teknisi.nama as nama_teknisi',
                'unit_ac.jenis_ac',
                'unit_ac.merek',
                'unit_ac.kapasitas_pk'
            )
            ->orderByDesc('orders.id')
            ->limit(7)
            ->get();

        $antrianVerifikasiTeknisi = DB::table('teknisi')
            ->select(
                'id',
                'nama',
                'no_telepon',
                'domisili_kota',
                'kompetensi',
                'status_verifikasi',
                'created_at'
            )
            ->where('status_verifikasi', 'menunggu')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $aktivitasTerbaru = DB::table('activity_log')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('admin.dashboard', [
            'kpi' => [
                'total_pesanan' => $totalPesanan,
                'pesanan_selesai' => $pesananSelesai,
                'pesanan_proses' => $pesananProses,
                'total_teknisi' => $totalTeknisi,
                'teknisi_online' => $teknisiOnline,
                'teknisi_menunggu' => $teknisiMenunggu,
                'total_pelanggan' => $totalPelanggan,
                'total_pendapatan' => $totalPendapatan,
            ],
            'pesananTerbaru' => $pesananTerbaru,
            'antrianVerifikasiTeknisi' => $antrianVerifikasiTeknisi,
            'aktivitasTerbaru' => $aktivitasTerbaru,
        ]);
    }

    public function pelanggan(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $orderCounts = DB::table('orders')
            ->select(
                'pelanggan_id',
                DB::raw('COUNT(*) as total_orders'),
                DB::raw("SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as selesai_orders"),
                DB::raw("SUM(CASE WHEN status = 'selesai' THEN COALESCE(biaya_final, biaya_utama, 0) ELSE 0 END) as total_belanja")
            )
            ->groupBy('pelanggan_id')
            ->get()
            ->keyBy('pelanggan_id');

        $unitCounts = DB::table('unit_ac')
            ->select('pelanggan_id', DB::raw('COUNT(*) as total_unit'))
            ->groupBy('pelanggan_id')
            ->pluck('total_unit', 'pelanggan_id');

        $query = DB::table('pelanggan')
            ->select(
                'id',
                'no_telepon',
                'nama',
                'alamat_detail',
                'lokasi_lat',
                'lokasi_lng',
                'created_at'
            );

        if ($search !== '') {
            $cleanId = ltrim(str_ireplace(['#CUS-', 'CUS-', '#'], '', $search), '0');
            $query->where(function ($q) use ($search, $cleanId): void {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('no_telepon', 'like', "%{$search}%")
                    ->orWhere('alamat_detail', 'like', "%{$search}%");
                if ($cleanId !== '' && ctype_digit($cleanId)) {
                    $q->orWhere('id', (int) $cleanId);
                }
            });
        }

        $pelangganList = $query
            ->orderByDesc('id')
            ->get()
            ->map(function (object $p) use ($orderCounts, $unitCounts): object {
                $stat = $orderCounts[$p->id] ?? null;
                $p->total_pesanan = (int) ($stat->total_orders ?? 0);
                $p->pesanan_selesai = (int) ($stat->selesai_orders ?? 0);
                $p->total_belanja = (float) ($stat->total_belanja ?? 0);
                $p->total_unit_ac = (int) ($unitCounts[$p->id] ?? 0);

                return $p;
            });

        $totalPelanggan = DB::table('pelanggan')->count();
        $pelangganAktifOrder = $orderCounts->count();
        $totalUnitAc = DB::table('unit_ac')->count();
        $totalOrderPelanggan = DB::table('orders')->count();

        return view('admin.pelanggan.index', [
            'pelangganList' => $pelangganList,
            'search' => $search,
            'kpi' => [
                'total_pelanggan' => $totalPelanggan,
                'pelanggan_aktif' => $pelangganAktifOrder,
                'total_unit_ac' => $totalUnitAc,
                'total_pesanan' => $totalOrderPelanggan,
            ],
        ]);
    }

    public function pesanan(Request $request): View
    {
        $statusFilter = (string) $request->query('status', 'semua');
        $search = trim((string) $request->query('q', ''));

        $allOrders = DB::table('orders')
            ->select('id', 'status')
            ->get();

        $temuanMenungguCount = DB::table('temuan_tambahan')
            ->where('status_approval', 'menunggu')
            ->count();

        $totalOrdersCount = $allOrders->count();
        $selesaiCount = $allOrders->where('status', 'selesai')->count();
        $sedangDikerjakanCount = $allOrders
            ->whereIn('status', ['diterima', 'menuju_lokasi', 'dikerjakan'])
            ->count();

        $completionRate = $totalOrdersCount > 0
            ? round(($selesaiCount / $totalOrdersCount) * 100, 1)
            : 100.0;

        $statusCounts = [
            'semua' => $totalOrdersCount,
            'menunggu_teknisi' => $allOrders->where('status', 'menunggu_teknisi')->count(),
            'diterima' => $allOrders->where('status', 'diterima')->count(),
            'menuju_lokasi' => $allOrders->where('status', 'menuju_lokasi')->count(),
            'dikerjakan' => $allOrders->where('status', 'dikerjakan')->count(),
            'selesai' => $selesaiCount,
            'dibatalkan' => $allOrders->where('status', 'dibatalkan')->count(),
        ];

        $pembayaranPerOrder = DB::table('pembayaran')
            ->select('order_id', 'status', 'metode', 'transaction_id')
            ->orderByDesc('id')
            ->get()
            ->keyBy('order_id');

        $temuanPendingPerOrder = DB::table('temuan_tambahan')
            ->select('order_id', DB::raw('COUNT(*) as pending_count'))
            ->where('status_approval', 'menunggu')
            ->groupBy('order_id')
            ->pluck('pending_count', 'order_id');

        $query = DB::table('orders')
            ->join('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->join('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('teknisi', 'orders.teknisi_id', '=', 'teknisi.id')
            ->leftJoin('unit_ac', 'orders.unit_ac_id', '=', 'unit_ac.id')
            ->select(
                'orders.id',
                'orders.pelanggan_id',
                'orders.teknisi_id',
                'orders.unit_ac_id',
                'orders.layanan_id',
                'orders.lokasi_lat',
                'orders.lokasi_lng',
                'orders.alamat_detail',
                'orders.jadwal',
                'orders.status',
                'orders.metode_pembayaran',
                'orders.biaya_utama',
                'orders.biaya_tambahan_total',
                'orders.biaya_final',
                'orders.created_at',
                'pelanggan.nama as nama_pelanggan',
                'pelanggan.no_telepon as no_telepon_pelanggan',
                'layanan.nama_layanan',
                'layanan.harga as harga_layanan',
                'teknisi.nama as nama_teknisi',
                'teknisi.no_telepon as no_telepon_teknisi',
                'unit_ac.jenis_ac',
                'unit_ac.merek',
                'unit_ac.kapasitas_pk'
            );

        if (in_array($statusFilter, [
            'menunggu_teknisi',
            'diterima',
            'menuju_lokasi',
            'dikerjakan',
            'selesai',
            'dibatalkan',
        ], true)) {
            $query->where('orders.status', $statusFilter);
        }

        if ($search !== '') {
            $cleanId = ltrim(str_ireplace(['#ORD-', 'ORD-', '#'], '', $search), '0');
            $query->where(function ($q) use ($search, $cleanId): void {
                $q->where('pelanggan.nama', 'like', "%{$search}%")
                    ->orWhere('pelanggan.no_telepon', 'like', "%{$search}%")
                    ->orWhere('teknisi.nama', 'like', "%{$search}%")
                    ->orWhere('layanan.nama_layanan', 'like', "%{$search}%")
                    ->orWhere('orders.alamat_detail', 'like', "%{$search}%");
                if ($cleanId !== '' && ctype_digit($cleanId)) {
                    $q->orWhere('orders.id', (int) $cleanId);
                }
            });
        }

        $orders = $query
            ->orderByDesc('orders.id')
            ->get()
            ->map(function (object $o) use ($pembayaranPerOrder, $temuanPendingPerOrder): object {
                $o->total_tagihan = (float) ($o->biaya_final ?? $o->biaya_utama ?? $o->harga_layanan ?? 0);
                $pay = $pembayaranPerOrder[$o->id] ?? null;
                $o->payment_status = $pay->status ?? null;
                $o->payment_metode = $pay->metode ?? $o->metode_pembayaran;
                $o->temuan_menunggu = (int) ($temuanPendingPerOrder[$o->id] ?? 0);

                return $o;
            });

        return view('admin.pesanan.index', [
            'orders' => $orders,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'statusCounts' => $statusCounts,
            'kpi' => [
                'total_tiket' => $totalOrdersCount,
                'sedang_dikerjakan' => $sedangDikerjakanCount,
                'temuan_menunggu' => $temuanMenungguCount,
                'tingkat_penyelesaian' => $completionRate,
            ],
        ]);
    }

    public function pesananShow(int $id): View|RedirectResponse
    {
        $order = DB::table('orders')
            ->join('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->join('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('teknisi', 'orders.teknisi_id', '=', 'teknisi.id')
            ->leftJoin('unit_ac', 'orders.unit_ac_id', '=', 'unit_ac.id')
            ->select(
                'orders.id',
                'orders.pelanggan_id',
                'orders.teknisi_id',
                'orders.unit_ac_id',
                'orders.layanan_id',
                'orders.lokasi_lat',
                'orders.lokasi_lng',
                'orders.alamat_detail',
                'orders.jadwal',
                'orders.status',
                'orders.metode_pembayaran',
                'orders.biaya_utama',
                'orders.biaya_tambahan_total',
                'orders.biaya_final',
                'orders.created_at',
                'pelanggan.nama as nama_pelanggan',
                'pelanggan.no_telepon as no_telepon_pelanggan',
                'pelanggan.alamat_detail as alamat_domisili_pelanggan',
                'layanan.nama_layanan',
                'layanan.harga as harga_layanan',
                'layanan.deskripsi as deskripsi_layanan',
                'teknisi.nama as nama_teknisi',
                'teknisi.no_telepon as no_telepon_teknisi',
                'teknisi.domisili_kota as kota_teknisi',
                'teknisi.kompetensi as kompetensi_teknisi',
                'teknisi.rating_rata as rating_teknisi',
                'teknisi.status_ketersediaan as ketersediaan_teknisi',
                'unit_ac.jenis_ac',
                'unit_ac.merek',
                'unit_ac.kapasitas_pk',
                'unit_ac.catatan as catatan_unit'
            )
            ->where('orders.id', $id)
            ->first();

        if (! $order) {
            return redirect()
                ->route('admin.pesanan.index')
                ->with('error', "Pesanan #ORD-{$id} tidak ditemukan.");
        }

        $temuanList = DB::table('temuan_tambahan')
            ->select(
                'id',
                'order_id',
                'teknisi_id',
                'deskripsi',
                'foto_path',
                'estimasi_biaya',
                'status_approval',
                'status_pembayaran',
                'created_at'
            )
            ->where('order_id', $id)
            ->orderBy('id')
            ->get();

        $pembayaranList = DB::table('pembayaran')
            ->leftJoin('teknisi as konfirmator', 'pembayaran.dikonfirmasi_oleh', '=', 'konfirmator.id')
            ->select(
                'pembayaran.id',
                'pembayaran.order_id',
                'pembayaran.jenis',
                'pembayaran.jumlah',
                'pembayaran.metode',
                'pembayaran.transaction_id',
                'pembayaran.status',
                'pembayaran.dikonfirmasi_oleh',
                'pembayaran.bukti_pembayaran',
                'pembayaran.paid_at',
                'konfirmator.nama as nama_konfirmator'
            )
            ->where('pembayaran.order_id', $id)
            ->orderByDesc('pembayaran.id')
            ->get();

        $ratingUlasan = DB::table('rating_ulasan')
            ->select('id', 'order_id', 'pelanggan_id', 'teknisi_id', 'skor', 'ulasan', 'created_at')
            ->where('order_id', $id)
            ->first();

        $trackingLogs = DB::table('tracking_log')
            ->select('id', 'order_id', 'latitude', 'longitude', 'waktu')
            ->where('order_id', $id)
            ->orderByDesc('id')
            ->get();

        $activityLogs = DB::table('activity_log')
            ->where('keterangan', 'like', "%orders#{$id}%")
            ->orderBy('id')
            ->get();

        $teknisiServisCount = 0;
        if ($order->teknisi_id) {
            $teknisiServisCount = DB::table('orders')
                ->where('teknisi_id', $order->teknisi_id)
                ->where('status', 'selesai')
                ->count();
        }

        return view('admin.pesanan.show', [
            'order' => $order,
            'temuanList' => $temuanList,
            'pembayaranList' => $pembayaranList,
            'pembayaranUtama' => $pembayaranList->first(),
            'ratingUlasan' => $ratingUlasan,
            'trackingLogs' => $trackingLogs,
            'activityLogs' => $activityLogs,
            'teknisiServisCount' => $teknisiServisCount,
        ]);
    }

    public function layanan(Request $request): View
    {
        $kategoriFilter = (string) $request->query('kategori', 'semua');
        $search = trim((string) $request->query('q', ''));

        $usagePerLayanan = DB::table('orders')
            ->select('layanan_id', DB::raw('COUNT(*) as total_orders'))
            ->groupBy('layanan_id')
            ->pluck('total_orders', 'layanan_id');

        $allLayanan = DB::table('layanan')
            ->select('id', 'nama_layanan', 'harga', 'deskripsi')
            ->orderBy('id')
            ->get()
            ->map(function (object $item) use ($usagePerLayanan): object {
                $item->kategori = $this->detectKategoriLayanan($item->nama_layanan, $item->deskripsi ?? '');
                $item->total_orders = (int) ($usagePerLayanan[$item->id] ?? 0);

                return $item;
            });

        $popularLayanan = $allLayanan->sortByDesc('total_orders')->first() ?? $allLayanan->first();

        $filteredLayanan = $allLayanan->filter(function (object $item) use ($kategoriFilter, $search): bool {
            if ($kategoriFilter !== 'semua' && $item->kategori['slug'] !== $kategoriFilter) {
                return false;
            }
            if ($search !== '') {
                $haystack = strtolower($item->nama_layanan . ' ' . ($item->deskripsi ?? '') . ' SRV-0' . $item->id . ' ' . $item->harga);
                if (! str_contains($haystack, strtolower($search))) {
                    return false;
                }
            }

            return true;
        })->values();

        return view('admin.layanan.index', [
            'layananList' => $filteredLayanan,
            'allCount' => $allLayanan->count(),
            'popularLayanan' => $popularLayanan,
            'avgHarga' => (float) ($allLayanan->avg('harga') ?? 0),
            'kategoriFilter' => $kategoriFilter,
            'search' => $search,
        ]);
    }

    public function storeLayanan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_layanan' => ['required', 'string', 'max:100'],
            'harga' => ['required', 'numeric', 'min:0'],
            'deskripsi' => ['nullable', 'string'],
        ], [
            'nama_layanan.required' => 'Nama layanan wajib diisi.',
            'harga.required' => 'Harga dasar layanan wajib diisi.',
        ]);

        $adminId = (int) $request->session()->get('admin_id', 1);

        $layananId = DB::transaction(function () use ($validated, $adminId, $request): int {
            $id = DB::table('layanan')->insertGetId([
                'nama_layanan' => trim($validated['nama_layanan']),
                'harga' => (float) $validated['harga'],
                'deskripsi' => isset($validated['deskripsi']) ? trim($validated['deskripsi']) : null,
            ]);

            AuditLogger::record(
                aktorTipe: 'admin',
                aktorId: $adminId,
                aksi: 'tambah_layanan',
                eventType: AuditLogger::EVENT_DATA_INSERT,
                objectType: 'layanan',
                objectId: $id,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 201,
                keterangan: "objek=layanan#{$id}; hasil=berhasil; ket=Menambahkan katalog layanan baru {$validated['nama_layanan']} (harga: {$validated['harga']})",
                details: [
                    'nama_layanan' => trim($validated['nama_layanan']),
                    'harga' => (float) $validated['harga'],
                ],
                request: $request
            );

            return $id;
        });

        return redirect()
            ->route('admin.layanan.index')
            ->with('success', "Layanan baru \"{$validated['nama_layanan']}\" (#SRV-0{$layananId}) berhasil ditambahkan.");
    }

    public function updateLayanan(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'nama_layanan' => ['required', 'string', 'max:100'],
            'harga' => ['required', 'numeric', 'min:0'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        $existing = DB::table('layanan')->where('id', $id)->first();
        if (! $existing) {
            return redirect()
                ->route('admin.layanan.index')
                ->with('error', "Layanan dengan ID #{$id} tidak ditemukan.");
        }

        $adminId = (int) $request->session()->get('admin_id', 1);

        DB::transaction(function () use ($id, $validated, $existing, $adminId, $request): void {
            DB::table('layanan')
                ->where('id', $id)
                ->update([
                    'nama_layanan' => trim($validated['nama_layanan']),
                    'harga' => (float) $validated['harga'],
                    'deskripsi' => isset($validated['deskripsi']) ? trim($validated['deskripsi']) : null,
                ]);

            AuditLogger::record(
                aktorTipe: 'admin',
                aktorId: $adminId,
                aksi: 'update_layanan',
                eventType: AuditLogger::EVENT_DATA_UPDATE,
                objectType: 'layanan',
                objectId: $id,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 200,
                keterangan: "objek=layanan#{$id}; hasil=berhasil; ket=Memperbarui layanan {$validated['nama_layanan']} menjadi harga {$validated['harga']}",
                details: [
                    'nama_layanan_from' => $existing->nama_layanan ?? null,
                    'nama_layanan_to' => trim($validated['nama_layanan']),
                    'harga_from' => isset($existing->harga) ? (float) $existing->harga : null,
                    'harga_to' => (float) $validated['harga'],
                ],
                request: $request
            );
        });

        return redirect()
            ->route('admin.layanan.index')
            ->with('success', "Layanan \"{$validated['nama_layanan']}\" berhasil diperbarui.");
    }

    public function transaksi(Request $request): View
    {
        $statusFilter = (string) $request->query('status', 'semua');
        $search = trim((string) $request->query('q', ''));

        $allPembayaran = DB::table('pembayaran')
            ->select('id', 'jumlah', 'metode', 'status')
            ->get();

        $totalSettlementNominal = (float) $allPembayaran
            ->where('status', 'settlement')
            ->sum('jumlah');
        $countSettlement = $allPembayaran->where('status', 'settlement')->count();
        $countPending = $allPembayaran->where('status', 'pending')->count();
        $countQris = $allPembayaran->filter(fn ($p) => strtolower((string) $p->metode) === 'qris')->count();

        $query = DB::table('pembayaran')
            ->join('orders', 'pembayaran.order_id', '=', 'orders.id')
            ->join('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->join('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('teknisi', 'orders.teknisi_id', '=', 'teknisi.id')
            ->leftJoin('teknisi as konfirmator', 'pembayaran.dikonfirmasi_oleh', '=', 'konfirmator.id')
            ->select(
                'pembayaran.id',
                'pembayaran.order_id',
                'pembayaran.jenis',
                'pembayaran.jumlah',
                'pembayaran.metode',
                'pembayaran.transaction_id',
                'pembayaran.status',
                'pembayaran.dikonfirmasi_oleh',
                'pembayaran.bukti_pembayaran',
                'pembayaran.paid_at',
                'pelanggan.nama as nama_pelanggan',
                'pelanggan.no_telepon as no_telepon_pelanggan',
                'layanan.nama_layanan',
                'teknisi.nama as nama_teknisi',
                'konfirmator.nama as nama_konfirmator'
            );

        if ($statusFilter !== 'semua') {
            $query->where('pembayaran.status', $statusFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('pembayaran.transaction_id', 'like', "%{$search}%")
                    ->orWhere('pelanggan.nama', 'like', "%{$search}%")
                    ->orWhere('pembayaran.metode', 'like', "%{$search}%")
                    ->orWhere('pembayaran.order_id', 'like', "%{$search}%");
            });
        }

        $transaksiList = $query
            ->orderByDesc('pembayaran.id')
            ->get();

        return view('admin.transaksi.index', [
            'transaksiList' => $transaksiList,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'kpi' => [
                'total_nominal' => $totalSettlementNominal,
                'total_transaksi' => $allPembayaran->count(),
                'count_settlement' => $countSettlement,
                'count_pending' => $countPending,
                'count_qris' => $countQris,
            ],
        ]);
    }

    public function transaksiShow(int $id): View|RedirectResponse
    {
        $trx = DB::table('pembayaran')
            ->join('orders', 'pembayaran.order_id', '=', 'orders.id')
            ->join('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->join('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('teknisi', 'orders.teknisi_id', '=', 'teknisi.id')
            ->leftJoin('teknisi as konfirmator', 'pembayaran.dikonfirmasi_oleh', '=', 'konfirmator.id')
            ->select(
                'pembayaran.id',
                'pembayaran.order_id',
                'pembayaran.jenis',
                'pembayaran.jumlah',
                'pembayaran.metode',
                'pembayaran.transaction_id',
                'pembayaran.status',
                'pembayaran.dikonfirmasi_oleh',
                'pembayaran.bukti_pembayaran',
                'pembayaran.paid_at',
                'orders.status as status_pesanan',
                'pelanggan.nama as nama_pelanggan',
                'pelanggan.no_telepon as no_telepon_pelanggan',
                'layanan.nama_layanan',
                'teknisi.nama as nama_teknisi',
                'konfirmator.nama as nama_konfirmator'
            )
            ->where('pembayaran.id', $id)
            ->first();

        if (! $trx) {
            return redirect()
                ->route('admin.transaksi.index')
                ->with('error', "Transaksi #{$id} tidak ditemukan.");
        }

        $relativeBuktiPath = self::normalizePrivatePaymentProofPath($trx->bukti_pembayaran ?? null);
        $hasBuktiFile = $relativeBuktiPath !== '' && MediaStorage::resolvePrivateDiskFor($relativeBuktiPath) !== null;

        return view('admin.transaksi.show', [
            'trx' => $trx,
            'hasBuktiFile' => $hasBuktiFile,
        ]);
    }

    public function transaksiBukti(Request $request, int $id): Response
    {
        $pembayaran = DB::table('pembayaran')
            ->select('id', 'bukti_pembayaran')
            ->where('id', $id)
            ->first();

        if (! $pembayaran) {
            abort(404, 'Transaksi pembayaran tidak ditemukan.');
        }

        $relativePath = self::normalizePrivatePaymentProofPath($pembayaran->bukti_pembayaran ?? null);
        $resolvedDisk = $relativePath !== '' ? MediaStorage::resolvePrivateDiskFor($relativePath) : null;
        if ($resolvedDisk === null) {
            abort(404, 'Bukti pembayaran belum tersedia untuk transaksi ini.');
        }

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

        if (! MediaStorage::isLocalDriver($resolvedDisk)) {
            $mimeType = Storage::disk($resolvedDisk)->mimeType($relativePath) ?: '';
            if (! in_array(strtolower((string) $mimeType), $allowedMimes, true)) {
                abort(404, 'Format file bukti pembayaran tidak valid.');
            }

            return MediaStorage::streamPrivateFile(
                $resolvedDisk,
                $relativePath,
                $request->boolean('download'),
                basename($relativePath),
                ['Content-Type' => $mimeType]
            );
        }

        $privateRoot = realpath(storage_path('app/private'));
        $fullPath = Storage::disk($resolvedDisk)->path($relativePath);
        $realFilePath = realpath($fullPath);

        if ($privateRoot === false || $realFilePath === false || ! is_file($realFilePath)) {
            abort(404, 'File bukti pembayaran tidak ditemukan di penyimpanan privat.');
        }

        $normalizedRoot = rtrim(str_replace('\\', '/', $privateRoot), '/') . '/';
        $normalizedFile = str_replace('\\', '/', $realFilePath);

        if (! str_starts_with($normalizedFile, $normalizedRoot)) {
            abort(403, 'Akses ditolak: File berada di luar penyimpanan privat.');
        }

        $mimeType = Storage::disk($resolvedDisk)->mimeType($relativePath) ?: (mime_content_type($realFilePath) ?: '');

        if (! in_array(strtolower((string) $mimeType), $allowedMimes, true)) {
            abort(404, 'Format file bukti pembayaran tidak valid.');
        }

        if ($request->boolean('download')) {
            return response()->download($realFilePath, basename($realFilePath), [
                'Content-Type' => $mimeType,
                'Cache-Control' => 'private, no-store, max-age=0',
            ]);
        }

        return response()->file($realFilePath, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    private static function normalizePrivatePaymentProofPath(?string $rawPath): string
    {
        if ($rawPath === null || trim($rawPath) === '') {
            return '';
        }

        $clean = ltrim(str_replace('\\', '/', trim($rawPath)), '/');

        foreach (['storage/app/private/', 'app/private/', 'private/'] as $prefix) {
            if (str_starts_with($clean, $prefix)) {
                $clean = substr($clean, strlen($prefix));
            }
        }

        if ($clean === '' || str_contains($clean, '..')) {
            return '';
        }

        return $clean;
    }

    public function laporan(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $orderStats = DB::table('orders')
            ->select(
                'teknisi_id',
                DB::raw('COUNT(*) as total_assigned'),
                DB::raw("SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as total_selesai"),
                DB::raw("SUM(CASE WHEN status = 'selesai' THEN COALESCE(biaya_final, biaya_utama, 0) ELSE 0 END) as total_pendapatan")
            )
            ->whereNotNull('teknisi_id')
            ->groupBy('teknisi_id')
            ->get()
            ->keyBy('teknisi_id');

        $ratingStats = DB::table('rating_ulasan')
            ->select(
                'teknisi_id',
                DB::raw('COUNT(*) as jumlah_ulasan'),
                DB::raw('AVG(skor) as avg_skor')
            )
            ->groupBy('teknisi_id')
            ->get()
            ->keyBy('teknisi_id');

        $query = DB::table('teknisi')
            ->select(
                'id',
                'no_telepon',
                'nama',
                'domisili_kota',
                'kompetensi',
                'status_verifikasi',
                'status_ketersediaan',
                'rating_rata',
                'created_at'
            );

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('no_telepon', 'like', "%{$search}%")
                    ->orWhere('domisili_kota', 'like', "%{$search}%")
                    ->orWhere('kompetensi', 'like', "%{$search}%");
            });
        }

        $laporanTeknisi = $query
            ->get()
            ->map(function (object $t) use ($orderStats, $ratingStats): object {
                $oStat = $orderStats[$t->id] ?? null;
                $rStat = $ratingStats[$t->id] ?? null;

                $t->total_assigned = (int) ($oStat->total_assigned ?? 0);
                $t->order_selesai = (int) ($oStat->total_selesai ?? 0);
                $t->total_pendapatan = (float) ($oStat->total_pendapatan ?? 0);
                $t->jumlah_ulasan = (int) ($rStat->jumlah_ulasan ?? 0);
                $t->completion_rate = $t->total_assigned > 0
                    ? round(($t->order_selesai / $t->total_assigned) * 100, 1)
                    : 0.0;

                return $t;
            })
            ->sortByDesc('order_selesai')
            ->values();

        $topTeknisi = $laporanTeknisi->first();

        return view('admin.laporan.index', [
            'laporanTeknisi' => $laporanTeknisi,
            'search' => $search,
            'kpi' => [
                'total_order_selesai' => $laporanTeknisi->sum('order_selesai'),
                'total_pendapatan' => (float) $laporanTeknisi->sum('total_pendapatan'),
                'avg_rating' => round((float) ($laporanTeknisi->where('rating_rata', '>', 0)->avg('rating_rata') ?? 0), 2),
                'top_teknisi' => $topTeknisi,
            ],
        ]);
    }

    /**
     * Klasifikasi kategori visual layanan untuk badge pil seperti referensi UI Gambar 1.
     *
     * @return array{slug: string, label: string, badge_bg: string, badge_text: string, icon: string}
     */
    private function detectKategoriLayanan(string $nama, string $deskripsi): array
    {
        $text = strtolower($nama . ' ' . $deskripsi);

        if (str_contains($text, 'cuci') || str_contains($text, 'clean') || str_contains($text, 'steam')) {
            return [
                'slug' => 'pembersihan',
                'label' => 'Pembersihan',
                'badge_bg' => 'bg-sky-50 text-sky-700 border-sky-200',
                'badge_text' => 'text-sky-700',
                'icon' => 'droplet',
            ];
        }

        if (str_contains($text, 'freon') || str_contains($text, 'isi') || str_contains($text, 'r32') || str_contains($text, 'r410')) {
            return [
                'slug' => 'freon',
                'label' => 'Pengisian Freon',
                'badge_bg' => 'bg-blue-50 text-blue-700 border-blue-200',
                'badge_text' => 'text-blue-700',
                'icon' => 'gauge',
            ];
        }

        if (str_contains($text, 'bongkar') || str_contains($text, 'pasang') || str_contains($text, 'instal')) {
            return [
                'slug' => 'instalasi',
                'label' => 'Instalasi Baru',
                'badge_bg' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                'badge_text' => 'text-indigo-700',
                'icon' => 'wrench',
            ];
        }

        return [
            'slug' => 'perbaikan',
            'label' => 'Perbaikan & Servis',
            'badge_bg' => 'bg-amber-50 text-amber-800 border-amber-200',
            'badge_text' => 'text-amber-800',
            'icon' => 'tool',
        ];
    }
}
