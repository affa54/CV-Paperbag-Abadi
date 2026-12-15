<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_persediaan', function (Blueprint $table) {
            $table->id();
            $table->string('kode_item', 50)->unique();
            $table->string('jenis_item', 30)->index();
            $table->foreignId('bahan_baku_id')->nullable()->constrained('bahan_baku')->restrictOnDelete();
            $table->foreignId('produk_id')->nullable()->constrained('produk')->restrictOnDelete();
            $table->foreignId('detail_penjualan_id')->nullable()->constrained('detail_penjualan')->restrictOnDelete();
            $table->foreignId('satuan_id')->constrained('satuan')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('persediaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_persediaan_id')->constrained('item_persediaan')->restrictOnDelete();
            $table->foreignId('lokasi_penyimpanan_id')->constrained('lokasi_penyimpanan')->restrictOnDelete();
            $table->decimal('stok_fisik', 15, 4)->default(0);
            $table->decimal('stok_layak', 15, 4)->default(0);
            $table->decimal('stok_teralokasi', 15, 4)->default(0);
            $table->decimal('stok_karantina', 15, 4)->default(0);
            $table->timestamps();

            $table->unique(['item_persediaan_id', 'lokasi_penyimpanan_id'], 'uq_persediaan_item_lokasi');
        });

        Schema::create('alokasi_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penjualan_id')->constrained('penjualan')->restrictOnDelete();
            $table->foreignId('detail_penjualan_id')->constrained('detail_penjualan')->restrictOnDelete();
            $table->foreignId('persediaan_id')->constrained('persediaan')->restrictOnDelete();
            $table->decimal('qty_dialokasikan', 15, 4);
            $table->decimal('qty_dikeluarkan', 15, 4)->default(0);
            $table->string('status', 40)->default('aktif')->index();
            $table->foreignId('dialokasikan_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamp('dialokasikan_at');
            $table->timestamps();

            $table->index(['penjualan_id', 'status'], 'idx_alokasi_penjualan_status');
        });

        Schema::create('mutasi_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('persediaan_id')->constrained('persediaan')->restrictOnDelete();
            $table->foreignId('item_persediaan_id')->constrained('item_persediaan')->restrictOnDelete();
            $table->foreignId('lokasi_penyimpanan_id')->constrained('lokasi_penyimpanan')->restrictOnDelete();
            $table->string('jenis_mutasi', 40)->index();
            $table->decimal('kuantitas', 15, 4);
            $table->decimal('saldo_fisik_sebelum', 15, 4);
            $table->decimal('saldo_fisik_sesudah', 15, 4);
            $table->decimal('saldo_layak_sebelum', 15, 4);
            $table->decimal('saldo_layak_sesudah', 15, 4);
            $table->decimal('saldo_karantina_sebelum', 15, 4);
            $table->decimal('saldo_karantina_sesudah', 15, 4);
            $table->string('dokumen_sumber_type', 120);
            $table->unsignedBigInteger('dokumen_sumber_id');
            $table->string('nomor_dokumen_sumber', 50)->index();
            $table->text('keterangan')->nullable();
            $table->foreignId('dilakukan_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['dokumen_sumber_type', 'dokumen_sumber_id'], 'idx_mutasi_dokumen_sumber');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_stok');
        Schema::dropIfExists('alokasi_stok');
        Schema::dropIfExists('persediaan');
        Schema::dropIfExists('item_persediaan');
    }
};
