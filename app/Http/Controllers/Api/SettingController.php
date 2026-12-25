<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\MediaStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class SettingController extends Controller
{
    /**
     * Mengembalikan konfigurasi QRIS dinamis untuk aplikasi Flutter pelanggan & teknisi.
     */
    public function qris(Request $request): JsonResponse
    {
        $imageSetting = Setting::query()
            ->where('key', Setting::KEY_QRIS_IMAGE_PATH)
            ->first();
        $merchantSetting = Setting::query()
            ->where('key', Setting::KEY_QRIS_MERCHANT_NAME)
            ->first();

        $relativePath = $this->normalizePublicPath($imageSetting?->value);
        $resolvedDisk = $relativePath !== null ? MediaStorage::resolvePublicDiskFor($relativePath) : null;

        $latestUpdatedAt = collect([$imageSetting?->updated_at, $merchantSetting?->updated_at])
            ->filter()
            ->sortByDesc(fn ($dt) => $dt->getTimestamp())
            ->first();

        $updatedAt = $latestUpdatedAt?->toIso8601String();
        $version = $latestUpdatedAt ? $latestUpdatedAt->getTimestamp() : time();

        $qrisUrl = null;
        if ($resolvedDisk !== null) {
            $qrisUrl = MediaStorage::isLocalDriver($resolvedDisk)
                ? MediaStorage::publicUrl($relativePath, $request, true, $resolvedDisk)
                : $this->buildHttpsApiQrisImageUrl($request, $version);
        }

        $merchantName = $merchantSetting?->value;
        $merchantName = ($merchantName !== null && trim($merchantName) !== '')
            ? trim($merchantName)
            : null;

        $payload = [
            'qris_url' => $qrisUrl,
            'merchant_name' => $merchantName,
            'updated_at' => $updatedAt,
        ];

        return response()->json([
            'success' => true,
            ...$payload,
            'data' => $payload,
        ]);
    }

    public function qrisImage(): Response
    {
        $relativePath = $this->normalizePublicPath(
            Setting::getValue(Setting::KEY_QRIS_IMAGE_PATH)
        );
        $resolvedDisk = $relativePath !== null ? MediaStorage::resolvePublicDiskFor($relativePath) : null;

        if ($relativePath === null || $resolvedDisk === null) {
            abort(404, 'Gambar QRIS belum tersedia.');
        }

        $mimeType = Storage::disk($resolvedDisk)->mimeType($relativePath) ?: 'image/png';
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (! in_array(strtolower((string) $mimeType), $allowedMimes, true)) {
            abort(404, 'Format gambar QRIS tidak valid.');
        }

        return Storage::disk($resolvedDisk)->response($relativePath, basename($relativePath), [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'public, max-age=300, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function normalizePublicPath(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $clean = trim(str_replace('\\', '/', $path));
        $clean = ltrim($clean, '/');

        if (str_starts_with($clean, 'acpair/api/')) {
            $clean = substr($clean, strlen('acpair/api/'));
        }
        if (str_starts_with($clean, 'storage/')) {
            $clean = substr($clean, strlen('storage/'));
        }

        if ($clean === '' || str_contains($clean, '..')) {
            return null;
        }

        return $clean;
    }

    private function buildHttpsApiQrisImageUrl(Request $request, int $version): string
    {
        $host = $request->getHttpHost();
        if ($host === '') {
            $appUrl = (string) config('app.url', 'https://localhost');
            $parsedHost = (string) parse_url($appUrl, PHP_URL_HOST);
            $parsedPort = parse_url($appUrl, PHP_URL_PORT);
            $host = $parsedHost !== '' ? $parsedHost : 'localhost';
            if ($parsedPort !== null && ! in_array((int) $parsedPort, [80, 443], true)) {
                $host .= ':' . $parsedPort;
            }
        }

        return 'https://' . $host . '/api/settings/qris/image?v=' . $version;
    }

    private function buildHttpsStorageUrl(Request $request, string $relativePath): string
    {
        $host = $request->getHttpHost();
        if ($host === '') {
            $appUrl = (string) config('app.url', 'https://localhost');
            $parsedHost = (string) parse_url($appUrl, PHP_URL_HOST);
            $parsedPort = parse_url($appUrl, PHP_URL_PORT);
            $host = $parsedHost !== '' ? $parsedHost : 'localhost';
            if ($parsedPort !== null && ! in_array((int) $parsedPort, [80, 443], true)) {
                $host .= ':' . $parsedPort;
            }
        }

        return 'https://' . $host . '/storage/' . ltrim($relativePath, '/');
    }
}
