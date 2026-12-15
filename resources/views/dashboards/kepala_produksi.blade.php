<x-layouts.app
    title="Ringkasan Produksi"
    pageTitle="Area Kerja Kepala Produksi"
    pageDescription="Validasi kebutuhan Custom, terbitkan SPK, atur jadwal & BOM, serta pantau kualitas dan penutupan SPK."
    :breadcrumbs="[['label' => 'Ringkasan Produksi']]"
>
    <x-slot:primaryAction>
        <x-ui.button :href="route('produksi.spk.index')" variant="primary" icon="clipboard-list">
            Kelola & Terbitkan SPK
        </x-ui.button>
    </x-slot:primaryAction>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.stat-card
            label="Permintaan Custom Menunggu"
            value="{{ number_format($stats['permintaan_custom']) }}"
            hint="Perlu validasi sebelum terbit SPK"
            icon="inbox"
            :tone="$stats['permintaan_custom'] > 0 ? 'warning' : 'default'"
        />
        <x-ui.stat-card
            label="SPK Produksi Aktif"
            value="{{ number_format($stats['spk_aktif']) }}"
            hint="Custom dan RESTOCK berjalan"
            icon="factory"
            tone="info"
        />
        <x-ui.stat-card
            label="SPK Melewati Tenggat"
            value="{{ number_format($stats['spk_lewat_tenggat']) }}"
            hint="Prioritaskan tindak lanjut"
            icon="alert-triangle"
            :tone="$stats['spk_lewat_tenggat'] > 0 ? 'danger' : 'success'"
        />
        <x-ui.stat-card
            label="Keputusan Produk Rusak"
            value="{{ number_format($stats['rusak_permanen_menunggu']) }}"
            hint="Pengajuan dari Staf QC"
            icon="shield-alert"
            :tone="$stats['rusak_permanen_menunggu'] > 0 ? 'warning' : 'default'"
        />
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <a href="{{ route('produksi.permintaan.index') }}" class="bg-white rounded-xl border border-[#E5E7EB] hover:border-[#333E5B] p-4 flex items-center justify-between transition-colors">
            <div>
                <p class="text-sm font-bold text-[#253047]">1. Cek Permintaan Custom</p>
                <p class="text-xs text-[#6B7280] mt-0.5">Setujui pesanan dari Penjualan & buat SPK</p>
            </div>
            <i data-lucide="arrow-right" class="w-4 h-4 text-[#333E5B]"></i>
        </a>
        <a href="{{ route('produksi.spk.index') }}" class="bg-white rounded-xl border border-[#E5E7EB] hover:border-[#333E5B] p-4 flex items-center justify-between transition-colors">
            <div>
                <p class="text-sm font-bold text-[#253047]">2. Atur Bahan & Operator SPK</p>
                <p class="text-xs text-[#6B7280] mt-0.5">Pilih operator & minta bahan ke Gudang</p>
            </div>
            <i data-lucide="arrow-right" class="w-4 h-4 text-[#333E5B]"></i>
        </a>
        <a href="{{ route('qc.rusak-permanen.index') }}" class="bg-white rounded-xl border border-[#E5E7EB] hover:border-[#333E5B] p-4 flex items-center justify-between transition-colors">
            <div>
                <p class="text-sm font-bold text-[#253047]">3. Keputusan Produk Rusak</p>
                <p class="text-xs text-[#6B7280] mt-0.5">Tinjau pengajuan barang rusak permanen</p>
            </div>
            <i data-lucide="arrow-right" class="w-4 h-4 text-[#333E5B]"></i>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-ui.card title="Validasi Kebutuhan Produksi Custom" subtitle="Pesanan Custom yang telah disahkan Penjualan." :padding="false">
            @if($permintaanCustom->isEmpty())
                <x-ui.empty-state
                    icon="inbox"
                    title="Tidak ada permintaan custom menunggu"
                    description="Kebutuhan produksi dari transaksi Custom yang sudah disahkan akan masuk ke antrean ini."
                />
            @else
                <x-ui.table :headers="['No. Permintaan', 'Pelanggan', 'Target Qty', 'Target Selesai', 'Status']">
                    @foreach($permintaanCustom as $req)
                        <tr>
                            <td class="px-4 py-3 font-medium text-[#253047]">{{ $req->nomor_permintaan }}</td>
                            <td class="px-4 py-3">{{ $req->detailPenjualan?->penjualan?->pelanggan?->nama }}</td>
                            <td class="px-4 py-3">{{ number_format($req->jumlah_target) }} pcs</td>
                            <td class="px-4 py-3">{{ $req->target_selesai?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <x-ui.badge variant="yellow">Menunggu Validasi</x-ui.badge>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-ui.card>

        <x-ui.card title="Daftar SPK Aktif" subtitle="Urutan berdasarkan target penyelesaian terdekat." :padding="false">
            @if($spkAktifList->isEmpty())
                <x-ui.empty-state
                    icon="clipboard-list"
                    title="Belum ada SPK aktif"
                    description="Terbitkan SPK Custom dari validasi penjualan atau SPK RESTOCK untuk kebutuhan stok."
                />
            @else
                <x-ui.table :headers="['Nomor SPK', 'Jenis', 'Produk', 'Target', 'Tenggat', 'Status']">
                    @foreach($spkAktifList as $spk)
                        <tr>
                            <td class="px-4 py-3 font-medium text-[#253047]">
                                <a href="{{ route('produksi.spk.show', $spk) }}" class="text-[#333E5B] hover:underline">{{ $spk->nomor_spk }}</a>
                            </td>
                            <td class="px-4 py-3">{{ strtoupper($spk->jenis_spk) }}</td>
                            <td class="px-4 py-3">{{ $spk->nama_produk_snapshot }}</td>
                            <td class="px-4 py-3">{{ number_format($spk->jumlah_target) }} pcs</td>
                            <td class="px-4 py-3">{{ $spk->tanggal_target_selesai?->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">
                                <x-ui.badge :variant="$spk->status->badgeVariant()">{{ $spk->status->label() }}</x-ui.badge>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-ui.card>
    </div>
</x-layouts.app>
