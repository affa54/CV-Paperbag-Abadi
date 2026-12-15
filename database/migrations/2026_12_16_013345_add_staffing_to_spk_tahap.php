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
        Schema::table('spk_tahap', function (Blueprint $table) {
            $table->unsignedSmallInteger('jumlah_tenaga_kerja')->nullable();
            $table->string('alasan_tanpa_qc')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('spk_tahap', function (Blueprint $table) {
            $table->dropColumn(['jumlah_tenaga_kerja', 'alasan_tanpa_qc']);
        });
    }
};
