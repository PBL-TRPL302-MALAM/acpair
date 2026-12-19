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
        Schema::create('unit_ac', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('pelanggan_id')->index();
            $table->string('jenis_ac', 50)->nullable();
            $table->string('merek', 50)->nullable();
            $table->string('kapasitas_pk', 20)->nullable();
            $table->text('catatan')->nullable();

            $table->foreign('pelanggan_id', 'unit_ac_ibfk_1')
                ->references('id')
                ->on('pelanggan')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('unit_ac');
    }
};
