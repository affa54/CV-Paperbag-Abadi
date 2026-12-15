<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Purchase Order {{ $po->nomor_po }}</title>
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
        <p class="title">PURCHASE ORDER (PO) — CV PAPERBAG ABADI</p>
        <p>Nomor PO: <strong>{{ $po->nomor_po }}</strong> | Referensi PR: {{ $po->purchaseRequisition?->nomor_pr }} | Tanggal: {{ $po->tanggal_po?->format('d/m/Y') }}</p>
    </div>

    <p><strong>Supplier:</strong> {{ $po->supplier?->nama }} ({{ $po->supplier?->no_telepon }})</p>
    <p><strong>Alamat Supplier:</strong> {{ $po->supplier?->alamat }}</p>
    <p><strong>Perkiraan Tiba (ETA):</strong> {{ $po->eta?->format('d/m/Y') ?? '-' }}</p>

    <table>
        <thead><tr><th>Bahan Baku</th><th>Qty Dipesan</th><th>Harga Satuan</th><th>Subtotal</th></tr></thead>
        <tbody>
            @foreach($po->detailPo as $det)
                <tr>
                    <td>{{ $det->bahanBaku?->nama }}</td>
                    <td>{{ $det->qty_dipesan }} {{ $det->satuan?->kode }}</td>
                    <td>Rp {{ number_format((float) $det->harga_satuan, 0, ',', '.') }}</td>
                    <td>Rp {{ number_format((float) $det->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p style="margin-top: 12px; font-size: 13px;"><strong>Total Nilai PO: Rp {{ number_format((float) $po->total_nilai, 0, ',', '.') }}</strong></p>
</body>
</html>
