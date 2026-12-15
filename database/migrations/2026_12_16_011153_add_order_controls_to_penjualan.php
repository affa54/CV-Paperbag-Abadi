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
        Schema::table('penjualan', function (Blueprint $table) {
            $table->unsignedTinyInteger('dp_persen')->nullable();
            $table->json('kontak_snapshot')->nullable();
            $table->json('tujuan_snapshot')->nullable();
        });
        Schema::table('penawaran_harga', function (Blueprint $table) {
            $table->string('bukti_harga_path')->nullable();
        });
        Schema::table('revisi_custom', function (Blueprint $table) {
            $table->string('bukti_perubahan_path')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penjualan', function (Blueprint $table) {
            $table->dropColumn(['dp_persen', 'kontak_snapshot', 'tujuan_snapshot']);
        });
        Schema::table('penawaran_harga', function (Blueprint $table) {
            $table->dropColumn('bukti_harga_path');
        });
        Schema::table('revisi_custom', function (Blueprint $table) {
            $table->dropColumn('bukti_perubahan_path');
        });
    }
};
