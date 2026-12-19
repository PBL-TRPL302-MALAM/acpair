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
        Schema::create('teknisi', function (Blueprint $table) {
            $table->increments('id');
            $table->string('no_telepon', 20)->unique();
            $table->string('pin_hash', 255);
            $table->string('nama', 100);
            $table->string('domisili_kota', 50)->nullable();
            $table->text('kompetensi')->nullable();
            $table->string('dokumen_verifikasi', 255)->nullable();
            $table->enum('status_verifikasi', ['menunggu', 'disetujui', 'ditolak'])->nullable()->default('menunggu');
            $table->enum('status_ketersediaan', ['online', 'offline', 'nonaktif'])->default('offline');
            $table->double('latitude')->nullable();
            $table->double('longitude')->nullable();
            $table->decimal('rating_rata', 2, 1)->nullable()->default(0.0);
            $table->timestamp('created_at')->nullable()->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teknisi');
    }
};
