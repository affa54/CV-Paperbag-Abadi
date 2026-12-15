<?php

namespace App\Services;

use App\Models\Penjualan;
use RuntimeException;

final class PaymentTerms
{
    public static function percentage(Penjualan $sale): ?int
    {
        $value = $sale->dp_persen ?? config('payments.'.$sale->jenis_penjualan);
        if (! is_numeric($value) || ! ctype_digit((string) $value) || $value > 100) {
            return null;
        }

        return (int) $value;
    }

    public static function blocker(Penjualan $sale, bool $release = false): ?string
    {
        $percent = self::percentage($sale);
        if ($percent === null) {
            return 'Syarat pembayaran belum ditetapkan. Hubungi Pimpinan sebelum melanjutkan transaksi.';
        }
        if ($sale->total_harga <= 0) {
            return 'Periksa harga pesanan sebelum melanjutkan.';
        }

        $total = (int) round($sale->total_harga * 100);
        $minimum = $release ? $total : (int) ceil($total * $percent / 100);
        $short = $minimum - (int) round($sale->verifiedTotal() * 100);
        if ($short <= 0) {
            return null;
        }

        $rule = $release ? 'Lunasi tagihan sebelum barang keluar.' : "Pembayaran minimal {$percent}% sebelum pengesahan.";

        return $rule.' Masih perlu verifikasi Rp '.number_format($short / 100, 2, ',', '.').'.';
    }

    public static function enforce(Penjualan $sale, bool $release = false): void
    {
        if ($message = self::blocker($sale, $release)) {
            throw new RuntimeException($message);
        }

        $sale->dp_persen ??= self::percentage($sale);
        $sale->kontak_snapshot ??= $sale->pelanggan->only(['nama', 'no_telepon']);
        $sale->tujuan_snapshot ??= $sale->alamatPelanggan?->only(['nama_penerima', 'no_telepon', 'alamat_lengkap', 'kota', 'kode_pos']);
        $sale->save();
    }
}
