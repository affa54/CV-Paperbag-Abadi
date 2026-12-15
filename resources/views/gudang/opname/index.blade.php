<x-layouts.app
    title="Stock Opname"
    pageTitle="Stock Opname & Penyesuaian Stok"
    pageDescription="Catat stok fisik aktual vs stok sistem. Penyesuaian saldo hanya diterapkan setelah disetujui Asisten Pimpinan."
    :breadcrumbs="[['label' => 'Stock Opname']]"
>
    @can('manage-warehouse-procurement')
        <x-slot:primaryAction>
            <x-ui.button variant="primary" icon="plus" x-data="" x-on:click="$dispatch('open-modal', 'modal-opname')">
                Buat Stock Opname
            </x-ui.button>
        </x-slot:primaryAction>
    @endcan

    <x-ui.card :padding="false">
        <x-ui.table :headers="['No. Opname', 'Tanggal', 'Lokasi', 'Rincian Selisih', 'Pembuat', 'Status', 'Tindakan']">
            @forelse($opnameList as $opn)
                <tr>
                    <td class="px-4 py-3 font-semibold">{{ $opn->nomor_opname }}</td>
                    <td class="px-4 py-3">{{ $opn->tanggal_opname?->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 text-xs">{{ $opn->lokasiPenyimpanan?->nama ?? 'Semua Lokasi' }}</td>
                    <td class="px-4 py-3 text-xs">
                        @foreach($opn->detailOpname as $det)
                            @php $nama = $det->persediaan?->itemPersediaan?->bahanBaku?->nama ?? $det->persediaan?->itemPersediaan?->produk?->nama ?? $det->persediaan?->itemPersediaan?->kode_item; @endphp
                            <p>{{ $nama }}: Sistem {{ $det->stok_sistem }} vs Fisik {{ $det->stok_fisik }} (<strong>{{ $det->selisih >= 0 ? '+' : '' }}{{ $det->selisih }}</strong>)</p>
                            <p>{{ $det->persediaan->lokasiPenyimpanan->nama }} · {{ $det->alasan }}</p>
                        @endforeach
                    </td>
                    <td class="px-4 py-3 text-xs">{{ $opn->pembuat?->name }}</td>
                    <td class="px-4 py-3"><x-ui.badge :variant="$opn->status->badgeVariant()">{{ $opn->status->label() }}</x-ui.badge></td>
                    <td class="px-4 py-3">
                        @if($opn->status === \App\Enums\StatusPengadaan::MENUNGGU_PERSETUJUAN && auth()->user()->can('approve-stock-adjustment'))
                            <div class="flex gap-1.5">
                                <form method="POST" action="{{ route('gudang.opname.approve', $opn) }}">
                                    @csrf
                                    <input type="hidden" name="decision" value="disetujui">
                                    <x-ui.button type="submit" size="sm" variant="primary">Setujui</x-ui.button>
                                </form>
                                <form method="POST" action="{{ route('gudang.opname.approve', $opn) }}">
                                    @csrf
                                    <input type="hidden" name="decision" value="ditolak">
                                    <x-ui.button type="submit" size="sm" variant="danger">Tolak</x-ui.button>
                                </form>
                            </div>
                        @else
                            <span class="text-xs text-[#6B7280]">{{ $opn->penyetuju?->name ?? '-' }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-ui.empty-state icon="clipboard-list" title="Belum ada dokumen stock opname" /></td></tr>
            @endforelse
        </x-ui.table>
        <x-ui.pagination :paginator="$opnameList" />
    </x-ui.card>

    @can('manage-warehouse-procurement')
        <x-ui.modal name="modal-opname" title="Catat Stock Opname" maxWidth="xl">
            <form x-data="{ locationId: '' }" method="POST" action="{{ route('gudang.opname.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input label="Tanggal Opname" name="tanggal_opname" type="date" :value="now()->toDateString()" required />
                    <x-ui.select x-model="locationId" label="Lokasi (Opsional)" name="lokasi_penyimpanan_id" placeholder="Semua Lokasi" :options="$lokasiList->pluck('nama', 'id')->toArray()" />
                </div>
                <div class="max-h-60 overflow-y-auto border border-[#E5E7EB] rounded-lg divide-y divide-[#E5E7EB]">
                    @foreach($persediaanList as $idx => $p)
                        @php $nama = $p->itemPersediaan?->bahanBaku?->nama ?? $p->itemPersediaan?->produk?->nama ?? $p->itemPersediaan?->kode_item; @endphp
                        <fieldset x-show="!locationId || locationId == {{ $p->lokasi_penyimpanan_id }}" :disabled="locationId && locationId != {{ $p->lokasi_penyimpanan_id }}" class="p-3 grid grid-cols-12 gap-2 items-center text-xs">
                            <input type="hidden" name="items[{{ $idx }}][persediaan_id]" value="{{ $p->id }}">
                            <div class="col-span-5">
                                <p class="font-semibold">{{ $nama }}</p>
                                <p class="text-[#6B7280]">{{ $p->lokasiPenyimpanan?->nama }} • Sistem: {{ $p->stok_fisik }}</p>
                            </div>
                            <input type="number" step="0.01" name="items[{{ $idx }}][stok_fisik]" value="{{ $p->stok_fisik }}" class="col-span-3 rounded border border-[#E5E7EB] px-2 py-1" required>
                            <input type="text" name="items[{{ $idx }}][alasan]" placeholder="Alasan selisih" class="col-span-4 rounded border border-[#E5E7EB] px-2 py-1">
                    </fieldset>
                    @endforeach
                </div>
                <input type="hidden" name="ajukan" value="1">
                <div class="flex justify-end gap-2">
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'modal-opname')">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan & Ajukan Persetujuan</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endcan
</x-layouts.app>
