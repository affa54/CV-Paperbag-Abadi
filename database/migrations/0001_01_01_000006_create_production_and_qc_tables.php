<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permintaan_produksi', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_permintaan', 40)->unique();
            $table->foreignId('detail_penjualan_id')->constrained('detail_penjualan')->restrictOnDelete();
            $table->foreignId('revisi_custom_id')->constrained('revisi_custom')->restrictOnDelete();
            $table->unsignedInteger('jumlah_target');
            $table->date('target_selesai')->nullable()->index();
            $table->string('status', 50)->default('menunggu_validasi')->index();
            $table->text('catatan_penjualan')->nullable();
            $table->text('catatan_validasi')->nullable();
            $table->foreignId('diajukan_oleh')->constrained('users')->restrictOnDelete();
            $table->foreignId('divalidasi_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('divalidasi_at')->nullable();
            $table->timestamps();
        });

        Schema::create('spk_produksi', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_spk', 40)->unique();
            $table->string('jenis_spk', 30)->index();
            $table->foreignId('permintaan_produksi_id')->nullable()->constrained('permintaan_produksi')->restrictOnDelete();
            $table->foreignId('produk_id')->nullable()->constrained('produk')->restrictOnDelete();
            $table->string('nama_produk_snapshot', 160);
            $table->text('spesifikasi_snapshot');
            $table->unsignedInteger('jumlah_target');
            $table->unsignedInteger('jumlah_selesai_baik')->default(0);
            $table->unsignedInteger('jumlah_rusak_permanen')->default(0);
            $table->string('prioritas', 30)->default('normal')->index();
            $table->date('tanggal_target_selesai')->index();
            $table->text('instruksi_kerja')->nullable();
            $table->string('status', 50)->default('draf')->index();
            $table->foreignId('diterbitkan_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamp('diterbitkan_at')->nullable();
            $table->foreignId('ditutup_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('ditutup_at')->nullable();
            $table->text('catatan_penutupan')->nullable();
            $table->timestamps();

            $table->index(['jenis_spk', 'status', 'tanggal_target_selesai'], 'idx_spk_filter');
        });

        Schema::create('spk_tahap', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spk_produksi_id')->constrained('spk_produksi')->restrictOnDelete();
            $table->foreignId('tahap_produksi_id')->constrained('tahap_produksi')->restrictOnDelete();
            $table->unsignedSmallInteger('urutan');
            $table->string('nama_tahap_snapshot', 120);
            $table->string('titik_qc_kode', 50)->nullable();
            $table->text('standar_qc_snapshot')->nullable();
            $table->boolean('wajib_qc')->default(true);
            $table->unsignedInteger('target_qty');
            $table->unsignedInteger('qty_lolos_qc')->default(0);
            $table->string('status', 50)->default('menunggu')->index();
            $table->timestamps();

            $table->unique(['spk_produksi_id', 'urutan'], 'uq_spk_tahap_urutan');
        });

        Schema::create('alokasi_mesin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_tahap_id')->constrained('jadwal_tahap')->restrictOnDelete();
            $table->foreignId('mesin_id')->constrained('mesin')->restrictOnDelete();
            $table->dateTime('mulai');
            $table->dateTime('selesai');
            $table->string('status', 30)->default('dialokasikan')->index();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['mesin_id', 'mulai', 'selesai'], 'idx_alokasi_mesin_slot');
        });

        Schema::create('penugasan_operator', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spk_tahap_id')->constrained('spk_tahap')->restrictOnDelete();
            $table->foreignId('operator_id')->constrained('users')->restrictOnDelete();
            $table->text('catatan_tugas')->nullable();
            $table->string('status', 40)->default('ditugaskan')->index();
            $table->foreignId('ditugaskan_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamp('ditugaskan_at');
            $table->timestamps();

            $table->unique(['spk_tahap_id', 'operator_id'], 'uq_penugasan_tahap_operator');
        });

        Schema::create('bom_produksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spk_produksi_id')->constrained('spk_produksi')->restrictOnDelete();
            $table->unsignedSmallInteger('versi')->default(1);
            $table->boolean('is_aktif')->default(true)->index();
            $table->text('catatan')->nullable();
            $table->foreignId('ditetapkan_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamp('ditetapkan_at');
            $table->timestamps();

            $table->unique(['spk_produksi_id', 'versi'], 'uq_bom_spk_versi');
        });

        Schema::create('detail_bom', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bom_produksi_id')->constrained('bom_produksi')->restrictOnDelete();
            $table->foreignId('bahan_baku_id')->constrained('bahan_baku')->restrictOnDelete();
            $table->foreignId('satuan_id')->constrained('satuan')->restrictOnDelete();
            $table->decimal('kebutuhan_per_unit', 15, 4);
            $table->unsignedInteger('jumlah_target_unit');
            $table->decimal('toleransi_persen', 5, 2)->default(0);
            $table->decimal('kebutuhan_total', 15, 4);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('permintaan_bahan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_permintaan', 40)->unique();
            $table->foreignId('spk_produksi_id')->constrained('spk_produksi')->restrictOnDelete();
            $table->foreignId('bom_produksi_id')->nullable()->constrained('bom_produksi')->restrictOnDelete();
            $table->date('tanggal_dibutuhkan')->index();
            $table->string('status', 40)->default('menunggu_gudang')->index();
            $table->text('catatan')->nullable();
            $table->foreignId('diajukan_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamp('diajukan_at');
            $table->timestamps();
        });

        Schema::create('detail_permintaan_bahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permintaan_bahan_id')->constrained('permintaan_bahan')->restrictOnDelete();
            $table->foreignId('detail_bom_id')->nullable()->constrained('detail_bom')->restrictOnDelete();
            $table->foreignId('bahan_baku_id')->constrained('bahan_baku')->restrictOnDelete();
            $table->foreignId('satuan_id')->constrained('satuan')->restrictOnDelete();
            $table->decimal('qty_diminta', 15, 4);
            $table->decimal('qty_diserahkan', 15, 4)->default(0);
            $table->string('status', 40)->default('menunggu')->index();
            $table->timestamps();
        });

        Schema::create('batch_produksi', function (Blueprint $table) {
            $table->id();
            $table->string('kode_batch', 50)->unique();
            $table->foreignId('spk_produksi_id')->constrained('spk_produksi')->restrictOnDelete();
            $table->foreignId('spk_tahap_id')->constrained('spk_tahap')->restrictOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('qty_batch');
            $table->string('status', 40)->default('aktif')->index();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('progres_produksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spk_tahap_id')->constrained('spk_tahap')->restrictOnDelete();
            $table->foreignId('batch_produksi_id')->nullable()->constrained('batch_produksi')->restrictOnDelete();
            $table->foreignId('operator_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('waktu_mulai');
            $table->dateTime('waktu_selesai')->nullable();
            $table->unsignedInteger('qty_dikerjakan');
            $table->unsignedInteger('qty_selesai')->default(0);
            $table->text('hambatan')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('pengajuan_qc', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pengajuan_qc', 40)->unique();
            $table->foreignId('spk_produksi_id')->constrained('spk_produksi')->restrictOnDelete();
            $table->foreignId('spk_tahap_id')->constrained('spk_tahap')->restrictOnDelete();
            $table->foreignId('batch_produksi_id')->nullable()->constrained('batch_produksi')->restrictOnDelete();
            $table->unsignedBigInteger('rework_id')->nullable()->index();
            $table->string('jenis_pengajuan', 20)->default('awal')->index();
            $table->unsignedInteger('qty_diajukan');
            $table->timestamp('waktu_pengajuan')->index();
            $table->text('catatan')->nullable();
            $table->string('status', 40)->default('menunggu_qc')->index();
            $table->foreignId('diajukan_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('pemeriksaan_qc', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pemeriksaan_qc', 40)->unique();
            $table->foreignId('pengajuan_qc_id')->constrained('pengajuan_qc')->restrictOnDelete();
            $table->foreignId('staf_qc_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('waktu_mulai');
            $table->timestamp('waktu_selesai')->nullable();
            $table->unsignedInteger('qty_diperiksa');
            $table->unsignedInteger('qty_lolos')->default(0);
            $table->unsignedInteger('qty_gagal')->default(0);
            $table->string('hasil', 40)->index();
            $table->text('catatan')->nullable();
            $table->string('lampiran_foto_path', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('detail_cacat_qc', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pemeriksaan_qc_id')->constrained('pemeriksaan_qc')->restrictOnDelete();
            $table->foreignId('kategori_cacat_id')->constrained('kategori_cacat')->restrictOnDelete();
            $table->unsignedInteger('qty_cacat');
            $table->text('dugaan_penyebab')->nullable();
            $table->string('tindakan_disarankan', 40)->default('rework');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('rework', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_rework', 40)->unique();
            $table->foreignId('pemeriksaan_qc_id')->constrained('pemeriksaan_qc')->restrictOnDelete();
            $table->foreignId('spk_tahap_id')->constrained('spk_tahap')->restrictOnDelete();
            $table->foreignId('batch_produksi_id')->nullable()->constrained('batch_produksi')->restrictOnDelete();
            $table->unsignedInteger('qty_gagal_awal');
            $table->unsignedInteger('qty_diperbaiki')->default(0);
            $table->text('instruksi_perbaikan')->nullable();
            $table->text('tindakan_perbaikan')->nullable();
            $table->foreignId('ditugaskan_ke')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('waktu_mulai')->nullable();
            $table->timestamp('waktu_selesai')->nullable();
            $table->string('status', 40)->default('menunggu_perbaikan')->index();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::table('pengajuan_qc', function (Blueprint $table) {
            $table->foreign('rework_id', 'fk_pengajuan_qc_rework')
                ->references('id')
                ->on('rework')
                ->restrictOnDelete();
        });

        Schema::create('rusak_permanen', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_rusak', 40)->unique();
            $table->foreignId('pemeriksaan_qc_id')->constrained('pemeriksaan_qc')->restrictOnDelete();
            $table->foreignId('rework_id')->nullable()->constrained('rework')->restrictOnDelete();
            $table->foreignId('kategori_cacat_id')->constrained('kategori_cacat')->restrictOnDelete();
            $table->unsignedInteger('qty_rusak');
            $table->text('alasan');
            $table->string('bukti_foto_path', 255)->nullable();
            $table->string('status', 40)->default('menunggu_keputusan')->index();
            $table->foreignId('diajukan_oleh')->constrained('users')->restrictOnDelete();
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('diputuskan_at')->nullable();
            $table->text('catatan_keputusan')->nullable();
            $table->timestamps();
        });

        Schema::create('hasil_produksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spk_produksi_id')->constrained('spk_produksi')->restrictOnDelete();
            $table->foreignId('batch_produksi_id')->nullable()->constrained('batch_produksi')->restrictOnDelete();
            $table->foreignId('pemeriksaan_qc_id')->constrained('pemeriksaan_qc')->restrictOnDelete();
            $table->unsignedInteger('qty_hasil_baik');
            $table->unsignedInteger('qty_sudah_diserahkan')->default(0);
            $table->string('status', 40)->default('siap_serah')->index();
            $table->timestamps();
        });

        Schema::create('serah_terima_produksi', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_serah_terima', 40)->unique();
            $table->foreignId('spk_produksi_id')->constrained('spk_produksi')->restrictOnDelete();
            $table->timestamp('tanggal_pengajuan');
            $table->string('status', 40)->default('menunggu_gudang')->index();
            $table->text('catatan_produksi')->nullable();
            $table->text('catatan_gudang')->nullable();
            $table->foreignId('diajukan_oleh')->constrained('users')->restrictOnDelete();
            $table->foreignId('diterima_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('diterima_at')->nullable();
            $table->timestamps();
        });

        Schema::create('detail_serah_terima_produksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('serah_terima_produksi_id')->constrained('serah_terima_produksi')->restrictOnDelete();
            $table->foreignId('hasil_produksi_id')->constrained('hasil_produksi')->restrictOnDelete();
            $table->foreignId('lokasi_penyimpanan_id')->nullable()->constrained('lokasi_penyimpanan')->restrictOnDelete();
            $table->unsignedInteger('qty_diajukan');
            $table->unsignedInteger('qty_diterima')->default(0);
            $table->integer('qty_selisih')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_serah_terima_produksi');
        Schema::dropIfExists('serah_terima_produksi');
        Schema::dropIfExists('hasil_produksi');
        Schema::dropIfExists('rusak_permanen');
        Schema::table('pengajuan_qc', function (Blueprint $table) {
            $table->dropForeign('fk_pengajuan_qc_rework');
        });
        Schema::dropIfExists('rework');
        Schema::dropIfExists('detail_cacat_qc');
        Schema::dropIfExists('pemeriksaan_qc');
        Schema::dropIfExists('pengajuan_qc');
        Schema::dropIfExists('progres_produksi');
        Schema::dropIfExists('batch_produksi');
        Schema::dropIfExists('detail_permintaan_bahan');
        Schema::dropIfExists('permintaan_bahan');
        Schema::dropIfExists('detail_bom');
        Schema::dropIfExists('bom_produksi');
        Schema::dropIfExists('penugasan_operator');
        Schema::dropIfExists('alokasi_mesin');
        Schema::dropIfExists('jadwal_tahap');
        Schema::dropIfExists('jadwal_produksi');
        Schema::dropIfExists('spk_tahap');
        Schema::dropIfExists('spk_produksi');
        Schema::dropIfExists('permintaan_produksi');
    }
};
