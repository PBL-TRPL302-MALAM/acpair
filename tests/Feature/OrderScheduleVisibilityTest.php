<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OrderScheduleVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_scheduled_order_is_hidden_until_jadwal_window_and_normalized_to_app_timezone(): void
    {
        $nowWib = Carbon::create(2026, 12, 26, 15, 37, 0, 'Asia/Jakarta');
        Carbon::setTestNow($nowWib);

        $pelangganId = DB::table('pelanggan')->insertGetId([
            'no_telepon' => '081200000001',
            'pin_hash' => Hash::make('123456'),
            'nama' => 'Pelanggan Uji',
        ]);

        $teknisiId = DB::table('teknisi')->insertGetId([
            'no_telepon' => '081200000002',
            'pin_hash' => Hash::make('123456'),
            'nama' => 'Teknisi Uji',
            'status_verifikasi' => 'disetujui',
            'status_ketersediaan' => 'online',
            'latitude' => -6.200000,
            'longitude' => 106.816666,
        ]);

        $layananId = DB::table('layanan')->insertGetId([
            'nama_layanan' => 'Cuci AC',
            'harga' => 75000,
        ]);

        $pelangganToken = 'pelanggan_token_test';
        Cache::put("auth_token_{$pelangganToken}", [
            'role' => 'pelanggan',
            'user_id' => $pelangganId,
            'no_telepon' => '081200000001',
            'nama' => 'Pelanggan Uji',
            'issued_at' => $nowWib->timestamp,
        ], $nowWib->copy()->addDay());

        $teknisiToken = 'teknisi_token_test';
        Cache::put("auth_token_{$teknisiToken}", [
            'role' => 'teknisi',
            'user_id' => $teknisiId,
            'no_telepon' => '081200000002',
            'nama' => 'Teknisi Uji',
            'issued_at' => $nowWib->timestamp,
        ], $nowWib->copy()->addDay());

        // Kirim 08:40:00Z (UTC) -> harus dinormalisasi menjadi 15:40:00 WIB
        $storeResponse = $this->withHeader('Authorization', "Bearer {$pelangganToken}")
            ->postJson('/api/orders', [
                'pelanggan_id' => $pelangganId,
                'layanan_id' => $layananId,
                'lokasi_lat' => -6.201000,
                'lokasi_lng' => 106.817000,
                'alamat_detail' => 'Jl. Pengujian No. 1',
                'jadwal' => '2026-12-26T08:40:00Z',
            ]);

        $storeResponse->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('broadcast.mode_broadcast', 'terjadwal')
            ->assertJsonPath('data.jadwal', '2026-12-26 15:40:00');

        $orderId = (int) $storeResponse->json('data.id');
        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'jadwal' => '2026-12-26 15:40:00',
            'status' => 'menunggu_teknisi',
        ]);

        // Pada 15:37 WIB, order jadwal 15:40 WIB belum boleh tampil di available, dashboard, maupun notifications
        $this->withHeader('Authorization', "Bearer {$teknisiToken}")
            ->getJson('/api/orders/available')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');

        $this->withHeader('Authorization', "Bearer {$teknisiToken}")
            ->getJson("/api/teknisi/{$teknisiId}/dashboard")
            ->assertStatus(200)
            ->assertJsonCount(0, 'data.pesanan_tersedia');

        $notifBefore = $this->withHeader('Authorization', "Bearer {$teknisiToken}")
            ->getJson('/api/notifications')
            ->assertStatus(200);
        $this->assertSame([], collect($notifBefore->json('data'))->where('tipe', 'pesanan_baru')->values()->all());

        // Klaim sebelum jadwal masuk window harus ditolak dengan HTTP 422
        $this->withHeader('Authorization', "Bearer {$teknisiToken}")
            ->postJson("/api/orders/{$orderId}/terima")
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
                'code' => 'ORDER_SCHEDULE_NOT_STARTED',
            ]);

        // Majukan waktu ke 15:40 WIB -> order mulai terlihat dan dapat diterima
        Carbon::setTestNow(Carbon::create(2026, 12, 26, 15, 40, 0, 'Asia/Jakarta'));

        $this->withHeader('Authorization', "Bearer {$teknisiToken}")
            ->getJson('/api/orders/available')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $orderId);

        $this->withHeader('Authorization', "Bearer {$teknisiToken}")
            ->getJson("/api/teknisi/{$teknisiId}/dashboard")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.pesanan_tersedia')
            ->assertJsonPath('data.pesanan_tersedia.0.id', $orderId);

        $notifAfter = $this->withHeader('Authorization', "Bearer {$teknisiToken}")
            ->getJson('/api/notifications')
            ->assertStatus(200);
        $pesananBaruNotifs = collect($notifAfter->json('data'))->where('tipe', 'pesanan_baru')->values();
        $this->assertCount(1, $pesananBaruNotifs);
        $this->assertSame($orderId, $pesananBaruNotifs->first()['order_id']);

        $this->withHeader('Authorization', "Bearer {$teknisiToken}")
            ->postJson("/api/orders/{$orderId}/terima")
            ->assertStatus(200)
            ->assertJsonPath('success', true);
    }
}
