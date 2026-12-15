<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('satuan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 60);
            $table->boolean('is_desimal')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('pelanggan', function (Blueprint $table) {
            $table->id();
            $table->string('kode_pelanggan', 30)->unique();
            $table->string('nama', 150)->index();
            $table->string('tipe_pelanggan', 30)->default('individu')->index();
            $table->string('no_telepon', 30)->index();
            $table->string('whatsapp', 30)->nullable()->index();
            $table->string('email', 150)->nullable();
            $table->text('catatan')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('alamat_pelanggan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pelanggan_id')->constrained('pelanggan')->restrictOnDelete();
            $table->string('label_alamat', 80);
            $table->string('nama_penerima', 120);
            $table->string('no_telepon', 30);
            $table->text('alamat_lengkap');
            $table->string('kota', 100)->nullable();
            $table->string('kode_pos', 15)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('lokasi_penyimpanan', function (Blueprint $table) {
            $table->id();
            $table->string('kode_lokasi', 30)->unique();
            $table->string('nama', 120);
            $table->string('zona', 40)->index();
            $table->string('keterangan', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('produk', function (Blueprint $table) {
            $table->id();
            $table->string('kode_produk', 40)->unique();
            $table->string('nama', 160)->index();
            $table->string('jenis_produk', 30)->default('ready_stock')->index();
            $table->foreignId('satuan_id')->constrained('satuan')->restrictOnDelete();
            $table->string('ukuran_teks', 80);
            $table->decimal('panjang_cm', 8, 2)->nullable();
            $table->decimal('lebar_cm', 8, 2)->nullable();
            $table->decimal('tinggi_cm', 8, 2)->nullable();
            $table->string('bahan_utama', 100);
            $table->string('gramatur', 40)->nullable();
            $table->string('warna_default', 60)->nullable();
            $table->string('jenis_tali_default', 80)->nullable();
            $table->string('finishing_default', 80)->nullable();
            $table->string('foto_path', 255)->nullable();
            $table->unsignedInteger('stok_minimum')->default(0);
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('bahan_baku', function (Blueprint $table) {
            $table->id();
            $table->string('kode_bahan', 40)->unique();
            $table->string('nama', 160)->index();
            $table->string('kategori', 50)->index();
            $table->foreignId('satuan_id')->constrained('satuan')->restrictOnDelete();
            $table->foreignId('lokasi_default_id')->nullable()->constrained('lokasi_penyimpanan')->restrictOnDelete();
            $table->decimal('stok_minimum', 15, 4)->default(0);
            $table->unsignedSmallInteger('lead_time_hari')->default(3);
            $table->text('spesifikasi')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('supplier', function (Blueprint $table) {
            $table->id();
            $table->string('kode_supplier', 40)->unique();
            $table->string('nama', 160)->index();
            $table->text('alamat');
            $table->string('kota', 100)->nullable();
            $table->string('kontak_person', 120)->nullable();
            $table->string('no_telepon', 30)->index();
            $table->string('email', 150)->nullable();
            $table->text('catatan')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('supplier_bahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('supplier')->restrictOnDelete();
            $table->foreignId('bahan_baku_id')->constrained('bahan_baku')->restrictOnDelete();
            $table->decimal('harga_estimasi', 15, 2)->default(0);
            $table->unsignedSmallInteger('lead_time_hari')->default(3);
            $table->decimal('min_order_qty', 15, 4)->default(1);
            $table->boolean('is_utama')->default(false);
            $table->timestamps();

            $table->unique(['supplier_id', 'bahan_baku_id'], 'uq_supplier_bahan');
        });

        Schema::create('tahap_produksi', function (Blueprint $table) {
            $table->id();
            $table->string('kode_tahap', 40)->unique();
            $table->string('nama', 120);
            $table->unsignedSmallInteger('urutan_default')->default(1);
            $table->string('titik_qc_kode', 50)->nullable()->index();
            $table->text('standar_qc_default')->nullable();
            $table->boolean('wajib_default')->default(true);
            $table->boolean('membutuhkan_cetak')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('kategori_cacat', function (Blueprint $table) {
            $table->id();
            $table->string('kode_cacat', 40)->unique();
            $table->string('nama', 120);
            $table->string('tingkat_keparahan', 30)->default('minor')->index();
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('mesin', function (Blueprint $table) {
            $table->id();
            $table->string('kode_mesin', 40)->unique();
            $table->string('nama', 120);
            $table->string('jenis', 60);
            $table->foreignId('tahap_produksi_id')->nullable()->constrained('tahap_produksi')->restrictOnDelete();
            $table->unsignedInteger('kapasitas_per_jam')->nullable();
            $table->string('status', 30)->default('aktif')->index();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mesin');
        Schema::dropIfExists('kategori_cacat');
        Schema::dropIfExists('tahap_produksi');
        Schema::dropIfExists('supplier_bahan');
        Schema::dropIfExists('supplier');
        Schema::dropIfExists('bahan_baku');
        Schema::dropIfExists('produk');
        Schema::dropIfExists('lokasi_penyimpanan');
        Schema::dropIfExists('alamat_pelanggan');
        Schema::dropIfExists('pelanggan');
        Schema::dropIfExists('satuan');
    }
};
