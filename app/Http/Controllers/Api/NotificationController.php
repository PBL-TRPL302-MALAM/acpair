<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\OrderBroadcastService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    /**
     * Mengambil daftar notifikasi berdasarkan role dan user_id.
     *
     * Parameter query:
     * - role: 'pelanggan' | 'teknisi'
     * - user_id: integer
     */
    public function index(Request $request): JsonResponse
    {
        // Dukung fallback parameter id / pelanggan_id / teknisi_id jika user_id tidak langsung diberikan
        if (! $request->has('user_id')) {
            $fallbackId = $request->query('id')
                ?? ($request->query('role') === 'teknisi'
                    ? $request->query('teknisi_id')
                    : $request->query('pelanggan_id'));

            if ($fallbackId !== null) {
                $request->merge(['user_id' => $fallbackId]);
            }
        }

        $validated = $request->validate([
            'role' => ['required', 'string', 'in:pelanggan,teknisi'],
            'user_id' => ['required', 'integer', 'min:1'],
        ]);

        $role = $validated['role'];
        $userId = (int) $validated['user_id'];

        if ($denied = $this->ensureOwner($request, $role, $userId, 'notifications', $userId)) {
            return $denied;
        }

        $notifications = [];

        if ($role === 'pelanggan') {
            $notifications = $this->getPelangganNotifications($userId);
        } else {
            $notifications = $this->getTeknisiNotifications($userId);
        }

        // Urutkan berdasarkan waktu terbaru (DESC)
        usort($notifications, static function (array $a, array $b): int {
            return strcmp((string) ($b['waktu'] ?? ''), (string) ($a['waktu'] ?? ''));
        });

        // Tetapkan ID numerik berurutan yang konsisten
        $idCounter = 1;
        foreach ($notifications as &$notif) {
            $notif['id'] = $idCounter++;
            $notif['order_id'] = (int) $notif['order_id'];
        }
        unset($notif);

        return response()->json([
            'success' => true,
            'message' => 'Daftar notifikasi berhasil diambil',
            'data' => $notifications,
        ]);
    }

    /**
     * Mengumpulkan notifikasi untuk Pelanggan.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getPelangganNotifications(int $pelangganId): array
    {
        $items = [];

        // 1. Pembaruan status pesanan milik pelanggan (diterima, menuju_lokasi, dikerjakan, selesai)
        $orders = DB::table('orders')
            ->leftJoin('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('teknisi', 'orders.teknisi_id', '=', 'teknisi.id')
            ->select(
                'orders.id',
                'orders.status',
                'orders.created_at',
                'layanan.nama_layanan',
                'teknisi.nama as nama_teknisi'
            )
            ->where('orders.pelanggan_id', $pelangganId)
            ->whereIn('orders.status', ['diterima', 'menuju_lokasi', 'dikerjakan', 'selesai'])
            ->get();

        foreach ($orders as $order) {
            $namaLayanan = $order->nama_layanan ?: 'Servis AC';
            $namaTeknisi = $order->nama_teknisi ?: 'Teknisi AcPair';

            // Ambil waktu pembaruan status terbaru dari activity_log jika tersedia
            $logTime = DB::table('activity_log')
                ->where('keterangan', 'like', "%orders#{$order->id}%")
                ->orderByDesc('id')
                ->value('created_at');

            $waktu = (string) ($logTime ?? $order->created_at ?? now());

            $judul = 'Status Pesanan Diperbarui';
            $pesan = "Status pesanan #{$order->id} saat ini adalah {$order->status}.";

            switch ($order->status) {
                case 'diterima':
                    $judul = 'Teknisi Ditemukan';
                    $pesan = "Pesanan #{$order->id} ({$namaLayanan}) telah diterima oleh {$namaTeknisi}.";
                    break;
                case 'menuju_lokasi':
                    $judul = 'Teknisi Menuju Lokasi';
                    $pesan = "{$namaTeknisi} sedang menuju ke lokasi Anda untuk pesanan #{$order->id}.";
                    break;
                case 'dikerjakan':
                    $judul = 'Servis Sedang Dikerjakan';
                    $pesan = "{$namaTeknisi} sedang melakukan pengerjaan {$namaLayanan} pada unit AC Anda.";
                    break;
                case 'selesai':
                    $judul = 'Servis AC Selesai';
                    $pesan = "Pengerjaan pesanan #{$order->id} ({$namaLayanan}) telah selesai. Silakan periksa hasil kerja dan beri penilaian.";
                    break;
            }

            $items[] = [
                'judul' => $judul,
                'pesan' => $pesan,
                'tipe' => 'status_pesanan',
                'order_id' => (int) $order->id,
                'waktu' => $waktu,
            ];
        }

        // 2. Temuan tambahan berstatus 'menunggu' pada pesanan pelanggan
        $temuanList = DB::table('temuan_tambahan')
            ->join('orders', 'temuan_tambahan.order_id', '=', 'orders.id')
            ->leftJoin('teknisi', 'temuan_tambahan.teknisi_id', '=', 'teknisi.id')
            ->select(
                'temuan_tambahan.id',
                'temuan_tambahan.order_id',
                'temuan_tambahan.deskripsi',
                'temuan_tambahan.estimasi_biaya',
                'temuan_tambahan.created_at',
                'teknisi.nama as nama_teknisi'
            )
            ->where('orders.pelanggan_id', $pelangganId)
            ->where('temuan_tambahan.status_approval', 'menunggu')
            ->get();

        foreach ($temuanList as $temuan) {
            $biayaFormatted = number_format((float) $temuan->estimasi_biaya, 0, ',', '.');
            $namaTeknisi = $temuan->nama_teknisi ?: 'Teknisi';

            $items[] = [
                'judul' => 'Persetujuan Temuan Tambahan',
                'pesan' => "{$namaTeknisi} melaporkan temuan baru pada pesanan #{$temuan->order_id}: \"{$temuan->deskripsi}\" (Rp {$biayaFormatted}). Harap segera tinjau dan setujui.",
                'tipe' => 'temuan_tambahan',
                'order_id' => (int) $temuan->order_id,
                'waktu' => (string) ($temuan->created_at ?? now()),
            ];
        }

        // 3. Pembayaran berstatus 'settlement' pada pesanan pelanggan
        $pembayaranList = DB::table('pembayaran')
            ->join('orders', 'pembayaran.order_id', '=', 'orders.id')
            ->select(
                'pembayaran.id',
                'pembayaran.order_id',
                'pembayaran.jumlah',
                'pembayaran.metode',
                'pembayaran.transaction_id',
                'pembayaran.paid_at',
                'pembayaran.status',
                'orders.created_at as order_created_at'
            )
            ->where('orders.pelanggan_id', $pelangganId)
            ->where('pembayaran.status', 'settlement')
            ->get();

        foreach ($pembayaranList as $bayar) {
            $nominalFormatted = number_format((float) $bayar->jumlah, 0, ',', '.');
            $metode = strtoupper((string) ($bayar->metode ?: 'QRIS'));
            $waktuBayar = (string) ($bayar->paid_at ?? $bayar->order_created_at ?? now());

            $items[] = [
                'judul' => 'Pembayaran Berhasil',
                'pesan' => "Pembayaran pesanan #{$bayar->order_id} sebesar Rp {$nominalFormatted} via {$metode} telah berhasil diterima (Lunas).",
                'tipe' => 'pembayaran',
                'order_id' => (int) $bayar->order_id,
                'waktu' => $waktuBayar,
            ];
        }

        return $items;
    }

    /**
     * Mengumpulkan notifikasi untuk Teknisi.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getTeknisiNotifications(int $teknisiId): array
    {
        $items = [];

        $teknisi = DB::table('teknisi')
            ->select(
                'id',
                'nama',
                'status_verifikasi',
                'status_ketersediaan',
                'latitude',
                'longitude'
            )
            ->where('id', $teknisiId)
            ->first();

        // 1. Jika teknisi terverifikasi, berstatus 'online', dan tidak sedang mengerjakan order aktif,
        //    sertakan pesanan baru berstatus 'menunggu_teknisi' sesuai prioritas radius lokasi
        if (
            $teknisi
            && $teknisi->status_verifikasi === 'disetujui'
            && $teknisi->status_ketersediaan === 'online'
        ) {
            $rawPesananBaruQuery = DB::table('orders')
                ->leftJoin('layanan', 'orders.layanan_id', '=', 'layanan.id')
                ->leftJoin('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
                ->select(
                    'orders.id',
                    'orders.teknisi_id',
                    'orders.lokasi_lat',
                    'orders.lokasi_lng',
                    'orders.alamat_detail',
                    'orders.jadwal',
                    'orders.created_at',
                    'layanan.nama_layanan',
                    'pelanggan.nama as nama_pelanggan'
                )
                ->where('orders.status', 'menunggu_teknisi')
                ->whereNull('orders.teknisi_id');

            OrderBroadcastService::applyScheduleVisibilityFilter($rawPesananBaruQuery, 'orders');

            $rawPesananBaru = $rawPesananBaruQuery
                ->orderByDesc('orders.id')
                ->get();

            $pesananBaru = OrderBroadcastService::filterAndSortOrdersForTeknisi(
                $teknisi,
                $rawPesananBaru
            );

            foreach ($pesananBaru as $order) {
                $namaLayanan = $order->nama_layanan ?: 'Servis AC';
                $alamat = $order->alamat_detail ?: 'Lokasi Pelanggan';
                $jarakInfo = isset($order->jarak_km) && $order->jarak_km !== null
                    ? ' (' . number_format((float) $order->jarak_km, 1, '.', '') . ' km' . (! empty($order->estimasi_eta) ? ', ' . $order->estimasi_eta : '') . ')'
                    : '';

                $items[] = [
                    'judul' => 'Pesanan Baru di Sekitar Anda',
                    'pesan' => "Pesanan baru #{$order->id} ({$namaLayanan}){$jarakInfo} di {$alamat} siap untuk Anda terima.",
                    'tipe' => 'pesanan_baru',
                    'order_id' => (int) $order->id,
                    'jarak_km' => $order->jarak_km ?? null,
                    'estimasi_eta' => $order->estimasi_eta ?? null,
                    'waktu' => (string) ($order->created_at ?? now()),
                ];
            }
        }

        // 2. Update status temuan tambahan yang sudah disetujui atau ditolak pelanggan
        $responTemuanList = DB::table('temuan_tambahan')
            ->join('orders', 'temuan_tambahan.order_id', '=', 'orders.id')
            ->leftJoin('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->select(
                'temuan_tambahan.id',
                'temuan_tambahan.order_id',
                'temuan_tambahan.deskripsi',
                'temuan_tambahan.estimasi_biaya',
                'temuan_tambahan.status_approval',
                'temuan_tambahan.created_at',
                'pelanggan.nama as nama_pelanggan'
            )
            ->where(function ($query) use ($teknisiId) {
                $query->where('temuan_tambahan.teknisi_id', $teknisiId)
                    ->orWhere('orders.teknisi_id', $teknisiId);
            })
            ->whereIn('temuan_tambahan.status_approval', ['disetujui', 'ditolak'])
            ->get();

        foreach ($responTemuanList as $temuan) {
            $biayaFormatted = number_format((float) $temuan->estimasi_biaya, 0, ',', '.');
            $namaPelanggan = $temuan->nama_pelanggan ?: 'Pelanggan';

            // Ambil waktu respon pelanggan dari activity_log jika ada
            $logTime = DB::table('activity_log')
                ->where('keterangan', 'like', "%temuan#{$temuan->id}%")
                ->orderByDesc('id')
                ->value('created_at');

            $waktu = (string) ($logTime ?? $temuan->created_at ?? now());

            if ($temuan->status_approval === 'disetujui') {
                $judul = 'Temuan Tambahan Disetujui';
                $pesan = "{$namaPelanggan} telah MENYETUJUI temuan \"{$temuan->deskripsi}\" pada pesanan #{$temuan->order_id} (Rp {$biayaFormatted}). Anda dapat melanjutkan perbaikan.";
            } else {
                $judul = 'Temuan Tambahan Ditolak';
                $pesan = "{$namaPelanggan} MENOLAK temuan \"{$temuan->deskripsi}\" pada pesanan #{$temuan->order_id}. Pengerjaan temuan ini dibatalkan.";
            }

            $items[] = [
                'judul' => $judul,
                'pesan' => $pesan,
                'tipe' => 'respon_temuan',
                'order_id' => (int) $temuan->order_id,
                'waktu' => $waktu,
            ];
        }

        // 3. Pembayaran berstatus 'settlement' pada pesanan yang ditangani teknisi
        $pembayaranTeknisi = DB::table('pembayaran')
            ->join('orders', 'pembayaran.order_id', '=', 'orders.id')
            ->leftJoin('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->select(
                'pembayaran.id',
                'pembayaran.order_id',
                'pembayaran.jumlah',
                'pembayaran.metode',
                'pembayaran.paid_at',
                'orders.created_at as order_created_at',
                'pelanggan.nama as nama_pelanggan'
            )
            ->where('orders.teknisi_id', $teknisiId)
            ->where('pembayaran.status', 'settlement')
            ->get();

        foreach ($pembayaranTeknisi as $bayar) {
            $nominalFormatted = number_format((float) $bayar->jumlah, 0, ',', '.');
            $metode = strtoupper((string) ($bayar->metode ?: 'QRIS'));
            $namaPelanggan = $bayar->nama_pelanggan ?: 'Pelanggan';
            $waktuBayar = (string) ($bayar->paid_at ?? $bayar->order_created_at ?? now());

            $items[] = [
                'judul' => 'Pembayaran Pelanggan Lunas',
                'pesan' => "{$namaPelanggan} telah melunasi pembayaran pesanan #{$bayar->order_id} sebesar Rp {$nominalFormatted} via {$metode}.",
                'tipe' => 'pembayaran',
                'order_id' => (int) $bayar->order_id,
                'waktu' => $waktuBayar,
            ];
        }

        return $items;
    }
}
