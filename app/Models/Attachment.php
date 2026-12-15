<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Attachment extends Model
{
    public $timestamps = false;

    protected $table = 'attachments';

    protected $fillable = [
        'attachable_type',
        'attachable_id',
        'kategori',
        'file_path',
        'nama_asli',
        'mime_type',
        'ukuran_bytes',
        'uploaded_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'ukuran_bytes' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
