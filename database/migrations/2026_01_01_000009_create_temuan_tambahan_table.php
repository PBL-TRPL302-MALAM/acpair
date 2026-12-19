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
        Schema::create('temuan_tambahan', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('order_id')->index();
            $table->unsignedInteger('teknisi_id')->index();
            $table->text('deskripsi');
            $table->string('foto_path', 255)->nullable();
            $table->decimal('estimasi_biaya', 12, 2);
            $table->enum('status_approval', ['menunggu', 'disetujui', 'ditolak'])->nullable()->default('menunggu');
            $table->enum('status_pembayaran', ['belum_dibayar', 'sudah_dibayar'])->nullable()->default('belum_dibayar');
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->foreign('order_id', 'temuan_tambahan_ibfk_1')
                ->references('id')
                ->on('orders')
                ->onDelete('cascade');
            $table->foreign('teknisi_id', 'temuan_tambahan_ibfk_2')
                ->references('id')
                ->on('teknisi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('temuan_tambahan');
    }
};
