<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('harga_produk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produk_id')->constrained('produk')->restrictOnDelete();
            $table->unsignedInteger('min_qty')->default(1);
            $table->unsignedInteger('max_qty')->nullable();
            $table->decimal('harga_satuan', 15, 2);
            $table->date('berlaku_mulai')->index();
            $table->date('berlaku_sampai')->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->text('catatan')->nullable();
            $table->foreignId('ditetapkan_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['produk_id', 'is_active', 'berlaku_mulai'], 'idx_harga_produk_aktif');
        });

        Schema::create('harga_dasar_custom', function (Blueprint $table) {
            $table->id();
            $table->string('kode_aturan', 40)->unique();
            $table->string('nama_aturan', 150);
            $table->foreignId('produk_id')->nullable()->constrained('produk')->restrictOnDelete();
            $table->foreignId('bahan_baku_id')->nullable()->constrained('bahan_baku')->restrictOnDelete();
            $table->unsignedInteger('min_qty')->default(1);
            $table->unsignedInteger('max_qty')->nullable();
            $table->decimal('harga_dasar_per_pcs', 15, 2);
            $table->date('berlaku_mulai')->index();
            $table->date('berlaku_sampai')->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->text('catatan')->nullable();
            $table->foreignId('ditetapkan_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('opsi_custom', function (Blueprint $table) {
            $table->id();
            $table->string('kategori', 40)->index();
            $table->string('kode_opsi', 40)->unique();
            $table->string('nama_opsi', 120);
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('tarif_custom', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opsi_custom_id')->constrained('opsi_custom')->restrictOnDelete();
            $table->string('tipe_tarif', 30)->default('per_pcs');
            $table->unsignedInteger('min_qty')->default(1);
            $table->unsignedInteger('max_qty')->nullable();
            $table->decimal('nominal', 15, 2);
            $table->date('berlaku_mulai')->index();
            $table->date('berlaku_sampai')->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->text('catatan')->nullable();
            $table->foreignId('ditetapkan_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('penjualan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_penjualan', 40)->unique();
            $table->foreignId('pelanggan_id')->constrained('pelanggan')->restrictOnDelete();
            $table->foreignId('alamat_pelanggan_id')->nullable()->constrained('alamat_pelanggan')->restrictOnDelete();
            $table->string('jenis_penjualan', 30)->index();
            $table->string('sumber_pelayanan', 30)->default('whatsapp');
            $table->string('metode_penyerahan', 30)->default('ambil_sendiri');
            $table->date('tanggal_transaksi')->index();
            $table->date('jadwal_pengiriman')->nullable();
            $table->string('status', 50)->default('draf')->index();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('biaya_tambahan', 15, 2)->default(0);
            $table->decimal('diskon', 15, 2)->default(0);
            $table->decimal('total_harga', 15, 2)->default(0);
            $table->text('catatan')->nullable();
            $table->foreignId('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $table->foreignId('disahkan_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('disahkan_at')->nullable();
            $table->timestamps();

            $table->index(['jenis_penjualan', 'status', 'tanggal_transaksi'], 'idx_penjualan_filter');
        });

        Schema::create('detail_penjualan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penjualan_id')->constrained('penjualan')->restrictOnDelete();
            $table->foreignId('produk_id')->nullable()->constrained('produk')->restrictOnDelete();
            $table->foreignId('harga_produk_id')->nullable()->constrained('harga_produk')->restrictOnDelete();
            $table->foreignId('harga_dasar_custom_id')->nullable()->constrained('harga_dasar_custom')->restrictOnDelete();
            $table->string('nama_item_snapshot', 160);
            $table->string('ukuran_snapshot', 100)->nullable();
            $table->string('bahan_snapshot', 120)->nullable();
            $table->unsignedInteger('jumlah_pcs');
            $table->decimal('harga_satuan_snapshot', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->string('status_pemenuhan', 50)->default('menunggu')->index();
            $table->timestamps();
        });

        Schema::create('revisi_custom', function (Blueprint $table) {
            $table->id();
            $table->foreignId('detail_penjualan_id')->constrained('detail_penjualan')->restrictOnDelete();
            $table->unsignedSmallInteger('versi')->default(1);
            $table->string('jenis_produk', 120);
            $table->decimal('panjang_cm', 8, 2);
            $table->decimal('lebar_cm', 8, 2);
            $table->decimal('tinggi_cm', 8, 2);
            $table->foreignId('satuan_id')->constrained('satuan')->restrictOnDelete();
            $table->foreignId('bahan_baku_id')->nullable()->constrained('bahan_baku')->restrictOnDelete();
            $table->string('spesifikasi_bahan', 160);
            $table->string('warna', 80)->nullable();
            $table->string('cetakan', 120)->nullable();
            $table->string('tali', 120)->nullable();
            $table->string('finishing', 120)->nullable();
            $table->unsignedInteger('jumlah_pcs');
            $table->date('target_selesai')->nullable();
            $table->text('catatan_khusus')->nullable();
            $table->decimal('harga_dasar_per_pcs', 15, 2)->default(0);
            $table->decimal('total_biaya_opsi', 15, 2)->default(0);
            $table->decimal('harga_kalkulasi_total', 15, 2)->default(0);
            $table->decimal('harga_kesepakatan_total', 15, 2)->default(0);
            $table->boolean('memengaruhi_produksi')->default(false);
            $table->string('status', 50)->default('draf')->index();
            $table->boolean('is_aktif')->default(true)->index();
            $table->foreignId('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['detail_penjualan_id', 'versi'], 'uq_revisi_custom_versi');
        });

        Schema::create('detail_biaya_custom', function (Blueprint $table) {
            $table->id();
            $table->foreignId('revisi_custom_id')->constrained('revisi_custom')->restrictOnDelete();
            $table->foreignId('opsi_custom_id')->nullable()->constrained('opsi_custom')->restrictOnDelete();
            $table->foreignId('tarif_custom_id')->nullable()->constrained('tarif_custom')->restrictOnDelete();
            $table->string('kategori_snapshot', 40);
            $table->string('nama_opsi_snapshot', 120);
            $table->string('tipe_tarif_snapshot', 30);
            $table->decimal('nominal_snapshot', 15, 2);
            $table->unsignedInteger('jumlah_pengali')->default(1);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });

        Schema::create('desain_custom', function (Blueprint $table) {
            $table->id();
            $table->foreignId('revisi_custom_id')->constrained('revisi_custom')->restrictOnDelete();
            $table->unsignedSmallInteger('versi_desain')->default(1);
            $table->string('file_path', 255);
            $table->string('nama_file_asli', 180);
            $table->text('catatan_desain')->nullable();
            $table->string('status_desain', 40)->default('menunggu_persetujuan')->index();
            $table->foreignId('diunggah_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['revisi_custom_id', 'versi_desain'], 'uq_desain_custom_versi');
        });

        Schema::create('penawaran_harga', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_penawaran', 40)->unique();
            $table->foreignId('penjualan_id')->constrained('penjualan')->restrictOnDelete();
            $table->foreignId('revisi_custom_id')->nullable()->constrained('revisi_custom')->restrictOnDelete();
            $table->date('tanggal_penawaran');
            $table->date('berlaku_sampai')->nullable();
            $table->decimal('total_penawaran', 15, 2);
            $table->string('status', 40)->default('draf')->index();
            $table->text('catatan')->nullable();
            $table->foreignId('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('persetujuan_pelanggan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penjualan_id')->constrained('penjualan')->restrictOnDelete();
            $table->foreignId('revisi_custom_id')->constrained('revisi_custom')->restrictOnDelete();
            $table->foreignId('desain_custom_id')->nullable()->constrained('desain_custom')->restrictOnDelete();
            $table->foreignId('penawaran_harga_id')->nullable()->constrained('penawaran_harga')->restrictOnDelete();
            $table->string('kanal_persetujuan', 40)->default('whatsapp');
            $table->timestamp('disetujui_pada');
            $table->string('bukti_path', 255)->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pembayaran', 40)->unique();
            $table->foreignId('penjualan_id')->constrained('penjualan')->restrictOnDelete();
            $table->date('tanggal_bayar')->index();
            $table->decimal('nominal', 15, 2);
            $table->string('metode_pembayaran', 40);
            $table->string('jenis_pembayaran', 40)->default('dp');
            $table->string('bukti_path', 255)->nullable();
            $table->string('status_verifikasi', 40)->default('menunggu_verifikasi')->index();
            $table->text('catatan')->nullable();
            $table->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('diverifikasi_at')->nullable();
            $table->timestamps();
        });

        Schema::create('pembatalan_penjualan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pembatalan', 40)->unique();
            $table->foreignId('penjualan_id')->constrained('penjualan')->restrictOnDelete();
            $table->text('alasan');
            $table->boolean('perlu_konfirmasi_gudang')->default(false);
            $table->string('status', 50)->default('menunggu_konfirmasi')->index();
            $table->foreignId('diajukan_oleh')->constrained('users')->restrictOnDelete();
            $table->foreignId('dikonfirmasi_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('dikonfirmasi_at')->nullable();
            $table->text('catatan_konfirmasi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembatalan_penjualan');
        Schema::dropIfExists('pembayaran');
        Schema::dropIfExists('persetujuan_pelanggan');
        Schema::dropIfExists('penawaran_harga');
        Schema::dropIfExists('desain_custom');
        Schema::dropIfExists('detail_biaya_custom');
        Schema::dropIfExists('revisi_custom');
        Schema::dropIfExists('detail_penjualan');
        Schema::dropIfExists('penjualan');
        Schema::dropIfExists('tarif_custom');
        Schema::dropIfExists('opsi_custom');
        Schema::dropIfExists('harga_dasar_custom');
        Schema::dropIfExists('harga_produk');
    }
};
