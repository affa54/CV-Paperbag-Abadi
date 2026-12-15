<?php

namespace App\Services;

use App\Enums\StatusSpk;
use App\Models\AlokasiMesin;
use App\Models\Mesin;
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
            $spk = SpkProduksi::lockForUpdate()->findOrFail($spk->id);
            $spk->ensureOpen();
            $rows = collect($tahapSchedules)->keyBy('spk_tahap_id');
            $stages = $spk->tahapan()->with('penugasanOperator')->lockForUpdate()->get();
            if (count($tahapSchedules) !== $stages->count() || $stages->isEmpty() || $stages->pluck('id')->diff($rows->keys())->isNotEmpty()) {
                throw new RuntimeException('Jadwalkan setiap tahap SPK ini tepat satu kali.');
            }
            $previousEnd = Carbon::parse($data['rencana_mulai']);
            $end = Carbon::parse($data['rencana_selesai']);
            $machines = Mesin::whereIn('id', $rows->pluck('mesin_id')->filter())->where('status', 'aktif')->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($spk->rencana_mulai && blank($data['catatan'] ?? null)) {
                throw new RuntimeException('Catat alasan perubahan jadwal atau prioritas.');
            }
            $spk->update([
                'prioritas' => $data['prioritas'] ?? $spk->prioritas,
                'rencana_mulai' => Carbon::parse($data['rencana_mulai']),
                'rencana_selesai' => Carbon::parse($data['rencana_selesai']),
                'jadwal_status' => 'terjadwal',
                'catatan_jadwal' => $data['catatan'] ?? null,
                'dijadwalkan_oleh' => $actor->id,
            ]);

            foreach ($stages as $tahap) {
                $row = $rows->get($tahap->id);
                $mulai = Carbon::parse($row['rencana_mulai']);
                $selesai = Carbon::parse($row['rencana_selesai']);

                if ($selesai->lessThanOrEqualTo($mulai)) {
                    throw new RuntimeException('Waktu selesai tahapan harus lebih lambat dari waktu mulai.');
                }

                if ($mulai->lt($previousEnd) || $selesai->gt($end)) {
                    throw new RuntimeException('Urutan atau rentang waktu tahap tidak sesuai jadwal SPK.');
                }
                $previousEnd = $selesai;
                $this->checkOperators($tahap, $tahap->penugasanOperator->pluck('operator_id')->all(), $mulai, $selesai);
                $tahap->update([
                    'jadwal_mulai' => $mulai,
                    'jadwal_selesai' => $selesai,
                    'urutan_antrean' => (int) ($row['urutan_antrean'] ?? 1),
                    'jadwal_status' => 'terjadwal',
                ]);

                if (! empty($row['mesin_id'])) {
                    $mesinId = (int) $row['mesin_id'];
                    $machine = $machines->get($mesinId);
                    if (! $machine || ($machine->tahap_produksi_id && $machine->tahap_produksi_id !== $tahap->tahap_produksi_id)) {
                        throw new RuntimeException('Mesin tidak aktif atau tidak sesuai tahap.');
                    }
                    $bentrok = AlokasiMesin::query()
                        ->where('mesin_id', $mesinId)
                        ->whereNotIn('spk_tahap_id', $stages->modelKeys())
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

    public function checkOperators(SpkTahap $stage, array $ids, ?Carbon $start, ?Carbon $end): void
    {
        if (! $ids) {
            return;
        }
        $operators = User::whereIn('id', $ids)->where('is_active', true)
            ->whereHas('role', fn ($q) => $q->where('kode', 'operator_produksi')->where('is_active', true))
            ->orderBy('id')->lockForUpdate()->get();
        if ($operators->count() !== count(array_unique($ids))) {
            throw new RuntimeException('Pilih operator aktif.');
        }
        if ($start && $end && SpkTahap::where('spk_produksi_id', '!=', $stage->spk_produksi_id)
            ->where('jadwal_mulai', '<', $end)->where('jadwal_selesai', '>', $start)
            ->whereHas('penugasanOperator', fn ($q) => $q->whereIn('operator_id', $ids))->exists()) {
            throw new RuntimeException('Jadwal operator bertabrakan dengan SPK lain.');
        }
    }
}
