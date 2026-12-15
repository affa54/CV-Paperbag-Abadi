<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class DocumentNumberGenerator
{
    /**
     * Menghasilkan nomor dokumen unik berurutan per bulan dengan format PREFIX-YYYYMM-0001.
     */
    public static function next(string $table, string $column, string $prefix): string
    {
        $ym = now()->format('Ym');
        $like = "{$prefix}-{$ym}-%";

        $latest = DB::table($table)
            ->where($column, 'like', $like)
            ->orderByDesc($column)
            ->lockForUpdate()
            ->value($column);

        $nextSeq = 1;
        if (is_string($latest) && preg_match('/-(\d+)$/', $latest, $m)) {
            $nextSeq = ((int) $m[1]) + 1;
        }

        return sprintf('%s-%s-%04d', $prefix, $ym, $nextSeq);
    }
}
