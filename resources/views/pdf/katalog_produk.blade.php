<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Katalog Produk CV Paperbag Abadi</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #253047; }
        .header { border-bottom: 2px solid #333E5B; padding-bottom: 8px; margin-bottom: 14px; }
        .title { font-size: 16px; font-weight: bold; color: #333E5B; margin: 0; }
        .sub { font-size: 10px; color: #6B7280; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #333E5B; color: #ffffff; text-align: left; padding: 7px 8px; font-size: 10px; }
        td { border-bottom: 1px solid #E5E7EB; padding: 7px 8px; vertical-align: top; }
        .price { font-weight: bold; color: #253047; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">KATALOG PRODUK — CV PAPERBAG ABADI</p>
        <p class="sub">Dicetak pada: {{ $tanggalCetak }} • Harga dapat berubah sesuai ketetapan perusahaan</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Produk</th>
                <th>Ukuran</th>
                <th>Bahan & Gramatur</th>
                <th>Harga Berlaku</th>
                <th>Stok Tersedia</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $item)
                @php $harga = $item->hargaProduk->first(); @endphp
                <tr>
                    <td>{{ $item->kode_produk }}</td>
                    <td>{{ $item->nama }}</td>
                    <td>{{ $item->ukuran_teks }}</td>
                    <td>{{ $item->bahan_utama }} {{ $item->gramatur }}</td>
                    <td class="price">
                        @if($harga)
                            Rp {{ number_format((float) $harga->harga_satuan, 0, ',', '.') }} / {{ $item->satuan?->kode }}
                        @else
                            Hubungi Penjualan
                        @endif
                    </td>
                    <td>{{ number_format((int) $item->stok_tersedia_live) }} {{ $item->satuan?->kode }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Tidak ada produk aktif yang dipilih.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
