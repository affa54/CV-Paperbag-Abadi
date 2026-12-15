@props(['spk'])
<div class="flex items-start gap-4 bg-white border border-line rounded-lg p-4 mb-4 text-sm">
    @if($spk->jenis_spk === 'custom')
        @php($revision = $spk->permintaanProduksi?->revisiCustom)
        @if($design = $revision?->desainSah())
            <div class="w-48">
                <x-ui.berkas jenis="desain" :id="$design->id" :path="$design->file_path" :label="$design->nama_file_asli" />
            </div>
            <div>
                <strong>Custom · Spesifikasi v{{ $revision->versi }} · Desain disetujui v{{ $design->versi_desain }}</strong>
                <p>{{ $revision->panjang_cm }} × {{ $revision->lebar_cm }} × {{ $revision->tinggi_cm }} cm · {{ $revision->spesifikasi_bahan }} · {{ $revision->warna }}</p>
                <p>{{ implode(' · ', array_filter([$revision->cetakan, $revision->tali, $revision->finishing, $revision->catatan_khusus])) }}</p>
            </div>
        @else
            <p role="alert">Custom · Desain atau bukti sah belum tersedia. Hubungi Admin Penjualan sebelum melanjutkan.</p>
        @endif
    @elseif($spk->produk)
        <x-ui.berkas jenis="produk" :id="$spk->produk_id" :path="$spk->produk->foto_path" :label="$spk->nama_produk_snapshot" compact />
        <div><strong>Restock · {{ $spk->nama_produk_snapshot }}</strong><p>{{ $spk->instruksi_kerja }}</p></div>
    @endif
</div>
