<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class MediaStorage
{
    public static function publicDisk(): string
    {
        $default = (string) config('filesystems.default', 'local');
        $fallback = $default === 's3' ? 's3' : 'public';

        return (string) config('filesystems.public_disk', $fallback);
    }

    public static function privateDisk(): string
    {
        $default = (string) config('filesystems.default', 'local');
        $fallback = $default === 's3' ? 's3' : 'local';

        return (string) config('filesystems.private_disk', $fallback);
    }

    public static function isLocalDriver(string $disk): bool
    {
        return config("filesystems.disks.{$disk}.driver") === 'local';
    }

    public static function storePublicFile(UploadedFile $file, string $directory, ?string $filename = null): string
    {
        $disk = self::publicDisk();
        $options = self::storageOptions($disk, 'public');

        $path = $filename !== null
            ? $file->storeAs($directory, $filename, $options)
            : $file->store($directory, $options);

        if (! is_string($path) || trim($path) === '') {
            throw new RuntimeException("Gagal menyimpan file publik ke disk '{$disk}'.");
        }

        return ltrim(str_replace('\\', '/', $path), '/');
    }

    public static function storePrivateFile(UploadedFile $file, string $directory, ?string $filename = null): string
    {
        $disk = self::privateDisk();
        $options = self::storageOptions($disk, 'private');

        $path = $filename !== null
            ? $file->storeAs($directory, $filename, $options)
            : $file->store($directory, $options);

        if (! is_string($path) || trim($path) === '') {
            throw new RuntimeException("Gagal menyimpan file privat ke disk '{$disk}'.");
        }

        return ltrim(str_replace('\\', '/', $path), '/');
    }

    public static function putPrivateContents(string $path, string $contents): void
    {
        $disk = self::privateDisk();
        $cleanPath = ltrim(str_replace('\\', '/', $path), '/');
        $options = self::storageOptions($disk, 'private');
        unset($options['disk']);

        $ok = Storage::disk($disk)->put($cleanPath, $contents, $options);
        if (! $ok) {
            throw new RuntimeException("Gagal menulis konten privat '{$cleanPath}' ke disk '{$disk}'.");
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function storageOptions(string $disk, string $visibility): array
    {
        $options = ['disk' => $disk];

        if (self::isLocalDriver($disk) || (bool) config("filesystems.disks.{$disk}.use_acl", false)) {
            $options['visibility'] = $visibility;
        }

        return $options;
    }

    public static function resolvePublicDiskFor(string $relativePath): ?string
    {
        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        if ($clean === '' || str_contains($clean, '..')) {
            return null;
        }

        $primary = self::publicDisk();
        if (Storage::disk($primary)->exists($clean)) {
            return $primary;
        }

        if ($primary !== 'public' && Storage::disk('public')->exists($clean)) {
            return 'public';
        }

        return null;
    }

    public static function resolvePrivateDiskFor(string $relativePath): ?string
    {
        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        if ($clean === '' || str_contains($clean, '..')) {
            return null;
        }

        $primary = self::privateDisk();
        if (Storage::disk($primary)->exists($clean)) {
            return $primary;
        }

        if ($primary !== 'local' && Storage::disk('local')->exists($clean)) {
            return 'local';
        }

        return null;
    }

    public static function deletePublic(string $relativePath): void
    {
        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        if ($clean === '' || str_contains($clean, '..')) {
            return;
        }

        $primary = self::publicDisk();
        if (Storage::disk($primary)->exists($clean)) {
            Storage::disk($primary)->delete($clean);
        }

        if ($primary !== 'public' && Storage::disk('public')->exists($clean)) {
            Storage::disk('public')->delete($clean);
        }
    }

    public static function publicUrl(?string $rawPath, ?Request $request = null, bool $forceHttps = false, ?string $diskOverride = null): ?string
    {
        if ($rawPath === null) {
            return null;
        }

        $trimmed = trim(str_replace('\\', '/', $rawPath));
        if ($trimmed === '' || str_contains($trimmed, '..')) {
            return null;
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $forceHttps && str_starts_with($trimmed, 'http://')
                ? 'https://' . substr($trimmed, strlen('http://'))
                : $trimmed;
        }

        $clean = ltrim($trimmed, '/');
        if (str_starts_with($clean, 'storage/')) {
            $clean = substr($clean, strlen('storage/'));
        }
        if ($clean === '') {
            return null;
        }

        $disk = $diskOverride ?? self::resolvePublicDiskFor($clean) ?? self::publicDisk();

        if (self::isLocalDriver($disk)) {
            if ($forceHttps && $request !== null) {
                return self::buildHttpsLocalStorageUrl($request, $clean);
            }

            return asset('storage/' . $clean);
        }

        $url = Storage::disk($disk)->url($clean);
        if ($forceHttps && str_starts_with($url, 'http://')) {
            return 'https://' . substr($url, strlen('http://'));
        }

        return $url;
    }

    public static function streamPrivateFile(
        string $disk,
        string $relativePath,
        bool $download = false,
        ?string $downloadName = null,
        array $headers = []
    ): Response {
        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        $defaultHeaders = [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ];
        $mergedHeaders = array_merge($defaultHeaders, $headers);
        $name = $downloadName ?: basename($clean);

        if ($download) {
            return Storage::disk($disk)->download($clean, $name, $mergedHeaders);
        }

        return Storage::disk($disk)->response($clean, $name, $mergedHeaders);
    }

    private static function buildHttpsLocalStorageUrl(Request $request, string $relativePath): string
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
