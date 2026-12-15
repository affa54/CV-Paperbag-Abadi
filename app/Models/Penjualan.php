<?php

namespace App\Models;

use App\Enums\StatusPenjualan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Penjualan extends Model
{
    protected $table = 'penjualan';

    protected $fillable = [
        'nomor_penjualan', 'dp_persen', 'kontak_snapshot', 'tujuan_snapshot',
        'pelanggan_id',
        'alamat_pelanggan_id',
        'jenis_penjualan',
        'sumber_pelayanan',
        'metode_penyerahan',
        'tanggal_transaksi',
        'jadwal_pengiriman', 'tanggal_diminta', 'tanggal_disepakati', 'form_id',
        'status',
        'subtotal',
        'biaya_tambahan',
        'diskon',
        'total_harga',
        'catatan',
        'dibuat_oleh',
        'disahkan_oleh',
        'disahkan_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_transaksi' => 'date',
            'kontak_snapshot' => 'array',
            'tujuan_snapshot' => 'array',
            'dp_persen' => 'integer',
            'jadwal_pengiriman' => 'date',
            'tanggal_diminta' => 'date',
            'tanggal_disepakati' => 'date',
            'status' => StatusPenjualan::class,
            'subtotal' => 'decimal:2',
            'biaya_tambahan' => 'decimal:2',
            'diskon' => 'decimal:2',
            'total_harga' => 'decimal:2',
            'disahkan_at' => 'datetime',
        ];
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id');
    }

    public function alamatPelanggan(): BelongsTo
    {
        return $this->belongsTo(AlamatPelanggan::class, 'alamat_pelanggan_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function pengesah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disahkan_oleh');
    }

    public function detailPenjualan(): HasMany
    {
        return $this->hasMany(DetailPenjualan::class, 'penjualan_id');
    }

    public function penawaranHarga(): HasMany
    {
        return $this->hasMany(PenawaranHarga::class, 'penjualan_id');
    }

    public function persetujuanPelanggan(): HasMany
    {
        return $this->hasMany(PersetujuanPelanggan::class, 'penjualan_id');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'penjualan_id');
    }

    public function pembatalan(): HasOne
    {
        return $this->hasOne(PembatalanPenjualan::class, 'penjualan_id')->latestOfMany();
    }

    public function alokasiStok(): HasMany
    {
        return $this->hasMany(AlokasiStok::class, 'penjualan_id');
    }

    public function penyiapanBarang(): HasMany
    {
        return $this->hasMany(PenyiapanBarang::class, 'penjualan_id');
    }

    public function pengeluaranBarang(): HasMany
    {
        return $this->hasMany(PengeluaranBarang::class, 'penjualan_id');
    }

    public function pengiriman(): HasMany
    {
        return $this->hasMany(Pengiriman::class, 'penjualan_id');
    }

    public function riwayatStatus(): MorphMany
    {
        return $this->morphMany(RiwayatStatus::class, 'document');
    }

    public function tujuan(): ?AlamatPelanggan
    {
        return $this->tujuan_snapshot ? new AlamatPelanggan($this->tujuan_snapshot) : $this->alamatPelanggan;
    }

    public function namaPemesan(): string
    {
        return $this->kontak_snapshot['nama'] ?? $this->pelanggan->nama;
    }

    public function teleponPemesan(): ?string
    {
        return $this->kontak_snapshot ? $this->kontak_snapshot['no_telepon'] : $this->pelanggan->no_telepon;
    }

    public function verifiedTotal(): float
    {
        return round($this->pembayaran->where('status_verifikasi', 'tervalidasi')->sum('nominal'), 2);
    }

    public function canEditReadyDraft(): bool
    {
        return $this->jenis_penjualan === 'ready_stock' && $this->status === StatusPenjualan::DRAF
            && ! $this->disahkan_at && ! $this->pembayaran->contains(fn (Pembayaran $payment): bool => $payment->status_verifikasi !== 'ditolak')
            && ! $this->alokasiStok()->exists();
    }

    public function readyDraftVersion(): string
    {
        return hash('sha256', $this->id.'|'.implode(',', $this->detailPenjualan->modelKeys()));
    }

    public function canIssueReceipt(): bool
    {
        return $this->disahkan_at !== null && ! in_array($this->status, [StatusPenjualan::DIBATALKAN, StatusPenjualan::MENUNGGU_PEMBATALAN], true);
    }
}
