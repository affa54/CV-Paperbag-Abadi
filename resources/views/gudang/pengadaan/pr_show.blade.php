<x-layouts.app
    title="Detail PR {{ $pr->nomor_pr }}"
    pageTitle="Purchase Requisition {{ $pr->nomor_pr }}"
    pageDescription="Tanggal PR: {{ $pr->tanggal_pr?->format('d/m/Y') }} • Pembuat: {{ $pr->pembuat?->name }}"
    :breadcrumbs="[['label' => 'Purchase Requisition', 'url' => route('gudang.pr.index')], ['label' => $pr->nomor_pr]]"
>
    <x-slot:primaryAction>
        <x-ui.badge :variant="$pr->status->badgeVariant()">{{ $pr->status->label() }}</x-ui.badge>
        @if($pr->status === \App\Enums\StatusPengadaan::DRAF && auth()->user()->can('manage-warehouse-procurement'))
            <form method="POST" action="{{ route('gudang.pr.submit', $pr) }}">@csrf <x-ui.button type="submit">Ajukan PR</x-ui.button></form>
        @endif
    </x-slot:primaryAction>

    <div class="space-y-6">
        <x-ui.card title="Rincian Bahan & Persetujuan Asisten Pimpinan">
            <p class="mb-3 text-sm">{{ $pr->alasan }} · Dibutuhkan {{ $pr->tanggal_dibutuhkan?->format('d/m/Y') }} · {{ $pr->penyetuju?->name }} {{ $pr->catatan_keputusan }}</p>
            @if($pr->status === \App\Enums\StatusPengadaan::MENUNGGU_PERSETUJUAN && auth()->user()->can('approve-pr'))
                <form method="POST" action="{{ route('gudang.pr.decide', $pr) }}" class="space-y-4">
                    @csrf
                    <x-ui.table :headers="['Bahan Baku', 'Stok Saat Pengajuan', 'Qty Diminta', 'Qty Disetujui']">
                        @foreach($pr->detailPr as $det)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $det->bahanBaku?->nama }}</td>
                                <td class="px-4 py-3">{{ $det->stok_saat_pengajuan }} {{ $det->satuan?->kode }}</td>
                                <td class="px-4 py-3 font-semibold">{{ $det->qty_diminta }} {{ $det->satuan?->kode }}</td>
                                <td class="px-4 py-3">
                                    <input type="number" step="0.01" min="0" max="{{ $det->qty_diminta }}" name="qty_disetujui[{{ $det->id }}]" value="{{ $det->qty_diminta }}" class="w-32 rounded border border-[#E5E7EB] px-2.5 py-1.5 text-sm">
                                </td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                    <x-ui.input label="Catatan Keputusan" name="catatan_keputusan" />
                    <div class="flex gap-2">
                        <x-ui.button type="submit" name="decision" value="disetujui" variant="primary">Setujui PR</x-ui.button>
                        <x-ui.button type="submit" name="decision" value="ditolak" variant="danger">Tolak PR</x-ui.button>
                    </div>
                </form>
            @else
                <x-ui.table :headers="['Bahan Baku', 'Stok Saat Ajuan', 'Diminta', 'Disetujui', 'Sudah Dipesan (PO)']">
                    @foreach($pr->detailPr as $det)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $det->bahanBaku?->nama }}</td>
                            <td class="px-4 py-3">{{ $det->stok_saat_pengajuan }} {{ $det->satuan?->kode }}</td>
                            <td class="px-4 py-3">{{ $det->qty_diminta }}</td>
                            <td class="px-4 py-3 font-semibold text-[#16A34A]">{{ $det->qty_disetujui }}</td>
                            <td class="px-4 py-3">{{ $det->detailPo->sum('qty_dipesan') }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-ui.card>

        @if(in_array($pr->status, [\App\Enums\StatusPengadaan::DISETUJUI, \App\Enums\StatusPengadaan::DISETUJUI_SEBAGIAN]) && auth()->user()->can('manage-warehouse-procurement'))
            <x-ui.card title="Terbitkan Purchase Order (PO) dari PR Disetujui">
                <form method="POST" action="{{ route('gudang.po.store', $pr) }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <x-ui.select label="Supplier" name="supplier_id" :options="$suppliers->pluck('nama', 'id')->toArray()" required />
                        <x-ui.input label="Perkiraan Tiba (ETA)" name="eta" type="date" :value="now()->addDays(4)->toDateString()" />
                        <x-ui.input label="Catatan PO" name="catatan" />
                    </div>
                    @foreach($pr->detailPr as $idx => $det)
                        @php $sisaBoleh = max(0, (float) $det->qty_disetujui - (float) $det->detailPo->sum('qty_dipesan')); @endphp
                        @if($sisaBoleh > 0)
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end p-3 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB]">
                                <input type="hidden" name="items[{{ $idx }}][detail_pr_id]" value="{{ $det->id }}">
                                <div>
                                    <p class="text-xs font-semibold">{{ $det->bahanBaku?->nama }}</p>
                                    <p class="text-[11px] text-[#6B7280]">Sisa boleh dipesan: {{ $sisaBoleh }} {{ $det->satuan?->kode }}</p>
                                </div>
                                <x-ui.input label="Qty Dipesan" name="items[{{ $idx }}][qty_dipesan]" type="number" step="0.01" :value="$sisaBoleh" required />
                                <x-ui.input label="Harga Satuan (Rp)" name="items[{{ $idx }}][harga_satuan]" type="number" value="10000" required />
                            </div>
                        @endif
                    @endforeach
                    <x-ui.button type="submit" variant="primary" icon="file-text">Terbitkan PO</x-ui.button>
                </form>
            </x-ui.card>
        @endif
    </div>
</x-layouts.app>
