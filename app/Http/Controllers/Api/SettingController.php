<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\MediaStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

        $qrisUrl = $resolvedDisk !== null
            ? MediaStorage::publicUrl($relativePath, $request, true, $resolvedDisk)
            : null;

        $merchantName = $merchantSetting?->value;
        $merchantName = ($merchantName !== null && trim($merchantName) !== '')
            ? trim($merchantName)
            : null;

        $latestUpdatedAt = collect([$imageSetting?->updated_at, $merchantSetting?->updated_at])
            ->filter()
            ->sortByDesc(fn ($dt) => $dt->getTimestamp())
            ->first();

        $updatedAt = $latestUpdatedAt?->toIso8601String();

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
