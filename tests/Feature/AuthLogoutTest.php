<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AuthLogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_revokes_active_bearer_token_and_subsequent_requests_return_401_json(): void
    {
        $token = 'test_opaque_token_123456';
        Cache::put("auth_token_{$token}", [
            'role' => 'pelanggan',
            'user_id' => 1,
            'no_telepon' => '081234567890',
            'nama' => 'Pelanggan Uji',
            'issued_at' => now()->timestamp,
        ], now()->addDays(7));

        $logoutResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/auth/logout');

        $logoutResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Logged out',
            ]);

        $this->assertNull(Cache::get("auth_token_{$token}"));

        // Token yang sudah dihapus harus ditolak dengan HTTP 401 JSON
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/auth/logout')
            ->assertStatus(401)
            ->assertJson([
                'success' => false,
                'code' => 'INVALID_TOKEN',
            ]);

        // Endpoint terproteksi lain juga harus mengembalikan HTTP 401 JSON
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/notifications')
            ->assertStatus(401)
            ->assertJson([
                'success' => false,
                'code' => 'INVALID_TOKEN',
            ]);
    }

    public function test_logout_without_token_or_with_invalid_token_returns_401_json(): void
    {
        $this->post('/api/auth/logout')
            ->assertStatus(401)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJson([
                'success' => false,
                'code' => 'MISSING_TOKEN',
            ]);

        $this->withHeader('Authorization', 'Bearer token_tidak_valid_atau_expired')
            ->post('/api/auth/logout')
            ->assertStatus(401)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJson([
                'success' => false,
                'code' => 'INVALID_TOKEN',
            ]);
    }
}
