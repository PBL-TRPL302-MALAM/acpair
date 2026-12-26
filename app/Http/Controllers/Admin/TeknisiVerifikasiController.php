<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use App\Support\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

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
            'nonaktif' => $allTeknisi->where('status_ketersediaan', 'nonaktif')->count(),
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
        } elseif ($filter === 'nonaktif') {
            $query->where('status_ketersediaan', 'nonaktif');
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
                'foto_kamera_depan',
                'dokumen_ktp',
                'dokumen_sertifikat',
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

        $dokumenList = $this->resolveTeknisiDokumenList($id, $teknisi->dokumen_verifikasi ?? null, $riwayatLog);
        $verifikasiBerkas = $this->resolveTeknisiVerifikasiBerkas($teknisi, $dokumenList);

        $verifikasiTerakhir = DB::table('activity_log')
            ->where(function ($q) use ($id): void {
                $q->where('keterangan', 'like', "objek=teknisi#{$id};%")
                    ->orWhere('keterangan', 'like', "%teknisi#{$id}%");
            })
            ->whereIn('aksi', [
                'verifikasi_teknisi_disetujui',
                'verifikasi_teknisi_ditolak',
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
            'verifikasiBerkas' => $verifikasiBerkas,
            'pesananSelesai' => $pesananSelesai,
            'pesananAktif' => $pesananAktif,
            'ulasanList' => $ulasanList,
            'riwayatLog' => $riwayatLog,
            'verifikasiTerakhir' => $verifikasiTerakhir,
            'catatanVerifikasiTerakhir' => $catatanVerifikasiTerakhir,
        ]);
    }

    /**
     * Melayani berkas verifikasi spesifik teknisi (foto_kamera_depan, ktp, sertifikat) khusus Admin dari disk privat.
     */
    public function berkasVerifikasi(Request $request, int $id, string $jenis): Response
    {
        if (! $request->hasSession() || ! $request->session()->has('admin_id')) {
            return $this->structuredStorageErrorResponse($request, 403, 'FORBIDDEN', 'Akses khusus Admin.');
        }

        $teknisi = DB::table('teknisi')
            ->select('id', 'nama', 'dokumen_verifikasi', 'foto_kamera_depan', 'dokumen_ktp', 'dokumen_sertifikat')
            ->where('id', $id)
            ->first();

        if (! $teknisi) {
            return $this->structuredStorageErrorResponse($request, 404, 'TEKNISI_NOT_FOUND', 'Teknisi tidak ditemukan.');
        }

        $riwayatLog = DB::table('activity_log')
            ->where(function ($q) use ($id): void {
                $q->where(function ($sub) use ($id): void {
                    $sub->where('aktor_tipe', 'teknisi')->where('aktor_id', $id);
                })->orWhere('keterangan', 'like', "%teknisi#{$id}%");
            })
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $dokumenList = $this->resolveTeknisiDokumenList($id, $teknisi->dokumen_verifikasi ?? null, $riwayatLog);
        $berkas = $this->resolveTeknisiVerifikasiBerkas($teknisi, $dokumenList);

        $rawDocPath = match ($jenis) {
            'foto_kamera_depan' => $berkas['foto_kamera_depan']['path'],
            'ktp' => $berkas['ktp']['path'],
            'sertifikat' => $berkas['sertifikat']['path'],
            default => null,
        };

        if (empty($rawDocPath)) {
            return $this->structuredStorageErrorResponse($request, 404, 'DOCUMENT_NOT_FOUND', 'Berkas verifikasi teknisi belum tersedia.');
        }

        return $this->servePrivateVerifikasiFile($request, $id, (string) $rawDocPath);
    }

    /**
     * Melayani file dokumen verifikasi teknisi dari disk privat.
     */
    public function dokumen(Request $request, int $id, ?int $index = null): Response
    {
        $isAdmin = $request->hasSession() && $request->session()->has('admin_id');
        $isOwnerTeknisi = $this->authRole($request) === 'teknisi' && $this->authUserId($request) === $id;

        if (! $isAdmin && ! $isOwnerTeknisi) {
            AuditLogger::record(
                aktorTipe: $this->authRole($request) ?? 'guest',
                aktorId: $this->authUserId($request),
                aksi: 'akses_dokumen_ditolak',
                eventType: AuditLogger::EVENT_UNAUTHORIZED_ACTION,
                objectType: 'teknisi',
                objectId: $id,
                result: AuditLogger::RESULT_DENIED,
                statusCode: 403,
                keterangan: "objek=teknisi#{$id}; hasil=ditolak; ket=Akses dokumen verifikasi ditolak karena bukan pemilik atau admin",
                details: [
                    'reason' => 'unauthorized_document_access',
                ],
                request: $request
            );

            return $this->structuredStorageErrorResponse($request, 403, 'FORBIDDEN', 'Anda tidak memiliki izin untuk mengakses dokumen ini.');
        }

        $teknisi = DB::table('teknisi')
            ->select('id', 'nama', 'dokumen_verifikasi', 'foto_kamera_depan', 'dokumen_ktp', 'dokumen_sertifikat')
            ->where('id', $id)
            ->first();

        if (! $teknisi) {
            return $this->structuredStorageErrorResponse($request, 404, 'TEKNISI_NOT_FOUND', 'Teknisi tidak ditemukan.');
        }

        $riwayatLog = DB::table('activity_log')
            ->where(function ($q) use ($id): void {
                $q->where(function ($sub) use ($id): void {
                    $sub->where('aktor_tipe', 'teknisi')->where('aktor_id', $id);
                })->orWhere('keterangan', 'like', "%teknisi#{$id}%");
            })
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $dokumenList = $this->resolveTeknisiDokumenList($id, $teknisi->dokumen_verifikasi ?? null, $riwayatLog);
        foreach ([$teknisi->dokumen_ktp ?? null, $teknisi->dokumen_sertifikat ?? null, $teknisi->foto_kamera_depan ?? null] as $colPath) {
            if (is_string($colPath) && trim($colPath) !== '') {
                $norm = self::normalizePrivateVerifikasiPath($colPath);
                if (! in_array($norm, $dokumenList, true)) {
                    $dokumenList[] = $norm;
                }
            }
        }

        $requestedIndex = $index !== null ? $index : (int) $request->query('index', 0);
        $rawDocPath = null;

        if ($request->filled('path')) {
            $reqPath = trim((string) $request->query('path'));
            foreach ($dokumenList as $candidate) {
                if ($candidate === $reqPath || basename($candidate) === basename($reqPath)) {
                    $rawDocPath = $candidate;
                    break;
                }
            }
        }

        if ($rawDocPath === null) {
            $rawDocPath = $dokumenList[$requestedIndex]
                ?? ($dokumenList[0] ?? ($teknisi->dokumen_verifikasi ?? null));
        }

        if (empty($rawDocPath)) {
            return $this->structuredStorageErrorResponse($request, 404, 'DOCUMENT_NOT_FOUND', 'Dokumen verifikasi teknisi belum tersedia.');
        }

        return $this->servePrivateVerifikasiFile($request, $id, (string) $rawDocPath);
    }

    /**
     * Menyajikan file dari disk privat (S3 / storage/app/private) secara aman dengan proteksi traversal dan penanganan error terstruktur.
     */
    private function servePrivateVerifikasiFile(Request $request, int $id, string $rawDocPath): Response
    {
        $relativePath = self::normalizePrivateVerifikasiPath($rawDocPath);
        if (str_contains($relativePath, '..')) {
            AuditLogger::record(
                aktorTipe: $request->hasSession() && $request->session()->has('admin_id') ? 'admin' : 'guest',
                aktorId: $request->hasSession() && $request->session()->has('admin_id') ? (int) $request->session()->get('admin_id') : null,
                aksi: 'akses_dokumen_ditolak',
                eventType: AuditLogger::EVENT_UNAUTHORIZED_ACTION,
                objectType: 'teknisi',
                objectId: $id,
                result: AuditLogger::RESULT_DENIED,
                statusCode: 403,
                keterangan: "objek=teknisi#{$id}; hasil=ditolak; ket=Path dokumen tidak valid (terdeteksi traversal)",
                details: ['reason' => 'invalid_path_traversal'],
                request: $request
            );

            return $this->structuredStorageErrorResponse($request, 403, 'INVALID_PATH', 'Path dokumen tidak valid.');
        }

        $resolved = MediaStorage::resolvePrivateDiskWithStatus($relativePath);
        $resolvedDisk = $resolved['disk'];

        if ($resolvedDisk !== null && ! MediaStorage::isLocalDriver($resolvedDisk)) {
            try {
                return MediaStorage::streamPrivateFile(
                    $resolvedDisk,
                    $relativePath,
                    $request->boolean('download')
                );
            } catch (\Throwable $e) {
                $classified = MediaStorage::classifyStorageException($e, $resolvedDisk, $relativePath);
                Log::error('Gagal melakukan streaming dokumen verifikasi teknisi dari disk privat.', [
                    'teknisi_id' => $id,
                    'disk' => $resolvedDisk,
                    'path' => $relativePath,
                    'http_status' => $classified['status'],
                    'error_code' => $classified['code'],
                    'exception' => $e::class,
                    'message' => $e->getMessage(),
                ]);

                return $this->structuredStorageErrorResponse(
                    $request,
                    $classified['status'],
                    $classified['code'],
                    $classified['message']
                );
            }
        }

        $realFilePath = $this->resolveExistingPrivateFilePath($rawDocPath, function (string $reason) use ($request, $id): void {
            if ($reason === 'invalid_path_traversal') {
                $msg = 'Path dokumen tidak valid (terdeteksi traversal)';
                $abortMsg = 'Path dokumen tidak valid.';
            } else {
                $msg = 'Akses ditolak karena file dokumen berada di luar storage/app/private';
                $abortMsg = 'Akses ditolak: File berada di luar storage/app/private.';
            }

            AuditLogger::record(
                aktorTipe: $request->hasSession() && $request->session()->has('admin_id') ? 'admin' : 'guest',
                aktorId: $request->hasSession() && $request->session()->has('admin_id') ? (int) $request->session()->get('admin_id') : null,
                aksi: 'akses_dokumen_ditolak',
                eventType: AuditLogger::EVENT_UNAUTHORIZED_ACTION,
                objectType: 'teknisi',
                objectId: $id,
                result: AuditLogger::RESULT_DENIED,
                statusCode: 403,
                keterangan: "objek=teknisi#{$id}; hasil=ditolak; ket={$msg}",
                details: ['reason' => $reason],
                request: $request
            );
            abort(403, $abortMsg);
        });

        if ($realFilePath === null) {
            if ($resolved['error'] !== null) {
                $err = $resolved['error'];
                Log::warning('Dokumen verifikasi teknisi gagal diakses dari disk privat.', [
                    'teknisi_id' => $id,
                    'disk' => $err['disk'],
                    'path' => $relativePath,
                    'http_status' => $err['status'],
                    'error_code' => $err['code'],
                    'detail' => $err['detail'],
                ]);

                return $this->structuredStorageErrorResponse($request, $err['status'], $err['code'], $err['message']);
            }

            Log::info('File dokumen verifikasi teknisi tidak ditemukan di disk privat maupun lokal.', [
                'teknisi_id' => $id,
                'path' => $relativePath,
                'candidate_disks' => MediaStorage::privateDiskCandidates(),
            ]);

            return $this->structuredStorageErrorResponse(
                $request,
                404,
                'STORAGE_FILE_NOT_FOUND',
                'File dokumen verifikasi tidak ditemukan di storage privat.'
            );
        }

        if ($request->boolean('download')) {
            return response()->download($realFilePath, basename($realFilePath));
        }

        return response()->file($realFilePath);
    }

    private function structuredStorageErrorResponse(Request $request, int $status, string $code, string $message): Response
    {
        if ($request->expectsJson() || $request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'code' => $code,
                'message' => $message,
            ], $status);
        }

        abort($status, $message);
    }

    /**
     * Mencari path absolut file di storage/app/private dan memvalidasi keamanannya.
     * Mengembalikan null jika file tidak ditemukan (tanpa melempar exception 500).
     */
    private function resolveExistingPrivateFilePath(string $rawDocPath, ?callable $onSecurityViolation = null): ?string
    {
        $relativePath = self::normalizePrivateVerifikasiPath($rawDocPath);
        if (str_contains($relativePath, '..')) {
            if ($onSecurityViolation !== null) {
                $onSecurityViolation('invalid_path_traversal');
            }

            return null;
        }

        $privateBaseDir = storage_path('app/private');
        $verifikasiDir = $privateBaseDir . DIRECTORY_SEPARATOR . 'verifikasi';
        if (! is_dir($verifikasiDir)) {
            @mkdir($verifikasiDir, 0755, true);
        }

        $candidatePath = $privateBaseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

        // Jika file lama masih berada di lokasi lama, salin ke storage/app/private/verifikasi
        if (! is_file($candidatePath)) {
            $legacyCandidates = [
                storage_path('app/' . $relativePath),
                public_path($rawDocPath),
                public_path('uploads/verifikasi/' . basename($relativePath)),
                public_path('upload/verifikasi/' . basename($relativePath)),
            ];
            foreach ($legacyCandidates as $legacyFile) {
                if (is_file($legacyFile)) {
                    $parentDir = dirname($candidatePath);
                    if (! is_dir($parentDir)) {
                        @mkdir($parentDir, 0755, true);
                    }
                    @copy($legacyFile, $candidatePath);
                    break;
                }
            }
        }

        $privateRoot = realpath($privateBaseDir);
        $realFilePath = realpath($candidatePath);

        if ($privateRoot === false || $realFilePath === false || ! is_file($realFilePath)) {
            return null;
        }

        $normalizedRoot = rtrim(str_replace('\\', '/', $privateRoot), '/') . '/';
        $normalizedFile = str_replace('\\', '/', $realFilePath);

        if (! str_starts_with($normalizedFile, $normalizedRoot)) {
            if ($onSecurityViolation !== null) {
                $onSecurityViolation('outside_private_storage');
            }

            return null;
        }

        return $realFilePath;
    }

    /**
     * Menyusun metadata 3 berkas verifikasi teknisi (foto kamera depan, KTP, sertifikat) dengan fallback data lama.
     *
     * @param  array<int, string>  $dokumenList
     * @return array{
     *     foto_kamera_depan: array{path: ?string, exists: bool, is_pdf: bool},
     *     ktp: array{path: ?string, exists: bool, is_pdf: bool},
     *     sertifikat: array{path: ?string, exists: bool, is_pdf: bool}
     * }
     */
    private function resolveTeknisiVerifikasiBerkas(object $teknisi, array $dokumenList): array
    {
        $jsonData = $this->readTeknisiJsonData((int) $teknisi->id);

        $fotoKameraDepanPath = $this->firstNonEmptyString([
            $teknisi->foto_kamera_depan ?? null,
            $jsonData['foto_kamera_depan'] ?? null,
        ]);

        $ktpPath = $this->firstNonEmptyString([
            $teknisi->dokumen_ktp ?? null,
            $teknisi->dokumen_verifikasi ?? null,
            $jsonData['dokumen_ktp'] ?? null,
            $jsonData['dokumen_verifikasi'] ?? null,
            $dokumenList[0] ?? null,
        ]);

        $sertifikatPath = $this->firstNonEmptyString([
            $teknisi->dokumen_sertifikat ?? null,
            $jsonData['dokumen_sertifikat'] ?? null,
            $jsonData['dokumen_pendukung'] ?? null,
            $dokumenList[1] ?? null,
        ]);

        $buildMeta = function (?string $path): array {
            if ($path === null) {
                return ['path' => null, 'exists' => false, 'is_pdf' => false];
            }

            $relativePath = self::normalizePrivateVerifikasiPath($path);
            $exists = ! str_contains($relativePath, '..')
                && (MediaStorage::resolvePrivateDiskFor($relativePath) !== null
                    || $this->resolveExistingPrivateFilePath($path) !== null);
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

            return [
                'path' => $path,
                'exists' => $exists,
                'is_pdf' => $ext === 'pdf',
            ];
        };

        return [
            'foto_kamera_depan' => $buildMeta($fotoKameraDepanPath),
            'ktp' => $buildMeta($ktpPath),
            'sertifikat' => $buildMeta($sertifikatPath),
        ];
    }

    /**
     * @param  array<int, mixed>  $candidates
     */
    private function firstNonEmptyString(array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return trim($candidate);
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function readTeknisiJsonData(int $id): array
    {
        $jsonRelativePath = "dokumen_teknisi_{$id}.json";
        $resolvedDisk = MediaStorage::resolvePrivateDiskFor($jsonRelativePath);
        if ($resolvedDisk !== null) {
            try {
                $raw = Storage::disk($resolvedDisk)->get($jsonRelativePath);
                if (is_string($raw)) {
                    $decoded = @json_decode($raw, true);
                    if (is_array($decoded)) {
                        return $decoded;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Gagal membaca metadata JSON dokumen teknisi dari disk privat.', [
                    'teknisi_id' => $id,
                    'disk' => $resolvedDisk,
                    'path' => $jsonRelativePath,
                    'exception' => $e::class,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $jsonCandidates = [
            storage_path("app/private/dokumen_teknisi_{$id}.json"),
            storage_path("app/dokumen_teknisi_{$id}.json"),
        ];

        foreach ($jsonCandidates as $jsonDocFile) {
            if (is_file($jsonDocFile)) {
                $decoded = @json_decode((string) @file_get_contents($jsonDocFile), true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        return [];
    }

    /**
     * Normalisasi path dokumen agar relatif terhadap storage/app/private (misal: verifikasi/nama_file.jpg).
     */
    public static function normalizePrivateVerifikasiPath(string $rawPath): string
    {
        $clean = ltrim(str_replace('\\', '/', trim($rawPath)), '/');

        $prefixes = [
            'storage/app/private/',
            'app/private/',
            'private/',
            'public/uploads/',
            'public/upload/',
            'uploads/',
            'upload/',
            'storage/',
        ];

        foreach ($prefixes as $prefix) {
            if (str_starts_with($clean, $prefix)) {
                $clean = substr($clean, strlen($prefix));
                break;
            }
        }

        if (! str_contains($clean, '/')) {
            $clean = 'verifikasi/' . $clean;
        }

        return $clean;
    }

    /**
     * Mengumpulkan daftar path dokumen teknisi dari kolom DB, JSON pendamping, dan activity_log.
     *
     * @param iterable<int, object> $riwayatLog
     * @return array<int, string>
     */
    private function resolveTeknisiDokumenList(int $id, ?string $rawPrimaryCol, iterable $riwayatLog = []): array
    {
        $dokumenList = [];
        $seenBasenames = [];

        $addCandidate = static function (string $path) use (&$dokumenList, &$seenBasenames): void {
            $trimmed = trim($path);
            if ($trimmed === '') {
                return;
            }
            $normalized = self::normalizePrivateVerifikasiPath($trimmed);
            $base = basename($normalized);
            if (! in_array($normalized, $dokumenList, true) && ! isset($seenBasenames[$base])) {
                $dokumenList[] = $normalized;
                $seenBasenames[$base] = true;
            }
        };

        if (! empty($rawPrimaryCol)) {
            $rawPrimary = trim($rawPrimaryCol);
            if (str_starts_with($rawPrimary, '[')) {
                $decoded = json_decode($rawPrimary, true);
                if (is_array($decoded)) {
                    foreach ($decoded as $item) {
                        if (is_string($item)) {
                            $addCandidate($item);
                        }
                    }
                }
            } elseif (str_contains($rawPrimary, '|')) {
                foreach (explode('|', $rawPrimary) as $part) {
                    $addCandidate($part);
                }
            } else {
                $addCandidate($rawPrimary);
            }
        }

        $jsonContent = $this->readTeknisiJsonData($id);
        if ($jsonContent !== []) {
            if (! empty($jsonContent['dokumen_verifikasi']) && is_string($jsonContent['dokumen_verifikasi'])) {
                $addCandidate($jsonContent['dokumen_verifikasi']);
            }
            if (! empty($jsonContent['dokumen_pendukung']) && is_string($jsonContent['dokumen_pendukung'])) {
                $addCandidate($jsonContent['dokumen_pendukung']);
            }
            if (! empty($jsonContent['dokumen_list']) && is_array($jsonContent['dokumen_list'])) {
                foreach ($jsonContent['dokumen_list'] as $d) {
                    if (is_string($d)) {
                        $addCandidate($d);
                    }
                }
            }
        }

        foreach ($riwayatLog as $logItem) {
            $ket = (string) ($logItem->keterangan ?? '');
            if (preg_match('/dokumen_verifikasi=([^;\s]+)/', $ket, $m1)) {
                $addCandidate($m1[1]);
            }
            if (preg_match('/dokumen_pendukung=([^;\s]+)/', $ket, $m2)) {
                $addCandidate($m2[1]);
            }
        }

        return $dokumenList;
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

        DB::transaction(function () use ($id, $teknisi, $statusBaru, $statusLama, $catatan, $catatanTrimmed, $adminId, $request): void {
            DB::table('teknisi')
                ->where('id', $id)
                ->update([
                    'status_verifikasi' => $statusBaru,
                ]);

            AuditLogger::record(
                aktorTipe: 'admin',
                aktorId: $adminId,
                aksi: $statusBaru === 'disetujui'
                    ? 'verifikasi_teknisi_disetujui'
                    : 'verifikasi_teknisi_ditolak',
                eventType: AuditLogger::EVENT_DATA_UPDATE,
                objectType: 'teknisi',
                objectId: $id,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 200,
                keterangan: "objek=teknisi#{$id}; hasil=berhasil; ket=Status verifikasi teknisi {$teknisi->nama} ({$teknisi->no_telepon}) diubah dari {$statusLama} menjadi {$statusBaru}{$catatan}",
                details: [
                    'nama_teknisi' => $teknisi->nama,
                    'no_telepon' => $teknisi->no_telepon,
                    'status_verifikasi_from' => $statusLama,
                    'status_verifikasi_to' => $statusBaru,
                    'catatan' => $catatanTrimmed !== '' ? $catatanTrimmed : null,
                ],
                request: $request
            );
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

        $adminId = (int) $request->session()->get('admin_id', 1);

        if ($teknisi->status_verifikasi !== 'disetujui') {
            AuditLogger::record(
                aktorTipe: 'admin',
                aktorId: $adminId,
                aksi: 'toggle_akun_teknisi_ditolak',
                eventType: AuditLogger::EVENT_UNAUTHORIZED_ACTION,
                objectType: 'teknisi',
                objectId: $id,
                result: AuditLogger::RESULT_DENIED,
                statusCode: 403,
                keterangan: "objek=teknisi#{$id}; hasil=ditolak; ket=Perubahan status akun teknisi {$teknisi->nama} ditolak karena status_verifikasi masih {$teknisi->status_verifikasi}",
                details: [
                    'nama_teknisi' => $teknisi->nama,
                    'status_verifikasi' => $teknisi->status_verifikasi,
                    'status_ketersediaan' => $teknisi->status_ketersediaan,
                    'reason' => 'unverified_technician_account',
                ],
                request: $request
            );

            return redirect()
                ->route('admin.teknisi.index')
                ->with('error', "Status akun teknisi {$teknisi->nama} belum dapat diubah karena belum disetujui pada tahap verifikasi.");
        }

        $statusKetersediaanLama = (string) ($teknisi->status_ketersediaan ?? 'offline');
        $willActivate = $statusKetersediaanLama === 'nonaktif';
        $statusKetersediaanBaru = $willActivate ? 'offline' : 'nonaktif';

        DB::transaction(function () use ($id, $teknisi, $willActivate, $statusKetersediaanLama, $statusKetersediaanBaru, $adminId, $request): void {
            // Hanya perbarui status_ketersediaan ('nonaktif' <-> 'offline'), pertahankan status_verifikasi
            DB::table('teknisi')
                ->where('id', $id)
                ->update([
                    'status_ketersediaan' => $statusKetersediaanBaru,
                ]);

            $aksi = $willActivate ? 'aktifkan_akun_teknisi' : 'nonaktifkan_akun_teknisi';
            $ketStatus = $willActivate
                ? "diaktifkan kembali (status_ketersediaan: {$statusKetersediaanLama} -> {$statusKetersediaanBaru}, status_verifikasi tetap {$teknisi->status_verifikasi})"
                : "dinonaktifkan (status_ketersediaan: {$statusKetersediaanLama} -> {$statusKetersediaanBaru}, status_verifikasi tetap {$teknisi->status_verifikasi})";

            AuditLogger::record(
                aktorTipe: 'admin',
                aktorId: $adminId,
                aksi: $aksi,
                eventType: AuditLogger::EVENT_DATA_UPDATE,
                objectType: 'teknisi',
                objectId: $id,
                result: AuditLogger::RESULT_SUCCESS,
                statusCode: 200,
                keterangan: "objek=teknisi#{$id}; hasil=berhasil; ket=Akun teknisi {$teknisi->nama} ({$teknisi->no_telepon}) {$ketStatus}",
                details: [
                    'nama_teknisi' => $teknisi->nama,
                    'no_telepon' => $teknisi->no_telepon,
                    'status_ketersediaan_from' => $statusKetersediaanLama,
                    'status_ketersediaan_to' => $statusKetersediaanBaru,
                    'status_verifikasi' => $teknisi->status_verifikasi,
                ],
                request: $request
            );
        });

        $label = $willActivate ? 'diaktifkan kembali (Offline)' : 'dinonaktifkan (Nonaktif)';

        if ($request->input('redirect_to') === 'show') {
            return redirect()
                ->route('admin.teknisi.show', $id)
                ->with('success', "Akun teknisi {$teknisi->nama} berhasil {$label}.");
        }

        return redirect()
            ->route('admin.teknisi.index')
            ->with('success', "Akun teknisi {$teknisi->nama} berhasil {$label}.");
    }
}
