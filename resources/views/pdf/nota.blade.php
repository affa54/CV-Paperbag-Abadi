<!doctype html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Nota {{ $sale->nomor_penjualan }}</title>
<style>
@page { margin: 36pt 38pt 48pt }
body { font: 9pt "DejaVu Sans", sans-serif; color: #253047; line-height: 1.45 }
header { border-top: 5pt solid #333e5b; padding: 12pt 0; border-bottom: 2pt solid #f4c542 }
strong, h1 { color: #333e5b }
h1 { font-size: 17pt; margin: 0 }
h2 { margin: 14pt 0 6pt; font-size: 11pt }
table { width: 100%; border-collapse: collapse }
tr { page-break-inside: avoid }
td, th { padding: 6pt; vertical-align: top; text-align: left; border-bottom: 1px solid #e5e7eb }
th { background: #333e5b; color: white; font-size: 8pt }
.meta td { width: 50%; padding: 10pt 0 }
.right { text-align: right }
.summary { width: 58%; margin-left: 42%; page-break-inside: avoid }
.balance { background: #f6f7fb; font-weight: bold }
footer { position: fixed; bottom: -25pt; font-size: 8pt; color: #505c70 }
</style>
</head>
<body>
@php
    $rp = fn ($value) => 'Rp '.number_format($value, 2, ',', '.');
    $paid = $sale->verifiedTotal();
    $due = max(0, round($sale->total_harga - $paid, 2));
@endphp
<footer>CV Paperbag Abadi · {{ $sale->nomor_penjualan }} · Dicetak {{ now()->format('d/m/Y H:i') }} WIB</footer>
<header>
    <div style="float:right" class="right"><strong>NOTA PENJUALAN</strong><br>{{ $sale->nomor_penjualan }}</div>
    <h1>CV Paperbag Abadi</h1>
    {{ $sale->jenis_penjualan === 'custom' ? 'Pesanan Custom' : 'Ready Stock' }}
</header>
<table class="meta"><tr>
    <td>Kepada<br><strong>{{ $sale->pelanggan->nama }}</strong><br>{{ $sale->pelanggan->no_telepon }}
        <br>{{ $sale->alamatPelanggan?->alamat_lengkap }} {{ $sale->alamatPelanggan?->kota }}</td>
    <td class="right">Transaksi {{ $sale->tanggal_transaksi->format('d/m/Y') }}<br>Disahkan {{ $sale->disahkan_at->format('d/m/Y') }} · {{ $sale->pengesah?->name }}
        <br>{{ ucfirst(str_replace('_', ' ', $sale->metode_penyerahan)) }} · {{ $sale->status->label() }}</td>
</tr></table>
<h2>Rincian pesanan</h2>
<table>
<thead><tr><th>Produk dan spesifikasi</th><th class="right">Jumlah</th><th class="right">Harga per pcs</th><th class="right">Subtotal</th></tr></thead>
<tbody>@foreach($sale->detailPenjualan as $detail)
<tr><td>{{ $detail->nama_item_snapshot }}<br><small>{{ $detail->ukuran_snapshot }} · {{ $detail->bahan_snapshot }}</small></td>
    <td class="right">{{ number_format($detail->jumlah_pcs, 0, ',', '.') }}</td>
    <td class="right">{{ $rp($detail->harga_satuan_snapshot) }}</td><td class="right">{{ $rp($detail->subtotal) }}</td></tr>
@endforeach</tbody>
</table>
<table class="summary">
@foreach(['Subtotal' => $sale->subtotal, 'Biaya tambahan' => $sale->biaya_tambahan, 'Diskon' => -$sale->diskon, 'Total transaksi' => $sale->total_harga, 'Dibayar dan diverifikasi' => $paid] as $caption => $amount)
<tr><td>{{ $caption }}</td><td class="right">{{ $rp($amount) }}</td></tr>
@endforeach
<tr class="balance"><td>{{ $due > 0 || $paid <= 0 ? 'Sisa tagihan' : 'Lunas' }}</td><td class="right">{{ $rp($due) }}</td></tr>
</table>
<h2>Riwayat pembayaran</h2>
<table>
<thead><tr><th>Referensi</th><th>Tanggal</th><th>Jenis dan metode</th><th>Status</th><th class="right">Nominal</th></tr></thead>
<tbody>@forelse($sale->pembayaran as $payment)
<tr><td>{{ $payment->nomor_pembayaran }}</td><td>{{ $payment->tanggal_bayar->format('d/m/Y') }}</td>
<td>{{ strtoupper($payment->jenis_pembayaran) }} · {{ $payment->metode_pembayaran }}</td><td>{{ str_replace('_', ' ', $payment->status_verifikasi) }}</td><td class="right">{{ $rp($payment->nominal) }}</td></tr>
@empty<tr><td colspan="5">Belum ada pembayaran.</td></tr>@endforelse</tbody>
</table>
<p>Hanya pembayaran terverifikasi yang mengurangi sisa tagihan. Gunakan nomor penjualan sebagai referensi.</p>
</body>
</html>
