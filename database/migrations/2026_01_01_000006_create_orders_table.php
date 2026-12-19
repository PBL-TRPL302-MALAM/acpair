<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('pelanggan_id')->index();
            $table->unsignedInteger('teknisi_id')->nullable()->index();
            $table->unsignedInteger('unit_ac_id')->nullable()->index();
            $table->unsignedInteger('layanan_id')->index();
            $table->double('lokasi_lat');
            $table->double('lokasi_lng');
            $table->text('alamat_detail')->nullable();
            $table->dateTime('jadwal');
            $table->enum('status', [
                'menunggu_teknisi',
                'diterima',
                'menuju_lokasi',
                'dikerjakan',
                'selesai',
                'dibatalkan',
            ])->nullable()->default('menunggu_teknisi');
            $table->string('metode_pembayaran', 20)->nullable();
            $table->decimal('biaya_utama', 12, 2)->nullable();
            $table->decimal('biaya_tambahan_total', 12, 2)->nullable()->default(0.00);
            $table->decimal('biaya_final', 12, 2)->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->binary('alamat_cipher')->nullable();

            $table->foreign('pelanggan_id', 'orders_ibfk_1')
                ->references('id')
                ->on('pelanggan');
            $table->foreign('teknisi_id', 'orders_ibfk_2')
                ->references('id')
                ->on('teknisi');
            $table->foreign('unit_ac_id', 'orders_ibfk_3')
                ->references('id')
                ->on('unit_ac');
            $table->foreign('layanan_id', 'orders_ibfk_4')
                ->references('id')
                ->on('layanan');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `orders` MODIFY `alamat_cipher` VARBINARY(500) NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
