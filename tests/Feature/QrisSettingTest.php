<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QrisSettingTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminAndSession(): array
    {
        $adminId = DB::table('admin')->insertGetId([
            'username' => 'admin_qris',
            'password_hash' => Hash::make('Secret123!'),
            'nama' => 'Admin QRIS',
        ]);

        return [
            'admin_id' => $adminId,
            'admin_nama' => 'Admin QRIS',
            'admin_username' => 'admin_qris',
        ];
    }

    public function test_guest_cannot_access_admin_qris_pages(): void
    {
        $this->get('/admin/pengaturan-qris')
            ->assertRedirect(route('admin.login'));

        $this->post('/admin/pengaturan-qris', [])
            ->assertRedirect(route('admin.login'));

        $this->delete('/admin/pengaturan-qris')
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_qris_settings_page(): void
    {
        $session = $this->createAdminAndSession();

        $this->withSession($session)
            ->get('/admin/pengaturan-qris')
            ->assertOk()
            ->assertSee('Pengaturan QRIS Dinamis');
    }

    public function test_admin_qris_upload_validates_image_mime_and_size(): void
    {
        Storage::fake('public');
        $session = $this->createAdminAndSession();

        $pdf = UploadedFile::fake()->create('qris.pdf', 100, 'application/pdf');
        $this->withSession($session)
            ->post('/admin/pengaturan-qris', [
                'qris_image' => $pdf,
            ])
            ->assertSessionHasErrors(['qris_image']);

        $oversized = UploadedFile::fake()->image('qris_large.png')->size(2500);
        $this->withSession($session)
            ->post('/admin/pengaturan-qris', [
                'qris_image' => $oversized,
            ])
            ->assertSessionHasErrors(['qris_image']);
    }

    public function test_admin_can_upload_replace_and_delete_qris_image(): void
    {
        Storage::fake('public');
        $session = $this->createAdminAndSession();

        // 1. Upload pertama
        $firstImage = UploadedFile::fake()->image('qris1.png', 400, 400);
        $this->withSession($session)
            ->post('/admin/pengaturan-qris', [
                'qris_image' => $firstImage,
                'qris_merchant_name' => 'AcPair Official',
            ])
            ->assertRedirect(route('admin.qris.index'))
            ->assertSessionHas('success');

        $firstPath = Setting::getValue(Setting::KEY_QRIS_IMAGE_PATH);
        $this->assertNotNull($firstPath);
        $this->assertStringStartsWith('qris/', $firstPath);
        Storage::disk('public')->assertExists($firstPath);
        $this->assertSame('AcPair Official', Setting::getValue(Setting::KEY_QRIS_MERCHANT_NAME));

        // 2. Ganti dengan gambar baru -> file lama harus terhapus
        $secondImage = UploadedFile::fake()->image('qris2.webp', 400, 400);
        $this->withSession($session)
            ->post('/admin/pengaturan-qris', [
                'qris_image' => $secondImage,
                'qris_merchant_name' => 'AcPair Batam',
            ])
            ->assertRedirect(route('admin.qris.index'))
            ->assertSessionHas('success');

        $secondPath = Setting::getValue(Setting::KEY_QRIS_IMAGE_PATH);
        $this->assertNotNull($secondPath);
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);
        $this->assertSame('AcPair Batam', Setting::getValue(Setting::KEY_QRIS_MERCHANT_NAME));

        // 3. Hapus gambar QRIS
        $this->withSession($session)
            ->delete('/admin/pengaturan-qris')
            ->assertRedirect(route('admin.qris.index'))
            ->assertSessionHas('success');

        Storage::disk('public')->assertMissing($secondPath);
        $this->assertNull(Setting::getValue(Setting::KEY_QRIS_IMAGE_PATH));
    }

    public function test_api_settings_qris_returns_null_when_not_uploaded(): void
    {
        Storage::fake('public');

        $response = $this->getJson('/api/settings/qris');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'qris_url' => null,
                'merchant_name' => null,
                'updated_at' => null,
            ]);
    }

    public function test_api_settings_qris_returns_https_url_without_http_or_acpair_api_prefix(): void
    {
        Storage::fake('public');
        $session = $this->createAdminAndSession();

        $image = UploadedFile::fake()->image('qris.jpg', 500, 500);
        $this->withSession($session)
            ->post('/admin/pengaturan-qris', [
                'qris_image' => $image,
                'qris_merchant_name' => 'AcPair Service',
            ])
            ->assertRedirect(route('admin.qris.index'));

        $response = $this->getJson('http://api.acpair.test/api/settings/qris');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('merchant_name', 'AcPair Service');

        $qrisUrl = $response->json('qris_url');
        $updatedAt = $response->json('updated_at');

        $this->assertNotNull($qrisUrl);
        $this->assertNotNull($updatedAt);
        $this->assertStringStartsWith('https://api.acpair.test/storage/qris/', $qrisUrl);
        $this->assertStringNotContainsString('http://', $qrisUrl);
        $this->assertStringNotContainsString('/acpair/api', $qrisUrl);
    }
}
