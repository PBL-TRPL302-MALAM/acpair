<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_teknisi_katalog');

        DB::statement(<<<'SQL'
            CREATE VIEW v_teknisi_katalog AS
            SELECT
                teknisi.id AS teknisi_id,
                teknisi.nama AS nama,
                teknisi.domisili_kota AS domisili_kota,
                teknisi.kompetensi AS kompetensi,
                teknisi.status_ketersediaan AS status_ketersediaan,
                teknisi.rating_rata AS rating_rata
            FROM teknisi
            WHERE teknisi.status_verifikasi = 'disetujui'
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_teknisi_katalog');
    }
};
