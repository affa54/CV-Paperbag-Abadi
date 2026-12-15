@props(['spk','embedded' => false])
<div @class(['flex flex-wrap items-center gap-4 bg-white rounded-xl p-4 text-sm', 'border border-line mb-4' => !$embedded])>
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
        @if(\App\Support\PrivateFile::disk($spk->produk->foto_path))
            <x-ui.berkas jenis="produk" :id="$spk->produk_id" :path="$spk->produk->foto_path" :label="$spk->nama_produk_snapshot" compact />
        @else
            <figure class="text-center text-xs text-slate-600">
                <img class="size-16" src="{{ \App\Support\ProductImage::source($spk->produk) }}" alt="">
                <figcaption>Ilustrasi</figcaption>
            </figure>
        @endif
        <div class="flex-1 min-w-40"><strong>{{ $embedded ? 'Instruksi kerja' : 'Restock · '.$spk->nama_produk_snapshot }}</strong><p>{{ $spk->instruksi_kerja ?: 'Ikuti standar setiap tahap.' }}</p></div>
    @endif
</div>
