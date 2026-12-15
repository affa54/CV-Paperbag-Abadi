<x-layouts.app
    title="Detail SPK {{ $spk->nomor_spk }}"
    pageTitle="SPK {{ $spk->nomor_spk }}"
    pageDescription="{{ $spk->nama_produk_snapshot }} • Target {{ number_format($spk->jumlah_target) }} pcs • Tenggat {{ $spk->tanggal_target_selesai?->format('d/m/Y') }}"
    :breadcrumbs="[['label' => 'SPK Produksi', 'url' => route('produksi.spk.index')], ['label' => $spk->nomor_spk]]"
>
    <x-ui.acuan :spk="$spk" />
    <x-slot:primaryAction>
        <x-ui.badge :variant="$spk->status->badgeVariant()">{{ $spk->status->label() }}</x-ui.badge>
        @if(auth()->user()->hasRole(\App\Enums\RoleCode::KEPALA_PRODUKSI, \App\Enums\RoleCode::PIMPINAN))
            <x-ui.button :href="route('produksi.spk.pdf', $spk)" variant="secondary" icon="file-down">Cetak SPK</x-ui.button>
        @endif
        @if(auth()->user()->can('manage-spk') && $spk->status === \App\Enums\StatusSpk::DISERAHKAN)
            <form method="POST" action="{{ route('produksi.spk.close', $spk) }}" onsubmit="return confirm('Tutup SPK ini sekarang?');">
                @csrf
                <x-ui.button type="submit" variant="primary" icon="lock">Tutup SPK</x-ui.button>
            </form>
        @endif
    </x-slot:primaryAction>

    @php
        $hasBom = $spk->bomAktif !== null;
        $hasOperator = $spk->tahapan->contains(fn($t) => $t->penugasanOperator->isNotEmpty());
        $hasJadwal = $spk->rencana_mulai !== null;
        $hasSerahTerima = $spk->serahTerimaProduksi->where('status', 'diterima_gudang')->isNotEmpty();

        $spkStep = match (true) {
            $spk->status === \App\Enums\StatusSpk::DITUTUP => 6,
            $spk->status === \App\Enums\StatusSpk::DISERAHKAN || $hasSerahTerima => 5,
            $hasOperator => 3,
            $hasBom => 2,
            default => 1,
        };

        [$spkHintTitle, $spkHintText] = match ($spkStep) {
            1 => ['Langkah 1: Tentukan Bahan Baku (BOM)', 'Pilih bahan baku yang dibutuhkan pada tab Bahan Baku, lalu ajukan permintaan bahan ke Gudang.'],
            2 => ['Langkah 2: Pilih Operator untuk Setiap Tahapan', 'Klik tombol "Pilih Operator" pada kartu tahapan di bawah agar pekerja bisa mulai mengerjakan SPK ini.'],
            3 => ['Langkah 3: Produksi & Pemeriksaan QC Berjalan', 'Operator mencatat pekerjaan & mengirim hasil ke Staf QC hingga lolos Pra-Packing dan diterima Gudang.'],
            5 => ['Langkah 5: Tutup SPK', 'Semua hasil sudah diterima Gudang. Klik tombol Tutup SPK di kanan atas.'],
            default => ['SPK Selesai & Ditutup', 'Seluruh pekerjaan pada SPK ini sudah selesai.'],
        };
    @endphp

    <x-ui.step-progress
        :steps="['Atur Bahan (BOM)', 'Pilih Operator', 'Produksi & QC', 'Serah ke Gudang', 'Tutup SPK']"
        :currentStep="$spkStep"
        :hintTitle="$spkHintTitle"
        :hintText="$spkHintText"
    />

    {{-- Ringkasan Angka Sederhana --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <x-ui.stat-card label="Target Produksi" value="{{ number_format($spk->jumlah_target) }} pcs" icon="target" />
        <x-ui.stat-card label="Hasil Baik (Lolos)" value="{{ number_format($spk->jumlah_selesai_baik) }} pcs" icon="check-circle-2" tone="success" />
        <x-ui.stat-card label="Rusak Permanen" value="{{ number_format($spk->jumlah_rusak_permanen) }} pcs" icon="x-octagon" :tone="$spk->jumlah_rusak_permanen > 0 ? 'danger' : 'default'" />
        <x-ui.stat-card label="Jadwal Produksi" value="{{ $spk->rencana_mulai ? $spk->rencana_mulai->format('d/m').' - '.$spk->rencana_selesai?->format('d/m') : 'Belum diatur' }}" icon="calendar" />
    </div>

    @if($spk->permintaanProduksi)
        <p class="text-sm">{{ $spk->permintaanProduksi->nomor_permintaan }} · {{ $spk->permintaanProduksi->detailPenjualan->penjualan->nomor_penjualan }} · {{ $spk->permintaanProduksi->detailPenjualan->penjualan->pelanggan->nama }}</p>
    @endif
    <div x-data="{ tab: '{{ $hasBom ? 'tahapan' : 'bom' }}' }" class="space-y-5">
        <div class="flex flex-wrap gap-2">
            <button type="button" x-on:click="tab = 'tahapan'"
                :class="tab === 'tahapan' ? 'bg-[#333E5B] text-white' : 'bg-white text-[#253047] border border-[#E5E7EB]'"
                class="px-4 py-2.5 rounded-xl text-sm font-semibold transition-colors">
                Tahapan & Pilih Operator
            </button>
            <button type="button" x-on:click="tab = 'bom'"
                :class="tab === 'bom' ? 'bg-[#333E5B] text-white' : 'bg-white text-[#253047] border border-[#E5E7EB]'"
                class="px-4 py-2.5 rounded-xl text-sm font-semibold transition-colors">
                Kebutuhan Bahan (BOM)
            </button>
            <button type="button" x-on:click="tab = 'jadwal'"
                :class="tab === 'jadwal' ? 'bg-[#333E5B] text-white' : 'bg-white text-[#253047] border border-[#E5E7EB]'"
                class="px-4 py-2.5 rounded-xl text-sm font-semibold transition-colors">
                Atur Tanggal & Serah Terima
            </button>
            <button type="button" x-on:click="tab = 'qc'" :class="tab === 'qc' ? 'bg-brand text-white' : 'bg-white border border-line'" class="px-4 py-2.5 rounded-lg text-sm font-semibold">QC dan perbaikan</button>
        </div>
        <div x-show="tab === 'qc'" x-cloak>
            <x-ui.card title="Riwayat pemeriksaan" :padding="false">
                <x-ui.table :headers="['Tahap','Pengajuan','Status','Diperiksa','Lolos','Gagal','Perbaikan']">
                    @forelse($spk->tahapan->flatMap->pengajuanQc as $row)
                        <tr>
                            <td class="p-3">{{ $row->spkTahap->nama_tahap_snapshot }}</td>
                            <td class="p-3">
                                @if(auth()->user()->hasRole('operator_produksi')) {{ $row->nomor_pengajuan_qc }}
                                @else <a class="underline" href="{{ route('qc.show',$row) }}">{{ $row->nomor_pengajuan_qc }}</a> @endif
                            </td>
                            <td class="p-3">{{ $row->status->label() }}</td>
                            <td class="p-3">{{ $row->pemeriksaanQc->sum('qty_diperiksa') }} / {{ $row->qty_diajukan }}</td>
                            <td class="p-3">{{ $row->pemeriksaanQc->sum('qty_lolos') }}</td>
                            <td class="p-3">{{ $row->pemeriksaanQc->sum('qty_gagal') }}</td>
                            <td class="p-3">@foreach($row->pemeriksaanQc->flatMap->rework as $work)<p>{{ $work->nomor_rework }} · {{ str_replace('_',' ',$work->status) }}</p>@endforeach</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-4">Belum ada pengajuan QC untuk SPK ini.</td></tr>
                    @endforelse
                </x-ui.table>
            </x-ui.card>
        </div>
        {{-- TAB 1: KARTU TAHAPAN & PILIH OPERATOR (Tanpa Ctrl+Click!) --}}
        <div x-show="tab === 'tahapan'" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($spk->tahapan as $tahap)
                @php
                    $persen = $tahap->target_qty > 0 ? min(100, (int) round(($tahap->qty_lolos_qc / $tahap->target_qty) * 100)) : 0;
                @endphp
                <x-ui.card>
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <div>
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-[#6B7280]">Tahap {{ $tahap->urutan }}</span>
                            <h3 class="text-base font-bold text-[#253047]">{{ $tahap->nama_tahap_snapshot }}</h3>
                                <p class="text-xs text-slate-600">{{ $tahap->jadwal_mulai?->format('d/m H:i') ?? 'Belum dijadwalkan' }} – {{ $tahap->jadwal_selesai?->format('d/m H:i') }} {{ $tahap->alokasiMesin->first()?->mesin?->nama }}</p>
                                <p class="text-xs">Progres {{ $tahap->progresProduksi->sum('qty_selesai') }} pcs · {{ $tahap->wajib_qc ? $tahap->standar_qc_snapshot : 'Tanpa pemeriksaan QC' }}</p>
                        </div>
                        <x-ui.badge :variant="$tahap->status === 'selesai' ? 'green' : 'blue'">
                            {{ ucfirst(str_replace('_', ' ', $tahap->status)) }}
                        </x-ui.badge>
                    </div>

                    <div class="space-y-1.5 mb-4">
                        <div class="flex justify-between text-xs">
                            <span class="text-[#6B7280]">Hasil Lolos QC</span>
                            <span class="font-semibold text-[#253047]">{{ number_format($tahap->qty_lolos_qc) }} / {{ number_format($tahap->target_qty) }} pcs ({{ $persen }}%)</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-[#F6F7FB] overflow-hidden border border-[#E5E7EB]">
                            <div class="h-full bg-[#16A34A]" style="width: {{ $persen }}%"></div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-[#E5E7EB] flex flex-wrap items-center justify-between gap-3">
                        <div class="text-xs">
                            <span class="text-[#6B7280] block">Operator Bertugas:</span>
                            @if($tahap->penugasanOperator->isNotEmpty())
                                <div class="flex flex-wrap gap-1.5 mt-1">
                                    @foreach($tahap->penugasanOperator as $pen)
                                        <span class="px-2.5 py-1 rounded-full bg-[#F6F7FB] border border-[#E5E7EB] font-medium text-[#253047]">
                                            {{ $pen->operator?->name }}
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-[#D97706] font-medium">Belum ada operator dipilih</span>
                            @endif
                        </div>

                        @can('manage-spk')
                            <x-ui.button size="sm" variant="primary" icon="user-check" x-data="" x-on:click="$dispatch('open-modal', 'modal-op-{{ $tahap->id }}')">
                                Pilih Operator
                            </x-ui.button>
                        @endcan
                    </div>
                </x-ui.card>

                @can('manage-spk')
                    <x-ui.modal name="modal-op-{{ $tahap->id }}" title="Pilih Operator — {{ $tahap->nama_tahap_snapshot }}" maxWidth="md">
                        <form method="POST" action="{{ route('produksi.tahap.assign', $tahap) }}" class="space-y-4">
                            @csrf
                            <p class="text-xs text-[#6B7280]">Centang satu atau beberapa pegawai yang mengerjakan tahap ini:</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @foreach($operators as $op)
                                    <label class="flex items-center gap-3 p-3 rounded-xl border border-[#E5E7EB] hover:border-[#333E5B] cursor-pointer bg-[#F6F7FB]">
                                        <input type="checkbox" name="operator_ids[]" value="{{ $op->id }}"
                                            @checked($tahap->penugasanOperator->contains('operator_id', $op->id))
                                            class="h-4 w-4 rounded border-[#E5E7EB] text-[#333E5B]">
                                        <div class="text-xs">
                                            <p class="font-semibold text-[#253047]">{{ $op->name }}</p>
                                            <p class="text-[#6B7280]">{{ $op->kode_pegawai }}</p>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                            <x-ui.input label="Catatan Tugas (Opsional)" name="catatan_tugas" placeholder="Misal: Prioritas selesai sore ini" />
                            <div class="flex justify-end gap-2">
                                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'modal-op-{{ $tahap->id }}')">Batal</x-ui.button>
                                <x-ui.button type="submit" variant="primary">Simpan Operator</x-ui.button>
                            </div>
                        </form>
                    </x-ui.modal>
                @endcan
            @endforeach
        </div>

        {{-- TAB 2: KEBUTUHAN BAHAN (BOM) --}}
        <div x-show="tab === 'bom'" x-cloak class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <x-ui.card title="Daftar Bahan & Minta ke Gudang">
                @if($spk->bomAktif)
                @php $requested = $spk->permintaanBahan->flatMap->detailPermintaan; @endphp
                    <div class="space-y-2 mb-4">
                        @foreach($spk->bomAktif->detailBom as $db)
                            <div class="flex items-center justify-between p-3 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB] text-xs">
                                <div>
                                    <p class="font-semibold text-[#253047]">{{ $db->bahanBaku?->nama }}</p>
                                    <p class="text-[#6B7280]">{{ $db->kebutuhan_per_unit }} {{ $db->satuan?->kode }} / pcs (toleransi {{ $db->toleransi_persen }}%)</p>
                            @php
                                $lines = $requested->where('detail_bom_id', $db->id);
                                $available = $bahanList->firstWhere('id',$db->bahan_baku_id)?->stok_tersedia_live ?? 0;
                            @endphp
                            <p>Tersedia {{ $available }} · Diminta {{ $lines->sum('qty_diminta') }} · Diserahkan {{ $lines->sum('qty_diserahkan') }} · Kurang {{ max(0,$db->kebutuhan_total - $lines->sum('qty_diserahkan') - $available) }}</p>
                                </div>
                                <span class="text-sm font-bold text-[#333E5B]">{{ $db->kebutuhan_total }} {{ $db->satuan?->kode }}</span>
                            </div>
                        @endforeach
                    </div>

                    @can('manage-spk')
                        <form method="POST" action="{{ route('produksi.spk.permintaan-bahan.store', $spk) }}" class="space-y-3 p-4 rounded-xl bg-blue-50/60 border border-blue-200">
                            @csrf
                            <p class="text-xs font-bold text-[#253047]">Ajukan Pengambilan Bahan ke Gudang</p>
                            <x-ui.input label="Tanggal Bahan Dibutuhkan" name="tanggal_dibutuhkan" type="date" :value="now()->toDateString()" required />
                            @foreach($spk->bomAktif->detailBom as $idx => $db)
                                <div class="flex items-center justify-between gap-3 text-xs">
                                    <input type="hidden" name="items[{{ $idx }}][bahan_baku_id]" value="{{ $db->bahan_baku_id }}">
                                    <input type="hidden" name="items[{{ $idx }}][detail_bom_id]" value="{{ $db->id }}">
                                    <span class="font-medium">{{ $db->bahanBaku?->nama }}</span>
                                    <input type="number" step="0.0001" min="0" name="items[{{ $idx }}][qty_diminta]" value="{{ max(0, $db->kebutuhan_total - $requested->where('detail_bom_id',$db->id)->sum('qty_diminta')) }}" class="w-28 rounded-lg border border-[#E5E7EB] bg-white px-2.5 py-1.5 text-right font-semibold">
                                </div>
                            @endforeach
                            <x-ui.button type="submit" variant="primary" icon="send" class="w-full">Kirim Permintaan Bahan ke Gudang</x-ui.button>
                        </form>
                    @endcan
                @else
                    <x-ui.empty-state icon="layers" title="Belum ada daftar bahan (BOM)" description="Pilih bahan baku di formulir sebelah kanan." />
                @endif
            </x-ui.card>

            @can('manage-spk')
                <x-ui.card title="Atur / Ubah Daftar Bahan (BOM)">
                    <form method="POST" action="{{ route('produksi.spk.bom.store', $spk) }}" class="space-y-3" x-data="{ rows: [{ bahan_baku_id: '', kebutuhan_per_unit: 0.5, toleransi_persen: 5 }] }">
                        @csrf
                        <template x-for="(row, i) in rows" :key="i">
                            <div class="p-3 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB] space-y-2">
                                <select :name="'items['+i+'][bahan_baku_id]'" x-model="row.bahan_baku_id" required class="w-full rounded-lg border border-[#E5E7EB] bg-white px-3 py-2 text-xs">
                                    <option value="">Pilih bahan baku...</option>
                                    @foreach($bahanList as $b)
                                        <option value="{{ $b->id }}">{{ $b->nama }} (Tersedia di Gudang: {{ $b->stok_tersedia_live }} {{ $b->satuan?->kode }})</option>
                                    @endforeach
                                </select>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="text-[11px] text-[#6B7280]">Kebutuhan per 1 Paperbag</label>
                                        <input type="number" step="0.0001" :name="'items['+i+'][kebutuhan_per_unit]'" x-model="row.kebutuhan_per_unit" required class="w-full rounded-lg border border-[#E5E7EB] bg-white px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div>
                                        <label class="text-[11px] text-[#6B7280]">Cadangan / Toleransi (%)</label>
                                        <input type="number" step="0.5" :name="'items['+i+'][toleransi_persen]'" x-model="row.toleransi_persen" class="w-full rounded-lg border border-[#E5E7EB] bg-white px-2.5 py-1.5 text-xs">
                                    </div>
                                </div>
                            </div>
                        </template>
                        <div class="flex items-center justify-between pt-1">
                            <button type="button" x-on:click="rows.push({ bahan_baku_id: '', kebutuhan_per_unit: 0.5, toleransi_persen: 5 })" class="text-xs font-semibold text-[#333E5B] hover:underline">
                                + Tambah Bahan Lain
                            </button>
                            <x-ui.button type="submit" variant="primary" size="sm">Simpan Daftar Bahan</x-ui.button>
                        </div>
                    </form>
                </x-ui.card>
            @endcan
        </div>

        {{-- TAB 3: ATUR TANGGAL SIMPEL & SERAH TERIMA --}}
        <div x-show="tab === 'jadwal'" x-cloak class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            @can('manage-spk')
                <x-ui.card title="Atur Jadwal Produksi (Simpel)">
                    <form method="POST" action="{{ route('produksi.spk.schedule', $spk) }}" class="space-y-4" x-data="{ showMesin: false }">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-ui.input label="Tanggal Mulai Produksi" name="rencana_mulai" type="date" :value="$spk->rencana_mulai?->toDateString() ?? now()->toDateString()" required />
                            <x-ui.input label="Tanggal Target Selesai" name="rencana_selesai" type="date" :value="$spk->rencana_selesai?->toDateString() ?? $spk->tanggal_target_selesai?->toDateString()" required />
                        </div>

                        <button type="button" x-on:click="showMesin = !showMesin" class="text-xs font-semibold text-[#333E5B] hover:underline">
                            + Pilih Mesin per Tahapan (Opsional)
                        </button>

                        <div x-show="showMesin" x-cloak class="space-y-2 p-3 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB]">
                            @foreach($spk->tahapan as $tahap)
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <span class="font-medium">{{ $tahap->urutan }}. {{ $tahap->nama_tahap_snapshot }}</span>
                                    <select name="mesin_per_tahap[{{ $tahap->id }}]" class="rounded-lg border border-[#E5E7EB] bg-white px-2.5 py-1.5 text-xs">
                                        <option value="">Otomatis / Manual</option>
                                        @foreach($mesinList as $mesin)
                                            <option @selected($tahap->alokasiMesin->first()?->mesin_id === $mesin->id) value="{{ $mesin->id }}">{{ $mesin->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        </div>

                        <x-ui.input label="Catatan Jadwal (Opsional)" name="catatan" :value="$spk->catatan_jadwal" />
                        <x-ui.button type="submit" variant="primary" icon="calendar">Simpan Jadwal</x-ui.button>
                    </form>
                </x-ui.card>
            @endcan

            <div class="space-y-6">
                @php
                    $currentUser = auth()->user();
                    $praPackingTahap = $spk->tahapan->firstWhere('titik_qc_kode', 'qc_pra_packing');
                    $sisaHasilSiapSerah = (int) $spk->hasilProduksi->sum(fn ($h) => max(0, $h->qty_hasil_baik - $h->qty_sudah_diserahkan));
                    $spkTerbuka = ! in_array($spk->status, [\App\Enums\StatusSpk::DISERAHKAN, \App\Enums\StatusSpk::DITUTUP], true);
                    $bolehSerahTerima = $spkTerbuka && $sisaHasilSiapSerah > 0 && (
                        $currentUser->hasRole(\App\Enums\RoleCode::KEPALA_PRODUKSI)
                        || ($currentUser->hasRole(\App\Enums\RoleCode::OPERATOR_PRODUKSI) && $praPackingTahap && $praPackingTahap->penugasanOperator->contains('operator_id', $currentUser->id))
                    );

                    $issuedLines = $spk->permintaanBahan
                        ->flatMap->penyerahanBahan
                        ->flatMap->detailPenyerahan
                        ->filter(fn ($line) => round((float) $line->qty_diserahkan - (float) $line->pengembalian->sum('qty_diajukan'), 4) > 0)
                        ->values();
                    $bolehKembalikanBahan = $spk->status !== \App\Enums\StatusSpk::DITUTUP && $issuedLines->isNotEmpty() && (
                        $currentUser->hasRole(\App\Enums\RoleCode::KEPALA_PRODUKSI)
                        || ($currentUser->hasRole(\App\Enums\RoleCode::OPERATOR_PRODUKSI) && $spk->ditugaskanKe($currentUser))
                    );
                @endphp

                <x-ui.card title="Riwayat Serah Terima ke Gudang">
                    @forelse($spk->serahTerimaProduksi as $st)
                        <div class="p-3.5 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB] text-xs flex items-center justify-between mb-2">
                            <div>
                                <p class="font-bold text-[#253047]">{{ $st->nomor_serah_terima }}</p>
                                <p class="text-[#6B7280] mt-0.5">Diajukan: {{ $st->detailSerahTerima->sum('qty_diajukan') }} pcs • Diterima Gudang: {{ $st->detailSerahTerima->sum('qty_diterima') }} pcs</p>
                            </div>
                            <x-ui.badge :variant="$st->status === 'diterima_gudang' ? 'green' : 'yellow'">{{ ucfirst(str_replace('_', ' ', $st->status)) }}</x-ui.badge>
                        </div>
                    @empty
                        <x-ui.empty-state icon="package-check" title="Belum ada serah terima ke Gudang" description="Serah terima dibuat setelah produk lolos QC Pra-Packing." />
                    @endforelse

                    @if($bolehSerahTerima)
                        <form method="POST" action="{{ route('produksi.spk.serah-terima', $spk) }}" class="mt-4 p-4 rounded-xl bg-green-50 border border-green-200 space-y-3">
                            @csrf
                            <div class="text-xs text-green-900">
                                <p class="font-semibold">Ajukan Serah Terima Hasil ke Gudang ({{ number_format($sisaHasilSiapSerah) }} pcs siap serah)</p>
                                <p class="mt-0.5">Hasil baik yang sudah lolos QC Pra-Packing akan dikirim ke antrean penerimaan Gudang.</p>
                            </div>
                            <div class="flex flex-col sm:flex-row gap-3 sm:items-end">
                                <div class="flex-1">
                                    <x-ui.input label="Catatan Serah Terima (Opsional)" name="catatan" placeholder="Misal: Hasil selesai QC Pra-Packing" />
                                </div>
                                <x-ui.button type="submit" size="sm" variant="primary" icon="package-check">Ajukan Serah Terima ke Gudang</x-ui.button>
                            </div>
                        </form>
                    @endif
                </x-ui.card>

                <x-ui.card title="Riwayat Pengembalian Sisa Bahan">
                    @forelse($spk->pengembalianBahan as $kmb)
                        <div class="p-3.5 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB] text-xs flex items-center justify-between mb-2">
                            <div>
                                <p class="font-bold text-[#253047]">{{ $kmb->nomor_pengembalian }}</p>
                                <p class="text-[#6B7280] mt-0.5">
                                    @foreach($kmb->detailPengembalian as $detKmb)
                                        {{ $detKmb->bahanBaku?->nama }}: {{ $detKmb->qty_diajukan }} {{ $detKmb->bahanBaku?->satuan?->kode }}@if(!$loop->last), @endif
                                    @endforeach
                                </p>
                            </div>
                            <x-ui.badge :variant="$kmb->status === 'dikonfirmasi' ? 'green' : 'yellow'">{{ ucfirst(str_replace('_', ' ', $kmb->status)) }}</x-ui.badge>
                        </div>
                    @empty
                        <p class="text-xs text-[#6B7280]">Belum ada pengajuan pengembalian sisa bahan.</p>
                    @endforelse

                    @if($bolehKembalikanBahan)
                        <form method="POST" action="{{ route('produksi.spk.pengembalian-bahan', $spk) }}" class="mt-4 space-y-3 p-4 rounded-xl bg-blue-50/60 border border-blue-200">
                            @csrf
                            <p class="text-xs font-bold text-[#253047]">Ajukan Pengembalian Sisa Bahan ke Gudang</p>
                            @foreach($issuedLines as $line)
                                @php
                                    $bahan = $line->persediaan?->itemPersediaan?->bahanBaku;
                                    $satuanKode = $bahan?->satuan?->kode;
                                    $sisaKembali = max(0, round((float) $line->qty_diserahkan - (float) $line->pengembalian->sum('qty_diajukan'), 4));
                                @endphp
                                <div class="flex items-center justify-between gap-3 text-xs">
                                    <input type="hidden" name="items[{{ $line->id }}][detail_penyerahan_bahan_id]" value="{{ $line->id }}">
                                    <div>
                                        <span class="font-medium text-[#253047]">{{ $bahan?->nama }}</span>
                                        <span class="block text-[11px] text-[#6B7280]">{{ $line->penyerahanBahan?->nomor_penyerahan }} · Maks. {{ $sisaKembali }} {{ $satuanKode }}</span>
                                    </div>
                                    <input type="number" step="0.0001" min="0" max="{{ $sisaKembali }}" name="items[{{ $line->id }}][qty_diajukan]" value="0" class="w-28 rounded-lg border border-[#E5E7EB] bg-white px-2.5 py-1.5 text-right font-semibold">
                                </div>
                            @endforeach
                            <x-ui.input label="Catatan Pengembalian (Opsional)" name="catatan" placeholder="Misal: Sisa bahan tidak terpakai" />
                            <x-ui.button type="submit" size="sm" variant="primary" icon="undo-2" class="w-full">Kirim Pengembalian Sisa Bahan</x-ui.button>
                        </form>
                    @endif
                </x-ui.card>
            </div>
        </div>
    </div>
</x-layouts.app>
