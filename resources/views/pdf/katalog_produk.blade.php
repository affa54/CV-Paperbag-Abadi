<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Katalog Produk CV Paperbag Abadi</title>
    <style>
        @page { size: A4 portrait; margin: 32pt 32pt 28pt; }
        body { margin: 0; color: #253047; font: 9pt "DejaVu Sans", sans-serif; }
        table { border-collapse: collapse; width: 100%; table-layout: fixed; }
        td { padding: 0; vertical-align: top; }
        .header { border-top: 4pt solid #333e5b; margin-bottom: 13pt; }
        .header td { padding-top: 11pt; color: #455370; }
        h1 { font-size: 20pt; margin: 1pt 0 0; letter-spacing: -0.7pt; color: #253047; }
        .right { text-align: right; }
        .small { color: #58657a; font-size: 8pt; }
        .tile { border: 0.6pt solid #dce1eb; }
        .photo { text-align: center; background: #f3f1eb; height: 108pt; }
        img { max-width: 235pt; max-height: 104pt; margin-top: 2pt; }
        .info { padding: 8pt 10pt; }
        h2 { font-size: 10.5pt; margin: 2pt 0; line-height: 1.2; overflow-wrap: break-word; }
        .price { margin-top: 5pt; }
        .note { color: #58657a; border-top: 1pt solid #dce1eb; padding-top: 7pt; font-size: 8pt; }
    </style>
</head>
<body>
@foreach($items->chunk(6) as $page)
    <div @if(!$loop->first) style="page-break-before:always" @endif>
        <table class="header">
            <tr>
                <td><strong>CV PAPERBAG ABADI</strong><h1>Katalog paperbag</h1></td>
                <td class="right small">{{ $tanggalCetak }} WIB<br>Halaman {{ $loop->iteration }} dari {{ $loop->count }}</td>
            </tr>
        </table>
        @foreach($page->chunk(2) as $pair)
            <table>
                <tr>
                    @foreach($pair as $item)
                        @php
                            $price = $item->hargaAktif->sortBy('min_qty')->first();
                            $ready = $item->jenis_produk === 'ready_stock';
                        @endphp
                        <td style="width:50%;padding:0 {{ $loop->first ? '6pt' : '0' }} 12pt {{ $loop->first ? '0' : '6pt' }}">
                            <div class="tile">
                                <div class="photo"><img src="{{ \App\Support\ProductImage::source($item, true) }}" alt=""></div>
                                <div class="info">
                                    <div class="small">{{ $item->kode_produk }} · {{ $ready ? 'Ready Stock' : 'Custom' }}</div>
                                    <h2>{{ $item->nama }}</h2>
                                    <div class="small">{{ str_replace(' x ', ' × ', $item->ukuran_teks) }} · {{ $item->bahan_utama }} {{ $item->gramatur }}</div>
                                    <div class="price">
                                        @if($ready && $price)
                                            <strong>Rp {{ number_format($price->harga_satuan, 0, ',', '.') }}</strong> / {{ strtolower($item->satuan->kode) }}
                                            @if($price->min_qty > 1 || $price->max_qty)
                                                ({{ $price->min_qty }}{{ $price->max_qty ? '–'.$price->max_qty : '+' }} pcs)
                                            @endif
                                        @else
                                            <strong>{{ $ready ? 'Hubungi penjualan' : 'Harga sesuai spesifikasi' }}</strong>
                                        @endif
                                        @if($ready)
                                            <span class="small"> · Tersedia {{ number_format($item->stok_tersedia_live, 0, ',', '.') }} pcs</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                    @endforeach
                    @if($pair->count() === 1)<td style="width:50%"></td>@endif
                </tr>
            </table>
        @endforeach
        <div class="note">Ukuran dalam panjang × lebar × tinggi. Gambar dapat berupa ilustrasi.<br>Harga dan ketersediaan mengikuti jumlah pesanan dan stok saat pemesanan.</div>
    </div>
@endforeach
</body>
</html>
