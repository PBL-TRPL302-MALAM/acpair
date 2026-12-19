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
        Schema::create('rating_ulasan', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('order_id')->unique();
            $table->unsignedInteger('pelanggan_id')->index();
            $table->unsignedInteger('teknisi_id')->index();
            $table->tinyInteger('skor');
            $table->text('ulasan')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->foreign('order_id', 'rating_ulasan_ibfk_1')
                ->references('id')
                ->on('orders')
                ->onDelete('cascade');
            $table->foreign('pelanggan_id', 'rating_ulasan_ibfk_2')
                ->references('id')
                ->on('pelanggan');
            $table->foreign('teknisi_id', 'rating_ulasan_ibfk_3')
                ->references('id')
                ->on('teknisi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rating_ulasan');
    }
};
