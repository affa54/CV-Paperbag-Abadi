<x-layouts.app
    title="Penetapan Harga & Tarif Custom"
    pageTitle="Penetapan Harga Produk & Tarif Custom"
    pageDescription="Tetapkan harga Ready Stock, harga dasar Custom, dan tarif opsi cetakan/tali/finishing. Perubahan harga tidak mengubah transaksi lama."
    :breadcrumbs="[['label' => 'Penetapan Harga']]"
>
    @if($usulan)
    <x-ui.card title="Catatan keputusan" subtitle="Harga berlaku mengikuti jumlah minimum tertinggi, tanggal mulai terbaru lalu urutan penetapan. Harga dasar khusus didahulukan.">
        <x-ui.table :headers="['Usulan', 'Rincian', 'Pencatat', 'Keputusan']">
            @forelse($usulan as $row)
                @php($data = $row->rincian)
                <tr>
                    <td class="p-3">#{{ $row->id }} · {{ str_replace('_',' ', $row->jenis) }}<br>{{ $row->created_at->format('d/m/Y H:i') }}</td>
                    <td class="p-3">{{ $data['nama_aturan'] ?? $opsiCustomList->find($data['opsi_custom_id'] ?? null)?->nama_opsi }} {{ $data['kode_aturan'] ?? '' }} {{ $produkList->find($data['produk_id'] ?? null)?->nama }}
                        <strong>Rp {{ number_format($data['harga_satuan'] ?? $data['harga_dasar_per_pcs'] ?? $data['nominal'], 2, ',', '.') }}</strong> · {{ str_replace('_',' ', $data['tipe_tarif'] ?? 'per_pcs') }}
                        <br>{{ $data['min_qty'] }}–{{ $data['max_qty'] ?? '∞' }} pcs · {{ $data['berlaku_mulai'] }} s/d {{ $data['berlaku_sampai'] ?? 'seterusnya' }}
                        <p>{{ $data['catatan'] ?? '' }}</p>
                    </td>
                    <td class="p-3">{{ $row->pencatat->name }}</td>
                    <td class="p-3">{{ ucfirst($row->status) }} {{ $row->pemutus?->name }} {{ $row->diputuskan_at?->format('d/m/Y H:i') }}
                        @can('approve-pricing')
                            @if($row->status === 'menunggu')
                                <form class="flex gap-2" method="POST" action="{{ route('penjualan.harga.decide', $row) }}" data-confirm="Simpan keputusan untuk usulan #{{ $row->id }}?">
                                    @csrf
                                    <x-ui.button type="submit" name="keputusan" value="setuju">Tetapkan</x-ui.button>
                                    <x-ui.button type="submit" name="keputusan" value="tolak" variant="secondary">Tolak</x-ui.button>
                                </form>
                            @endif
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td class="p-3" colspan="4">Belum ada usulan baru. Arsip tarif ada di bawah formulir.</td></tr>
            @endforelse
        </x-ui.table>
        {{ $usulan->links() }}
    </x-ui.card>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Form Harga Ready Stock --}}
        <x-ui.card title="Harga Ready Stock">
            <form data-confirm="Simpan harga dan periode yang ditampilkan?" method="POST" action="{{ route('penjualan.harga.produk.store') }}" class="space-y-4">
                @csrf
                <x-ui.select label="Produk Ready Stock" name="produk_id" :options="$produkList->where('jenis_produk', 'ready_stock')->pluck('nama', 'id')->toArray()" required />
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input label="Min. Qty" name="min_qty" type="number" value="1" suffix="pcs" required />
                    <x-ui.input label="Max. Qty" name="max_qty" type="number" placeholder="Tak terbatas" suffix="pcs" />
                </div>
                <x-ui.input label="Harga Satuan (Rp)" name="harga_satuan" type="number" step="0.01" required />
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input label="Berlaku Mulai" name="berlaku_mulai" type="date" :value="now()->toDateString()" required />
                    <x-ui.input label="Berlaku Sampai" name="berlaku_sampai" type="date" />
                </div>
                <x-ui.input label="Catatan" name="catatan" />
                <x-ui.button type="submit" variant="primary" class="w-full">@can('approve-pricing') Tetapkan harga @else Catat usulan @endcan</x-ui.button>
            </form>
        </x-ui.card>

        {{-- Form Harga Dasar Custom --}}
        <x-ui.card title="Harga Dasar Custom">
            <form data-confirm="Simpan harga dan periode yang ditampilkan?" method="POST" action="{{ route('penjualan.harga.dasar-custom.store') }}" class="space-y-4">
                @csrf
                <x-ui.input label="Kode Aturan" name="kode_aturan" placeholder="HDC-KRAFT-01" required />
                <x-ui.input label="Nama Aturan" name="nama_aturan" placeholder="Paperbag Custom Standar" required />
                <x-ui.select label="Template" name="produk_id" placeholder="Semua template" :options="$produkList->where('jenis_produk','custom_template')->pluck('nama','id')->all()" />
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input label="Min. Qty" name="min_qty" type="number" value="100" suffix="pcs" required />
                    <x-ui.input label="Max. Qty" name="max_qty" type="number" suffix="pcs" />
                </div>
                <x-ui.input label="Harga Dasar / Pcs (Rp)" name="harga_dasar_per_pcs" type="number" step="0.01" required />
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input label="Berlaku Mulai" name="berlaku_mulai" type="date" :value="now()->toDateString()" required />
                    <x-ui.input label="Berlaku Sampai" name="berlaku_sampai" type="date" />
                </div>
                <x-ui.input label="Catatan" name="catatan" />
                <x-ui.button type="submit" variant="primary" class="w-full">@can('approve-pricing') Tetapkan harga @else Catat usulan @endcan</x-ui.button>
            </form>
        </x-ui.card>

        {{-- Form Tarif Opsi Custom --}}
        <x-ui.card title="Tarif Opsi Custom">
            <form data-confirm="Simpan harga dan periode yang ditampilkan?" method="POST" action="{{ route('penjualan.harga.tarif-custom.store') }}" class="space-y-4">
                @csrf
                <x-ui.select
                    label="Opsi Custom"
                    name="opsi_custom_id"
                    :options="$opsiCustomList->mapWithKeys(fn($o) => [$o->id => strtoupper($o->kategori).' — '.$o->nama_opsi])->toArray()"
                    required
                />
                <x-ui.select label="Tipe Tarif" name="tipe_tarif" :options="['per_pcs' => 'Per Produk (Pcs)', 'biaya_tetap' => 'Biaya Tetap (Setup/Desain)']" required />
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input label="Min. Qty" name="min_qty" type="number" value="1" suffix="pcs" required />
                    <x-ui.input label="Max. Qty" name="max_qty" type="number" suffix="pcs" />
                </div>
                <x-ui.input label="Nominal Tarif (Rp)" name="nominal" type="number" step="0.01" required />
                <x-ui.input label="Berlaku Mulai" name="berlaku_mulai" type="date" :value="now()->toDateString()" required />
                    <x-ui.input label="Berlaku Sampai" name="berlaku_sampai" type="date" />
                <x-ui.input label="Catatan" name="catatan" />
                <x-ui.button type="submit" variant="primary" class="w-full">@can('approve-pricing') Tetapkan harga @else Catat usulan @endcan</x-ui.button>
            </form>
        </x-ui.card>
    </div>

    @else
        <x-ui.alert type="warning">Pencatatan harga tersedia setelah migrasi usulan harga diterapkan.</x-ui.alert>
    @endif
    <x-ui.card title="Daftar & Riwayat Harga Ready Stock" :padding="false">
        <x-ui.table :headers="['Produk', 'Rentang Qty', 'Harga Satuan', 'Masa Berlaku', 'Ditetapkan Oleh', 'Status']">
            @forelse($hargaProdukList as $hp)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $hp->produk?->nama }}</td>
                    <td class="px-4 py-3">{{ number_format($hp->min_qty) }} – {{ $hp->max_qty ? number_format($hp->max_qty) : '∞' }} pcs</td>
                    <td class="px-4 py-3 font-semibold">Rp {{ number_format((float) $hp->harga_satuan, 2, ',', '.') }}</td>
                    @include('penjualan.harga.periode', ['tarif' => $hp])
                </tr>
            @empty
                <tr><td colspan="6"><x-ui.empty-state icon="tags" title="Belum ada harga produk" description="Tetapkan harga Ready Stock pada formulir di atas." /></td></tr>
            @endforelse
        </x-ui.table>
        {{ $hargaProdukList->links() }}
    </x-ui.card>

    {{-- Daftar Tarif Custom --}}
    <div class="grid grid-cols-1 gap-6">
        <x-ui.card title="Harga Dasar Custom" :padding="false">
            <x-ui.table :headers="['Kode', 'Nama Aturan', 'Rentang Qty', 'Harga/Pcs', 'Masa Berlaku', 'Ditetapkan Oleh', 'Status']">
                @forelse($hargaDasarCustomList as $hc)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $hc->kode_aturan }}</td>
                        <td class="px-4 py-3">{{ $hc->nama_aturan }}<p class="text-xs text-slate-600">{{ $hc->produk?->nama ?? 'Semua template' }} · {{ $hc->bahanBaku?->nama ?? 'Semua bahan' }}</p></td>
                        <td class="px-4 py-3">{{ number_format($hc->min_qty) }} – {{ $hc->max_qty ? number_format($hc->max_qty) : '∞' }}</td>
                        <td class="px-4 py-3 font-semibold">Rp {{ number_format((float) $hc->harga_dasar_per_pcs, 2, ',', '.') }}</td>
                    @include('penjualan.harga.periode', ['tarif' => $hc])
                    </tr>
                @empty
                    <tr><td colspan="7"><x-ui.empty-state icon="sliders-horizontal" title="Belum ada harga dasar custom" /></td></tr>
                @endforelse
            </x-ui.table>
            {{ $hargaDasarCustomList->links() }}
        </x-ui.card>

        <x-ui.card title="Tarif Opsi Custom (Cetak, Desain, Tali, Finishing)" :padding="false">
            <x-ui.table :headers="['Kategori', 'Opsi', 'Tipe', 'Nominal', 'Rentang Qty', 'Masa Berlaku', 'Ditetapkan Oleh', 'Status']">
                @forelse($tarifCustomList as $tc)
                    <tr>
                        <td class="px-4 py-3 uppercase text-xs font-semibold">{{ $tc->opsiCustom?->kategori }}</td>
                        <td class="px-4 py-3">{{ $tc->opsiCustom?->nama_opsi }}</td>
                        <td class="px-4 py-3 text-xs">{{ $tc->tipe_tarif === 'per_pcs' ? 'Per Pcs' : 'Biaya Tetap' }}</td>
                        <td class="px-4 py-3 font-semibold">Rp {{ number_format((float) $tc->nominal, 2, ',', '.') }}</td>
                    <td class="px-4 py-3">{{ $tc->min_qty }} – {{ $tc->max_qty ?? '∞' }}</td>
                    @include('penjualan.harga.periode', ['tarif' => $tc])
                    </tr>
                @empty
                    <tr><td colspan="8"><x-ui.empty-state icon="sliders-horizontal" title="Belum ada tarif opsi custom" /></td></tr>
                @endforelse
            </x-ui.table>
            {{ $tarifCustomList->links() }}
        </x-ui.card>
    </div>
</x-layouts.app>
