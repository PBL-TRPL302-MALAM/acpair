<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use App\Support\MediaStorage;
use App\Support\OrderBroadcastService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    private const ALLOWED_STATUS_TRANSITIONS = [
        'menunggu_teknisi' => ['dibatalkan'],
        'diterima' => ['menuju_lokasi', 'dibatalkan'],
        'menuju_lokasi' => ['dikerjakan', 'dibatalkan'],
        'dikerjakan' => ['selesai'],
        'selesai' => [],
        'dibatalkan' => [],
    ];

    public function available(Request $request): JsonResponse
    {
        $authTeknisiId = $this->authUserId($request);
        $requestedTeknisiId = $request->query('teknisi_id') ?? $request->input('teknisi_id');

        if ($requestedTeknisiId !== null && $requestedTeknisiId !== '' && (int) $requestedTeknisiId !== $authTeknisiId) {
            return $this->forbiddenResponse($request, 'orders', null, 'teknisi_id_mismatch');
        }

        $teknisiId = $authTeknisiId;

        $radiusKm = OrderBroadcastService::resolveRadiusKm(
            $request->query('radius_km') ?? $request->input('radius_km')
        );
        $queryLat = $request->query('latitude') ?? $request->query('lat') ?? $request->input('latitude');
        $queryLng = $request->query('longitude') ?? $request->query('lng') ?? $request->input('longitude');

        $teknisi = null;
        if ($teknisiId) {
            $teknisi = DB::table('teknisi')
                ->select(
                    'id',
                    'nama',
                    'status_verifikasi',
                    'status_ketersediaan',
                    'latitude',
                    'longitude'
                )
                ->where('id', (int) $teknisiId)
                ->first();

            if ($teknisi && $teknisi->status_ketersediaan === 'nonaktif') {
                AuditLogger::record(
                    aktorTipe: 'teknisi',
                    aktorId: (int) $teknisi->id,
                    aksi: 'akses_pesanan_tersedia_ditolak',
                    eventType: AuditLogger::EVENT_UNAUTHORIZED_ACTION,
                    objectType: 'orders',
                    objectId: null,
                    result: AuditLogger::RESULT_DENIED,
                    statusCode: 403,
                    keterangan: "objek=orders; hasil=ditolak; ket=Akses daftar pesanan tersedia ditolak karena akun teknisi#{$teknisi->id} dinonaktifkan Admin",
                    details: [
                        'teknisi_id' => (int) $teknisi->id,
                        'status_ketersediaan' => 'nonaktif',
                        'code' => 'ACCOUNT_DEACTIVATED',
                    ],
                    request: $request
                );

                return response()->json([
                    'success' => false,
                    'code' => 'ACCOUNT_DEACTIVATED',
                    'status_ketersediaan' => 'nonaktif',
                    'message' => 'Akun teknisi Anda sedang dinonaktifkan oleh Admin dan tidak dapat mengakses daftar pesanan tersedia.',
                    'data' => [],
                ], 403);
            }
        }

        $eligibleTechnicians = OrderBroadcastService::getEligibleOnlineTechnicians();
        $enrichedTeknisiAktif = OrderBroadcastService::enrichTechniciansWithDistance(
            $eligibleTechnicians,
            $queryLat,
            $queryLng,
            $radiusKm
        );

        if ($teknisi) {
            if ($teknisi->status_verifikasi !== 'disetujui') {
                return response()->json([
                    'success' => true,
                    'status_verifikasi' => $teknisi->status_verifikasi,
                    'radius_km' => $radiusKm,
                    'message' => 'Akun teknisi Anda belum disetujui sehingga belum dapat menerima penyebaran pesanan.',
                    'data' => [],
                    'teknisi_aktif' => $enrichedTeknisiAktif,
                ]);
            }

            if ($teknisi->status_ketersediaan !== 'online') {
                return response()->json([
                    'success' => true,
                    'status_ketersediaan' => $teknisi->status_ketersediaan,
                    'radius_km' => $radiusKm,
                    'message' => 'Aktifkan status Online untuk melihat dan menerima pesanan di sekitar lokasi Anda.',
                    'data' => [],
                    'teknisi_aktif' => $enrichedTeknisiAktif,
                ]);
            }

            $hasActiveOrder = OrderBroadcastService::hasBlockingOrderForTeknisi((int) $teknisi->id);

            if ($hasActiveOrder) {
                return response()->json([
                    'success' => true,
                    'has_active_order' => true,
                    'radius_km' => $radiusKm,
                    'message' => 'Selesaikan pesanan aktif dan konfirmasi pembayarannya hingga lunas terlebih dahulu sebelum menerima pesanan baru.',
                    'data' => [],
                    'teknisi_aktif' => $enrichedTeknisiAktif,
                ]);
            }
        }

        $candidateOrdersQuery = DB::table('orders')
            ->join('pelanggan', 'orders.pelanggan_id', '=', 'pelanggan.id')
            ->join('layanan', 'orders.layanan_id', '=', 'layanan.id')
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
                'unit_ac.jenis_ac',
                'unit_ac.merek',
                'unit_ac.kapasitas_pk'
            )
            ->where('orders.status', 'menunggu_teknisi')
            ->whereNull('orders.teknisi_id');

        OrderBroadcastService::applyScheduleVisibilityFilter($candidateOrdersQuery, 'orders');

        $candidateOrders = $candidateOrdersQuery
            ->orderByDesc('orders.id')
            ->get()
            ->map(function (object $order) use ($eligibleTechnicians, $radiusKm): object {
                return $this->attachEstimasiBiaya($order, $eligibleTechnicians, $radiusKm);
            });

        if ($teknisi) {
            $orders = OrderBroadcastService::filterAndSortOrdersForTeknisi(
                $teknisi,
                $candidateOrders,
                $radiusKm,
                $queryLat,
                $queryLng
            );
        } elseif (OrderBroadcastService::hasValidCoordinates($queryLat, $queryLng)) {
            $orders = $candidateOrders
                ->map(static fn (object $o): object => OrderBroadcastService::attachDistanceToOrder(
                    $o,
                    $queryLat,
                    $queryLng,
                    $radiusKm
                ))
                ->sortBy(static fn (object $o): float => $o->jarak_km ?? 999999.0)
                ->values();
        } else {
            $orders = $candidateOrders;
        }

        return response()->json([
            'success' => true,
            'radius_km' => $radiusKm,
            'data' => $orders,
            'teknisi_aktif' => $enrichedTeknisiAktif,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pelanggan_id' => ['required', 'integer', 'exists:pelanggan,id'],
            'layanan_id' => ['required', 'integer', 'exists:layanan,id'],
            'unit_ac_id' => [
                'nullable',
                'integer',
                Rule::exists('unit_ac', 'id')->where(
                    fn ($query) => $query->where('pelanggan_id', $request->input('pelanggan_id'))
                ),
            ],
            'lokasi_lat' => ['required', 'numeric', 'between:-90,90'],
            'lokasi_lng' => ['required', 'numeric', 'between:-180,180'],
            'alamat_detail' => ['required', 'string'],
            'jadwal' => ['required', 'date'],
            'metode_pembayaran' => ['nullable', 'string', 'max:20'],
        ]);

        if ($denied = $this->ensureOwner($request, 'pelanggan', (int) $validated['pelanggan_id'], 'orders')) {
            return $denied;
        }

        $layanan = DB::table('layanan')
            ->select('id', 'nama_layanan', 'harga')
            ->where('id', $validated['layanan_id'])
            ->first();

        if (! $layanan) {
            return response()->json([
                'success' => false,
                'message' => 'Layanan tidak ditemukan',
            ], 404);
        }

        $biayaUtama = (float) $layanan->harga;
        $biayaTambahanTotal = 0.0;
        $biayaFinal = $biayaUtama;
        $appTimezone = (string) config('app.timezone', 'Asia/Jakarta');
        $jadwalAt = Carbon::parse($validated['jadwal'], $appTimezone)->setTimezone($appTimezone);
        $jadwalFormatted = $jadwalAt->format('Y-m-d H:i:s');
        $now = now();

        $orderId = DB::transaction(function () use (
            $validated,
            $layanan,
            $biayaUtama,
            $biayaTambahanTotal,
            $biayaFinal,
            $jadwalFormatted,
            $now,
            $request
        ): int {
            $insertedId = DB::table('orders')->insertGetId([
                'pelanggan_id' => (int) $validated['pelanggan_id'],
                'teknisi_id' => null,
                'unit_ac_id' => isset($validated['unit_ac_id']) ? (int) $validated['unit_ac_id'] : null,
                'layanan_id' => (int) $validated['layanan_id'],
                'lokasi_lat' => (float) $validated['lokasi_lat'],
                'lokasi_lng' => (float) $validated['lokasi_lng'],
                'alamat_detail' => $validated['alamat_detail'],
                'jadwal' => $jadwalFormatted,
                'status' => 'menunggu_teknisi',
                'metode_pembayaran' => $validated['metode_pembayaran'] ?? null,
                'biaya_utama' => $biayaUtama,
                'biaya_tambahan_total' => $biayaTambahanTotal,
                'biaya_final' => $biayaFinal,
                'created_at' => $now,
            ]);

            AuditLogger::record(
                aktorTipe: 'pelanggan',
                aktorId: (int) $validated['pelanggan_id'],
                aksi: 'buat_pesanan',
                eventType: AuditLogger::EVENT_DATA_INSERT,
                objectType: 'orders',
                objectId: $insertedId,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 201,
                keterangan: "objek=orders#{$insertedId}; hasil=berhasil; ket=Pesanan baru dibuat untuk layanan {$layanan->nama_layanan} (status: menunggu_teknisi)",
                details: [
                    'pelanggan_id' => (int) $validated['pelanggan_id'],
                    'layanan_id' => (int) $validated['layanan_id'],
                    'nama_layanan' => $layanan->nama_layanan,
                    'unit_ac_id' => isset($validated['unit_ac_id']) ? (int) $validated['unit_ac_id'] : null,
                    'biaya_utama' => $biayaUtama,
                    'status' => 'menunggu_teknisi',
                ],
                request: $request,
                createdAt: $now
            );

            return $insertedId;
        });

        $order = $this->findOrderDetail($orderId);
        $broadcast = $order->broadcast_info ?? OrderBroadcastService::buildOrderBroadcastSummary(
            (float) $validated['lokasi_lat'],
            (float) $validated['lokasi_lng']
        );

        $jumlahSiaga = (int) ($broadcast['jumlah_teknisi_siaga'] ?? 0);
        if (! OrderBroadcastService::isOrderWithinScheduleWindow($jadwalFormatted)) {
            $message = "Pesanan berhasil dibuat dan dijadwalkan untuk {$jadwalAt->format('d/m/Y H:i')} WIB. Pesanan akan disebarkan ke teknisi saat memasuki waktu jadwal.";
        } else {
            $message = $jumlahSiaga > 0
                ? "Pesanan berhasil dibuat. {$broadcast['status_pencarian']}"
                : 'Pesanan berhasil dibuat, mencari teknisi online terdekat di sekitar Anda.';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'broadcast' => $broadcast,
            'data' => $order,
        ], 201);
    }

    public function indexByPelanggan(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->ensureOwner($request, 'pelanggan', $id, 'orders')) {
            return $denied;
        }

        $exists = DB::table('pelanggan')
            ->where('id', $id)
            ->exists();

        if (! $exists) {
            return response()->json([
                'success' => false,
                'message' => 'Pelanggan tidak ditemukan',
            ], 404);
        }

        $eligibleTechnicians = OrderBroadcastService::getEligibleOnlineTechnicians();

        $orders = DB::table('orders')
            ->join('layanan', 'orders.layanan_id', '=', 'layanan.id')
            ->leftJoin('teknisi', 'orders.teknisi_id', '=', 'teknisi.id')
            ->leftJoin('unit_ac', 'orders.unit_ac_id', '=', 'unit_ac.id')
            ->select(
                'orders.id',
                'orders.pelanggan_id',
                'orders.teknisi_id',
                'orders.unit_ac_id',
                'orders.layanan_id',
                'layanan.nama_layanan',
                'layanan.harga as harga_layanan',
                'teknisi.nama as nama_teknisi',
                'unit_ac.jenis_ac',
                'unit_ac.merek',
                'unit_ac.kapasitas_pk',
                'orders.lokasi_lat',
                'orders.lokasi_lng',
                'orders.alamat_detail',
                'orders.jadwal',
                'orders.status',
                'orders.metode_pembayaran',
                'orders.biaya_utama',
                'orders.biaya_tambahan_total',
                'orders.biaya_final',
                'orders.created_at'
            )
            ->where('orders.pelanggan_id', $id)
            ->orderByDesc('orders.id')
            ->get()
            ->map(fn (object $o) => $this->attachEstimasiBiaya($o, $eligibleTechnicians));

        return response()->json([
            'success' => true,
            'data' => $orders,
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $order = $this->findOrderDetail($id);

        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan',
            ], 404);
        }

        $authRole = $this->authRole($request);
        $authUserId = $this->authUserId($request);
        $isOwnerPelanggan = $authRole === 'pelanggan' && (int) $order->pelanggan_id === $authUserId;
        $isAssignedOrAvailableTeknisi = $authRole === 'teknisi' && (
            (int) ($order->teknisi_id ?? 0) === $authUserId
            || ($order->status === 'menunggu_teknisi' && $order->teknisi_id === null)
        );

        if (! $isOwnerPelanggan && ! $isAssignedOrAvailableTeknisi) {
            return $this->forbiddenResponse($request, 'orders', $id);
        }

        $radiusKm = OrderBroadcastService::resolveRadiusKm($request->query('radius_km'));
        $queryLat = $request->query('latitude') ?? $request->query('lat');
        $queryLng = $request->query('longitude') ?? $request->query('lng');

        $location = $this->resolveTeknisiLocation(
            (int) $order->id,
            $order->teknisi_id !== null ? (int) $order->teknisi_id : null
        );
        $order->teknisi_lat = $location['latitude'];
        $order->teknisi_lng = $location['longitude'];
        $order->latitude = $location['latitude'];
        $order->longitude = $location['longitude'];
        $order->tracking_updated_at = $location['updated_at'];

        if (OrderBroadcastService::hasValidCoordinates($queryLat, $queryLng)) {
            OrderBroadcastService::attachDistanceToOrder($order, $queryLat, $queryLng, $radiusKm);
        } elseif ($location['latitude'] !== null && $location['longitude'] !== null) {
            OrderBroadcastService::attachDistanceToOrder($order, $location['latitude'], $location['longitude'], $radiusKm);
        } else {
            $callerTeknisiId = $this->authRole($request) === 'teknisi' ? $this->authUserId($request) : null;
            if ($callerTeknisiId) {
                $callerLoc = $this->resolveTeknisiLocation((int) $order->id, $callerTeknisiId);
                if ($callerLoc['latitude'] !== null && $callerLoc['longitude'] !== null) {
                    OrderBroadcastService::attachDistanceToOrder($order, $callerLoc['latitude'], $callerLoc['longitude'], $radiusKm);
                }
            }
        }

        return response()->json([
            'success' => true,
            'data' => $order,
        ]);
    }

    public function tracking(Request $request, int $id): JsonResponse
    {
        $order = DB::table('orders')
            ->leftJoin('teknisi', 'orders.teknisi_id', '=', 'teknisi.id')
            ->select(
                'orders.id',
                'orders.pelanggan_id',
                'orders.status',
                'orders.teknisi_id',
                'orders.lokasi_lat',
                'orders.lokasi_lng',
                'orders.alamat_detail',
                'teknisi.nama as nama_teknisi',
                'teknisi.latitude as tech_lat',
                'teknisi.longitude as tech_lng'
            )
            ->where('orders.id', $id)
            ->first();

        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan',
            ], 404);
        }

        $authRole = $this->authRole($request);
        $authUserId = $this->authUserId($request);
        $isAuthorized = ($authRole === 'pelanggan' && (int) $order->pelanggan_id === $authUserId)
            || ($authRole === 'teknisi' && (int) ($order->teknisi_id ?? 0) === $authUserId);

        if (! $isAuthorized) {
            return $this->forbiddenResponse($request, 'orders', $id);
        }

        $location = $this->resolveTeknisiLocation(
            $id,
            $order->teknisi_id !== null ? (int) $order->teknisi_id : null,
            $order->tech_lat ?? null,
            $order->tech_lng ?? null
        );

        $techLat = $location['latitude'];
        $techLng = $location['longitude'];
        $updatedAt = $location['updated_at'];

        $pelangganLat = OrderBroadcastService::hasValidCoordinates($order->lokasi_lat, $order->lokasi_lng)
            ? (float) $order->lokasi_lat
            : null;
        $pelangganLng = OrderBroadcastService::hasValidCoordinates($order->lokasi_lat, $order->lokasi_lng)
            ? (float) $order->lokasi_lng
            : null;

        $jarakKm = null;
        $etaMenit = null;
        $etaLabel = null;

        if ($techLat !== null && $techLng !== null && $pelangganLat !== null && $pelangganLng !== null) {
            $jarakKm = OrderBroadcastService::calculateHaversineKm(
                $techLat,
                $techLng,
                $pelangganLat,
                $pelangganLng
            );
            $etaMenit = OrderBroadcastService::estimateEtaMinutes($jarakKm);
            $etaLabel = OrderBroadcastService::formatEtaLabel($etaMenit);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'order_id' => (int) $order->id,
                'status' => $order->status,
                'teknisi_id' => $order->teknisi_id !== null ? (int) $order->teknisi_id : null,
                'nama_teknisi' => $order->nama_teknisi,
                'latitude' => $techLat,
                'longitude' => $techLng,
                'teknisi_lat' => $techLat,
                'teknisi_lng' => $techLng,
                'pelanggan_lat' => $pelangganLat,
                'pelanggan_lng' => $pelangganLng,
                'jarak_km' => $jarakKm,
                'estimasi_eta_menit' => $etaMenit,
                'estimasi_eta' => $etaLabel,
                'updated_at' => $updatedAt,
            ],
        ]);
    }

    /**
     * Mengambil koordinat terbaru teknisi dan waktu pembaruan terakhir dari tracking_log atau tabel teknisi.
     *
     * @return array{latitude: ?float, longitude: ?float, updated_at: ?string}
     */
    private function resolveTeknisiLocation(
        int $orderId,
        ?int $teknisiId,
        mixed $fallbackLat = null,
        mixed $fallbackLng = null
    ): array {
        $latestTrack = DB::table('tracking_log')
            ->select('latitude', 'longitude', 'waktu')
            ->where('order_id', $orderId)
            ->orderByDesc('waktu')
            ->orderByDesc('id')
            ->first();

        if ($latestTrack && OrderBroadcastService::hasValidCoordinates($latestTrack->latitude, $latestTrack->longitude)) {
            return [
                'latitude' => (float) $latestTrack->latitude,
                'longitude' => (float) $latestTrack->longitude,
                'updated_at' => $latestTrack->waktu !== null ? (string) $latestTrack->waktu : null,
            ];
        }

        $techLat = $fallbackLat;
        $techLng = $fallbackLng;

        if (($techLat === null || $techLng === null) && $teknisiId !== null) {
            $techCoord = DB::table('teknisi')
                ->select('latitude', 'longitude')
                ->where('id', $teknisiId)
                ->first();

            if ($techCoord) {
                $techLat = $techCoord->latitude;
                $techLng = $techCoord->longitude;
            }
        }

        if (OrderBroadcastService::hasValidCoordinates($techLat, $techLng)) {
            $lastUpdate = $teknisiId !== null
                ? DB::table('activity_log')
                    ->where('aktor_tipe', 'teknisi')
                    ->where('aktor_id', $teknisiId)
                    ->whereIn('aksi', ['update_status_ketersediaan', 'update_status_pesanan'])
                    ->orderByDesc('id')
                    ->value('created_at')
                : null;

            return [
                'latitude' => (float) $techLat,
                'longitude' => (float) $techLng,
                'updated_at' => $lastUpdate !== null ? (string) $lastUpdate : now()->toDateTimeString(),
            ];
        }

        return [
            'latitude' => null,
            'longitude' => null,
            'updated_at' => null,
        ];
    }

    public function terima(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'teknisi_id' => ['required', 'integer', 'exists:teknisi,id'],
        ]);

        if ($denied = $this->ensureOwner($request, 'teknisi', (int) $validated['teknisi_id'], 'orders', $id)) {
            return $denied;
        }

        $teknisiId = (int) $validated['teknisi_id'];

        $teknisi = DB::table('teknisi')
            ->select('id', 'nama', 'status_verifikasi', 'status_ketersediaan')
            ->where('id', $teknisiId)
            ->first();

        if ($teknisi && $teknisi->status_ketersediaan === 'nonaktif') {
            AuditLogger::record(
                aktorTipe: 'teknisi',
                aktorId: $teknisiId,
                aksi: 'terima_pesanan_ditolak',
                eventType: AuditLogger::EVENT_UNAUTHORIZED_ACTION,
                objectType: 'orders',
                objectId: $id,
                result: AuditLogger::RESULT_DENIED,
                statusCode: 403,
                keterangan: "objek=orders#{$id}; hasil=ditolak; ket=Penerimaan pesanan oleh teknisi#{$teknisiId} ditolak karena akun dinonaktifkan Admin",
                details: [
                    'teknisi_id' => $teknisiId,
                    'status_ketersediaan' => 'nonaktif',
                    'code' => 'ACCOUNT_DEACTIVATED',
                ],
                request: $request
            );

            return response()->json([
                'success' => false,
                'code' => 'ACCOUNT_DEACTIVATED',
                'status_ketersediaan' => 'nonaktif',
                'message' => 'Akun teknisi Anda sedang dinonaktifkan oleh Admin dan tidak dapat menerima pesanan.',
            ], 403);
        }

        if ($teknisi && $teknisi->status_verifikasi !== 'disetujui') {
            return response()->json([
                'success' => false,
                'status_verifikasi' => $teknisi->status_verifikasi,
                'message' => 'Akun teknisi Anda belum terverifikasi sehingga belum dapat menerima pesanan.',
            ], 403);
        }

        if ($teknisi && $teknisi->status_ketersediaan !== 'online') {
            return response()->json([
                'success' => false,
                'status_ketersediaan' => $teknisi->status_ketersediaan,
                'message' => 'Aktifkan status Online terlebih dahulu sebelum menerima pesanan.',
            ], 422);
        }

        $result = DB::transaction(function () use ($id, $teknisiId, $request): string {
            $order = DB::table('orders')
                ->select('id', 'status', 'teknisi_id', 'jadwal')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (! $order) {
                return 'not_found';
            }

            if ($order->status !== 'menunggu_teknisi' || $order->teknisi_id !== null) {
                return 'conflict';
            }

            if (! OrderBroadcastService::isOrderWithinScheduleWindow($order->jadwal ?? null)) {
                return 'not_yet_scheduled';
            }

            $hasActiveOrder = OrderBroadcastService::hasBlockingOrderForTeknisi($teknisiId, true);

            if ($hasActiveOrder) {
                return 'active_order_exists';
            }

            DB::table('orders')
                ->where('id', $id)
                ->update([
                    'teknisi_id' => $teknisiId,
                    'status' => 'diterima',
                ]);

            AuditLogger::record(
                aktorTipe: 'teknisi',
                aktorId: $teknisiId,
                aksi: 'terima_pesanan',
                eventType: AuditLogger::EVENT_DATA_UPDATE,
                objectType: 'orders',
                objectId: $id,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 200,
                keterangan: "objek=orders#{$id}; hasil=berhasil; ket=Pesanan diterima oleh teknisi#{$teknisiId} (status: diterima)",
                details: [
                    'teknisi_id' => $teknisiId,
                    'status_from' => 'menunggu_teknisi',
                    'status_to' => 'diterima',
                ],
                request: $request
            );

            return 'ok';
        });

        if ($result === 'not_found') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan',
            ], 404);
        }

        if ($result === 'conflict') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan sudah diambil teknisi lain atau tidak lagi tersedia',
            ], 409);
        }

        if ($result === 'not_yet_scheduled') {
            return response()->json([
                'success' => false,
                'code' => 'ORDER_SCHEDULE_NOT_STARTED',
                'message' => 'Pesanan terjadwal ini belum memasuki waktu penyebaran dan belum dapat diterima.',
            ], 422);
        }

        if ($result === 'active_order_exists') {
            return response()->json([
                'success' => false,
                'code' => 'ACTIVE_OR_UNPAID_ORDER_EXISTS',
                'message' => 'Selesaikan pesanan aktif dan konfirmasi pembayarannya hingga lunas terlebih dahulu sebelum mengambil pesanan baru.',
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil diterima',
            'data' => $this->findOrderDetail($id),
        ]);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:menuju_lokasi,dikerjakan,selesai,dibatalkan'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $hasCoords = isset($validated['latitude'], $validated['longitude']);
        $now = now();
        $authRole = $this->authRole($request);
        $authUserId = $this->authUserId($request);

        $outcome = DB::transaction(function () use ($id, $validated, $hasCoords, $now, $authRole, $authUserId, $request): array {
            $order = DB::table('orders')
                ->select('id', 'pelanggan_id', 'teknisi_id', 'status')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (! $order) {
                return ['status' => 'not_found'];
            }

            $isAuthorizedTeknisi = $authRole === 'teknisi' && (int) ($order->teknisi_id ?? 0) === $authUserId;
            $isAuthorizedPelangganCancel = $authRole === 'pelanggan'
                && (int) $order->pelanggan_id === $authUserId
                && $validated['status'] === 'dibatalkan';

            if (! $isAuthorizedTeknisi && ! $isAuthorizedPelangganCancel) {
                return ['status' => 'forbidden'];
            }

            $previousStatus = (string) $order->status;
            $allowedNext = self::ALLOWED_STATUS_TRANSITIONS[$previousStatus] ?? [];

            if (! in_array($validated['status'], $allowedNext, true)) {
                return [
                    'status' => 'invalid_transition',
                    'from' => $previousStatus,
                    'to' => $validated['status'],
                ];
            }

            DB::table('orders')
                ->where('id', $id)
                ->update([
                    'status' => $validated['status'],
                ]);

            $trackingLogged = false;
            $trackingSkipped = false;
            $isTrackableTargetStatus = OrderBroadcastService::isTrackableOrderStatus($validated['status']);

            if ($hasCoords) {
                $coordLat = (float) $validated['latitude'];
                $coordLng = (float) $validated['longitude'];

                if (OrderBroadcastService::hasValidCoordinates($coordLat, $coordLng)) {
                    if ($isTrackableTargetStatus) {
                        DB::table('tracking_log')->insert([
                            'order_id' => $id,
                            'latitude' => $coordLat,
                            'longitude' => $coordLng,
                            'waktu' => $now,
                        ]);
                        $trackingLogged = true;
                    } else {
                        $trackingSkipped = true;
                    }

                    if ($order->teknisi_id !== null) {
                        DB::table('teknisi')
                            ->where('id', (int) $order->teknisi_id)
                            ->update([
                                'latitude' => $coordLat,
                                'longitude' => $coordLng,
                            ]);
                    }
                }
            } elseif ($validated['status'] === 'menuju_lokasi' && $order->teknisi_id !== null) {
                $techCoord = DB::table('teknisi')
                    ->select('latitude', 'longitude')
                    ->where('id', (int) $order->teknisi_id)
                    ->first();

                if ($techCoord && OrderBroadcastService::hasValidCoordinates($techCoord->latitude, $techCoord->longitude)) {
                    DB::table('tracking_log')->insert([
                        'order_id' => $id,
                        'latitude' => (float) $techCoord->latitude,
                        'longitude' => (float) $techCoord->longitude,
                        'waktu' => $now,
                    ]);
                    $trackingLogged = true;
                }
            }

            $aktorTipe = $authRole ?? ($order->teknisi_id !== null ? 'teknisi' : 'pelanggan');
            $aktorId = $authUserId ?? ($order->teknisi_id ?? $order->pelanggan_id);

            AuditLogger::record(
                aktorTipe: $aktorTipe,
                aktorId: $aktorId !== null ? (int) $aktorId : null,
                aksi: 'update_status_pesanan',
                eventType: AuditLogger::EVENT_DATA_UPDATE,
                objectType: 'orders',
                objectId: $id,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 200,
                keterangan: "objek=orders#{$id}; hasil=berhasil; ket=Status pesanan diubah dari {$previousStatus} menjadi {$validated['status']}",
                details: [
                    'status_from' => $previousStatus,
                    'status_to' => $validated['status'],
                    'has_coords' => $hasCoords,
                ],
                request: $request,
                createdAt: $now
            );

            return [
                'status' => 'ok',
                'tracking_logged' => $trackingLogged,
                'tracking_skipped' => $trackingSkipped,
            ];
        });

        if ($outcome['status'] === 'not_found') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan',
            ], 404);
        }

        if ($outcome['status'] === 'forbidden') {
            return $this->forbiddenResponse($request, 'orders', $id);
        }

        if ($outcome['status'] === 'invalid_transition') {
            return response()->json([
                'success' => false,
                'code' => 'INVALID_STATUS_TRANSITION',
                'message' => "Transisi status dari '{$outcome['from']}' ke '{$outcome['to']}' tidak diizinkan.",
            ], 422);
        }

        $message = 'Status pesanan berhasil diperbarui';
        $responsePayload = [
            'success' => true,
            'message' => $message,
            'tracking_logged' => $outcome['tracking_logged'] ?? false,
            'data' => $this->findOrderDetail($id),
        ];

        if (! empty($outcome['tracking_skipped'])) {
            $responsePayload['message'] = "Status pesanan berhasil diperbarui. Titik tracking tidak disimpan karena order sudah berstatus {$validated['status']}.";
            $responsePayload['tracking_skipped_reason'] = 'ORDER_STATUS_NOT_TRACKABLE';
        }

        return response()->json($responsePayload);
    }

    public function bayar(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'metode' => ['required', 'string', 'max:20'],
            'dikonfirmasi_oleh' => ['nullable', 'integer', 'exists:teknisi,id'],
            'bukti_pembayaran' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'foto_bukti' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'bukti' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $authRole = $this->authRole($request);
        $authUserId = $this->authUserId($request);

        $dikonfirmasiOleh = isset($validated['dikonfirmasi_oleh'])
            ? (int) $validated['dikonfirmasi_oleh']
            : ($authRole === 'teknisi' && $authUserId !== null ? (int) $authUserId : null);

        $buktiFile = $request->file('bukti_pembayaran')
            ?? $request->file('foto_bukti')
            ?? $request->file('bukti');

        $transactionId = 'TRX-' . time();
        $now = now('Asia/Jakarta');

        $result = DB::transaction(function () use (
            $id,
            $validated,
            $dikonfirmasiOleh,
            $buktiFile,
            $authRole,
            $authUserId,
            $transactionId,
            $now,
            $request
        ): array {
            $order = DB::table('orders')
                ->select(
                    'id',
                    'pelanggan_id',
                    'teknisi_id',
                    'status',
                    'biaya_utama',
                    'biaya_tambahan_total',
                    'biaya_final'
                )
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (! $order) {
                return ['status' => 'not_found'];
            }

            $isOwnerPelanggan = $authRole === 'pelanggan' && (int) $order->pelanggan_id === $authUserId;
            $isAssignedTeknisi = $authRole === 'teknisi'
                && (int) ($order->teknisi_id ?? 0) === $authUserId
                && ($dikonfirmasiOleh === null || $dikonfirmasiOleh === $authUserId);

            if (! $isOwnerPelanggan && ! $isAssignedTeknisi) {
                return ['status' => 'forbidden'];
            }

            if ((string) $order->status !== 'selesai') {
                return [
                    'status' => 'invalid_order_status',
                    'current_status' => (string) $order->status,
                ];
            }

            // Cek apakah sudah ada pembayaran lunas/settlement untuk order ini
            $existingSettlement = DB::table('pembayaran')
                ->where('order_id', $id)
                ->whereIn('status', ['settlement', 'lunas', 'dibayar'])
                ->orderByDesc('id')
                ->first();

            if ($existingSettlement) {
                return [
                    'status' => 'already_paid',
                    'pembayaran_id' => $existingSettlement->id,
                ];
            }

            $buktiPembayaranPath = null;
            if ($buktiFile instanceof UploadedFile && $buktiFile->isValid()) {
                $ext = strtolower($buktiFile->getClientOriginalExtension() ?: $buktiFile->extension() ?: 'jpg');
                $safeFilename = 'bukti_order_' . $id . '_' . $now->format('YmdHis') . '_' . Str::lower(Str::random(8)) . '.' . $ext;
                $buktiPembayaranPath = MediaStorage::storePrivateFile($buktiFile, 'bukti_pembayaran', $safeFilename);
            }

            $biayaFinal = (float) ($order->biaya_final ?? $order->biaya_utama ?? 0);

            $insertedId = DB::table('pembayaran')->insertGetId([
                'order_id' => $id,
                'jenis' => 'utama',
                'jumlah' => $biayaFinal,
                'metode' => $validated['metode'],
                'transaction_id' => $transactionId,
                'status' => 'settlement',
                'dikonfirmasi_oleh' => $dikonfirmasiOleh,
                'bukti_pembayaran' => $buktiPembayaranPath,
                'paid_at' => $now,
            ]);

            DB::table('orders')
                ->where('id', $id)
                ->update([
                    'metode_pembayaran' => $validated['metode'],
                ]);

            DB::table('temuan_tambahan')
                ->where('order_id', $id)
                ->where('status_approval', 'disetujui')
                ->update([
                    'status_pembayaran' => 'sudah_dibayar',
                ]);

            $aktorTipe = $dikonfirmasiOleh !== null ? 'teknisi' : 'pelanggan';
            $aktorId = $dikonfirmasiOleh ?? $order->pelanggan_id;

            AuditLogger::record(
                aktorTipe: $aktorTipe,
                aktorId: $aktorId !== null ? (int) $aktorId : null,
                aksi: 'pembayaran_pesanan',
                eventType: AuditLogger::EVENT_DATA_INSERT,
                objectType: 'pembayaran',
                objectId: $insertedId,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 200,
                keterangan: "objek=pembayaran#{$insertedId}; hasil=berhasil; ket=Pembayaran orders#{$id} sebesar {$biayaFinal} dengan metode {$validated['metode']} ({$transactionId}, status: settlement)",
                details: [
                    'order_id' => $id,
                    'jumlah' => $biayaFinal,
                    'metode' => $validated['metode'],
                    'transaction_id' => $transactionId,
                    'status' => 'settlement',
                    'dikonfirmasi_oleh' => $dikonfirmasiOleh,
                    'bukti_pembayaran' => $buktiPembayaranPath,
                ],
                request: $request,
                createdAt: $now
            );

            return [
                'status' => 'created',
                'pembayaran_id' => $insertedId,
            ];
        });

        if ($result['status'] === 'not_found') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan',
            ], 404);
        }

        if ($result['status'] === 'forbidden') {
            return $this->forbiddenResponse($request, 'orders', $id);
        }

        if ($result['status'] === 'invalid_order_status') {
            return response()->json([
                'success' => false,
                'code' => 'ORDER_NOT_COMPLETED',
                'message' => "Pembayaran hanya dapat dilakukan jika status pesanan sudah selesai (status saat ini: {$result['current_status']}).",
            ], 422);
        }

        if ($result['status'] === 'already_paid') {
            return response()->json([
                'success' => false,
                'code' => 'ORDER_ALREADY_PAID',
                'already_paid' => true,
                'message' => 'Pesanan ini sudah berstatus lunas/dibayar.',
            ], 422);
        }

        $pembayaranId = $result['pembayaran_id'];

        $pembayaran = DB::table('pembayaran')
            ->select(
                'id',
                'order_id',
                'jenis',
                'jumlah',
                'metode',
                'transaction_id',
                'status',
                'dikonfirmasi_oleh',
                'bukti_pembayaran',
                'paid_at'
            )
            ->where('id', $pembayaranId)
            ->first();

        return response()->json([
            'success' => true,
            'already_paid' => false,
            'message' => 'Pembayaran berhasil dikonfirmasi',
            'data' => $pembayaran,
        ]);
    }

    public function rating(Request $request, int $id): JsonResponse
    {
        $order = DB::table('orders')
            ->select('id', 'pelanggan_id', 'teknisi_id', 'status')
            ->where('id', $id)
            ->first();

        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan',
            ], 404);
        }

        if ($denied = $this->ensureOwner($request, 'pelanggan', (int) $order->pelanggan_id, 'orders', $id)) {
            return $denied;
        }

        $alreadyRated = DB::table('rating_ulasan')
            ->where('order_id', $id)
            ->exists();

        if ($alreadyRated) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan ini sudah pernah diberi rating dan ulasan.',
                'errors' => [
                    'order_id' => ['Pesanan ini sudah pernah diberi rating dan ulasan.'],
                ],
            ], 422);
        }

        $validated = $request->validate([
            'pelanggan_id' => ['nullable', 'integer', 'exists:pelanggan,id'],
            'teknisi_id' => ['nullable', 'integer', 'exists:teknisi,id'],
            'skor' => ['required', 'integer', 'between:1,5'],
            'ulasan' => ['nullable', 'string'],
        ]);

        $pelangganId = (int) ($validated['pelanggan_id'] ?? $order->pelanggan_id ?? 0);
        $teknisiId = (int) ($validated['teknisi_id'] ?? $order->teknisi_id ?? 0);

        if ($teknisiId <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan belum memiliki teknisi yang ditugaskan.',
            ], 422);
        }

        if ($pelangganId <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Pelanggan pada pesanan ini tidak valid.',
            ], 422);
        }

        $skor = (int) $validated['skor'];
        $now = now();

        $result = DB::transaction(function () use (
            $id,
            $pelangganId,
            $teknisiId,
            $skor,
            $validated,
            $now,
            $request
        ): array {
            $insertedId = DB::table('rating_ulasan')->insertGetId([
                'order_id' => $id,
                'pelanggan_id' => $pelangganId,
                'teknisi_id' => $teknisiId,
                'skor' => $skor,
                'ulasan' => $validated['ulasan'] ?? null,
                'created_at' => $now,
            ]);

            $avgSkor = (float) DB::table('rating_ulasan')
                ->where('teknisi_id', $teknisiId)
                ->avg('skor');
            $ratingRata = round($avgSkor, 1);

            DB::table('teknisi')
                ->where('id', $teknisiId)
                ->update([
                    'rating_rata' => $ratingRata,
                ]);

            AuditLogger::record(
                aktorTipe: 'pelanggan',
                aktorId: $pelangganId,
                aksi: 'beri_rating_ulasan',
                eventType: AuditLogger::EVENT_DATA_INSERT,
                objectType: 'rating_ulasan',
                objectId: $insertedId,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 201,
                keterangan: "objek=rating_ulasan#{$insertedId}; hasil=berhasil; ket=Rating {$skor}/5 diberikan untuk teknisi#{$teknisiId} pada orders#{$id} (rating_rata: {$ratingRata})",
                details: [
                    'order_id' => $id,
                    'teknisi_id' => $teknisiId,
                    'skor' => $skor,
                    'rating_rata' => $ratingRata,
                ],
                request: $request,
                createdAt: $now
            );

            return [
                'rating_id' => $insertedId,
                'rating_rata' => $ratingRata,
            ];
        });

        $rating = DB::table('rating_ulasan')
            ->select(
                'id',
                'order_id',
                'pelanggan_id',
                'teknisi_id',
                'skor',
                'ulasan',
                'created_at'
            )
            ->where('id', $result['rating_id'])
            ->first();

        if ($rating) {
            $rating->rating_rata = $result['rating_rata'];
            $rating->rating_rata_teknisi = $result['rating_rata'];
        }

        return response()->json([
            'success' => true,
            'message' => 'Rating dan ulasan berhasil disimpan',
            'data' => $rating,
        ], 201);
    }

    private function findOrderDetail(int $orderId): ?object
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
                'pelanggan.nama as nama_pelanggan',
                'pelanggan.no_telepon as no_telepon_pelanggan',
                'layanan.nama_layanan',
                'layanan.harga as harga_layanan',
                'teknisi.nama as nama_teknisi',
                'unit_ac.jenis_ac',
                'unit_ac.merek',
                'unit_ac.kapasitas_pk',
                'orders.lokasi_lat',
                'orders.lokasi_lng',
                'orders.alamat_detail',
                'orders.jadwal',
                'orders.status',
                'orders.metode_pembayaran',
                'orders.biaya_utama',
                'orders.biaya_tambahan_total',
                'orders.biaya_final',
                'orders.created_at'
            )
            ->where('orders.id', $orderId)
            ->first();

        return $order ? $this->attachEstimasiBiaya($order) : null;
    }

    private function attachEstimasiBiaya(
        object $order,
        ?Collection $eligibleTechnicians = null,
        float $radiusKm = OrderBroadcastService::DEFAULT_RADIUS_KM
    ): object {
        $order->estimasi_biaya = (float) (
            $order->biaya_final
            ?? $order->biaya_utama
            ?? $order->harga_layanan
            ?? 0
        );

        // Cari pembayaran terakhir / settlement untuk order ini
        $pembayaran = DB::table('pembayaran')
            ->select('id', 'status', 'transaction_id', 'metode', 'paid_at')
            ->where('order_id', $order->id)
            ->orderByDesc('id')
            ->first();

        $hasSettlement = $pembayaran && $pembayaran->status === 'settlement';
        if (! $hasSettlement) {
            $hasSettlement = DB::table('pembayaran')
                ->where('order_id', $order->id)
                ->where('status', 'settlement')
                ->exists();
        }

        $order->status_pembayaran = $hasSettlement ? 'settlement' : 'belum_lunas';
        $order->transaction_id = $pembayaran?->transaction_id;

        // Cek rating ulasan
        $rating = DB::table('rating_ulasan')
            ->select('id', 'skor', 'ulasan', 'created_at')
            ->where('order_id', $order->id)
            ->first();

        $order->sudah_dinilai = (bool) $rating;
        $order->rating = $rating;

        $temuanList = TemuanController::fetchByOrderId((int) $order->id);
        $order->temuan_tambahan = $temuanList;
        $order->temuan = $temuanList;

        if (($order->status ?? '') === 'menunggu_teknisi') {
            $broadcast = OrderBroadcastService::buildOrderBroadcastSummary(
                $order->lokasi_lat ?? null,
                $order->lokasi_lng ?? null,
                $radiusKm,
                $eligibleTechnicians
            );

            if (! OrderBroadcastService::isOrderWithinScheduleWindow($order->jadwal ?? null)) {
                $appTimezone = (string) config('app.timezone', 'Asia/Jakarta');
                $jadwalLabel = Carbon::parse((string) $order->jadwal, $appTimezone)
                    ->setTimezone($appTimezone)
                    ->format('d/m/Y H:i');
                $broadcast['mode_broadcast'] = 'terjadwal';
                $broadcast['status_pencarian'] = "Pesanan dijadwalkan untuk {$jadwalLabel} WIB dan akan disebarkan ke teknisi saat memasuki waktu jadwal.";
            }

            $order->broadcast_info = $broadcast;
            $order->radius_broadcast_km = $broadcast['radius_km'];
            $order->jumlah_teknisi_siaga = $broadcast['jumlah_teknisi_siaga'];
            $order->jarak_terdekat_km = $broadcast['jarak_terdekat_km'];
            $order->jarak_km = $order->jarak_km ?? $broadcast['jarak_terdekat_km'];
            $order->estimasi_eta_menit = $broadcast['estimasi_eta_menit'];
            $order->estimasi_eta = $broadcast['estimasi_eta'];
            $order->status_pencarian = $broadcast['status_pencarian'];
            $order->teknisi_terdekat = $broadcast['teknisi_terdekat'];
        } else {
            $order->jarak_km = $order->jarak_km ?? null;
        }

        return $order;
    }
}
