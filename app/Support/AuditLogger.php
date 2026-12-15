<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogger
{
    /**
     * Catat aktivitas penting pengguna ke tabel audit_logs.
     */
    public static function record(
        string $action,
        ?User $user = null,
        ?Model $auditable = null,
        ?string $nomorDokumen = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?Request $request = null,
    ): AuditLog {
        $actor = $user ?? auth()->user();
        $req = $request ?? request();

        return AuditLog::create([
            'user_id' => $actor?->id,
            'role_kode' => $actor?->roleCode()?->value,
            'action' => $action,
            'auditable_type' => $auditable ? $auditable->getMorphClass() : null,
            'auditable_id' => $auditable?->getKey(),
            'nomor_dokumen' => $nomorDokumen,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $req?->ip(),
            'user_agent' => $req?->userAgent() ? mb_substr((string) $req->userAgent(), 0, 255) : null,
            'created_at' => now(),
        ]);
    }
}
