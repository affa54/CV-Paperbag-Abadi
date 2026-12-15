<?php

namespace App\Services;

use App\Models\HargaDasarCustom;
use App\Models\HargaProduk;
use App\Models\OpsiCustom;
use App\Models\TarifCustom;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PricingService
{
    public function resolveReadyStockPrice(int $produkId, int $qty, ?Carbon $date = null): HargaProduk
    {
        $tanggal = ($date ?? now())->toDateString();

        $harga = HargaProduk::query()
            ->where('produk_id', $produkId)
            ->where('is_active', true)
            ->where('min_qty', '<=', $qty)
            ->where(function ($q) use ($qty) {
                $q->whereNull('max_qty')->orWhere('max_qty', '>=', $qty);
            })
            ->whereDate('berlaku_mulai', '<=', $tanggal)
            ->where(function ($q) use ($tanggal) {
                $q->whereNull('berlaku_sampai')->orWhereDate('berlaku_sampai', '>=', $tanggal);
            })
            ->orderByDesc('min_qty')
            ->orderByDesc('id')
            ->first();

        if (! $harga) {
            throw new RuntimeException("Harga berlaku untuk produk #{$produkId} pada jumlah {$qty} pcs belum ditetapkan oleh Asisten Pimpinan.");
        }

        return $harga;
    }

    public function resolveCustomBasePrice(int $qty, ?int $produkId = null, ?int $bahanBakuId = null, ?Carbon $date = null): HargaDasarCustom
    {
        $tanggal = ($date ?? now())->toDateString();

        $baseQuery = HargaDasarCustom::query()
            ->where('is_active', true)
            ->where('min_qty', '<=', $qty)
            ->where(function ($q) use ($qty) {
                $q->whereNull('max_qty')->orWhere('max_qty', '>=', $qty);
            })
            ->whereDate('berlaku_mulai', '<=', $tanggal)
            ->where(function ($q) use ($tanggal) {
                $q->whereNull('berlaku_sampai')->orWhereDate('berlaku_sampai', '>=', $tanggal);
            });

        if ($produkId) {
            $match = (clone $baseQuery)->where('produk_id', $produkId)->orderByDesc('min_qty')->first();
            if ($match) {
                return $match;
            }
        }

        if ($bahanBakuId) {
            $match = (clone $baseQuery)->where('bahan_baku_id', $bahanBakuId)->orderByDesc('min_qty')->first();
            if ($match) {
                return $match;
            }
        }

        $fallback = (clone $baseQuery)->orderByDesc('min_qty')->orderByDesc('id')->first();
        if (! $fallback) {
            throw new RuntimeException('Aturan harga dasar custom belum ditetapkan oleh Asisten Pimpinan.');
        }

        return $fallback;
    }

    /**
     * Menghitung kalkulasi harga custom dari daftar tarif Asisten Pimpinan.
     *
     * @param  array<int, int>  $opsiIds
     * @return array<string, mixed>
     */
    public function calculateCustomPrice(int $qty, array $opsiIds = [], ?int $produkId = null, ?int $bahanBakuId = null): array
    {
        $baseRule = $this->resolveCustomBasePrice($qty, $produkId, $bahanBakuId);
        $basePerPcs = (float) $baseRule->harga_dasar_per_pcs;
        $baseTotal = $basePerPcs * $qty;

        $tanggal = now()->toDateString();
        $breakdown = [];
        $totalOpsi = 0.0;

        foreach (array_unique(array_filter($opsiIds)) as $opsiId) {
            /** @var OpsiCustom|null $opsi */
            $opsi = OpsiCustom::query()->find($opsiId);
            if (! $opsi) {
                continue;
            }

            $tarif = TarifCustom::query()
                ->where('opsi_custom_id', $opsi->id)
                ->where('is_active', true)
                ->where('min_qty', '<=', $qty)
                ->where(function ($q) use ($qty) {
                    $q->whereNull('max_qty')->orWhere('max_qty', '>=', $qty);
                })
                ->whereDate('berlaku_mulai', '<=', $tanggal)
                ->where(function ($q) use ($tanggal) {
                    $q->whereNull('berlaku_sampai')->orWhereDate('berlaku_sampai', '>=', $tanggal);
                })
                ->orderByDesc('min_qty')
                ->orderByDesc('id')
                ->first();

            if (! $tarif) {
                continue;
            }

            $pengali = $tarif->tipe_tarif === 'per_pcs' ? $qty : 1;
            $subtotal = (float) $tarif->nominal * $pengali;
            $totalOpsi += $subtotal;

            $breakdown[] = [
                'opsi_custom_id' => $opsi->id,
                'tarif_custom_id' => $tarif->id,
                'kategori_snapshot' => $opsi->kategori,
                'nama_opsi_snapshot' => $opsi->nama_opsi,
                'tipe_tarif_snapshot' => $tarif->tipe_tarif,
                'nominal_snapshot' => (float) $tarif->nominal,
                'jumlah_pengali' => $pengali,
                'subtotal' => $subtotal,
            ];
        }

        return [
            'harga_dasar_custom_id' => $baseRule->id,
            'harga_dasar_per_pcs' => $basePerPcs,
            'harga_dasar_total' => $baseTotal,
            'total_biaya_opsi' => $totalOpsi,
            'harga_kalkulasi_total' => $baseTotal + $totalOpsi,
            'breakdown' => $breakdown,
        ];
    }

    public function createHargaProduk(array $data, User $actor): HargaProduk
    {
        return DB::transaction(function () use ($data, $actor) {
            // Nonaktifkan aturan harga lama untuk rentang min_qty yang sama agar riwayat tetap tersimpan.
            HargaProduk::query()
                ->where('produk_id', $data['produk_id'])
                ->where('min_qty', $data['min_qty'])
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'berlaku_sampai' => now()->toDateString(),
                ]);

            return HargaProduk::create($data + [
                'is_active' => true,
                'ditetapkan_oleh' => $actor->id,
            ]);
        });
    }
}
