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
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('order_id')->index();
            $table->enum('jenis', ['utama', 'tambahan']);
            $table->decimal('jumlah', 12, 2);
            $table->string('metode', 20)->nullable();
            $table->string('transaction_id', 100)->nullable();
            $table->enum('status', ['pending', 'settlement', 'expired', 'failed'])->nullable()->default('pending');
            $table->unsignedInteger('dikonfirmasi_oleh')->nullable()->index();
            $table->string('bukti_pembayaran', 255)->nullable();
            $table->timestamp('paid_at')->nullable();

            $table->foreign('order_id', 'pembayaran_ibfk_1')
                ->references('id')
                ->on('orders')
                ->onDelete('cascade');
            $table->foreign('dikonfirmasi_oleh', 'pembayaran_ibfk_2')
                ->references('id')
                ->on('teknisi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
