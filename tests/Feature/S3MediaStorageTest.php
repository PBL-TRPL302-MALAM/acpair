<?php

namespace Tests\Feature;

use App\Support\MediaStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class S3MediaStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_disk_resolution_switches_to_s3_when_filesystem_disk_is_s3(): void
    {
        Config::set('filesystems.default', 's3');
        Config::set('filesystems.public_disk', 's3');
        Config::set('filesystems.private_disk', 's3');

        $this->assertSame('s3', MediaStorage::publicDisk());
        $this->assertSame('s3', MediaStorage::privateDisk());
        $this->assertFalse(MediaStorage::isLocalDriver('s3'));
        $this->assertTrue(MediaStorage::isLocalDriver('local'));
        $this->assertTrue(MediaStorage::isLocalDriver('public'));
    }

    public function test_qris_and_temuan_store_on_s3_public_disk_without_swallowing_failures(): void
    {
        Storage::fake('s3');
        Config::set('filesystems.default', 's3');
        Config::set('filesystems.public_disk', 's3');
        Config::set('filesystems.private_disk', 's3');

        $file = UploadedFile::fake()->image('temuan.jpg', 300, 300);
        $path = MediaStorage::storePublicFile($file, 'temuan_tambahan');

        $this->assertStringStartsWith('temuan_tambahan/', $path);
        Storage::disk('s3')->assertExists($path);

        Storage::shouldReceive('disk')
            ->with('s3')
            ->andReturn(new class {
                public function put(): bool
                {
                    return false;
                }
            });

        $this->expectException(RuntimeException::class);
        MediaStorage::putPrivateContents('verifikasi/fail.jpg', 'bytes');
    }

    public function test_admin_can_stream_private_bukti_pembayaran_from_s3_disk(): void
    {
        Storage::fake('s3');
        Config::set('filesystems.default', 's3');
        Config::set('filesystems.public_disk', 's3');
        Config::set('filesystems.private_disk', 's3');

        $adminId = DB::table('admin')->insertGetId([
            'username' => 'admin_s3',
            'password_hash' => Hash::make('Secret123!'),
            'nama' => 'Admin S3',
        ]);

        $image = UploadedFile::fake()->image('bukti.png', 200, 200);
        $storedPath = MediaStorage::storePrivateFile($image, 'bukti_pembayaran', 'bukti_s3.png');
        Storage::disk('s3')->assertExists($storedPath);

        $pelangganId = DB::table('pelanggan')->insertGetId([
            'no_telepon' => '081234560001',
            'nama' => 'Pelanggan S3',
            'pin_hash' => Hash::make('123456'),
        ]);

        $layananId = DB::table('layanan')->insertGetId([
            'nama_layanan' => 'Cuci AC',
            'harga' => 75000,
        ]);

        $orderId = DB::table('orders')->insertGetId([
            'pelanggan_id' => $pelangganId,
            'layanan_id' => $layananId,
            'alamat_servis' => 'Jl. Batam Center',
            'status' => 'selesai',
            'biaya_utama' => 75000,
            'biaya_final' => 75000,
        ]);

        $pembayaranId = DB::table('pembayaran')->insertGetId([
            'order_id' => $orderId,
            'jenis' => 'utama',
            'jumlah' => 75000,
            'metode' => 'qris',
            'status' => 'settlement',
            'bukti_pembayaran' => $storedPath,
        ]);

        $this->get("/admin/transaksi/{$pembayaranId}/bukti")
            ->assertRedirect(route('admin.login'));

        $this->withSession([
            'admin_id' => $adminId,
            'admin_nama' => 'Admin S3',
            'admin_username' => 'admin_s3',
        ])
            ->get("/admin/transaksi/{$pembayaranId}/bukti")
            ->assertOk();
    }

    public function test_qris_image_streams_from_s3_via_admin_and_api_proxy_routes(): void
    {
        Storage::fake('s3');
        Config::set('filesystems.default', 's3');
        Config::set('filesystems.public_disk', 's3');
        Config::set('filesystems.private_disk', 's3');

        $adminId = DB::table('admin')->insertGetId([
            'username' => 'admin_qris_s3',
            'password_hash' => Hash::make('Secret123!'),
            'nama' => 'Admin QRIS S3',
        ]);

        $session = [
            'admin_id' => $adminId,
            'admin_nama' => 'Admin QRIS S3',
            'admin_username' => 'admin_qris_s3',
        ];

        $qrisImage = UploadedFile::fake()->image('qris_s3.png', 300, 300);
        $this->withSession($session)
            ->post('/admin/pengaturan-qris', [
                'qris_image' => $qrisImage,
                'qris_merchant_name' => 'AcPair S3',
            ])
            ->assertRedirect(route('admin.qris.index'));

        $this->get('/admin/pengaturan-qris/gambar')
            ->assertRedirect(route('admin.login'));

        $this->withSession($session)
            ->get('/admin/pengaturan-qris/gambar')
            ->assertOk();

        $this->withSession($session)
            ->get('/admin/pengaturan-qris')
            ->assertOk()
            ->assertSee('/admin/pengaturan-qris/gambar');

        $apiRes = $this->getJson('https://api.acpair.test/api/settings/qris');
        $apiRes->assertOk();
        $this->assertStringStartsWith('https://api.acpair.test/api/settings/qris/image?v=', $apiRes->json('qris_url'));

        $this->get('/api/settings/qris/image')->assertOk();
    }
}
