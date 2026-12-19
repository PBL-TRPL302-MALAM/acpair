<?php

namespace Tests\Feature;

use App\Mail\RegistrationOtpMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_send_otp_is_idempotent_while_active_and_returns_ttl_and_cooldown(): void
    {
        Mail::fake();

        $first = $this->postJson('/api/auth/otp/send', [
            'email' => 'user@example.com',
            'role' => 'pelanggan',
            'purpose' => 'register',
        ]);

        $first->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('reused', false)
            ->assertJsonPath('data.purpose', 'register')
            ->assertJsonPath('data.ttl_seconds', 300)
            ->assertJsonPath('data.cooldown_seconds', 60);

        Mail::assertSent(RegistrationOtpMail::class, 1);

        // Simulasikan user keluar aplikasi lalu kembali membuka layar OTP
        $second = $this->postJson('/api/auth/otp/send', [
            'email' => 'user@example.com',
            'role' => 'pelanggan',
            'purpose' => 'register',
        ]);

        $second->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('reused', true);

        Mail::assertSent(RegistrationOtpMail::class, 1);
    }

    public function test_verify_otp_and_register_pelanggan_and_teknisi(): void
    {
        Mail::fake();

        $capturedOtp = null;
        $this->postJson('/api/auth/otp/send', [
            'email' => 'pelanggan@example.com',
            'role' => 'pelanggan',
            'purpose' => 'register',
        ])->assertOk();

        Mail::assertSent(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$capturedOtp): bool {
            $capturedOtp = $mail->otpCode;

            return $mail->hasTo('pelanggan@example.com');
        });

        // Kode salah mengurangi sisa percobaan
        $this->postJson('/api/auth/otp/verify', [
            'email' => 'pelanggan@example.com',
            'role' => 'pelanggan',
            'purpose' => 'register',
            'otp' => '000000',
        ])->assertStatus(422)
            ->assertJsonPath('code', 'OTP_INVALID')
            ->assertJsonPath('data.attempts_remaining', 4);

        // Kode benar mengembalikan otp_verified_token
        $verify = $this->postJson('/api/auth/otp/verify', [
            'email' => 'pelanggan@example.com',
            'role' => 'pelanggan',
            'purpose' => 'register',
            'otp' => $capturedOtp,
        ]);

        $verify->assertOk()
            ->assertJsonPath('success', true);

        $token = $verify->json('otp_verified_token');
        $this->assertNotEmpty($token);

        // Registrasi tanpa token ditolak
        $this->postJson('/api/auth/register/pelanggan', [
            'nama' => 'Budi',
            'no_telepon' => '081234567890',
            'email' => 'pelanggan@example.com',
            'pin' => '123456',
            'otp_verified_token' => 'invalid-token',
        ])->assertStatus(422)
            ->assertJsonPath('code', 'OTP_VERIFICATION_REQUIRED');

        // Registrasi dengan token valid & nomor 08... dinormalisasi ke 628...
        $this->postJson('/api/auth/register/pelanggan', [
            'nama' => 'Budi',
            'no_telepon' => '081234567890',
            'email' => 'pelanggan@example.com',
            'pin' => '123456',
            'otp_verified_token' => $token,
        ])->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.no_telepon', '6281234567890')
            ->assertJsonPath('data.email', 'pelanggan@example.com');

        // Login dengan format +628... tetap berhasil
        $this->postJson('/api/auth/login', [
            'no_telepon' => '+6281234567890',
            'pin' => '123456',
            'role' => 'pelanggan',
        ])->assertOk();

        // Token sekali pakai tidak bisa dipakai ulang
        $this->assertNull(Cache::get("otp_verified_{$token}"));

        // Teknisi juga wajib otp_verified_token
        $this->post('/api/auth/register/teknisi', [
            'nama' => 'Teknisi',
            'no_telepon' => '081234567899',
            'email' => 'teknisi@example.com',
            'pin' => '123456',
            'otp_verified_token' => 'wrong',
            'foto_kamera_depan' => UploadedFile::fake()->image('selfie.jpg'),
            'dokumen_ktp' => UploadedFile::fake()->image('ktp.jpg'),
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'OTP_VERIFICATION_REQUIRED');
    }

    public function test_otp_locks_after_five_failed_attempts(): void
    {
        Mail::fake();

        $this->postJson('/api/auth/otp/send', [
            'email' => 'brute@example.com',
            'role' => 'pelanggan',
            'purpose' => 'register',
        ])->assertOk();

        for ($i = 1; $i <= 4; $i++) {
            $this->postJson('/api/auth/otp/verify', [
                'email' => 'brute@example.com',
                'role' => 'pelanggan',
                'purpose' => 'register',
                'otp' => '000000',
            ])->assertStatus(422)
                ->assertJsonPath('code', 'OTP_INVALID');
        }

        // Percobaan ke-5 memicu lock sementara
        $this->postJson('/api/auth/otp/verify', [
            'email' => 'brute@example.com',
            'role' => 'pelanggan',
            'purpose' => 'register',
            'otp' => '000000',
        ])->assertStatus(429)
            ->assertJsonPath('code', 'OTP_LOCKED');

        // Kirim ulang juga ditolak selama lock aktif
        $this->postJson('/api/auth/otp/send', [
            'email' => 'brute@example.com',
            'role' => 'pelanggan',
            'purpose' => 'register',
        ])->assertStatus(429)
            ->assertJsonPath('code', 'OTP_LOCKED');
    }

    public function test_reset_pin_via_email_otp_updates_pin_and_revokes_old_auth_tokens(): void
    {
        Mail::fake();

        $pelangganId = DB::table('pelanggan')->insertGetId([
            'no_telepon' => '081299998888',
            'email' => 'reset@example.com',
            'pin_hash' => Hash::make('111111'),
            'nama' => 'Pelanggan Reset',
            'created_at' => now(),
        ]);

        // Login awal dengan no_telepon + PIN lama
        $login = $this->postJson('/api/auth/login', [
            'no_telepon' => '081299998888',
            'pin' => '111111',
        ])->assertOk();

        $oldToken = $login->json('token');
        $this->assertNotEmpty($oldToken);

        // Kirim OTP reset_pin
        $capturedOtp = null;
        $this->postJson('/api/auth/otp/send', [
            'email' => 'reset@example.com',
            'role' => 'pelanggan',
            'purpose' => 'reset_pin',
        ])->assertOk();

        Mail::assertSent(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$capturedOtp): bool {
            $capturedOtp = $mail->otpCode;

            return $mail->purpose === 'reset_pin';
        });

        $verify = $this->postJson('/api/auth/otp/verify', [
            'email' => 'reset@example.com',
            'role' => 'pelanggan',
            'purpose' => 'reset_pin',
            'otp' => $capturedOtp,
        ])->assertOk();

        $resetToken = $verify->json('otp_verified_token');

        // Reset PIN
        $this->postJson('/api/auth/reset-pin', [
            'email' => 'reset@example.com',
            'role' => 'pelanggan',
            'otp_verified_token' => $resetToken,
            'pin_baru' => '654321',
        ])->assertOk()
            ->assertJsonPath('success', true);

        // Token lama harus ditolak
        $this->withToken($oldToken)
            ->getJson("/api/pelanggan/{$pelangganId}/profil")
            ->assertStatus(401);

        // Login harian tetap pakai no_telepon + PIN baru
        $this->postJson('/api/auth/login', [
            'no_telepon' => '081299998888',
            'pin' => '654321',
        ])->assertOk();
    }
}
