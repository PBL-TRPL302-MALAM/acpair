<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('teknisi')) {
            return;
        }

        Schema::table('teknisi', function (Blueprint $table): void {
            if (! Schema::hasColumn('teknisi', 'foto_kamera_depan')) {
                $table->string('foto_kamera_depan', 255)->nullable()->after('dokumen_verifikasi');
            }

            if (! Schema::hasColumn('teknisi', 'dokumen_ktp')) {
                $table->string('dokumen_ktp', 255)->nullable()->after('foto_kamera_depan');
            }

            if (! Schema::hasColumn('teknisi', 'dokumen_sertifikat')) {
                $table->string('dokumen_sertifikat', 255)->nullable()->after('dokumen_ktp');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('teknisi')) {
            return;
        }

        $columnsToDrop = array_values(array_filter([
            Schema::hasColumn('teknisi', 'foto_kamera_depan') ? 'foto_kamera_depan' : null,
            Schema::hasColumn('teknisi', 'dokumen_ktp') ? 'dokumen_ktp' : null,
            Schema::hasColumn('teknisi', 'dokumen_sertifikat') ? 'dokumen_sertifikat' : null,
        ]));

        if ($columnsToDrop !== []) {
            Schema::table('teknisi', function (Blueprint $table) use ($columnsToDrop): void {
                $table->dropColumn($columnsToDrop);
            });
        }
    }
};
