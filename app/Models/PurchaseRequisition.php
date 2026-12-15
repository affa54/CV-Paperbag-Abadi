<?php

namespace App\Models;

use App\Enums\StatusPengadaan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseRequisition extends Model
{
    protected $table = 'purchase_requisition';

    protected $fillable = [
        'nomor_pr',
        'tanggal_pr',
        'tanggal_dibutuhkan',
        'alasan',
        'status',
        'dibuat_oleh',
        'disetujui_oleh',
        'disetujui_at',
        'catatan_keputusan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pr' => 'date',
            'tanggal_dibutuhkan' => 'date',
            'status' => StatusPengadaan::class,
            'disetujui_at' => 'datetime',
        ];
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function detailPr(): HasMany
    {
        return $this->hasMany(DetailPr::class, 'purchase_requisition_id');
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'purchase_requisition_id');
    }
}
