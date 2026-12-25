<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\AuditLogger;
use App\Support\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class QrisSettingController extends Controller
{
    public function index(Request $request): View
    {
        $imageSetting = Setting::query()
            ->where('key', Setting::KEY_QRIS_IMAGE_PATH)
            ->first();
        $merchantSetting = Setting::query()
            ->where('key', Setting::KEY_QRIS_MERCHANT_NAME)
            ->first();

        $imagePath = $this->normalizePublicPath($imageSetting?->value);
        $resolvedDisk = $imagePath !== null ? MediaStorage::resolvePublicDiskFor($imagePath) : null;
        $hasQrisImage = $resolvedDisk !== null;

        $updatedAt = $imageSetting?->updated_at ?? $merchantSetting?->updated_at;
        $version = $updatedAt ? $updatedAt->timestamp : time();

        $qrisPreviewUrl = $hasQrisImage
            ? route('admin.qris.image', ['v' => $version])
            : null;

        return view('admin.qris.index', [
            'qrisPreviewUrl' => $qrisPreviewUrl,
            'hasQrisImage' => $hasQrisImage,
            'qrisImagePath' => $hasQrisImage ? $imagePath : null,
            'merchantName' => $merchantSetting?->value ?? '',
            'updatedAt' => $updatedAt,
        ]);
    }

    public function image(): Response
    {
        $imagePath = $this->normalizePublicPath(
            Setting::getValue(Setting::KEY_QRIS_IMAGE_PATH)
        );
        $resolvedDisk = $imagePath !== null ? MediaStorage::resolvePublicDiskFor($imagePath) : null;

        if ($imagePath === null || $resolvedDisk === null) {
            abort(404, 'Gambar QRIS belum tersedia.');
        }

        $mimeType = Storage::disk($resolvedDisk)->mimeType($imagePath) ?: 'image/png';
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (! in_array(strtolower((string) $mimeType), $allowedMimes, true)) {
            abort(404, 'Format gambar QRIS tidak valid.');
        }

        return Storage::disk($resolvedDisk)->response($imagePath, basename($imagePath), [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'private, max-age=300, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'qris_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'qris_merchant_name' => ['nullable', 'string', 'max:100'],
        ], [
            'qris_image.image' => 'File QRIS harus berupa gambar yang valid.',
            'qris_image.mimes' => 'Format gambar QRIS harus jpeg, png, jpg, atau webp.',
            'qris_image.max' => 'Ukuran gambar QRIS maksimal 2 MB (2048 KB).',
            'qris_merchant_name.max' => 'Nama merchant maksimal 100 karakter.',
        ]);

        $oldPath = $this->normalizePublicPath(
            Setting::getValue(Setting::KEY_QRIS_IMAGE_PATH)
        );
        $hasExistingImage = $oldPath !== null && MediaStorage::resolvePublicDiskFor($oldPath) !== null;

        if (! $request->hasFile('qris_image') && ! $hasExistingImage) {
            return back()
                ->withInput($request->only('qris_merchant_name'))
                ->withErrors([
                    'qris_image' => 'Silakan pilih file gambar QRIS untuk diunggah.',
                ]);
        }

        $uploadedNewImage = false;
        if ($request->hasFile('qris_image')) {
            $newPath = MediaStorage::storePublicFile($request->file('qris_image'), 'qris');
            $newPath = $this->normalizePublicPath($newPath) ?? $newPath;

            if ($oldPath !== null && $oldPath !== $newPath) {
                MediaStorage::deletePublic($oldPath);
            }

            Setting::setValue(Setting::KEY_QRIS_IMAGE_PATH, $newPath);
            $uploadedNewImage = true;
        }

        $merchantName = isset($validated['qris_merchant_name'])
            ? trim((string) $validated['qris_merchant_name'])
            : '';
        Setting::setValue(
            Setting::KEY_QRIS_MERCHANT_NAME,
            $merchantName !== '' ? $merchantName : null
        );

        $adminId = $request->session()->get('admin_id');
        AuditLogger::record(
            aktorTipe: 'admin',
            aktorId: $adminId ? (int) $adminId : null,
            aksi: $uploadedNewImage ? 'update_qris' : 'update_merchant_qris',
            eventType: AuditLogger::EVENT_DATA_UPDATE,
            objectType: 'settings',
            objectId: null,
            result: AuditLogger::RESULT_SUCCESS,
            statusCode: 200,
            keterangan: $uploadedNewImage
                ? 'objek=settings:qris; hasil=berhasil; ket=Admin memperbarui gambar dan pengaturan QRIS'
                : 'objek=settings:qris; hasil=berhasil; ket=Admin memperbarui nama merchant QRIS',
            details: [
                'uploaded_new_image' => $uploadedNewImage,
                'merchant_name' => $merchantName !== '' ? $merchantName : null,
            ],
            request: $request
        );

        return redirect()
            ->route('admin.qris.index')
            ->with('success', $uploadedNewImage
                ? 'Gambar QRIS berhasil disimpan dan diperbarui.'
                : 'Pengaturan merchant QRIS berhasil diperbarui.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $oldPath = $this->normalizePublicPath(
            Setting::getValue(Setting::KEY_QRIS_IMAGE_PATH)
        );

        if ($oldPath !== null) {
            MediaStorage::deletePublic($oldPath);
        }

        Setting::setValue(Setting::KEY_QRIS_IMAGE_PATH, null);

        $adminId = $request->session()->get('admin_id');
        AuditLogger::record(
            aktorTipe: 'admin',
            aktorId: $adminId ? (int) $adminId : null,
            aksi: 'hapus_qris',
            eventType: AuditLogger::EVENT_DATA_UPDATE,
            objectType: 'settings',
            objectId: null,
            result: AuditLogger::RESULT_SUCCESS,
            statusCode: 200,
            keterangan: 'objek=settings:qris; hasil=berhasil; ket=Admin menghapus gambar QRIS aktif',
            details: [
                'deleted_path' => $oldPath,
            ],
            request: $request
        );

        return redirect()
            ->route('admin.qris.index')
            ->with('success', 'Gambar QRIS berhasil dihapus.');
    }

    private function normalizePublicPath(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $clean = trim(str_replace('\\', '/', $path));
        $clean = ltrim($clean, '/');
        if (str_starts_with($clean, 'storage/')) {
            $clean = substr($clean, strlen('storage/'));
        }

        if ($clean === '' || str_contains($clean, '..')) {
            return null;
        }

        return $clean;
    }
}
