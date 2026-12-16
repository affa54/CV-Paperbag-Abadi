<x-layouts.app
    title="Produk Rusak Permanen"
    pageTitle="Pengajuan & Keputusan Produk Rusak Permanen"
    pageDescription="Staf QC mengajukan produk yang tidak dapat diperbaiki; Kepala Produksi menetapkan keputusan."
    :breadcrumbs="[['label' => 'Produk Rusak Permanen']]"
>
    @can('perform-qc')
        <x-slot:primaryAction>
            <x-ui.button variant="primary" icon="plus" x-data="" x-on:click="$dispatch('open-modal', 'modal-ajukan-rusak')">
                Ajukan Rusak Permanen
            </x-ui.button>
        </x-slot:primaryAction>
    @endcan

    <x-ui.card :padding="false">
        <x-ui.table :headers="['No. Dokumen', 'SPK & Tahap', 'Kategori Cacat', 'Jumlah Rusak', 'Alasan', 'Status', 'Tindakan']">
            @forelse($daftarRusak as $item)
                <tr>
                    <td class="px-4 py-3 font-semibold">{{ $item->nomor_rusak }}</td>
                    <td class="px-4 py-3 text-xs">{{ $item->pemeriksaanQc?->pengajuanQc?->spkProduksi?->nomor_spk }}</td>
                    <td class="px-4 py-3">{{ $item->kategoriCacat?->nama }}</td>
                    <td class="px-4 py-3 font-semibold text-[#DC2626]">{{ number_format($item->qty_rusak) }} pcs</td>
                    <td class="px-4 py-3 text-xs max-w-xs">{{ $item->alasan }}<p>{{ $item->catatan_keputusan }}</p>@if($item->bukti_foto_path)<x-ui.berkas jenis="rusak" :id="$item->id" :path="$item->bukti_foto_path" label="Bukti kerusakan" compact />@endif</td>
                    <td class="px-4 py-3">
                        <x-ui.badge :variant="$item->status === 'disetujui' ? 'red' : ($item->status === 'ditolak' ? 'gray' : 'yellow')">
                            {{ ucfirst(str_replace('_', ' ', $item->status)) }}
                        </x-ui.badge>
                    </td>
                    <td class="px-4 py-3">
                        @if($item->status === 'menunggu_keputusan' && auth()->user()->can('decide-permanent-defect'))
                            <div class="flex gap-1.5">
                                <form method="POST" action="{{ route('qc.rusak-permanen.decide', $item) }}">
                                    @csrf
                                    <x-ui.input label="Alasan keputusan" name="catatan_keputusan" required />
                                    <x-ui.button type="submit" name="decision" value="disetujui" size="sm" variant="danger">Setujui Rusak</x-ui.button>
                                    <x-ui.button type="submit" name="decision" value="ditolak" size="sm" variant="secondary">Tolak</x-ui.button>
                                </form>
                            </div>
                        @else
                            <span class="text-xs text-[#6B7280]">{{ $item->pemutus?->name ?? '-' }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-ui.empty-state icon="x-octagon" title="Belum ada pengajuan rusak permanen" /></td></tr>
            @endforelse
        </x-ui.table>
        <x-ui.pagination :paginator="$daftarRusak" />
    </x-ui.card>

    @can('perform-qc')
        <x-ui.modal name="modal-ajukan-rusak" title="Ajukan Produk Rusak Permanen" maxWidth="lg">
            @if($pemeriksaanGagal->isEmpty())
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-2">
                    <p class="font-semibold">Belum ada pemeriksaan gagal dengan rework aktif yang dapat diajukan rusak permanen.</p>
                    <p>Catatan: jika operator baru mengirim unit perbaikan ke antrean <strong>QC Ulang</strong>, selesaikan pemeriksaan QC Ulang di menu <strong>Antrean Pemeriksaan</strong> terlebih dahulu sebelum mengajukan sisa unit yang gagal permanen.</p>
                </div>
                <div class="flex justify-end mt-4">
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'modal-ajukan-rusak')">Tutup</x-ui.button>
                </div>
            @else
                <form method="POST" action="{{ route('qc.rusak-permanen.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <x-ui.select
                        label="Referensi Pemeriksaan QC Gagal (Rework Aktif)"
                        name="pemeriksaan_qc_id"
                        :options="$pemeriksaanGagal->mapWithKeys(fn($p) => [$p->id => $p->nomor_pemeriksaan_qc.' — '.$p->pengajuanQc?->spkProduksi?->nomor_spk.' · '.$p->pengajuanQc?->spkTahap?->nama_tahap_snapshot.' (Sisa bisa diajukan: '.($p->sisa_gagal_tersedia ?? $p->qty_gagal).' pcs)'])->toArray()"
                        required
                    />
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-ui.select label="Kategori Cacat" name="kategori_cacat_id" :options="$kategoriCacat->pluck('nama', 'id')->toArray()" required />
                        <x-ui.input label="Jumlah Rusak Permanen" name="qty_rusak" type="number" min="1" suffix="pcs" required />
                    </div>
                    <x-ui.input label="Alasan Tidak Dapat Diperbaiki" name="alasan" required />
                    <x-ui.input label="Bukti Foto (Opsional)" name="bukti_foto" type="file" accept="image/*" />
                    <div class="flex justify-end gap-2">
                        <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'modal-ajukan-rusak')">Batal</x-ui.button>
                        <x-ui.button type="submit" variant="danger">Kirim Pengajuan</x-ui.button>
                    </div>
                </form>
            @endif
        </x-ui.modal>
    @endcan
</x-layouts.app>
