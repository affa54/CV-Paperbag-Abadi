<!doctype html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Penawaran {{ $offer->nomor_penawaran }}</title>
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
@endphp
<footer>CV Paperbag Abadi · {{ $sale->nomor_penjualan }} · Penawaran versi {{ $revision->versi }}</footer>
<header>
<div class="right" style="float:right"><strong>PENAWARAN HARGA</strong><br>{{ $offer->nomor_penawaran }}</div>
<h1>CV Paperbag Abadi</h1>
Pesanan Custom · {{ $offer->tanggal_penawaran->format('d/m/Y') }}
</header>
<h2>{{ $sale->namaPemesan() }}</h2>
<p>{{ $revision->jenis_produk }} · {{ $revision->panjang_cm }} × {{ $revision->lebar_cm }} × {{ $revision->tinggi_cm }} cm · {{ $revision->spesifikasi_bahan }}</p>
<p>{{ collect([$revision->warna, $revision->cetakan, $revision->tali, $revision->finishing])->filter()->join(' · ') }}</p>
<table>
<thead><tr><th>Rincian</th><th class="right">Tarif</th><th class="right">Pengali</th><th class="right">Jumlah</th></tr></thead>
<tbody>
<tr><td>Harga dasar per tas</td><td class="right">{{ $rp($revision->harga_dasar_per_pcs) }}</td>
<td class="right">{{ $revision->jumlah_pcs }}</td><td class="right">{{ $rp($revision->harga_dasar_per_pcs * $revision->jumlah_pcs) }}</td></tr>
@foreach($revision->detailBiayaCustom as $cost)
<tr><td>{{ $cost->nama_opsi_snapshot }} · {{ $cost->tipe_tarif_snapshot === 'per_pcs' ? 'per tas' : 'tetap' }}</td>
<td class="right">{{ $rp($cost->nominal_snapshot) }}</td><td class="right">{{ $cost->jumlah_pengali }}</td><td class="right">{{ $rp($cost->subtotal) }}</td></tr>
@endforeach
@if($revision->harga_kalkulasi_total !== $offer->total_penawaran)
<tr><td colspan="3">Penyesuaian kesepakatan terdahulu</td><td class="right">{{ $rp($offer->total_penawaran - $revision->harga_kalkulasi_total) }}</td></tr>
@endif
<tr class="balance"><td colspan="3">Total penawaran</td><td class="right">{{ $rp($offer->total_penawaran) }}</td></tr>
</tbody>
</table>
<p>Berlaku sampai {{ $offer->berlaku_sampai?->format('d/m/Y') ?? 'sesuai kesepakatan' }} · Target selesai {{ $revision->target_selesai?->format('d/m/Y') ?? 'belum ditentukan' }}.</p>
<p>Dokumen penawaran untuk ditinjau pelanggan. Pembayaran dicatat terpisah pada nota penjualan.</p>
</body>
</html>
