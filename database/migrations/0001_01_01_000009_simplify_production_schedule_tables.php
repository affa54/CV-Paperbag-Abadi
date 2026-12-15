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
                UPDATE spk_produksi
                SET rencana_mulai = (SELECT rencana_mulai FROM jadwal_produksi WHERE spk_produksi_id = spk_produksi.id),
                    rencana_selesai = (SELECT rencana_selesai FROM jadwal_produksi WHERE spk_produksi_id = spk_produksi.id),
                    aktual_mulai = (SELECT aktual_mulai FROM jadwal_produksi WHERE spk_produksi_id = spk_produksi.id),
                    aktual_selesai = (SELECT aktual_selesai FROM jadwal_produksi WHERE spk_produksi_id = spk_produksi.id),
                    jadwal_status = (SELECT status FROM jadwal_produksi WHERE spk_produksi_id = spk_produksi.id),
                    catatan_jadwal = (SELECT catatan FROM jadwal_produksi WHERE spk_produksi_id = spk_produksi.id),
                    dijadwalkan_oleh = (SELECT dijadwalkan_oleh FROM jadwal_produksi WHERE spk_produksi_id = spk_produksi.id)
                WHERE EXISTS (SELECT 1 FROM jadwal_produksi WHERE spk_produksi_id = spk_produksi.id)
            SQL);
        }

        if (Schema::hasTable('jadwal_tahap')) {
            DB::statement(<<<'SQL'
                UPDATE spk_tahap
                SET jadwal_mulai = (SELECT rencana_mulai FROM jadwal_tahap WHERE spk_tahap_id = spk_tahap.id),
                    jadwal_selesai = (SELECT rencana_selesai FROM jadwal_tahap WHERE spk_tahap_id = spk_tahap.id),
                    urutan_antrean = (SELECT urutan_antrean FROM jadwal_tahap WHERE spk_tahap_id = spk_tahap.id),
                    jadwal_status = (SELECT status FROM jadwal_tahap WHERE spk_tahap_id = spk_tahap.id)
                WHERE EXISTS (SELECT 1 FROM jadwal_tahap WHERE spk_tahap_id = spk_tahap.id)
            SQL);
        }

        if (Schema::hasTable('alokasi_mesin') && Schema::hasColumn('alokasi_mesin', 'jadwal_tahap_id')) {
            Schema::table('alokasi_mesin', function (Blueprint $table) {
                $table->foreignId('spk_tahap_id')->nullable()->after('id')->constrained('spk_tahap')->restrictOnDelete();
            });

            if (Schema::hasTable('jadwal_tahap')) {
                DB::statement(<<<'SQL'
                    UPDATE alokasi_mesin
                    SET spk_tahap_id = (SELECT spk_tahap_id FROM jadwal_tahap WHERE jadwal_tahap.id = alokasi_mesin.jadwal_tahap_id)
                    WHERE EXISTS (SELECT 1 FROM jadwal_tahap WHERE jadwal_tahap.id = alokasi_mesin.jadwal_tahap_id)
                SQL);
            }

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
                   COALESCE(jadwal_status, 'terjadwal'), catatan_jadwal, dijadwalkan_oleh, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
            FROM spk_produksi
            WHERE rencana_mulai IS NOT NULL AND rencana_selesai IS NOT NULL AND dijadwalkan_oleh IS NOT NULL
        SQL);

        DB::statement(<<<'SQL'
            INSERT INTO jadwal_tahap
                (jadwal_produksi_id, spk_tahap_id, rencana_mulai, rencana_selesai, urutan_antrean, status, created_at, updated_at)
            SELECT jadwal.id, tahap.id, tahap.jadwal_mulai, tahap.jadwal_selesai,
                   COALESCE(tahap.urutan_antrean, 1), COALESCE(tahap.jadwal_status, 'terjadwal'), CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
            FROM spk_tahap AS tahap
            INNER JOIN jadwal_produksi AS jadwal ON jadwal.spk_produksi_id = tahap.spk_produksi_id
            WHERE tahap.jadwal_mulai IS NOT NULL AND tahap.jadwal_selesai IS NOT NULL
        SQL);

        if (Schema::hasTable('alokasi_mesin') && Schema::hasColumn('alokasi_mesin', 'spk_tahap_id')) {
            Schema::table('alokasi_mesin', function (Blueprint $table) {
                $table->foreignId('jadwal_tahap_id')->nullable()->after('id')->constrained('jadwal_tahap')->restrictOnDelete();
            });

            DB::statement(<<<'SQL'
                UPDATE alokasi_mesin
                SET jadwal_tahap_id = (SELECT id FROM jadwal_tahap WHERE jadwal_tahap.spk_tahap_id = alokasi_mesin.spk_tahap_id)
                WHERE EXISTS (SELECT 1 FROM jadwal_tahap WHERE jadwal_tahap.spk_tahap_id = alokasi_mesin.spk_tahap_id)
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
