<?php

namespace App\Services;

use App\Models\PengajuanQc;
use App\Models\Rework;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReworkService
{
    public function __construct(protected QcService $qcService) {}

    public function recordAndSubmitReQc(Rework $rework, array $data, User $actor): PengajuanQc
    {
        return DB::transaction(function () use ($rework, $data, $actor) {
            $locked = Rework::query()->with('spkTahap')->whereKey($rework->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, ['menunggu_perbaikan', 'sedang_diperbaiki'], true)) {
                throw new RuntimeException('Rework ini tidak dalam status dapat dikerjakan.');
            }

            $qtyDiperbaiki = (int) $data['qty_diperbaiki'];
            if ($qtyDiperbaiki <= 0 || $qtyDiperbaiki > $locked->qty_gagal_awal) {
                throw new RuntimeException('Jumlah diperbaiki harus valid dan tidak melebihi jumlah gagal awal.');
            }

            $locked->update([
                'qty_diperbaiki' => $qtyDiperbaiki,
                'tindakan_perbaikan' => $data['tindakan_perbaikan'],
                'waktu_mulai' => $locked->waktu_mulai ?? now(),
                'waktu_selesai' => now(),
                'status' => 'siap_qc_ulang',
                'catatan' => $data['catatan'] ?? null,
            ]);

            AuditLogger::record('selesaikan_rework', $actor, $locked, $locked->nomor_rework);

            // Selesai diperbaiki TIDAK otomatis lolos; wajib diajukan QC ulang.
            return $this->qcService->submitForQc(
                tahap: $locked->spkTahap,
                qty: $qtyDiperbaiki,
                catatan: 'QC Ulang atas rework '.$locked->nomor_rework,
                actor: $actor,
                rework: $locked,
            );
        });
    }
}
