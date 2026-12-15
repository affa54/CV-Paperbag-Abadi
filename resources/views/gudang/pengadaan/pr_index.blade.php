<x-layouts.app
    title="Purchase Requisition (PR)"
    pageTitle="Purchase Requisition (PR)"
    pageDescription="Pengajuan kebutuhan pembelian bahan baku dari Kepala Gudang kepada Asisten Pimpinan."
    :breadcrumbs="[['label' => 'Purchase Requisition']]"
>
    @can('manage-warehouse-procurement')
        <x-slot:primaryAction>
            <x-ui.button variant="primary" icon="file-plus" x-data="" x-on:click="$dispatch('open-modal', 'modal-buat-pr')">
                Buat PR Baru
            </x-ui.button>
        </x-slot:primaryAction>
    @endcan

    <x-ui.card :padding="false">
        <x-ui.table :headers="['No. PR', 'Tanggal PR', 'Dibutuhkan', 'Pembuat', 'Status', 'Tindakan']">
            @forelse($prList as $pr)
                <tr>
                    <td class="px-4 py-3 font-semibold">{{ $pr->nomor_pr }}</td>
                    <td class="px-4 py-3">{{ $pr->tanggal_pr?->format('d/m/Y') }}</td>
                    <td class="px-4 py-3">{{ $pr->tanggal_dibutuhkan?->format('d/m/Y') }}</td>
                    <td class="px-4 py-3">{{ $pr->pembuat?->name }}</td>
                    <td class="px-4 py-3"><x-ui.badge :variant="$pr->status->badgeVariant()">{{ $pr->status->label() }}</x-ui.badge></td>
                    <td class="px-4 py-3"><x-ui.button :href="route('gudang.pr.show', $pr)" size="sm" variant="secondary">Lihat Detail</x-ui.button></td>
                </tr>
            @empty
                <tr><td colspan="6"><x-ui.empty-state icon="file-plus" title="Belum ada Purchase Requisition" /></td></tr>
            @endforelse
        </x-ui.table>
        <x-ui.pagination :paginator="$prList" />
    </x-ui.card>

    @can('manage-warehouse-procurement')
        <x-ui.modal name="modal-buat-pr" title="Buat Purchase Requisition (PR)" maxWidth="lg">
            <form method="POST" action="{{ route('gudang.pr.store') }}" class="space-y-4" x-data="{ rows: [{ bahan_baku_id: '', qty_diminta: 100 }] }">
                @csrf
                <x-ui.input label="Tanggal Dibutuhkan" name="tanggal_dibutuhkan" type="date" :value="now()->addDays(3)->toDateString()" required />
                <x-ui.input label="Alasan Pengajuan" name="alasan" required />
                <div class="space-y-2">
                    <div class="flex justify-between items-center">
                        <span class="text-xs font-semibold">Daftar Bahan</span>
                        <button type="button" x-on:click="rows.push({ bahan_baku_id: '', qty_diminta: 100 })" class="text-xs text-[#333E5B] font-semibold">+ Tambah Bahan</button>
                    </div>
                    <template x-for="(row, i) in rows" :key="i">
                        <div class="grid grid-cols-12 gap-2">
                            <select :name="'items['+i+'][bahan_baku_id]'" x-model="row.bahan_baku_id" required class="col-span-8 rounded-lg border border-[#E5E7EB] px-3 py-2 text-xs">
                                <option value="">Pilih bahan baku...</option>
                                @foreach($bahanList as $b)
                                    <option value="{{ $b->id }}">{{ $b->nama }} ({{ $b->satuan?->kode }})</option>
                                @endforeach
                            </select>
                            <input type="number" step="0.01" :name="'items['+i+'][qty_diminta]'" x-model="row.qty_diminta" required class="col-span-4 rounded-lg border border-[#E5E7EB] px-3 py-2 text-xs">
                        </div>
                    </template>
                </div>
                <div class="flex justify-end gap-2">
                    <x-ui.button type="submit" name="ajukan" value="0" variant="secondary">Simpan Draf</x-ui.button>
                    <x-ui.button type="submit" name="ajukan" value="1" variant="primary">Ajukan ke Asisten Pimpinan</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endcan
</x-layouts.app>
