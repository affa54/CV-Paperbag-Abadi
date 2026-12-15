<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DesainCustom extends Model
{
    protected $table = 'desain_custom';

    protected $fillable = [
        'revisi_custom_id',
        'versi_desain',
        'file_path',
        'nama_file_asli',
        'catatan_desain',
        'status_desain',
        'diunggah_oleh',
    ];

    protected function casts(): array
    {
        return [
            'versi_desain' => 'integer',
        ];
    }

    public function revisiCustom(): BelongsTo
    {
        return $this->belongsTo(RevisiCustom::class, 'revisi_custom_id');
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }
}
