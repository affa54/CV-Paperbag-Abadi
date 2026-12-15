<?php

namespace App\Support;

use App\Models\RiwayatStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class StatusHistoryLogger
{
    public static function record(
        Model $document,
        string $nomorDokumen,
        ?string $statusDari,
        string $statusKe,
        ?string $keterangan = null,
        ?User $user = null,
    ): RiwayatStatus {
        return RiwayatStatus::create([
            'document_type' => $document->getMorphClass(),
            'document_id' => $document->getKey(),
            'nomor_dokumen' => $nomorDokumen,
            'status_dari' => $statusDari,
            'status_ke' => $statusKe,
            'keterangan' => $keterangan,
            'user_id' => ($user ?? auth()->user())?->id,
            'created_at' => now(),
        ]);
    }
}
