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
        if (Schema::hasTable('pelanggan') && ! Schema::hasColumn('pelanggan', 'email')) {
            Schema::table('pelanggan', function (Blueprint $table): void {
                $table->string('email', 255)->nullable()->unique()->after('no_telepon');
            });
        }

        if (Schema::hasTable('teknisi') && ! Schema::hasColumn('teknisi', 'email')) {
            Schema::table('teknisi', function (Blueprint $table): void {
                $table->string('email', 255)->nullable()->unique()->after('no_telepon');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('pelanggan') && Schema::hasColumn('pelanggan', 'email')) {
            Schema::table('pelanggan', function (Blueprint $table): void {
                $table->dropColumn('email');
            });
        }

        if (Schema::hasTable('teknisi') && Schema::hasColumn('teknisi', 'email')) {
            Schema::table('teknisi', function (Blueprint $table): void {
                $table->dropColumn('email');
            });
        }
    }
};
