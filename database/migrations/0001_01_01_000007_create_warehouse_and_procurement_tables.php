<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penyerahan_bahan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_penyerahan', 40)->unique();
            $table->foreignId('permintaan_bahan_id')->constrained('permintaan_bahan')->restrictOnDelete();
            $table->date('tanggal_penyerahan')->index();
            $table->string('status', 40)->default('dikonfirmasi')->index();
            $table->string('diterima_oleh_nama', 120)->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('diserahkan_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamp('dikonfirmasi_at');
            $table->timestamps();
        });

        Schema::create('detail_penyerahan_bahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penyerahan_bahan_id')->constrained('penyerahan_bahan')->restrictOnDelete();
            $table->foreignId('detail_permintaan_bahan_id')->constrained('detail_permintaan_bahan')->restrictOnDelete();
            $table->foreignId('persediaan_id')->constrained('persediaan')->restrictOnDelete();
            $table->decimal('qty_diserahkan', 15, 4);
            $table->timestamps();
        });

        Schema::create('pengembalian_bahan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pengembalian', 40)->unique();
            $table->foreignId('spk_produksi_id')->constrained('spk_produksi')->restrictOnDelete();
            $table->foreignId('penyerahan_bahan_id')->nullable()->constrained('penyerahan_bahan')->restrictOnDelete();
            $table->string('status', 40)->default('menunggu_konfirmasi')->index();
            $table->text('catatan_pengajuan')->nullable();
            $table->text('catatan_gudang')->nullable();
            $table->foreignId('diajukan_oleh')->constrained('users')->restrictOnDelete();
            $table->foreignId('dikonfirmasi_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('dikonfirmasi_at')->nullable();
            $table->timestamps();
        });

        Schema::create('detail_pengembalian_bahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengembalian_bahan_id')->constrained('pengembalian_bahan')->restrictOnDelete();
            $table->foreignId('detail_penyerahan_bahan_id')->constrained('detail_penyerahan_bahan')->restrictOnDelete();
            $table->foreignId('bahan_baku_id')->constrained('bahan_baku')->restrictOnDelete();
            $table->foreignId('lokasi_penyimpanan_id')->nullable()->constrained('lokasi_penyimpanan')->restrictOnDelete();
            $table->decimal('qty_diajukan', 15, 4);
            $table->decimal('qty_diterima_aktual', 15, 4)->default(0);
            $table->decimal('qty_layak', 15, 4)->default(0);
            $table->decimal('qty_rusak', 15, 4)->default(0);
            $table->string('kondisi', 60)->nullable();
            $table->timestamps();
        });

        Schema::create('penyiapan_barang', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_penyiapan', 40)->unique();
            $table->foreignId('penjualan_id')->constrained('penjualan')->restrictOnDelete();
            $table->string('status', 40)->default('menunggu_picking')->index();
            $table->foreignId('petugas_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('picking_selesai_at')->nullable();
            $table->timestamp('packing_selesai_at')->nullable();
            $table->text('catatan_kemasan')->nullable();
            $table->timestamps();
        });

        Schema::create('detail_penyiapan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penyiapan_barang_id')->constrained('penyiapan_barang')->restrictOnDelete();
            $table->foreignId('detail_penjualan_id')->constrained('detail_penjualan')->restrictOnDelete();
            $table->foreignId('alokasi_stok_id')->constrained('alokasi_stok')->restrictOnDelete();
            $table->foreignId('persediaan_id')->constrained('persediaan')->restrictOnDelete();
            $table->unsignedInteger('qty_diperlukan');
            $table->unsignedInteger('qty_diambil')->default(0);
            $table->unsignedInteger('qty_dikemas')->default(0);
            $table->boolean('checklist_picking')->default(false);
            $table->boolean('checklist_packing')->default(false);
            $table->string('kondisi_kemasan', 100)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('pengeluaran_barang', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pengeluaran', 40)->unique();
            $table->string('nomor_surat_jalan', 40)->unique();
            $table->foreignId('penyiapan_barang_id')->constrained('penyiapan_barang')->restrictOnDelete();
            $table->foreignId('penjualan_id')->constrained('penjualan')->restrictOnDelete();
            $table->date('tanggal_keluar')->index();
            $table->string('pihak_penerima_gudang', 120);
            $table->string('supir_atau_kurir', 120)->nullable();
            $table->string('status', 40)->default('dikonfirmasi')->index();
            $table->text('catatan')->nullable();
            $table->foreignId('dikonfirmasi_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamp('dikonfirmasi_at');
            $table->timestamps();
        });

        Schema::create('detail_pengeluaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengeluaran_barang_id')->constrained('pengeluaran_barang')->restrictOnDelete();
            $table->foreignId('detail_penyiapan_id')->constrained('detail_penyiapan')->restrictOnDelete();
            $table->foreignId('alokasi_stok_id')->constrained('alokasi_stok')->restrictOnDelete();
            $table->foreignId('persediaan_id')->constrained('persediaan')->restrictOnDelete();
            $table->unsignedInteger('qty_keluar');
            $table->timestamps();
        });

        Schema::create('pengiriman', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pengiriman', 40)->unique();
            $table->foreignId('penjualan_id')->constrained('penjualan')->restrictOnDelete();
            $table->foreignId('pengeluaran_barang_id')->nullable()->constrained('pengeluaran_barang')->restrictOnDelete();
            $table->string('metode_penyerahan', 30);
            $table->string('pihak_pengirim', 120)->nullable();
            $table->string('nomor_resi', 100)->nullable();
            $table->date('tanggal_kirim')->nullable()->index();
            $table->string('status', 40)->default('menunggu_pengeluaran')->index();
            $table->dateTime('tanggal_diterima')->nullable();
            $table->string('nama_penerima', 120)->nullable();
            $table->string('bukti_penerimaan_path', 255)->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('stock_opname', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_opname', 40)->unique();
            $table->date('tanggal_opname')->index();
            $table->foreignId('lokasi_penyimpanan_id')->nullable()->constrained('lokasi_penyimpanan')->restrictOnDelete();
            $table->string('status', 40)->default('draf')->index();
            $table->text('catatan')->nullable();
            $table->foreignId('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('disetujui_at')->nullable();
            $table->text('catatan_persetujuan')->nullable();
            $table->timestamps();
        });

        Schema::create('detail_stock_opname', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opname_id')->constrained('stock_opname')->restrictOnDelete();
            $table->foreignId('persediaan_id')->constrained('persediaan')->restrictOnDelete();
            $table->decimal('stok_sistem', 15, 4);
            $table->decimal('stok_fisik', 15, 4);
            $table->decimal('selisih', 15, 4);
            $table->text('alasan')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_requisition', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pr', 40)->unique();
            $table->date('tanggal_pr')->index();
            $table->date('tanggal_dibutuhkan')->index();
            $table->text('alasan')->nullable();
            $table->string('status', 40)->default('draf')->index();
            $table->foreignId('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('disetujui_at')->nullable();
            $table->text('catatan_keputusan')->nullable();
            $table->timestamps();
        });

        Schema::create('detail_pr', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_requisition_id')->constrained('purchase_requisition')->restrictOnDelete();
            $table->foreignId('bahan_baku_id')->constrained('bahan_baku')->restrictOnDelete();
            $table->foreignId('satuan_id')->constrained('satuan')->restrictOnDelete();
            $table->decimal('stok_saat_pengajuan', 15, 4)->default(0);
            $table->decimal('kebutuhan_produksi', 15, 4)->default(0);
            $table->decimal('qty_diminta', 15, 4);
            $table->decimal('qty_disetujui', 15, 4)->default(0);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_order', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_po', 40)->unique();
            $table->foreignId('purchase_requisition_id')->constrained('purchase_requisition')->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained('supplier')->restrictOnDelete();
            $table->date('tanggal_po')->index();
            $table->date('eta')->nullable()->index();
            $table->string('status', 40)->default('diterbitkan')->index();
            $table->decimal('total_nilai', 15, 2)->default(0);
            $table->text('catatan')->nullable();
            $table->foreignId('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('detail_po', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('purchase_order')->restrictOnDelete();
            $table->foreignId('detail_pr_id')->constrained('detail_pr')->restrictOnDelete();
            $table->foreignId('bahan_baku_id')->constrained('bahan_baku')->restrictOnDelete();
            $table->foreignId('satuan_id')->constrained('satuan')->restrictOnDelete();
            $table->decimal('qty_dipesan', 15, 4);
            $table->decimal('qty_diterima_lolos', 15, 4)->default(0);
            $table->decimal('harga_satuan', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });

        Schema::create('penerimaan_supplier', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_penerimaan', 40)->unique();
            $table->foreignId('purchase_order_id')->constrained('purchase_order')->restrictOnDelete();
            $table->unsignedBigInteger('klaim_supplier_id')->nullable()->index();
            $table->string('jenis_penerimaan', 30)->default('reguler')->index();
            $table->date('tanggal_terima')->index();
            $table->string('nomor_surat_jalan_supplier', 80)->nullable();
            $table->string('status', 40)->default('selesai_qc')->index();
            $table->text('catatan')->nullable();
            $table->foreignId('diterima_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('detail_penerimaan_supplier', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penerimaan_supplier_id')->constrained('penerimaan_supplier')->restrictOnDelete();
            $table->foreignId('detail_po_id')->constrained('detail_po')->restrictOnDelete();
            $table->foreignId('bahan_baku_id')->constrained('bahan_baku')->restrictOnDelete();
            $table->foreignId('lokasi_penyimpanan_id')->constrained('lokasi_penyimpanan')->restrictOnDelete();
            $table->decimal('qty_datang', 15, 4);
            $table->decimal('qty_diperiksa', 15, 4);
            $table->decimal('qty_lolos', 15, 4)->default(0);
            $table->decimal('qty_gagal', 15, 4)->default(0);
            $table->string('kondisi', 80)->nullable();
            $table->text('catatan_qc')->nullable();
            $table->timestamps();
        });

        Schema::create('klaim_supplier', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_klaim', 40)->unique();
            $table->foreignId('penerimaan_supplier_id')->constrained('penerimaan_supplier')->restrictOnDelete();
            $table->foreignId('detail_penerimaan_supplier_id')->constrained('detail_penerimaan_supplier')->restrictOnDelete();
            $table->foreignId('purchase_order_id')->constrained('purchase_order')->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained('supplier')->restrictOnDelete();
            $table->foreignId('bahan_baku_id')->constrained('bahan_baku')->restrictOnDelete();
            $table->decimal('qty_gagal', 15, 4);
            $table->text('alasan_klaim');
            $table->string('bukti_path', 255)->nullable();
            $table->string('tindak_lanjut', 40)->default('retur_ganti_barang');
            $table->string('status', 40)->default('terbuka')->index();
            $table->foreignId('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::table('penerimaan_supplier', function (Blueprint $table) {
            $table->foreign('klaim_supplier_id', 'fk_penerimaan_klaim')
                ->references('id')
                ->on('klaim_supplier')
                ->restrictOnDelete();
        });

        Schema::create('retur_supplier', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_retur', 40)->unique();
            $table->foreignId('klaim_supplier_id')->constrained('klaim_supplier')->restrictOnDelete();
            $table->foreignId('persediaan_id')->constrained('persediaan')->restrictOnDelete();
            $table->decimal('qty_retur', 15, 4);
            $table->date('tanggal_retur')->index();
            $table->string('status', 40)->default('dikonfirmasi')->index();
            $table->text('catatan')->nullable();
            $table->foreignId('dikonfirmasi_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamp('dikonfirmasi_at');
            $table->timestamps();
        });

        Schema::create('penggantian_supplier', function (Blueprint $table) {
            $table->id();
            $table->foreignId('klaim_supplier_id')->constrained('klaim_supplier')->restrictOnDelete();
            $table->foreignId('penerimaan_supplier_id')->constrained('penerimaan_supplier')->restrictOnDelete();
            $table->decimal('qty_pengganti_lolos', 15, 4)->default(0);
            $table->decimal('qty_pengganti_gagal', 15, 4)->default(0);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penggantian_supplier');
        Schema::dropIfExists('retur_supplier');
        Schema::table('penerimaan_supplier', function (Blueprint $table) {
            $table->dropForeign('fk_penerimaan_klaim');
        });
        Schema::dropIfExists('klaim_supplier');
        Schema::dropIfExists('detail_penerimaan_supplier');
        Schema::dropIfExists('penerimaan_supplier');
        Schema::dropIfExists('detail_po');
        Schema::dropIfExists('purchase_order');
        Schema::dropIfExists('detail_pr');
        Schema::dropIfExists('purchase_requisition');
        Schema::dropIfExists('detail_stock_opname');
        Schema::dropIfExists('stock_opname');
        Schema::dropIfExists('pengiriman');
        Schema::dropIfExists('detail_pengeluaran');
        Schema::dropIfExists('pengeluaran_barang');
        Schema::dropIfExists('detail_penyiapan');
        Schema::dropIfExists('penyiapan_barang');
        Schema::dropIfExists('detail_pengembalian_bahan');
        Schema::dropIfExists('pengembalian_bahan');
        Schema::dropIfExists('detail_penyerahan_bahan');
        Schema::dropIfExists('penyerahan_bahan');
    }
};
