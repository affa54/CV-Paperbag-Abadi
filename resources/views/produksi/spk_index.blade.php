<x-layouts.app
    title="SPK Produksi"
    pageTitle="Daftar Surat Perintah Kerja (SPK)"
    pageDescription="Pilih salah satu kartu SPK di bawah untuk mengatur bahan, memilih operator, atau menjadwalkan produksi."
    :breadcrumbs="[['label' => 'SPK Produksi']]"
>
    @can('manage-spk')
        <x-slot:primaryAction>
            <x-ui.button variant="primary" icon="refresh-cw" x-data="" x-on:click="$dispatch('open-modal', 'modal-spk-restock')">
                Buat SPK RESTOCK Baru
            </x-ui.button>
        </x-slot:primaryAction>
    @endcan

    <x-ui.card>
        <form method="GET" action="{{ route('produksi.spk.index') }}" class="flex flex-wrap items-end gap-3">
            <x-ui.input label="Nomor SPK" name="q" :value="request('q')" />
            <x-ui.input label="Target" name="target" type="date" :value="request('target')" />
            <x-ui.select label="Prioritas" name="prioritas" placeholder="Semua" :selected="request('prioritas')" :options="['rendah'=>'Rendah','normal'=>'Normal','tinggi'=>'Tinggi','mendesak'=>'Mendesak']" />
            <div class="w-44">
                <x-ui.select label="Jenis SPK" name="jenis" placeholder="Semua" :selected="$jenis" :options="['custom' => 'Custom', 'restock' => 'RESTOCK']" />
            </div>
            <div class="w-52">
                <x-ui.select label="Status" name="status" placeholder="Semua Status" :selected="$status" :options="collect(\App\Enums\StatusSpk::cases())->mapWithKeys(fn($s) => [$s->value => $s->label()])->toArray()" />
            </div>
            <x-ui.button type="submit" variant="secondary" icon="search">Filter</x-ui.button>
            @if(request()->filled('q') || request()->filled('target') || request()->filled('prioritas') || request()->filled('jenis') || request()->filled('status'))
                <x-ui.button :href="route('produksi.spk.index')" variant="secondary" icon="rotate-ccw">Reset</x-ui.button>
            @endif
        </form>
    </x-ui.card>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($spkList as $spk)
            @php
                $persen = $spk->jumlah_target > 0 ? min(100, (int) round(($spk->jumlah_selesai_baik / $spk->jumlah_target) * 100)) : 0;
            @endphp
            <x-ui.card>
                <div class="flex items-start justify-between gap-2 mb-2">
                    <div>
                        <details class="text-xs text-slate-500">
                            <summary class="w-fit cursor-pointer">Detail SPK</summary>
                            <span class="mt-1 block font-mono">{{ $spk->nomor_spk }}</span>
                        </details>
                        <span class="ml-1.5 text-[11px] font-semibold px-2 py-0.5 rounded bg-[#F6F7FB] border border-[#E5E7EB]">
                            {{ strtoupper($spk->jenis_spk) }}
                        </span>
                    </div>
                    <x-ui.badge :variant="$spk->status->badgeVariant()">{{ $spk->status->label() }}</x-ui.badge>
                </div>

                <h3 class="text-base font-bold text-[#253047] truncate">{{ $spk->nama_produk_snapshot }}</h3>
                <p class="text-xs text-[#6B7280] mt-0.5">
                    {{ $spk->permintaanProduksi ? 'Pelanggan: '.$spk->permintaanProduksi->detailPenjualan?->penjualan?->pelanggan?->nama : 'Stok Gudang (RESTOCK)' }}
                </p>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <div class="rounded-lg bg-[#F6F7FB] p-3"><span class="block text-xs text-slate-600">Prioritas</span><strong class="text-sm">{{ ucfirst($spk->prioritas) }}</strong></div>
                    <div class="rounded-lg bg-[#F6F7FB] p-3"><span class="block text-xs text-slate-600">Bahan tersedia</span><strong class="text-sm">{{ $spk->bomAktif ? number_format($spk->kapasitasBahan()).' tas' : 'Belum ditetapkan' }}</strong></div>
                </div>
                <details class="mt-2 text-xs text-slate-600">
                    <summary class="w-fit cursor-pointer font-semibold">Tim dan tahapan</summary>
                    <p class="mt-2">{{ $spk->tahapan->flatMap->penugasanOperator->pluck('operator.name')->unique()->join(', ') ?: 'Belum ditugaskan' }}</p>
                    <p class="mt-1">{{ $spk->tahapan->pluck('nama_tahap_snapshot')->join(' · ') }}</p>
                </details>
                @if(!in_array($spk->status->value,['ditutup','diserahkan']) && $spk->tanggal_target_selesai?->lte(today()->addDays(2)))
                    <strong class="text-xs text-amber-900">{{ $spk->tanggal_target_selesai->lt(today()) ? 'Melewati tenggat' : 'Mendekati tenggat' }}</strong>
                @endif
                <div class="mt-4 space-y-1.5">
                    <div class="flex justify-between gap-2 text-xs">
                        <span class="text-[#6B7280]">Progres Hasil Baik</span>
                        <span class="font-semibold">
                            {{ number_format($spk->jumlah_selesai_baik) }} / {{ number_format($spk->jumlah_target) }} pcs
                            @if($spk->jumlah_rusak_permanen > 0)
                                <span class="text-red-700">· {{ number_format($spk->jumlah_rusak_permanen) }} rusak</span>
                            @endif
                        </span>
                    </div>
                    <div class="quantity-track">
                        <span style="width: {{ $persen }}%"></span>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-[#E5E7EB] flex items-center justify-between text-xs">
                    <span class="text-[#6B7280]">Tenggat: <strong class="text-[#253047]">{{ $spk->tanggal_target_selesai?->format('d/m/Y') }}</strong></span>
                    <x-ui.button :href="route('produksi.spk.show', $spk)" size="sm" variant="primary">
                        Buka SPK →
                    </x-ui.button>
                </div>
            </x-ui.card>
        @empty
            <div class="md:col-span-3">
                <x-ui.card><x-ui.empty-state icon="clipboard-list" title="Belum ada SPK produksi" /></x-ui.card>
            </div>
        @endforelse
    </div>

    <div>{{ $spkList->links() }}</div>

    @can('manage-spk')
        @if(request()->integer('produk'))
            <span x-data x-init="$nextTick(() => $dispatch('open-modal', 'modal-spk-restock'))"></span>
        @endif
        <x-ui.modal name="modal-spk-restock" title="Buat SPK Produksi RESTOCK" maxWidth="lg">
            <form method="POST" action="{{ route('produksi.spk.restock.store') }}" class="space-y-4">
                @csrf
                <x-ui.select label="Pilih Produk Ready Stock" name="produk_id" :options="$produkList->mapWithKeys(fn ($item) => [$item->id => $item->nama.' · Tersedia '.$item->stok_tersedia_live.' · Minimum '.$item->stok_minimum])->all()" :selected="request()->integer('produk')" required />
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <x-ui.input label="Jumlah Target" name="jumlah_target" type="number" :value="request()->integer('jumlah', 500)" min="1" suffix="pcs" required />
                    <x-ui.select label="Prioritas" name="prioritas" :options="['rendah' => 'Rendah', 'normal' => 'Normal', 'tinggi' => 'Tinggi', 'mendesak' => 'Mendesak']" selected="normal" required />
                    <x-ui.input label="Target Selesai" name="tanggal_target_selesai" type="date" :value="now()->addDays(7)->toDateString()" required />
                </div>
                @include('produksi.route_fields',['custom'=>false])
                <x-ui.input label="Alasan restock dan instruksi kerja" name="instruksi_kerja" />
                <div class="flex justify-end gap-2">
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'modal-spk-restock')">Batal</x-ui.button>
                    <x-ui.button type="submit" name="aksi" value="draf" variant="secondary">Simpan draf</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Terbitkan SPK RESTOCK</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endcan
</x-layouts.app>
