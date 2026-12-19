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
        Schema::create('pelanggan', function (Blueprint $table) {
            $table->increments('id');
            $table->string('no_telepon', 20)->unique();
            $table->string('pin_hash', 255);
            $table->string('nama', 100);
            $table->string('foto_profil', 255)->nullable();
            $table->text('alamat_detail')->nullable();
            $table->double('lokasi_lat')->nullable();
            $table->double('lokasi_lng')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pelanggan');
    }
};
