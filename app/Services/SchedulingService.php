<?php

namespace App\Services;

use App\Enums\StatusSpk;
use App\Models\AlokasiMesin;
use App\Models\SpkProduksi;
use App\Models\SpkTahap;
use App\Models\User;
use App\Support\AuditLogger;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SchedulingService
{
    /**
     * Menjadwalkan SPK dan tahapan beserta pengecekan benturan mesin.
     *
     * @param  array<int, array<string, mixed>>  $tahapSchedules
     */
    public function scheduleSpk(SpkProduksi $spk, array $data, array $tahapSchedules, User $actor): SpkProduksi
    {
        return DB::transaction(function () use ($spk, $data, $tahapSchedules, $actor) {
            $spk->update([
                'rencana_mulai' => Carbon::parse($data['rencana_mulai']),
                'rencana_selesai' => Carbon::parse($data['rencana_selesai']),
                'jadwal_status' => 'terjadwal',
                'catatan_jadwal' => $data['catatan'] ?? null,
                'dijadwalkan_oleh' => $actor->id,
            ]);

            foreach ($tahapSchedules as $row) {
                $mulai = Carbon::parse($row['rencana_mulai']);
                $selesai = Carbon::parse($row['rencana_selesai']);

                if ($selesai->lessThanOrEqualTo($mulai)) {
                    throw new RuntimeException('Waktu selesai tahapan harus lebih lambat dari waktu mulai.');
                }

                $tahap = SpkTahap::query()
                    ->where('spk_produksi_id', $spk->id)
                    ->findOrFail($row['spk_tahap_id']);
                $tahap->update([
                    'jadwal_mulai' => $mulai,
                    'jadwal_selesai' => $selesai,
                    'urutan_antrean' => (int) ($row['urutan_antrean'] ?? 1),
                    'jadwal_status' => 'terjadwal',
                ]);

                if (! empty($row['mesin_id'])) {
                    $mesinId = (int) $row['mesin_id'];
                    $bentrok = AlokasiMesin::query()
                        ->where('mesin_id', $mesinId)
                        ->where('spk_tahap_id', '!=', $tahap->id)
                        ->where('status', 'dialokasikan')
                        ->where(function ($q) use ($mulai, $selesai) {
                            $q->where('mulai', '<', $selesai)->where('selesai', '>', $mulai);
                        })
                        ->exists();

                    if ($bentrok) {
                        throw new RuntimeException('Jadwal mesin bertabrakan dengan alokasi tahapan produksi lain.');
                    }

                    AlokasiMesin::query()->updateOrCreate(
                        ['spk_tahap_id' => $tahap->id],
                        [
                            'mesin_id' => $mesinId,
                            'mulai' => $mulai,
                            'selesai' => $selesai,
                            'status' => 'dialokasikan',
                        ]
                    );
                } else {
                    AlokasiMesin::query()->where('spk_tahap_id', $tahap->id)->delete();
                }
            }

            if ($spk->status === StatusSpk::DRAF) {
                $spk->update(['status' => StatusSpk::DIJADWALKAN]);
            }

            AuditLogger::record('jadwalkan_spk', $actor, $spk, $spk->nomor_spk);

            return $spk->load('tahapan.alokasiMesin.mesin');
        });
    }
}
