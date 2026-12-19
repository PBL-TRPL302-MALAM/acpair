<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LayananSeeder extends Seeder
{
    /**
     * Seed initial AC service & pricing data idempotently.
     */
    public function run(): void
    {
        $layananList = [
            [
                'nama_layanan' => 'Cuci AC Standar',
                'harga' => 95000.00,
                'deskripsi' => 'Pembersihan unit indoor & outdoor, pengecekan tekanan freon, arus listrik, dan kondisi komponen utama.',
            ],
            [
                'nama_layanan' => 'Tambah Freon R32/R410A',
                'harga' => 150000.00,
                'deskripsi' => 'Pengisian atau penambahan freon AC sesuai kapasitas unit agar hembusan udara kembali dingin optimal.',
            ],
            [
                'nama_layanan' => 'Pemasangan AC Baru',
                'harga' => 225000.00,
                'deskripsi' => 'Jasa pemasangan unit AC baru lengkap dengan pengecekan kebocoran jalur dan uji fungsi pendinginan.',
            ],
            [
                'nama_layanan' => 'Cek & Perbaikan Kerusakan AC',
                'harga' => 100000.00,
                'deskripsi' => 'Diagnosa menyeluruh pada unit AC bermasalah (tidak dingin, bocor air, atau bunyi bising) beserta estimasi perbaikan.',
            ],
        ];

        foreach ($layananList as $layanan) {
            DB::table('layanan')->updateOrInsert(
                ['nama_layanan' => $layanan['nama_layanan']],
                [
                    'harga' => $layanan['harga'],
                    'deskripsi' => $layanan['deskripsi'],
                ]
            );
        }
    }
}
