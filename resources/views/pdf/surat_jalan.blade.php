<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Jalan {{ $pengeluaran->nomor_surat_jalan }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #253047; }
        .header { border-bottom: 2px solid #333E5B; padding-bottom: 8px; margin-bottom: 12px; }
        .title { font-size: 16px; font-weight: bold; color: #333E5B; margin: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #333E5B; color: #fff; padding: 6px 8px; text-align: left; font-size: 10px; }
        td { border: 1px solid #E5E7EB; padding: 6px 8px; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">SURAT JALAN — CV PAPERBAG ABADI</p>
        <p>No. Surat Jalan: <strong>{{ $pengeluaran->nomor_surat_jalan }}</strong> | No. Penjualan: <strong>{{ $pengeluaran->penjualan?->nomor_penjualan }}</strong></p>
    </div>

    <p><strong>Pelanggan:</strong> {{ $pengeluaran->penjualan?->pelanggan?->nama }} ({{ $pengeluaran->penjualan?->pelanggan?->no_telepon }})</p>
    <p><strong>Tujuan:</strong> {{ $pengeluaran->penjualan?->metode_penyerahan === 'ambil_sendiri' ? 'Ambil sendiri di lokasi' : ($pengeluaran->penjualan?->alamatPelanggan?->tujuan() ?? 'Alamat belum tercatat') }}
        @if($tujuan = $pengeluaran->penjualan?->alamatPelanggan)
            <br>{{ $tujuan->nama_penerima }} · {{ $tujuan->no_telepon }}
        @endif</p>
    <p><strong>Tanggal Keluar:</strong> {{ $pengeluaran->tanggal_keluar?->format('d/m/Y') }} | <strong>Penerima dari Gudang:</strong> {{ $pengeluaran->pihak_penerima_gudang }}</p>

    <table>
        <thead><tr><th>No</th><th>Nama Barang</th><th>Ukuran & Bahan</th><th>Jumlah Keluar</th></tr></thead>
        <tbody>
            @foreach($pengeluaran->detailPengeluaran as $idx => $det)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $det->detailPenyiapan?->detailPenjualan?->nama_item_snapshot }}</td>
                    <td>{{ $det->detailPenyiapan?->detailPenjualan?->ukuran_snapshot }}</td>
                    <td>{{ number_format($det->qty_keluar) }} pcs</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p style="margin-top: 24px;">Petugas Gudang: {{ $pengeluaran->konfirmator?->name }}</p>
</body>
</html>
