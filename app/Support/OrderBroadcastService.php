<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OrderBroadcastService
{
    public const DEFAULT_RADIUS_KM = 10.0;

    /**
     * Toleransi waktu (menit) sebelum `orders.jadwal` agar pesanan terjadwal mulai
     * terlihat dan dapat diterima oleh teknisi. Ubah nilai ini bila ingin memberi
     * jeda persiapan/perjalanan sebelum jam jadwal (misal 15 atau 30 menit).
     */
    public const DEFAULT_SCHEDULE_LEAD_MINUTES = 0;

    public const ACTIVE_ORDER_STATUSES = [
        'diterima',
        'menuju_lokasi',
        'dikerjakan',
    ];

    public const TRACKABLE_ORDER_STATUSES = [
        'diterima',
        'menuju_lokasi',
    ];

    public const NON_TRACKABLE_ORDER_STATUSES = [
        'dikerjakan',
        'selesai',
        'dibatalkan',
    ];

    /**
     * Menentukan jumlah menit toleransi sebelum waktu jadwal pesanan mulai ditampilkan.
     */
    public static function resolveScheduleLeadMinutes(?int $leadMinutes = null): int
    {
        return max(0, $leadMinutes ?? self::DEFAULT_SCHEDULE_LEAD_MINUTES);
    }

    /**
     * Menghitung batas waktu maksimal `orders.jadwal` (dalam timezone aplikasi) agar pesanan
     * sudah layak ditampilkan/diterima oleh teknisi pada saat ini.
     */
    public static function scheduleVisibilityCutoff(?int $leadMinutes = null): Carbon
    {
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');

        return Carbon::now($timezone)->addMinutes(self::resolveScheduleLeadMinutes($leadMinutes));
    }

    /**
     * Memeriksa apakah waktu `jadwal` pesanan sudah memasuki window visibilitas/klaim teknisi.
     */
    public static function isOrderWithinScheduleWindow(mixed $jadwal, ?int $leadMinutes = null): bool
    {
        if ($jadwal === null || $jadwal === '') {
            return true;
        }

        $timezone = (string) config('app.timezone', 'Asia/Jakarta');
        $jadwalAt = Carbon::parse((string) $jadwal, $timezone)->setTimezone($timezone);

        return $jadwalAt->lessThanOrEqualTo(self::scheduleVisibilityCutoff($leadMinutes));
    }

    /**
     * Menerapkan filter SQL agar hanya pesanan yang `jadwal`-nya sudah memasuki window
     * visibilitas yang muncul pada daftar pesanan tersedia atau notifikasi teknisi.
     */
    public static function applyScheduleVisibilityFilter(
        Builder $query,
        string $orderTable = 'orders',
        ?int $leadMinutes = null
    ): Builder {
        $cutoff = self::scheduleVisibilityCutoff($leadMinutes)->format('Y-m-d H:i:s');

        return $query->where("{$orderTable}.jadwal", '<=', $cutoff);
    }

    /**
     * Memeriksa apakah status order masih mengizinkan pencatatan titik baru ke tracking_log.
     */
    public static function isTrackableOrderStatus(?string $status): bool
    {
        return $status !== null && in_array($status, self::TRACKABLE_ORDER_STATUSES, true);
    }

    /**
     * Menerapkan filter SQL untuk pesanan yang masih aktif secara operasional
     * ATAU sudah berstatus selesai tetapi belum memiliki pembayaran berstatus settlement.
     */
    public static function applyBlockingOrderFilter(Builder $query, string $orderTable = 'orders'): Builder
    {
        return $query->where(function (Builder $q) use ($orderTable): void {
            $q->whereIn("{$orderTable}.status", self::ACTIVE_ORDER_STATUSES)
                ->orWhere(function (Builder $unpaid) use ($orderTable): void {
                    $unpaid->where("{$orderTable}.status", 'selesai')
                        ->whereNotExists(function (Builder $sub) use ($orderTable): void {
                            $sub->select(DB::raw(1))
                                ->from('pembayaran')
                                ->whereColumn('pembayaran.order_id', "{$orderTable}.id")
                                ->where('pembayaran.status', 'settlement');
                        });
                });
        });
    }

    /**
     * Menerapkan filter SQL untuk riwayat pesanan tuntas:
     * berstatus dibatalkan, ATAU berstatus selesai dan sudah memiliki pembayaran settlement.
     */
    public static function applyCompletedHistoryFilter(Builder $query, string $orderTable = 'orders'): Builder
    {
        return $query->where(function (Builder $q) use ($orderTable): void {
            $q->where("{$orderTable}.status", 'dibatalkan')
                ->orWhere(function (Builder $settled) use ($orderTable): void {
                    $settled->where("{$orderTable}.status", 'selesai')
                        ->whereExists(function (Builder $sub) use ($orderTable): void {
                            $sub->select(DB::raw(1))
                                ->from('pembayaran')
                                ->whereColumn('pembayaran.order_id', "{$orderTable}.id")
                                ->where('pembayaran.status', 'settlement');
                        });
                });
        });
    }

    /**
     * Memeriksa apakah teknisi masih memiliki pesanan aktif atau pesanan selesai yang belum lunas.
     */
    public static function hasBlockingOrderForTeknisi(int $teknisiId, bool $lockForUpdate = false): bool
    {
        $query = self::applyBlockingOrderFilter(
            DB::table('orders')->where('orders.teknisi_id', $teknisiId)
        );

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->exists();
    }

    /**
     * Memeriksa apakah pasangan koordinat latitude & longitude valid dan bukan titik kosong (0, 0).
     */
    public static function hasValidCoordinates(mixed $lat, mixed $lng): bool
    {
        if ($lat === null || $lng === null || ! is_numeric($lat) || ! is_numeric($lng)) {
            return false;
        }

        $fLat = (float) $lat;
        $fLng = (float) $lng;

        if (is_nan($fLat) || is_nan($fLng) || is_infinite($fLat) || is_infinite($fLng)) {
            return false;
        }

        if ($fLat < -90.0 || $fLat > 90.0 || $fLng < -180.0 || $fLng > 180.0) {
            return false;
        }

        // Koordinat (0, 0) dianggap kosong/belum terisi, namun titik di garis khatulistiwa (misal lat 0.0, lng 104.0) tetap valid
        return ! (abs($fLat) <= 0.0001 && abs($fLng) <= 0.0001);
    }

    /**
     * Menghitung jarak garis lengkung bumi (Haversine) dalam satuan kilometer.
     */
    public static function calculateHaversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));
        $distanceKm = $earthRadiusKm * $c;

        if ($distanceKm > 0.0 && $distanceKm < 0.05) {
            return 0.1;
        }

        return round($distanceKm, 2);
    }

    /**
     * Estimasi waktu tempuh teknisi dalam menit (~25 km/jam dalam kota + 2 menit persiapan).
     */
    public static function estimateEtaMinutes(float $distanceKm): int
    {
        $minutes = (int) ceil(($distanceKm / 25.0) * 60.0) + 2;

        return max(2, $minutes);
    }

    /**
     * Format label ETA ringkas dalam Bahasa Indonesia.
     */
    public static function formatEtaLabel(int $minutes): string
    {
        if ($minutes >= 60) {
            $hours = intdiv($minutes, 60);
            $rem = $minutes % 60;

            return $rem > 0 ? "±{$hours}j {$rem}m" : "±{$hours} jam";
        }

        return "±{$minutes} mnt";
    }

    /**
     * Normalisasi nilai radius_km dari input request (default 10 km, rentang aman 1..100 km).
     */
    public static function resolveRadiusKm(mixed $rawRadius): float
    {
        if ($rawRadius === null || ! is_numeric($rawRadius)) {
            return self::DEFAULT_RADIUS_KM;
        }

        $radius = (float) $rawRadius;
        if ($radius <= 0.0) {
            return self::DEFAULT_RADIUS_KM;
        }

        return min(100.0, max(1.0, round($radius, 2)));
    }

    /**
     * Mengambil daftar ID teknisi yang sedang menangani pesanan aktif.
     *
     * @return array<int, int>
     */
    public static function getBusyTeknisiIds(): array
    {
        $query = DB::table('orders')
            ->whereNotNull('orders.teknisi_id');

        self::applyBlockingOrderFilter($query);

        return $query
            ->pluck('orders.teknisi_id')
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Mengambil seluruh teknisi yang memenuhi syarat menerima broadcast pesanan:
     * - status_verifikasi = 'disetujui'
     * - status_ketersediaan = 'online'
     * - tidak sedang mengerjakan pesanan aktif
     *
     * @return Collection<int, object>
     */
    public static function getEligibleOnlineTechnicians(): Collection
    {
        $busyIds = self::getBusyTeknisiIds();

        $query = DB::table('teknisi')
            ->select(
                'id',
                'nama',
                'no_telepon',
                'domisili_kota',
                'kompetensi',
                'status_verifikasi',
                'status_ketersediaan',
                'latitude',
                'longitude',
                'rating_rata'
            )
            ->where('status_verifikasi', 'disetujui')
            ->where('status_ketersediaan', 'online');

        if ($busyIds !== []) {
            $query->whereNotIn('id', $busyIds);
        }

        return $query->get();
    }

    /**
     * Memperkaya koleksi teknisi online dengan jarak_km dan estimasi_eta terhadap suatu titik (jika koordinat diberikan).
     *
     * @param Collection<int, object> $technicians
     * @return Collection<int, object>
     */
    public static function enrichTechniciansWithDistance(
        Collection $technicians,
        mixed $targetLat = null,
        mixed $targetLng = null,
        float $radiusKm = self::DEFAULT_RADIUS_KM
    ): Collection {
        $hasTarget = self::hasValidCoordinates($targetLat, $targetLng);

        $mapped = $technicians->map(static function (object $tech) use ($hasTarget, $targetLat, $targetLng, $radiusKm): object {
            $clone = clone $tech;
            $hasTech = self::hasValidCoordinates($clone->latitude ?? null, $clone->longitude ?? null);

            if ($hasTarget && $hasTech) {
                $jarakKm = self::calculateHaversineKm(
                    (float) $targetLat,
                    (float) $targetLng,
                    (float) $clone->latitude,
                    (float) $clone->longitude
                );
                $etaMenit = self::estimateEtaMinutes($jarakKm);

                $clone->jarak_km = $jarakKm;
                $clone->estimasi_eta_menit = $etaMenit;
                $clone->estimasi_eta = self::formatEtaLabel($etaMenit);
                $clone->dalam_radius = $jarakKm <= $radiusKm;
            } else {
                $clone->jarak_km = null;
                $clone->estimasi_eta_menit = null;
                $clone->estimasi_eta = null;
                $clone->dalam_radius = null;
            }

            return $clone;
        })->all();

        if ($hasTarget) {
            usort($mapped, static function (object $a, object $b): int {
                $aIn = $a->dalam_radius === true;
                $bIn = $b->dalam_radius === true;
                if ($aIn !== $bIn) {
                    return $aIn ? -1 : 1;
                }

                $aHas = $a->jarak_km !== null;
                $bHas = $b->jarak_km !== null;
                if ($aHas !== $bHas) {
                    return $aHas ? -1 : 1;
                }

                if ($aHas && $bHas && $a->jarak_km !== $b->jarak_km) {
                    return $a->jarak_km <=> $b->jarak_km;
                }

                return ((float) ($b->rating_rata ?? 0.0)) <=> ((float) ($a->rating_rata ?? 0.0));
            });
        }

        return collect($mapped)->values();
    }

    /**
     * Menyusun ringkasan penyebaran (broadcast) teknisi terdekat untuk suatu titik lokasi pesanan
     * dengan prioritas radius (default 10 km) serta fallback aman apabila koordinat kosong/0
     * atau belum ada teknisi online di dalam radius awal.
     *
     * @param Collection<int, object>|null $eligibleTechnicians
     * @return array<string, mixed>
     */
    public static function buildOrderBroadcastSummary(
        mixed $orderLat,
        mixed $orderLng,
        float $radiusKm = self::DEFAULT_RADIUS_KM,
        ?Collection $eligibleTechnicians = null
    ): array {
        $technicians = $eligibleTechnicians ?? self::getEligibleOnlineTechnicians();
        $hasOrderCoords = self::hasValidCoordinates($orderLat, $orderLng);

        $evaluated = $technicians->map(static function (object $tech) use ($hasOrderCoords, $orderLat, $orderLng, $radiusKm): array {
            $hasTechCoords = self::hasValidCoordinates($tech->latitude ?? null, $tech->longitude ?? null);
            $jarakKm = null;
            $etaMenit = null;
            $etaLabel = null;
            $dalamRadius = false;

            if ($hasOrderCoords && $hasTechCoords) {
                $jarakKm = self::calculateHaversineKm(
                    (float) $orderLat,
                    (float) $orderLng,
                    (float) $tech->latitude,
                    (float) $tech->longitude
                );
                $etaMenit = self::estimateEtaMinutes($jarakKm);
                $etaLabel = self::formatEtaLabel($etaMenit);
                $dalamRadius = $jarakKm <= $radiusKm;
            }

            return [
                'id' => (int) $tech->id,
                'nama' => (string) $tech->nama,
                'domisili_kota' => $tech->domisili_kota,
                'kompetensi' => $tech->kompetensi,
                'rating_rata' => round((float) ($tech->rating_rata ?? 0.0), 1),
                'jarak_km' => $jarakKm,
                'estimasi_eta_menit' => $etaMenit,
                'estimasi_eta' => $etaLabel,
                'dalam_radius' => $dalamRadius,
            ];
        })->all();

        usort($evaluated, static function (array $a, array $b): int {
            if ($a['dalam_radius'] !== $b['dalam_radius']) {
                return $a['dalam_radius'] ? -1 : 1;
            }

            $aHasDist = $a['jarak_km'] !== null;
            $bHasDist = $b['jarak_km'] !== null;
            if ($aHasDist !== $bHasDist) {
                return $aHasDist ? -1 : 1;
            }

            if ($aHasDist && $bHasDist && $a['jarak_km'] !== $b['jarak_km']) {
                return $a['jarak_km'] <=> $b['jarak_km'];
            }

            return $b['rating_rata'] <=> $a['rating_rata'];
        });

        $inRadiusList = array_values(array_filter(
            $evaluated,
            static fn (array $item): bool => $item['dalam_radius'] === true
        ));

        $prioritized = $inRadiusList !== [] ? $inRadiusList : $evaluated;
        $jumlahDalamRadius = count($inRadiusList);
        $jumlahSiaga = count($prioritized);
        $nearest = $prioritized[0] ?? null;

        $jarakTerdekatKm = $nearest['jarak_km'] ?? null;
        $etaTerdekatMenit = $nearest['estimasi_eta_menit'] ?? null;
        $etaTerdekatLabel = $nearest['estimasi_eta'] ?? null;

        $radiusLabel = rtrim(rtrim(number_format($radiusKm, 1, '.', ''), '0'), '.');

        if ($jumlahDalamRadius > 0) {
            $modeBroadcast = 'dalam_radius';
            $jarakFmt = number_format((float) $jarakTerdekatKm, 1, '.', '');
            $statusPencarian = "Menyebarkan pesanan ke {$jumlahDalamRadius} teknisi siaga dalam radius {$radiusLabel} km (terdekat {$jarakFmt} km, {$etaTerdekatLabel}).";
        } elseif ($jumlahSiaga > 0 && ! $hasOrderCoords) {
            $modeBroadcast = 'tanpa_koordinat';
            $statusPencarian = "Menyebarkan pesanan ke {$jumlahSiaga} teknisi online yang sedang siaga.";
        } elseif ($jumlahSiaga > 0) {
            $modeBroadcast = 'perluasan_radius';
            if ($jarakTerdekatKm !== null) {
                $jarakFmt = number_format((float) $jarakTerdekatKm, 1, '.', '');
                $statusPencarian = "Belum ada teknisi dalam radius {$radiusLabel} km. Memperluas jangkauan ke {$jumlahSiaga} teknisi online terdekat ({$jarakFmt} km, {$etaTerdekatLabel}).";
            } else {
                $statusPencarian = "Memperluas jangkauan pencarian ke {$jumlahSiaga} teknisi online yang sedang siaga.";
            }
        } else {
            $modeBroadcast = 'menunggu_teknisi_online';
            $statusPencarian = "Pesanan disiagakan dan menunggu teknisi online terdekat di sekitar radius {$radiusLabel} km.";
        }

        return [
            'radius_km' => $radiusKm,
            'mode_broadcast' => $modeBroadcast,
            'jumlah_teknisi_siaga' => $jumlahSiaga,
            'jumlah_dalam_radius' => $jumlahDalamRadius,
            'jarak_terdekat_km' => $jarakTerdekatKm,
            'estimasi_eta_menit' => $etaTerdekatMenit,
            'estimasi_eta' => $etaTerdekatLabel,
            'status_pencarian' => $statusPencarian,
            'teknisi_terdekat' => array_slice($prioritized, 0, 5),
        ];
    }

    /**
     * Memeriksa apakah minimal ada 1 teknisi online & siaga di dalam radius awal suatu pesanan.
     *
     * @param Collection<int, object> $eligibleTechnicians
     */
    public static function orderHasAnyTechnicianWithinRadius(
        mixed $orderLat,
        mixed $orderLng,
        float $radiusKm,
        Collection $eligibleTechnicians
    ): bool {
        if (! self::hasValidCoordinates($orderLat, $orderLng)) {
            return false;
        }

        foreach ($eligibleTechnicians as $tech) {
            if (! self::hasValidCoordinates($tech->latitude ?? null, $tech->longitude ?? null)) {
                continue;
            }

            $dist = self::calculateHaversineKm(
                (float) $orderLat,
                (float) $orderLng,
                (float) $tech->latitude,
                (float) $tech->longitude
            );

            if ($dist <= $radiusKm) {
                return true;
            }
        }

        return false;
    }

    /**
     * Memperkaya objek pesanan dengan atribut jarak_km & estimasi_eta terhadap posisi teknisi.
     */
    public static function attachDistanceToOrder(
        object $order,
        mixed $techLat,
        mixed $techLng,
        float $radiusKm = self::DEFAULT_RADIUS_KM,
        ?string $modeRadius = null
    ): object {
        $hasTechCoords = self::hasValidCoordinates($techLat, $techLng);
        $hasOrderCoords = self::hasValidCoordinates($order->lokasi_lat ?? null, $order->lokasi_lng ?? null);

        if ($hasTechCoords && $hasOrderCoords) {
            $jarakKm = self::calculateHaversineKm(
                (float) $techLat,
                (float) $techLng,
                (float) $order->lokasi_lat,
                (float) $order->lokasi_lng
            );
            $etaMenit = self::estimateEtaMinutes($jarakKm);
            $etaLabel = self::formatEtaLabel($etaMenit);
            $dalamRadius = $jarakKm <= $radiusKm;

            $order->jarak_km = $jarakKm;
            $order->jarak = number_format($jarakKm, 1, '.', '') . ' km';
            $order->estimasi_eta_menit = $etaMenit;
            $order->estimasi_eta = $etaLabel;
            $order->dalam_radius = $dalamRadius;
            $order->mode_radius = $modeRadius ?? ($dalamRadius ? 'dalam_radius' : 'perluasan_radius');
        } else {
            $order->jarak_km = null;
            $order->jarak = null;
            $order->estimasi_eta_menit = null;
            $order->estimasi_eta = null;
            $order->dalam_radius = null;
            $order->mode_radius = $modeRadius ?? 'tanpa_koordinat';
        }

        $order->radius_broadcast_km = $radiusKm;

        return $order;
    }

    /**
     * Memfilter, menghitung jarak_km, dan mengurutkan daftar pesanan `menunggu_teknisi`
     * yang layak ditampilkan kepada seorang teknisi:
     * 1. Teknisi wajib berstatus `disetujui`, `online`, dan tidak sedang memiliki pesanan aktif.
     * 2. Pesanan dalam radius (default 10 km) diprioritaskan paling atas berdasarkan jarak terdekat.
     * 3. Fallback aman: jika koordinat teknisi/pesanan belum tersedia (`null`/`0`), atau jika suatu pesanan
     *    belum memiliki teknisi online mana pun di dalam radius awal, pesanan tetap disertakan agar tidak terlantar.
     *
     * @param Collection<int, object> $candidateOrders
     * @return Collection<int, object>
     */
    public static function filterAndSortOrdersForTeknisi(
        object $teknisi,
        Collection $candidateOrders,
        float $radiusKm = self::DEFAULT_RADIUS_KM,
        mixed $overrideLat = null,
        mixed $overrideLng = null
    ): Collection {
        $statusVerifikasi = strtolower(trim((string) ($teknisi->status_verifikasi ?? 'disetujui')));
        $statusKetersediaan = strtolower(trim((string) ($teknisi->status_ketersediaan ?? 'offline')));

        if ($statusVerifikasi !== 'disetujui' || $statusKetersediaan !== 'online') {
            return collect();
        }

        $hasActiveOrder = self::hasBlockingOrderForTeknisi((int) $teknisi->id);

        if ($hasActiveOrder) {
            return collect();
        }

        $techLat = self::hasValidCoordinates($overrideLat, $overrideLng)
            ? (float) $overrideLat
            : ($teknisi->latitude ?? null);
        $techLng = self::hasValidCoordinates($overrideLat, $overrideLng)
            ? (float) $overrideLng
            : ($teknisi->longitude ?? null);

        $hasTechCoords = self::hasValidCoordinates($techLat, $techLng);
        $currentTechId = (int) $teknisi->id;
        $eligibleTechnicians = self::getEligibleOnlineTechnicians()->map(
            static function (object $t) use ($currentTechId, $hasTechCoords, $techLat, $techLng): object {
                if ((int) $t->id === $currentTechId && $hasTechCoords) {
                    $copy = clone $t;
                    $copy->latitude = (float) $techLat;
                    $copy->longitude = (float) $techLng;

                    return $copy;
                }

                return $t;
            }
        );

        $filtered = [];

        foreach ($candidateOrders as $order) {
            if (($order->teknisi_id ?? null) !== null) {
                continue;
            }

            if (isset($order->jadwal) && ! self::isOrderWithinScheduleWindow($order->jadwal)) {
                continue;
            }

            $hasOrderCoords = self::hasValidCoordinates($order->lokasi_lat ?? null, $order->lokasi_lng ?? null);

            if (! $hasTechCoords || ! $hasOrderCoords) {
                $filtered[] = self::attachDistanceToOrder(
                    $order,
                    $techLat,
                    $techLng,
                    $radiusKm,
                    'tanpa_koordinat'
                );

                continue;
            }

            $jarakKm = self::calculateHaversineKm(
                (float) $techLat,
                (float) $techLng,
                (float) $order->lokasi_lat,
                (float) $order->lokasi_lng
            );

            if ($jarakKm <= $radiusKm) {
                $filtered[] = self::attachDistanceToOrder(
                    $order,
                    $techLat,
                    $techLng,
                    $radiusKm,
                    'dalam_radius'
                );

                continue;
            }

            // Fallback aman: sertakan pesanan di luar radius awal HANYA jika belum ada teknisi online lain di dalam radius awal pesanan tersebut
            $anyTechInInitialRadius = self::orderHasAnyTechnicianWithinRadius(
                $order->lokasi_lat,
                $order->lokasi_lng,
                $radiusKm,
                $eligibleTechnicians
            );

            if (! $anyTechInInitialRadius) {
                $filtered[] = self::attachDistanceToOrder(
                    $order,
                    $techLat,
                    $techLng,
                    $radiusKm,
                    'perluasan_radius'
                );
            }
        }

        usort($filtered, static function (object $a, object $b): int {
            $priority = static function (object $o): int {
                return match ($o->mode_radius ?? '') {
                    'dalam_radius' => 0,
                    'perluasan_radius' => 1,
                    default => 2,
                };
            };

            $pA = $priority($a);
            $pB = $priority($b);
            if ($pA !== $pB) {
                return $pA <=> $pB;
            }

            $aHasDist = ($a->jarak_km ?? null) !== null;
            $bHasDist = ($b->jarak_km ?? null) !== null;
            if ($aHasDist && $bHasDist && $a->jarak_km !== $b->jarak_km) {
                return $a->jarak_km <=> $b->jarak_km;
            }

            return ((int) ($b->id ?? 0)) <=> ((int) ($a->id ?? 0));
        });

        return collect($filtered)->values();
    }
}
