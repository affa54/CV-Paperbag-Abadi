<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>SPK {{ $spk->nomor_spk }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #253047; }
        .header { border-bottom: 2px solid #333E5B; padding-bottom: 8px; margin-bottom: 12px; }
        .title { font-size: 15px; font-weight: bold; color: #333E5B; margin: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; margin-bottom: 14px; }
        th { background: #333E5B; color: #fff; text-align: left; padding: 6px 8px; font-size: 10px; }
        td { border: 1px solid #E5E7EB; padding: 6px 8px; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">SURAT PERINTAH KERJA (SPK) — CV PAPERBAG ABADI</p>
        <p>Nomor SPK: <strong>{{ $spk->nomor_spk }}</strong> | Jenis: <strong>{{ strtoupper($spk->jenis_spk) }}</strong> | Prioritas: {{ strtoupper($spk->prioritas) }}</p>
    </div>

    <p><strong>Produk:</strong> {{ $spk->nama_produk_snapshot }}</p>
    <p><strong>Spesifikasi:</strong> {{ $spk->spesifikasi_snapshot }}</p>
    <p><strong>Target Jumlah:</strong> {{ number_format($spk->jumlah_target) }} pcs | <strong>Target Selesai:</strong> {{ $spk->tanggal_target_selesai?->format('d/m/Y') }}</p>
    @if($spk->instruksi_kerja)
        <p><strong>Instruksi Kerja:</strong> {{ $spk->instruksi_kerja }}</p>
    @endif

    <h4>Rute Tahapan & Standar Pemeriksaan QC</h4>
    <table>
        <thead><tr><th>Urutan</th><th>Tahapan</th><th>Titik QC</th><th>Standar Pemeriksaan</th></tr></thead>
        <tbody>
            @foreach($spk->tahapan as $tahap)
                <tr>
                    <td>{{ $tahap->urutan }}</td>
                    <td>{{ $tahap->nama_tahap_snapshot }}</td>
                    <td>{{ $tahap->titik_qc_kode ?? '-' }}</td>
                    <td>{{ $tahap->standar_qc_snapshot ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if($spk->bomAktif)
        <h4>Kebutuhan Material (BOM v{{ $spk->bomAktif->versi }})</h4>
        <table>
            <thead><tr><th>Bahan Baku</th><th>Kebutuhan/Unit</th><th>Toleransi</th><th>Kebutuhan Total</th></tr></thead>
            <tbody>
                @foreach($spk->bomAktif->detailBom as $db)
                    <tr>
                        <td>{{ $db->bahanBaku?->nama }}</td>
                        <td>{{ $db->kebutuhan_per_unit }} {{ $db->satuan?->kode }}</td>
                        <td>{{ $db->toleransi_persen }}%</td>
                        <td>{{ $db->kebutuhan_total }} {{ $db->satuan?->kode }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
