<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spk_produksi', function (Blueprint $table) {
            $table->dateTime('rencana_mulai')->nullable()->index();
            $table->dateTime('rencana_selesai')->nullable()->index();
            $table->dateTime('aktual_mulai')->nullable();
            $table->dateTime('aktual_selesai')->nullable();
            $table->string('jadwal_status', 40)->nullable()->index();
            $table->text('catatan_jadwal')->nullable();
            $table->foreignId('dijadwalkan_oleh')->nullable()->constrained('users')->restrictOnDelete();
        });

        Schema::table('spk_tahap', function (Blueprint $table) {
            $table->dateTime('jadwal_mulai')->nullable()->index();
            $table->dateTime('jadwal_selesai')->nullable()->index();
            $table->unsignedSmallInteger('urutan_antrean')->nullable();
            $table->string('jadwal_status', 40)->nullable()->index();
        });

        if (Schema::hasTable('jadwal_produksi')) {
            DB::statement(<<<'SQL'
                UPDATE spk_produksi AS spk
                INNER JOIN jadwal_produksi AS jadwal ON jadwal.spk_produksi_id = spk.id
                SET spk.rencana_mulai = jadwal.rencana_mulai,
                    spk.rencana_selesai = jadwal.rencana_selesai,
                    spk.aktual_mulai = jadwal.aktual_mulai,
                    spk.aktual_selesai = jadwal.aktual_selesai,
                    spk.jadwal_status = jadwal.status,
                    spk.catatan_jadwal = jadwal.catatan,
                    spk.dijadwalkan_oleh = jadwal.dijadwalkan_oleh
            SQL);
        }

        if (Schema::hasTable('jadwal_tahap')) {
            DB::statement(<<<'SQL'
                UPDATE spk_tahap AS tahap
                INNER JOIN jadwal_tahap AS jadwal ON jadwal.spk_tahap_id = tahap.id
                SET tahap.jadwal_mulai = jadwal.rencana_mulai,
                    tahap.jadwal_selesai = jadwal.rencana_selesai,
                    tahap.urutan_antrean = jadwal.urutan_antrean,
                    tahap.jadwal_status = jadwal.status
            SQL);
        }

        if (Schema::hasTable('alokasi_mesin') && Schema::hasColumn('alokasi_mesin', 'jadwal_tahap_id')) {
            Schema::table('alokasi_mesin', function (Blueprint $table) {
                $table->foreignId('spk_tahap_id')->nullable()->after('id')->constrained('spk_tahap')->restrictOnDelete();
            });

            DB::statement(<<<'SQL'
                UPDATE alokasi_mesin AS alokasi
                INNER JOIN jadwal_tahap AS jadwal ON jadwal.id = alokasi.jadwal_tahap_id
                SET alokasi.spk_tahap_id = jadwal.spk_tahap_id
            SQL);

            Schema::table('alokasi_mesin', function (Blueprint $table) {
                $table->dropForeign(['jadwal_tahap_id']);
                $table->dropColumn('jadwal_tahap_id');
            });
        }

        Schema::dropIfExists('jadwal_tahap');
        Schema::dropIfExists('jadwal_produksi');
    }

    public function down(): void
    {
        Schema::create('jadwal_produksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spk_produksi_id')->unique()->constrained('spk_produksi')->restrictOnDelete();
            $table->dateTime('rencana_mulai')->index();
            $table->dateTime('rencana_selesai')->index();
            $table->dateTime('aktual_mulai')->nullable();
            $table->dateTime('aktual_selesai')->nullable();
            $table->string('status', 40)->default('terjadwal')->index();
            $table->text('catatan')->nullable();
            $table->foreignId('dijadwalkan_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('jadwal_tahap', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_produksi_id')->constrained('jadwal_produksi')->restrictOnDelete();
            $table->foreignId('spk_tahap_id')->constrained('spk_tahap')->restrictOnDelete();
            $table->dateTime('rencana_mulai')->index();
            $table->dateTime('rencana_selesai')->index();
            $table->unsignedSmallInteger('urutan_antrean')->default(1);
            $table->string('status', 40)->default('terjadwal')->index();
            $table->timestamps();
        });

        DB::statement(<<<'SQL'
            INSERT INTO jadwal_produksi
                (spk_produksi_id, rencana_mulai, rencana_selesai, aktual_mulai, aktual_selesai, status, catatan, dijadwalkan_oleh, created_at, updated_at)
            SELECT id, rencana_mulai, rencana_selesai, aktual_mulai, aktual_selesai,
                   COALESCE(jadwal_status, 'terjadwal'), catatan_jadwal, dijadwalkan_oleh, NOW(), NOW()
            FROM spk_produksi
            WHERE rencana_mulai IS NOT NULL AND rencana_selesai IS NOT NULL AND dijadwalkan_oleh IS NOT NULL
        SQL);

        DB::statement(<<<'SQL'
            INSERT INTO jadwal_tahap
                (jadwal_produksi_id, spk_tahap_id, rencana_mulai, rencana_selesai, urutan_antrean, status, created_at, updated_at)
            SELECT jadwal.id, tahap.id, tahap.jadwal_mulai, tahap.jadwal_selesai,
                   COALESCE(tahap.urutan_antrean, 1), COALESCE(tahap.jadwal_status, 'terjadwal'), NOW(), NOW()
            FROM spk_tahap AS tahap
            INNER JOIN jadwal_produksi AS jadwal ON jadwal.spk_produksi_id = tahap.spk_produksi_id
            WHERE tahap.jadwal_mulai IS NOT NULL AND tahap.jadwal_selesai IS NOT NULL
        SQL);

        if (Schema::hasTable('alokasi_mesin') && Schema::hasColumn('alokasi_mesin', 'spk_tahap_id')) {
            Schema::table('alokasi_mesin', function (Blueprint $table) {
                $table->foreignId('jadwal_tahap_id')->nullable()->after('id')->constrained('jadwal_tahap')->restrictOnDelete();
            });

            DB::statement(<<<'SQL'
                UPDATE alokasi_mesin AS alokasi
                INNER JOIN jadwal_tahap AS jadwal ON jadwal.spk_tahap_id = alokasi.spk_tahap_id
                SET alokasi.jadwal_tahap_id = jadwal.id
            SQL);

            Schema::table('alokasi_mesin', function (Blueprint $table) {
                $table->dropForeign(['spk_tahap_id']);
                $table->dropColumn('spk_tahap_id');
            });
        }

        Schema::table('spk_tahap', function (Blueprint $table) {
            $table->dropColumn(['jadwal_mulai', 'jadwal_selesai', 'urutan_antrean', 'jadwal_status']);
        });

        Schema::table('spk_produksi', function (Blueprint $table) {
            $table->dropForeign(['dijadwalkan_oleh']);
            $table->dropColumn(['rencana_mulai', 'rencana_selesai', 'aktual_mulai', 'aktual_selesai', 'jadwal_status', 'catatan_jadwal', 'dijadwalkan_oleh']);
        });
    }
};
