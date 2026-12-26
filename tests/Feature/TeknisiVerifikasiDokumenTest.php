<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class TeknisiVerifikasiDokumenTest extends TestCase
{
    use RefreshDatabase;

    private array $createdFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        parent::tearDown();
    }

    public function test_register_teknisi_requires_foto_kamera_depan_and_ktp(): void
    {
        $response = $this->postJson('/api/auth/register/teknisi', [
            'nama' => 'Budi Teknisi',
            'no_telepon' => '081234567890',
            'pin' => '123456',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['foto_kamera_depan', 'dokumen_ktp']);
    }

    public function test_register_teknisi_rejects_non_image_for_foto_kamera_depan_and_ktp(): void
    {
        $pdf = UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf');

        $response = $this->post('/api/auth/register/teknisi', [
            'nama' => 'Budi Teknisi',
            'no_telepon' => '081234567891',
            'pin' => '123456',
            'foto_kamera_depan' => $pdf,
            'dokumen_ktp' => $pdf,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['foto_kamera_depan', 'dokumen_ktp']);
    }

    public function test_register_teknisi_succeeds_without_optional_sertifikat_and_stores_in_private_storage(): void
    {
        $selfie = UploadedFile::fake()->image('selfie.jpg', 400, 400);
        $ktp = UploadedFile::fake()->image('ktp.png', 600, 400);

        $response = $this->post('/api/auth/register/teknisi', [
            'nama' => 'Andi Teknisi',
            'no_telepon' => '081234567892',
            'pin' => '123456',
            'domisili_kota' => 'Batam',
            'kompetensi' => 'Cuci AC',
            'foto_kamera_depan' => $selfie,
            'dokumen_ktp' => $ktp,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(201)
            ->assertJsonPath('success', true);

        $teknisi = DB::table('teknisi')->where('no_telepon', '081234567892')->first();
        $this->assertNotNull($teknisi);
        $this->assertNotEmpty($teknisi->foto_kamera_depan);
        $this->assertNotEmpty($teknisi->dokumen_ktp);
        $this->assertNull($teknisi->dokumen_sertifikat);

        $selfieAbs = storage_path('app/private/' . $teknisi->foto_kamera_depan);
        $ktpAbs = storage_path('app/private/' . $teknisi->dokumen_ktp);
        $this->createdFiles[] = $selfieAbs;
        $this->createdFiles[] = $ktpAbs;
        $this->createdFiles[] = storage_path("app/private/dokumen_teknisi_{$teknisi->id}.json");

        $this->assertFileExists($selfieAbs);
        $this->assertFileExists($ktpAbs);
        $this->assertFileDoesNotExist(public_path('storage/' . $teknisi->foto_kamera_depan));
    }

    public function test_register_teknisi_accepts_pdf_sertifikat_and_admin_can_serve_private_files(): void
    {
        $selfie = UploadedFile::fake()->image('selfie.jpg', 400, 400);
        $ktp = UploadedFile::fake()->image('ktp.jpg', 600, 400);
        $sertifikat = UploadedFile::fake()->create('sertifikat.pdf', 150, 'application/pdf');

        $response = $this->post('/api/auth/register/teknisi', [
            'nama' => 'Citra Teknisi',
            'no_telepon' => '081234567893',
            'pin' => '123456',
            'foto_kamera_depan' => $selfie,
            'dokumen_ktp' => $ktp,
            'dokumen_sertifikat' => $sertifikat,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(201);

        $teknisi = DB::table('teknisi')->where('no_telepon', '081234567893')->first();
        $this->assertNotNull($teknisi);
        $this->assertNotEmpty($teknisi->dokumen_sertifikat);

        $this->createdFiles[] = storage_path('app/private/' . $teknisi->foto_kamera_depan);
        $this->createdFiles[] = storage_path('app/private/' . $teknisi->dokumen_ktp);
        $this->createdFiles[] = storage_path('app/private/' . $teknisi->dokumen_sertifikat);
        $this->createdFiles[] = storage_path("app/private/dokumen_teknisi_{$teknisi->id}.json");

        // Guest tidak boleh mengakses berkas privat admin
        $this->get("/admin/teknisi/{$teknisi->id}/verifikasi-berkas/foto_kamera_depan")
            ->assertRedirect(route('admin.login'));

        // Admin terautentikasi dapat mengakses ketiga berkas
        $this->withSession(['admin_id' => 1])
            ->get("/admin/teknisi/{$teknisi->id}/verifikasi-berkas/foto_kamera_depan")
            ->assertOk();

        $this->withSession(['admin_id' => 1])
            ->get("/admin/teknisi/{$teknisi->id}/verifikasi-berkas/ktp")
            ->assertOk();

        $this->withSession(['admin_id' => 1])
            ->get("/admin/teknisi/{$teknisi->id}/verifikasi-berkas/sertifikat")
            ->assertOk();

        // Halaman detail admin menampilkan preview ketiganya
        $this->withSession(['admin_id' => 1])
            ->get("/admin/teknisi/{$teknisi->id}")
            ->assertOk()
            ->assertSee('Foto Kamera Depan')
            ->assertSee('Foto Identitas Utama (KTP)')
            ->assertSee('Sertifikat Keahlian / Pendukung');
    }

    public function test_legacy_teknisi_without_foto_kamera_depan_renders_safely_and_missing_file_returns_404(): void
    {
        $id = DB::table('teknisi')->insertGetId([
            'no_telepon' => '081234567899',
            'pin_hash' => Hash::make('123456'),
            'nama' => 'Teknisi Lama',
            'dokumen_verifikasi' => 'verifikasi/file_tidak_ada.jpg',
            'foto_kamera_depan' => null,
            'dokumen_ktp' => null,
            'dokumen_sertifikat' => null,
            'status_verifikasi' => 'menunggu',
            'status_ketersediaan' => 'offline',
            'rating_rata' => 0.0,
            'created_at' => now(),
        ]);

        // Cek eksistensi file: harus 404 bukan 500
        $this->withSession(['admin_id' => 1])
            ->get("/admin/teknisi/{$id}/verifikasi-berkas/foto_kamera_depan")
            ->assertNotFound();

        $this->withSession(['admin_id' => 1])
            ->get("/admin/teknisi/{$id}/verifikasi-berkas/ktp")
            ->assertNotFound();

        // Halaman detail admin menampilkan catatan aman untuk data lama
        $this->withSession(['admin_id' => 1])
            ->get("/admin/teknisi/{$id}")
            ->assertOk()
            ->assertSee('Data teknisi lama belum memiliki foto kamera depan');
    }

    public function test_admin_can_stream_and_download_teknisi_verification_docs_from_s3_disk(): void
    {
        Storage::fake('s3');
        Config::set('filesystems.default', 's3');
        Config::set('filesystems.public_disk', 's3');
        Config::set('filesystems.private_disk', 's3');

        $selfie = UploadedFile::fake()->image('selfie_s3.jpg', 400, 400);
        $ktp = UploadedFile::fake()->image('ktp_s3.png', 600, 400);
        $sertifikat = UploadedFile::fake()->create('sertifikat_s3.pdf', 120, 'application/pdf');

        Storage::disk('s3')->put('verifikasi/selfie_s3.jpg', $selfie->getContent());
        Storage::disk('s3')->put('verifikasi/ktp_s3.png', $ktp->getContent());
        Storage::disk('s3')->put('verifikasi/sertifikat_s3.pdf', $sertifikat->getContent());

        $id = DB::table('teknisi')->insertGetId([
            'no_telepon' => '081234567880',
            'pin_hash' => Hash::make('123456'),
            'nama' => 'Teknisi S3',
            'dokumen_verifikasi' => 'verifikasi/ktp_s3.png',
            'foto_kamera_depan' => 'verifikasi/selfie_s3.jpg',
            'dokumen_ktp' => 'verifikasi/ktp_s3.png',
            'dokumen_sertifikat' => 'verifikasi/sertifikat_s3.pdf',
            'status_verifikasi' => 'menunggu',
            'status_ketersediaan' => 'offline',
            'rating_rata' => 0.0,
            'created_at' => now(),
        ]);

        $this->withSession(['admin_id' => 1])
            ->get("/admin/teknisi/{$id}/verifikasi-berkas/foto_kamera_depan")
            ->assertOk();

        $this->withSession(['admin_id' => 1])
            ->get("/admin/teknisi/{$id}/verifikasi-berkas/ktp")
            ->assertOk();

        $this->withSession(['admin_id' => 1])
            ->get("/admin/teknisi/{$id}/verifikasi-berkas/sertifikat?download=1")
            ->assertOk();

        $this->withSession(['admin_id' => 1])
            ->get("/admin/teknisi/{$id}/dokumen")
            ->assertOk();
    }

    public function test_private_disk_fallback_works_when_private_disk_differs_from_default_disk(): void
    {
        Storage::fake('s3');
        Config::set('filesystems.default', 's3');
        Config::set('filesystems.private_disk', 'local');

        Storage::disk('s3')->put('verifikasi/fallback_ktp.jpg', 'img-bytes');

        $id = DB::table('teknisi')->insertGetId([
            'no_telepon' => '081234567881',
            'pin_hash' => Hash::make('123456'),
            'nama' => 'Teknisi Fallback',
            'dokumen_verifikasi' => 'verifikasi/fallback_ktp.jpg',
            'dokumen_ktp' => 'verifikasi/fallback_ktp.jpg',
            'status_verifikasi' => 'menunggu',
            'status_ketersediaan' => 'offline',
            'rating_rata' => 0.0,
            'created_at' => now(),
        ]);

        $this->withSession(['admin_id' => 1])
            ->get("/admin/teknisi/{$id}/verifikasi-berkas/ktp")
            ->assertOk();
    }

    public function test_s3_errors_return_structured_403_or_502_instead_of_500(): void
    {
        Config::set('filesystems.default', 's3');
        Config::set('filesystems.private_disk', 's3');

        $id = DB::table('teknisi')->insertGetId([
            'no_telepon' => '081234567882',
            'pin_hash' => Hash::make('123456'),
            'nama' => 'Teknisi Error S3',
            'dokumen_verifikasi' => 'verifikasi/err_ktp.jpg',
            'dokumen_ktp' => 'verifikasi/err_ktp.jpg',
            'status_verifikasi' => 'menunggu',
            'status_ketersediaan' => 'offline',
            'rating_rata' => 0.0,
            'created_at' => now(),
        ]);

        Storage::shouldReceive('disk')
            ->with('s3')
            ->andReturn(new class {
                public function exists(string $path): bool
                {
                    throw new RuntimeException('AccessDenied: Access Denied (403 Forbidden)');
                }
            });

        $this->withSession(['admin_id' => 1])
            ->getJson("/admin/teknisi/{$id}/verifikasi-berkas/ktp")
            ->assertStatus(403)
            ->assertJson([
                'success' => false,
                'code' => 'STORAGE_ACCESS_DENIED',
            ]);
    }
}
