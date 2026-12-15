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
        Schema::create('usulan_harga', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 30);
            $table->json('rincian');
            $table->foreignId('dicatat_oleh')->constrained('users');
            $table->string('status', 20)->default('menunggu')->index();
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users');
            $table->timestamp('diputuskan_at')->nullable();
            $table->foreignId('harga_produk_id')->nullable()->constrained('harga_produk');
            $table->foreignId('harga_dasar_custom_id')->nullable()->constrained('harga_dasar_custom');
            $table->foreignId('tarif_custom_id')->nullable()->constrained('tarif_custom');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('usulan_harga');
    }
};
