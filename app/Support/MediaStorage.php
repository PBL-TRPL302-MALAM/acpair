<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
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

    /**
     * Urutan kandidat disk privat:
     * 1. Disk privat utama (sama dengan saat upload registrasi teknisi)
     * 2. Disk default aplikasi (jika berbeda dengan disk privat)
     * 3. Disk 'local' (fallback penyimpanan privat lokal)
     *
     * @return array<int, string>
     */
    public static function privateDiskCandidates(): array
    {
        $candidates = [
            self::privateDisk(),
            (string) config('filesystems.default', 'local'),
            'local',
        ];

        $unique = [];
        foreach ($candidates as $disk) {
            $disk = trim($disk);
            if ($disk === '' || in_array($disk, $unique, true)) {
                continue;
            }
            if (! is_array(config("filesystems.disks.{$disk}"))) {
                continue;
            }
            $unique[] = $disk;
        }

        return $unique;
    }

    public static function resolvePrivateDiskFor(string $relativePath): ?string
    {
        return self::resolvePrivateDiskWithStatus($relativePath)['disk'];
    }

    /**
     * Mencari disk privat yang menyimpan file tertentu beserta status error jika terjadi kegagalan disk/S3.
     *
     * @return array{disk: ?string, error: ?array{status: int, code: string, message: string, disk: string, detail: string}}
     */
    public static function resolvePrivateDiskWithStatus(string $relativePath): array
    {
        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        if ($clean === '' || str_contains($clean, '..')) {
            return ['disk' => null, 'error' => null];
        }

        $lastError = null;
        foreach (self::privateDiskCandidates() as $disk) {
            try {
                if (Storage::disk($disk)->exists($clean)) {
                    return ['disk' => $disk, 'error' => null];
                }
            } catch (\Throwable $e) {
                $classified = self::classifyStorageException($e, $disk, $clean);
                Log::error('Gagal memeriksa keberadaan file di disk privat.', [
                    'disk' => $disk,
                    'driver' => config("filesystems.disks.{$disk}.driver"),
                    'path' => $clean,
                    'http_status' => $classified['status'],
                    'error_code' => $classified['code'],
                    'exception' => $e::class,
                    'message' => $e->getMessage(),
                ]);
                $lastError ??= $classified;
            }
        }

        return ['disk' => null, 'error' => $lastError];
    }

    /**
     * Mengklasifikasikan exception disk/S3 menjadi status HTTP 404, 403, atau 502.
     *
     * @return array{status: int, code: string, message: string, disk: string, detail: string}
     */
    public static function classifyStorageException(\Throwable $e, string $disk, string $path = ''): array
    {
        $statusCode = null;
        $awsCode = '';
        $messages = [];

        $cur = $e;
        $depth = 0;
        while ($cur !== null && $depth < 6) {
            $messages[] = $cur->getMessage();
            if (method_exists($cur, 'getStatusCode')) {
                $code = $cur->getStatusCode();
                if (is_int($code) && $code >= 400) {
                    $statusCode ??= $code;
                }
            }
            if (method_exists($cur, 'getAwsErrorCode')) {
                $errCode = (string) $cur->getAwsErrorCode();
                if ($errCode !== '') {
                    $awsCode = $errCode;
                }
            }
            $cur = $cur->getPrevious();
            $depth++;
        }

        $combined = strtolower(implode(' | ', $messages) . ' ' . $awsCode);

        if (
            $statusCode === 404
            || str_contains($combined, 'nosuchkey')
            || str_contains($combined, 'notfound')
            || str_contains($combined, '404 not found')
            || str_contains($combined, 'file not found')
        ) {
            return [
                'status' => 404,
                'code' => 'STORAGE_FILE_NOT_FOUND',
                'message' => 'File dokumen verifikasi tidak ditemukan di object storage.',
                'disk' => $disk,
                'detail' => $e->getMessage(),
            ];
        }

        if (
            $statusCode === 401
            || $statusCode === 403
            || str_contains($combined, 'accessdenied')
            || str_contains($combined, 'forbidden')
            || str_contains($combined, 'invalidaccesskeyid')
            || str_contains($combined, 'signaturedoesnotmatch')
        ) {
            return [
                'status' => 403,
                'code' => 'STORAGE_ACCESS_DENIED',
                'message' => 'Akses ke object storage ditolak saat membaca dokumen verifikasi.',
                'disk' => $disk,
                'detail' => $e->getMessage(),
            ];
        }

        return [
            'status' => 502,
            'code' => 'STORAGE_BAD_GATEWAY',
            'message' => 'Terjadi gangguan koneksi atau layanan saat mengakses object storage.',
            'disk' => $disk,
            'detail' => $e->getMessage(),
        ];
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
