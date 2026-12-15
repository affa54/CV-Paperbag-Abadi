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
        Schema::table('penjualan', function (Blueprint $table): void {
            $table->uuid('form_id')->nullable()->unique();
            $table->date('tanggal_diminta')->nullable();
            $table->date('tanggal_disepakati')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penjualan', function (Blueprint $table): void {
            $table->dropUnique(['form_id']);
            $table->dropColumn(['form_id', 'tanggal_diminta', 'tanggal_disepakati']);
        });
    }
};
