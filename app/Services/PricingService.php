<?php

namespace App\Services;

use App\Models\HargaDasarCustom;
use App\Models\HargaProduk;
use App\Models\OpsiCustom;
use App\Models\Produk;
use App\Models\TarifCustom;
use App\Models\User;
use App\Models\UsulanHarga;
use App\Support\AuditLogger;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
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
            ->orderByDesc('berlaku_mulai')
            ->orderByDesc('id')
            ->first();

        if (! $harga) {
            throw new RuntimeException("Harga berlaku untuk produk #{$produkId} pada jumlah {$qty} pcs belum ditetapkan oleh Pimpinan.");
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

        $fallback = $baseQuery
            ->where(fn ($query) => $query->whereNull('produk_id')->orWhere('produk_id', $produkId))
            ->where(fn ($query) => $query->whereNull('bahan_baku_id')->orWhere('bahan_baku_id', $bahanBakuId))
            ->orderByDesc('produk_id')->orderByDesc('bahan_baku_id')
            ->orderByDesc('min_qty')->orderByDesc('berlaku_mulai')->orderByDesc('id')->first();
        if (! $fallback || $fallback->harga_dasar_per_pcs <= 0 || $qty < 1) {
            throw new RuntimeException('Aturan harga dasar custom belum ditetapkan oleh Pimpinan.');
        }

        return $fallback;
    }

    /**
     * Menghitung kalkulasi harga custom dari daftar tarif Pimpinan.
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
            if (! $opsi?->is_active) {
                throw new RuntimeException('Opsi Custom tidak aktif.');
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
                ->orderByDesc('berlaku_mulai')
                ->orderByDesc('id')
                ->first();

            if (! $tarif) {
                throw new RuntimeException("Tarif untuk {$opsi->nama_opsi} belum tersedia pada jumlah ini.");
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

    public function record(string $jenis, array $data, User $actor): UsulanHarga
    {
        Gate::forUser($actor)->authorize('manage-pricing');

        return DB::transaction(function () use ($jenis, $data, $actor) {
            $draft = UsulanHarga::create(['jenis' => $jenis, 'rincian' => $data, 'dicatat_oleh' => $actor->id]);
            AuditLogger::record('catat_usulan_harga', $actor, $draft, null, null, $data);

            return Gate::forUser($actor)->allows('approve-pricing') ? $this->decide($draft, true, $actor) : $draft;
        });
    }

    public function decide(UsulanHarga $draft, bool $approve, User $actor): UsulanHarga
    {
        Gate::forUser($actor)->authorize('approve-pricing');

        return DB::transaction(function () use ($draft, $approve, $actor) {
            $draft = UsulanHarga::query()->lockForUpdate()->findOrFail($draft->id);
            if ($draft->status !== 'menunggu') {
                throw ValidationException::withMessages(['harga' => 'Usulan ini sudah diputuskan.']);
            }
            if ($approve) {
                $data = $draft->rincian;
                $class = match ($draft->jenis) {
                    'harga_produk' => HargaProduk::class,
                    'harga_dasar_custom' => HargaDasarCustom::class,
                    'tarif_custom' => TarifCustom::class,
                };
                if (isset($data['produk_id'])) {
                    Produk::query()->where('is_active', true)->where('jenis_produk', $draft->jenis === 'harga_produk' ? 'ready_stock' : 'custom_template')->lockForUpdate()->findOrFail($data['produk_id']);
                }
                if (isset($data['opsi_custom_id'])) {
                    OpsiCustom::query()->where('is_active', true)->lockForUpdate()->findOrFail($data['opsi_custom_id']);
                }
                if (isset($data['kode_aturan']) && HargaDasarCustom::where('kode_aturan', $data['kode_aturan'])->exists()) {
                    throw ValidationException::withMessages(['harga' => 'Kode aturan sudah digunakan. Tolak usulan dan catat kode baru.']);
                }
                $start = Carbon::parse($data['berlaku_mulai'])->startOfDay();
                $scope = match ($draft->jenis) {
                    'harga_produk' => ['produk_id'],
                    'harga_dasar_custom' => ['produk_id', 'bahan_baku_id'],
                    'tarif_custom' => ['opsi_custom_id'],
                };
                $same = $class::query()->where('is_active', true)
                    ->where('min_qty', $data['min_qty'])->where('max_qty', $data['max_qty'] ?? null)
                    ->where(fn ($q) => $q->whereNull('berlaku_sampai')->orWhereDate('berlaku_sampai', '>=', $start))
                    ->when(isset($data['berlaku_sampai']), fn ($q) => $q->whereDate('berlaku_mulai', '<=', $data['berlaku_sampai']));
                foreach ($scope as $key) {
                    $same->where($key, $data[$key] ?? null);
                }
                foreach ($same->lockForUpdate()->get() as $current) {
                    if ($current->berlaku_mulai->gte($start)) {
                        throw ValidationException::withMessages(['harga' => 'Masa berlaku bertabrakan dengan tarif yang sudah dijadwalkan.']);
                    }
                    $current->update(['berlaku_sampai' => $start->copy()->subDay()->toDateString()]);
                }
                $data['ditetapkan_oleh'] = $actor->id;
                $data['is_active'] = true;
                $price = $class::create($data);
                $draft->{$draft->jenis.'_id'} = $price->id;
                AuditLogger::record('set_'.$draft->jenis, $actor, $price, null, null, $data);
            }
            $draft->diputuskan_oleh = $actor->id;
            $draft->diputuskan_at = now();
            $draft->status = $approve ? 'disetujui' : 'ditolak';
            $draft->save();
            AuditLogger::record('keputusan_harga', $actor, $draft, null, null, $draft->only(['status', 'dicatat_oleh', 'diputuskan_oleh']));

            return $draft;
        });
    }
}
