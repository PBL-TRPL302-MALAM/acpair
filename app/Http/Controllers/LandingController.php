<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        $layananList = collect();
        $ulasanPilihan = collect();
        $stats = [
            'teknisi_terverifikasi' => 0,
            'pesanan_selesai' => 0,
            'rating_rata' => 0.0,
            'jumlah_ulasan' => 0,
        ];

        try {
            $layananList = DB::table('layanan')
                ->select('id', 'nama_layanan', 'harga', 'deskripsi')
                ->orderBy('id')
                ->get()
                ->map(function (object $item): object {
                    $item->kategori = $this->detectKategori(
                        (string) $item->nama_layanan,
                        (string) ($item->deskripsi ?? '')
                    );

                    return $item;
                });

            $teknisiTerverifikasi = (int) DB::table('teknisi')
                ->where('status_verifikasi', 'disetujui')
                ->count();

            $pesananSelesai = (int) DB::table('orders')
                ->where('status', 'selesai')
                ->count();

            $jumlahUlasan = (int) DB::table('rating_ulasan')->count();
            $avgSkorUlasan = DB::table('rating_ulasan')->avg('skor');
            $avgRatingTeknisi = DB::table('teknisi')
                ->where('rating_rata', '>', 0)
                ->avg('rating_rata');

            $ratingRata = $avgSkorUlasan !== null
                ? round((float) $avgSkorUlasan, 1)
                : ($avgRatingTeknisi !== null ? round((float) $avgRatingTeknisi, 1) : 0.0);

            $stats = [
                'teknisi_terverifikasi' => $teknisiTerverifikasi,
                'pesanan_selesai' => $pesananSelesai,
                'rating_rata' => $ratingRata,
                'jumlah_ulasan' => $jumlahUlasan,
            ];

            // Hanya tampilkan ulasan dengan rating baik (skor >= 4) dan samarkan nama pelanggan
            $ulasanPilihan = DB::table('rating_ulasan')
                ->join('pelanggan', 'rating_ulasan.pelanggan_id', '=', 'pelanggan.id')
                ->leftJoin('orders', 'rating_ulasan.order_id', '=', 'orders.id')
                ->leftJoin('layanan', 'orders.layanan_id', '=', 'layanan.id')
                ->select(
                    'rating_ulasan.id',
                    'rating_ulasan.skor',
                    'rating_ulasan.ulasan',
                    'rating_ulasan.created_at',
                    'pelanggan.nama as nama_pelanggan',
                    'layanan.nama_layanan'
                )
                ->where('rating_ulasan.skor', '>=', 4)
                ->orderByRaw("CASE WHEN rating_ulasan.ulasan IS NOT NULL AND TRIM(rating_ulasan.ulasan) != '' THEN 0 ELSE 1 END")
                ->orderByDesc('rating_ulasan.skor')
                ->orderByDesc('rating_ulasan.id')
                ->limit(3)
                ->get()
                ->map(function (object $row): object {
                    $row->nama_tampil = $this->maskCustomerName((string) ($row->nama_pelanggan ?? 'Pelanggan'));

                    return $row;
                });
        } catch (\Throwable) {
            // Biarkan halaman landing tetap tampil rapi jika database belum tersedia
        }

        // Deteksi otomatis screenshot aplikasi mobile (prioritaskan versi rasio asli iPhone 15 Pro Max 500x956)
        $screenshots = [
            'pelanggan_home' => $this->resolveScreenshot('images/landing/app-pelanggan-home-ip15pm.png')
                ?? $this->resolveScreenshot('images/landing/app-pelanggan-home.png'),
        ];

        // Aset gabungan scroll mulus untuk Langkah 3 & 4 (header & bar konfirmasi menempel, isi tengah bergulir)
        $orderStep34Scroll = [
            'header' => $this->resolveScreenshot('images/landing/order-step-34-header.png'),
            'body' => $this->resolveScreenshot('images/landing/order-step-34-body.png'),
            'footer' => $this->resolveScreenshot('images/landing/order-step-34-footer.png'),
        ];

        // 4 langkah alur pemesanan pelanggan (Interactive Cursor Demo Player)
        // Langkah 3 & 4 berbagi kanvas halaman yang sama (slide_key: 'step-34') agar berpindah lewat scroll halus
        // Langkah 4 menampilkan feedback "Pesanan Berhasil Dibuat" tepat setelah klik Konfirmasi Pesanan
        $orderDemoSteps = [
            [
                'number' => '01',
                'slide_key' => 'step-1',
                'title' => 'Pilih layanan AC dan lihat tarif dasar',
                'desc' => 'Pilih layanan seperti Cuci AC Standar, Tambah Freon, atau Bongkar Pasang. Tarif resmi langsung tampil sebelum lanjut.',
                'action_label' => 'Klik Lanjut ke Jadwal',
                'image' => $this->resolveScreenshot('images/landing/order-step-1-ip15pm.png')
                    ?? $this->resolveScreenshot('images/landing/order-step-1.png'),
                'alt' => 'Langkah 1 aplikasi AcPair: memilih layanan AC dan tarif dasar',
                'start_x' => 52,
                'start_y' => 36,
                'target_x' => 72,
                'target_y' => 96.1,
                'gesture' => 'tap',
                'scroll_pos' => 0,
                'duration' => 2950,
                'show_feedback' => false,
                'feedback_caption' => null,
            ],
            [
                'number' => '02',
                'slide_key' => 'step-2',
                'title' => 'Tentukan jadwal dan keluhan AC',
                'desc' => 'Pilih panggilan cepat sekitar 30 menit atau jadwalkan tanggal tertentu, lalu tambahkan keluhan seperti kurang dingin atau bocor.',
                'action_label' => 'Klik Lanjut ke Rincian',
                'image' => $this->resolveScreenshot('images/landing/order-step-2-ip15pm.png')
                    ?? $this->resolveScreenshot('images/landing/order-step-2.png'),
                'alt' => 'Langkah 2 aplikasi AcPair: memilih jadwal kedatangan dan keluhan AC',
                'start_x' => 48,
                'start_y' => 44,
                'target_x' => 72,
                'target_y' => 96.1,
                'gesture' => 'tap',
                'scroll_pos' => 0,
                'duration' => 2950,
                'show_feedback' => false,
                'feedback_caption' => null,
            ],
            [
                'number' => '03',
                'slide_key' => 'step-34',
                'title' => 'Periksa ringkasan dan titik lokasi di peta',
                'desc' => 'Pastikan jenis layanan, jadwal kedatangan, dan pin lokasi rumah di peta sudah tepat, lalu gulir ke bawah pada halaman yang sama.',
                'action_label' => 'Gulir ke bawah ke pembayaran',
                'image' => $this->resolveScreenshot('images/landing/order-step-3.png'),
                'alt' => 'Langkah 3 aplikasi AcPair: ringkasan servis dan pin lokasi servis di peta',
                'start_x' => 52,
                'start_y' => 68,
                'target_x' => 52,
                'target_y' => 28,
                'gesture' => 'scroll_down',
                'scroll_pos' => 0,
                'duration' => 2700,
                'show_feedback' => false,
                'feedback_caption' => null,
            ],
            [
                'number' => '04',
                'slide_key' => 'step-34',
                'title' => 'Pilih QRIS atau Tunai, lalu konfirmasi',
                'desc' => 'Cek rincian biaya transparan dan pilih metode pembayaran QRIS atau Tunai, lalu ketuk Konfirmasi Pesanan sampai muncul konfirmasi berhasil.',
                'action_label' => 'Klik Konfirmasi Pesanan',
                'image' => $this->resolveScreenshot('images/landing/order-step-4.png'),
                'alt' => 'Langkah 4 aplikasi AcPair: memilih metode pembayaran QRIS atau Tunai dan konfirmasi pesanan',
                'start_x' => 52,
                'start_y' => 46,
                'target_x' => 72,
                'target_y' => 96.1,
                'gesture' => 'tap',
                'scroll_pos' => 100,
                'duration' => 4700,
                'show_feedback' => true,
                'feedback_caption' => 'Pesanan berhasil dibuat! Mencari teknisi terdekat...',
            ],
        ];

        // 2 layar demo toggle status teknisi (fokus khusus interaksi klik tombol On/Off di kanan atas)
        $teknisiDemoSteps = [
            [
                'slide_key' => 'teknisi-offline',
                'label' => 'Mode Istirahat',
                'caption' => 'Mode Istirahat (Offline): ketuk tombol On/Off di kanan atas untuk mulai siaga menerima pesanan.',
                'action_label' => 'Klik tombol On untuk aktif',
                'image' => $this->resolveScreenshot('images/landing/app-teknisi-offline-ip15pm.png')
                    ?? $this->resolveScreenshot('images/landing/app-teknisi-offline.png'),
                'alt' => 'Tampilan aplikasi teknisi AcPair saat Mode Istirahat atau Offline',
                'start_x' => 58,
                'start_y' => 15,
                'target_x' => 77.9,
                'target_y' => 3.9,
                'gesture' => 'tap',
                'scroll_pos' => 0,
                'duration' => 2850,
            ],
            [
                'slide_key' => 'teknisi-online',
                'label' => 'Mode Aktif',
                'caption' => 'Mode Aktif (Online): pesanan masuk langsung tampil. Ketuk tombol On/Off lagi kapan saja ingin beristirahat.',
                'action_label' => 'Klik tombol Off untuk istirahat',
                'image' => $this->resolveScreenshot('images/landing/app-teknisi-online-ip15pm.png')
                    ?? $this->resolveScreenshot('images/landing/app-teknisi-online.png'),
                'alt' => 'Tampilan aplikasi teknisi AcPair saat Mode Aktif atau Online dengan daftar pesanan masuk',
                'start_x' => 60,
                'start_y' => 15,
                'target_x' => 77.9,
                'target_y' => 3.9,
                'gesture' => 'tap',
                'scroll_pos' => 0,
                'duration' => 2850,
            ],
        ];

        // Isi tautan di sini ketika link resmi Google Play Store atau APK sudah tersedia
        $appLinks = [
            'pelanggan_android' => null,
            'teknisi_android' => null,
        ];

        return view('landing.index', [
            'layananList' => $layananList,
            'stats' => $stats,
            'ulasanPilihan' => $ulasanPilihan,
            'screenshots' => $screenshots,
            'orderStep34Scroll' => $orderStep34Scroll,
            'orderDemoSteps' => $orderDemoSteps,
            'teknisiDemoSteps' => $teknisiDemoSteps,
            'appLinks' => $appLinks,
        ]);
    }

    /**
     * Klasifikasi kategori visual untuk ikon SVG pada katalog layanan.
     *
     * @return array{slug: string, label: string, icon: string}
     */
    private function detectKategori(string $nama, string $deskripsi): array
    {
        $text = strtolower($nama . ' ' . $deskripsi);

        if (str_contains($text, 'cuci') || str_contains($text, 'clean') || str_contains($text, 'steam')) {
            return [
                'slug' => 'pembersihan',
                'label' => 'Pembersihan',
                'icon' => 'droplet',
            ];
        }

        if (str_contains($text, 'freon') || str_contains($text, 'isi') || str_contains($text, 'r32') || str_contains($text, 'r410')) {
            return [
                'slug' => 'freon',
                'label' => 'Pengisian Freon',
                'icon' => 'gauge',
            ];
        }

        if (str_contains($text, 'bongkar') || str_contains($text, 'pasang') || str_contains($text, 'instal')) {
            return [
                'slug' => 'instalasi',
                'label' => 'Instalasi',
                'icon' => 'wrench',
            ];
        }

        return [
            'slug' => 'perbaikan',
            'label' => 'Perbaikan',
            'icon' => 'tool',
        ];
    }

    /**
     * Ringkas nama pelanggan demi privasi di halaman publik (contoh: "Budi Santoso" -> "Budi S.").
     */
    private function maskCustomerName(string $fullName): string
    {
        $parts = preg_split('/\s+/', trim($fullName)) ?: [];
        $parts = array_values(array_filter($parts, fn ($p) => $p !== ''));

        if (count($parts) === 0) {
            return 'Pelanggan AcPair';
        }

        if (count($parts) === 1) {
            return $parts[0];
        }

        return $parts[0] . ' ' . strtoupper(substr($parts[1], 0, 1)) . '.';
    }

    private function resolveScreenshot(string $relativePath): ?string
    {
        $candidates = [
            $relativePath,
            preg_replace('/\.png$/', '.jpg', $relativePath),
            preg_replace('/\.png$/', '.jpeg', $relativePath),
            preg_replace('/\.png$/', '.webp', $relativePath),
        ];

        foreach ($candidates as $candidate) {
            if ($candidate && file_exists(public_path($candidate))) {
                $version = @filemtime(public_path($candidate)) ?: time();

                return asset($candidate) . '?v=' . $version;
            }
        }

        return null;
    }
}
