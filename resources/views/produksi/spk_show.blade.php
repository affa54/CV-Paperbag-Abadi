<x-layouts.app
    title="Detail SPK {{ $spk->nomor_spk }}"
    pageTitle="{{ $spk->nama_produk_snapshot }}"
    pageDescription="{{ $spk->nomor_spk }} · {{ $spk->jenis_spk === 'custom' ? 'Pesanan Custom' : 'Restock' }} · Tenggat {{ $spk->tanggal_target_selesai?->format('d/m/Y') }}"
    :breadcrumbs="[['label' => 'SPK Produksi', 'url' => auth()->user()->hasRole(\App\Enums\RoleCode::KEPALA_PRODUKSI, \App\Enums\RoleCode::PIMPINAN) ? route('produksi.spk.index') : null], ['label' => $spk->nomor_spk]]"
>

    <x-slot:primaryAction>
        <x-ui.badge :variant="$spk->status->badgeVariant()">{{ $spk->status->label() }}</x-ui.badge>
        @if($spk->diterbitkan_at && auth()->user()->hasRole(\App\Enums\RoleCode::KEPALA_PRODUKSI, \App\Enums\RoleCode::PIMPINAN))
            <x-ui.button :href="route('produksi.spk.pdf', $spk)" variant="secondary" icon="file-down">Cetak SPK</x-ui.button>
        @endif
        @if(auth()->user()->can('manage-spk') && $spk->status === \App\Enums\StatusSpk::DRAF)
            <form method="POST" action="{{ route('produksi.spk.publish',$spk) }}" data-confirm="Terbitkan SPK dengan rute ini?">
                @csrf

                <x-ui.button type="submit">Terbitkan SPK</x-ui.button>
            </form>
        @endif

        @if(auth()->user()->can('manage-spk') && $spk->status === \App\Enums\StatusSpk::DISERAHKAN)
            <x-ui.button type="button" variant="primary" icon="lock" x-data="" x-on:click="$dispatch('open-modal', 'modal-tutup-spk')">
                Tutup SPK
            </x-ui.button>
        @endif
    </x-slot:primaryAction>

    @php
        $hasBom = $spk->bomAktif !== null;
        $hasOperator = $spk->tahapan->contains(fn($t) => $t->penugasanOperator->isNotEmpty());
        $hasAnyProgressOrQc = $spk->tahapan->contains(fn($t) => $t->progresProduksi->isNotEmpty() || $t->pengajuanQc->isNotEmpty());
        $waitingWarehouse = $spk->serahTerimaProduksi->contains('status', 'menunggu_gudang');
        $currentUser = auth()->user();
        $praPackingTahap = $spk->tahapan->firstWhere('titik_qc_kode', 'qc_pra_packing');
        $sisaHasilSiapSerah = (int) $spk->hasilProduksi->sum(fn ($h) => max(0, $h->qty_hasil_baik - $h->qty_sudah_diserahkan));
        $spkTerbuka = ! in_array($spk->status, [\App\Enums\StatusSpk::DISERAHKAN, \App\Enums\StatusSpk::DITUTUP], true);

        $allPengajuanQc = $spk->tahapan->flatMap->pengajuanQc;
        $allPemeriksaanQc = $allPengajuanQc->flatMap->pemeriksaanQc;
        $openQcCount = $allPengajuanQc->where('status', '!=', \App\Enums\StatusQc::SELESAI)->count();
        $openReworkCount = $allPemeriksaanQc->flatMap->rework->whereNotIn('status', ['selesai_lolos', 'rusak_permanen', 'diteruskan'])->count();
        $pendingRusakCount = $allPemeriksaanQc->flatMap->rusakPermanen->where('status', 'menunggu_keputusan')->count();
        $handoverBlockers = array_filter([
            $openQcCount > 0 ? "{$openQcCount} antrean QC belum selesai" : null,
            $openReworkCount > 0 ? "{$openReworkCount} rework terbuka" : null,
            $pendingRusakCount > 0 ? "{$pendingRusakCount} usulan rusak permanen menunggu" : null,
        ]);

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
        $initialTab = match (true) {
            $bolehSerahTerima || $waitingWarehouse || ! $spkTerbuka => 'gudang',
            ! $hasBom && ! $hasOperator && $currentUser->can('manage-spk') => 'bom',
            default => 'tahapan',
        };

        $kapasitasBahan = $spk->kapasitasBahan();
        $spkStep = match (true) {
            $spk->status === \App\Enums\StatusSpk::DITUTUP => 6,
            $spk->status === \App\Enums\StatusSpk::DISERAHKAN => 5,
            ($bolehSerahTerima && empty($handoverBlockers)) || $waitingWarehouse => 4,
            $spk->status === \App\Enums\StatusSpk::DRAF => 1,
            ! $hasOperator => 2,
            ! $hasBom && ! $hasAnyProgressOrQc => 1,
            default => 3,
        };

        [$spkHintTitle, $spkHintText] = match (true) {
            $spk->status === \App\Enums\StatusSpk::DRAF => ['Draf SPK Belum Diterbitkan', 'Periksa kembali rute tahapan di bawah, lalu klik Terbitkan SPK di kanan atas agar BOM dan penugasan operator dapat berjalan.'],
            $spkStep === 1 => ['Langkah 1: Siapkan Bahan (BOM) & Minta ke Gudang', 'Tetapkan BOM pada tab Kebutuhan bahan lalu kirim permintaan bahan ke Gudang agar operator memiliki kuota bahan untuk dikerjakan.'],
            $spkStep === 2 => ['Langkah 2: Pilih Operator untuk Setiap Tahap', 'Buka tab Tahap dan operator lalu klik Pilih Operator untuk menunjuk satu penanggung jawab di tiap tahap.'],
            $spkStep === 3 => [
                'Langkah 3: Produksi & Pemeriksaan QC Berjalan',
                ! empty($handoverBlockers)
                    ? 'Masih ada tanggungan: '.implode(', ', $handoverBlockers).'. Selesaikan sebelum serah terima ke Gudang.'
                    : ($kapasitasBahan <= 0 && $hasBom
                        ? 'Menunggu penyerahan bahan dari Gudang agar kapasitas produksi terbuka (kapasitas bahan saat ini 0 tas).'
                        : "Kapasitas bahan tersedia untuk {$kapasitasBahan} tas. Operator mencatat hasil tiap tahap dan Staf QC memeriksa hingga Pra-Packing lolos QC."),
            ],
            $spkStep === 4 => $waitingWarehouse
                ? ['Langkah 4: Menunggu Konfirmasi Gudang', 'Dokumen serah terima sudah dikirim. Menunggu Petugas Gudang mengonfirmasi penerimaan barang jadi.']
                : ['Langkah 4: Ajukan Serah Terima ke Gudang', "Sudah ada {$sisaHasilSiapSerah} pcs lolos QC Pra-Packing. Klik tombol Ajukan Serah Terima ke Gudang pada tab Serah terima ke Gudang."],
            $spkStep === 5 => ['Langkah 5: Tutup SPK', 'Seluruh hasil produksi sudah diterima Gudang. Klik tombol Tutup SPK di kanan atas untuk menyelesaikan SPK.'],
            default => ['SPK Selesai & Ditutup', 'Seluruh proses produksi, QC, dan serah terima ke Gudang pada SPK ini telah tuntas.'],
        };
    @endphp

    @if($spk->status !== \App\Enums\StatusSpk::DRAF)
        <x-ui.step-progress
            :steps="['Siapkan Bahan (BOM)', 'Pilih Operator', 'Produksi & QC', 'Serah Terima Gudang', 'Tutup SPK']"
            :currentStep="$spkStep"
            :hintTitle="$spkHintTitle"
            :hintText="$spkHintText"
        />
    @else
        <x-ui.alert type="info">{{ $spkHintTitle }} — {{ $spkHintText }}</x-ui.alert>
    @endif

    @if(auth()->user()->can('manage-spk') && $spk->status === \App\Enums\StatusSpk::DISERAHKAN)
        @php $kurangTarget = $spk->jumlah_selesai_baik < $spk->jumlah_target; @endphp
        <x-ui.modal name="modal-tutup-spk" title="Tutup SPK {{ $spk->nomor_spk }}" maxWidth="md">
            <form method="POST" action="{{ route('produksi.spk.close', $spk) }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-3 gap-2 p-3 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB] text-xs">
                    <div><span class="text-[#6B7280] block">Target</span><strong>{{ number_format($spk->jumlah_target) }} pcs</strong></div>
                    <div><span class="text-[#6B7280] block">Hasil Baik</span><strong class="text-[#16A34A]">{{ number_format($spk->jumlah_selesai_baik) }} pcs</strong></div>
                    <div><span class="text-[#6B7280] block">Rusak Permanen</span><strong class="text-[#DC2626]">{{ number_format($spk->jumlah_rusak_permanen) }} pcs</strong></div>
                </div>
                @if($kurangTarget)
                    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                        Hasil baik kurang dari target SPK ({{ number_format($spk->jumlah_rusak_permanen) }} pcs rusak permanen). Wajib isi alasan dan keputusan penutupan.
                    </div>
                @endif
                <x-ui.input
                    :label="$kurangTarget ? 'Alasan dan keputusan kekurangan' : 'Catatan penutupan (Opsional)'"
                    name="catatan_penutupan"
                    placeholder="Contoh: Seluruh hasil baik telah diterima Gudang"
                    :required="$kurangTarget"
                />
                <div class="flex justify-end gap-2">
                    <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-tutup-spk')">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="primary" icon="lock">Konfirmasi Tutup SPK</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endif

    <div class="bg-white rounded-xl border border-line">
        <x-ui.acuan :spk="$spk" embedded />
        <div class="px-5 py-4 border-t border-line flex flex-wrap items-center gap-5">
            <div class="flex-1 min-w-48">
                <p class="text-sm mb-2"><strong>{{ number_format($spk->jumlah_selesai_baik, 0, ',', '.') }} dari {{ number_format($spk->jumlah_target, 0, ',', '.') }} pcs</strong> lolos pemeriksaan akhir</p>
                <progress aria-label="Hasil baik dari target produksi" class="quantity-track" max="{{ max(1, $spk->jumlah_target) }}" value="{{ $spk->jumlah_selesai_baik }}"></progress>
            </div>
            <span class="text-sm text-slate-600">Jadwal {{ $spk->rencana_mulai ? $spk->rencana_mulai->format('d/m').' – '.$spk->rencana_selesai?->format('d/m/Y') : 'belum diatur' }}</span>
            @if($spk->jumlah_rusak_permanen)
                <strong class="text-sm text-red-800">{{ $spk->jumlah_rusak_permanen }} pcs rusak permanen</strong>
            @endif
        </div>
    </div>
    @if($spk->permintaanProduksi)
        <p class="text-sm">{{ $spk->permintaanProduksi->nomor_permintaan }} · {{ $spk->permintaanProduksi->detailPenjualan->penjualan->nomor_penjualan }} · {{ $spk->permintaanProduksi->detailPenjualan->penjualan->pelanggan->nama }}</p>
    @endif
    @if($spk->status === \App\Enums\StatusSpk::DRAF)
        <x-ui.card title="Periksa rute sebelum terbit">
            <p class="text-sm">Draf ini belum dapat dikerjakan. Periksa target, standar dan instruksi kerja.</p>
            <ol class="divide-y divide-line mt-3">
                @foreach($spk->tahapan as $stage)
                    <li class="py-3 text-sm">{{ $stage->urutan }}. <strong>{{ $stage->nama_tahap_snapshot }}</strong> · {{ $stage->wajib_qc ? 'QC wajib' : 'Tanpa QC' }}
                        <p>{{ $stage->alasan_tanpa_qc ?? $stage->standar_qc_snapshot }}</p>
                    </li>
                @endforeach
            </ol>
        </x-ui.card>
    @else
    <div x-data="{ tab: '{{ $initialTab }}' }" class="space-y-5">
        <div class="section-tabs" role="group" aria-label="Detail produksi">
            <button type="button" @click="tab = 'tahapan'" :aria-pressed="tab === 'tahapan'">Tahap dan operator</button>
            <button type="button" @click="tab = 'bom'" :aria-pressed="tab === 'bom'">Kebutuhan bahan</button>
            <button type="button" @click="tab = 'jadwal'" :aria-pressed="tab === 'jadwal'">Jadwal mesin</button>
            <button type="button" @click="tab = 'qc'" :aria-pressed="tab === 'qc'">Mutu dan perbaikan</button>
            <button type="button" @click="tab = 'gudang'" :aria-pressed="tab === 'gudang'">Serah terima ke Gudang</button>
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

        <div x-cloak x-show="tab === 'tahapan'" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($spk->tahapan as $tahap)
                @php
                    $finished = $tahap->progresProduksi->sum('qty_selesai');
                    $tahapOpenRework = $tahap->pengajuanQc->flatMap->pemeriksaanQc->flatMap->rework
                        ->whereNotIn('status', ['selesai_lolos', 'rusak_permanen', 'diteruskan'])
                        ->sum(fn ($rw) => $rw->sisaPerbaikan());
                @endphp
                <x-ui.card>
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <div>
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-[#6B7280]">Tahap {{ $tahap->urutan }}</span>
                            <h3 class="text-base font-bold text-[#253047]">{{ $tahap->nama_tahap_snapshot }}</h3>
                            <p class="text-xs text-slate-600">{{ $tahap->jadwal_mulai?->format('d/m H:i') ?? 'Belum dijadwalkan' }} {{ $tahap->jadwal_selesai?->format('– d/m H:i') }} {{ $tahap->alokasiMesin->first()?->mesin?->nama }}</p>
                        </div>
                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                            @if($tahapOpenRework > 0)
                                <x-ui.badge variant="yellow">Rework {{ $tahapOpenRework }} pcs</x-ui.badge>
                            @endif
                            <x-ui.badge :variant="$tahap->status === 'selesai' ? 'green' : 'blue'">
                                {{ str_replace('qc', 'QC', ucfirst(str_replace('_', ' ', $tahap->status))) }}
                            </x-ui.badge>
                        </div>
                    </div>

                    <div class="space-y-2 mb-4 text-sm">
                        <p>{{ $finished }} dari {{ $tahap->target_qty }} pcs selesai dikerjakan</p>
                        <progress class="quantity-track" aria-label="Pengerjaan tahap" value="{{ $finished }}" max="{{ max(1,$tahap->target_qty) }}"></progress>
                        <p class="text-xs text-slate-600">{{ $tahap->wajib_qc ? $tahap->qty_lolos_qc.' pcs lolos QC' : 'Tahap tanpa QC' }}</p>
                        @if($tahap->jumlah_tenaga_kerja)<p class="text-xs text-slate-600">Rencana tenaga kerja {{ $tahap->jumlah_tenaga_kerja }} orang</p>@endif
                        @if($tahap->alasan_tanpa_qc)<p class="text-xs text-amber-800">Pengecualian QC · {{ $tahap->alasan_tanpa_qc }}</p>@endif
                        @if($progress = $tahap->progresProduksi->sortByDesc('updated_at')->first())
                            <p class="text-xs text-slate-600">Diperbarui {{ $progress->updated_at->format('d/m/Y H:i') }}@if($progress->hambatan) · {{ $progress->hambatan }}@endif</p>
                        @endif
                        @if($tahap->wajib_qc && $tahap->standar_qc_snapshot)
                            <details class="text-xs text-slate-600">
                                <summary class="hover:text-ink cursor-pointer">Lihat standar mutu QC</summary>
                                <p class="mt-1.5">{{ $tahap->standar_qc_snapshot }}</p>
                            </details>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-[#E5E7EB] flex flex-wrap items-center justify-between gap-3">
                        <div class="text-xs">
                            <span class="text-[#6B7280] block">Operator Bertugas:</span>
                            @if($tahap->penugasanOperator->isNotEmpty())
                                <div class="flex flex-wrap gap-1.5 mt-1">
                                    @foreach($tahap->penugasanOperator as $pen)
                                        <span class="px-2.5 py-1 rounded-full bg-[#F6F7FB] border border-[#E5E7EB] font-medium text-[#253047]">
                                            {{ $pen->operator?->name }}
                                            {{ $pen->catatan_tugas }} · {{ $pen->ditugaskan_at?->format('d/m/Y H:i') }}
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
                            <p class="text-sm">Pilih satu penanggung jawab. Isi alasan jika penugasan berubah.</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @foreach($operators as $op)
                                    <label class="flex items-center gap-3 p-3 rounded-xl border border-[#E5E7EB] hover:border-[#333E5B] cursor-pointer bg-[#F6F7FB]">
                                        <input type="radio" required name="operator_ids[]" value="{{ $op->id }}"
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
            <x-ui.card title="Kebutuhan bahan baku">
                @if($spk->bomAktif)
                @php $requested = $spk->permintaanBahan->flatMap->detailPermintaan; @endphp
                    <div class="space-y-2 mb-4">
                        @foreach($spk->bomAktif->detailBom as $db)
                            <div class="flex items-center justify-between p-3 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB] text-xs">
                                <div>
                                    <p class="font-semibold text-[#253047]">{{ $db->bahanBaku?->nama }}</p>

                            @php
                                $lines = $requested->where('detail_bom_id', $db->id);
                                $available = $bahanList->firstWhere('id',$db->bahan_baku_id)?->stok_tersedia_live ?? 0;
                            @endphp
                                <p class="my-1 text-sm">Diserahkan {{ $lines->sum('qty_diserahkan') }} dari {{ (float) $db->kebutuhan_total }} {{ $db->satuan?->kode }}</p>
                                <details class="mt-2">
                                    <summary>Perhitungan dan ketersediaan</summary>
                                    <p>{{ (float) $db->kebutuhan_per_unit }} {{ $db->satuan?->kode }} per pcs · Toleransi {{ (float) $db->toleransi_persen }}%</p>
                                    <p>Tersedia {{ $available }} · Diminta {{ $lines->sum('qty_diminta') }} · Kekurangan {{ max(0,$db->kebutuhan_total - $lines->sum('qty_diserahkan') - $available) }}</p>
                                    <p>Dikembalikan {{ $spk->pengembalianBahan->flatMap->detailPengembalian->where('bahan_baku_id',$db->bahan_baku_id)->sum('qty_diterima_aktual') }} · Belum diserahkan {{ max(0,round($db->kebutuhan_total - $lines->sum('qty_diserahkan'),4)) }}</p>
                                </details>
                                </div>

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

                    @if($spk->permintaanBahan->isNotEmpty())
                        <details class="mt-4 text-xs text-slate-600">
                            <summary class="cursor-pointer font-semibold text-ink">Riwayat permintaan bahan ke Gudang ({{ $spk->permintaanBahan->count() }})</summary>
                            <div class="mt-2 space-y-2">
                                @foreach($spk->permintaanBahan as $pmb)
                                    <div class="p-3 rounded-lg bg-[#F6F7FB] border border-[#E5E7EB] flex items-center justify-between gap-2">
                                        <div>
                                            <p class="font-semibold text-[#253047]">{{ $pmb->nomor_permintaan }}</p>
                                            <p class="text-[11px] text-[#6B7280]">Dibutuhkan: {{ $pmb->tanggal_dibutuhkan?->format('d/m/Y') }}</p>
                                        </div>
                                        <x-ui.badge :variant="$pmb->status === 'terpenuhi' ? 'green' : 'yellow'">{{ ucfirst(str_replace('_', ' ', $pmb->status)) }}</x-ui.badge>
                                    </div>
                                @endforeach
                            </div>
                        </details>
                    @endif
                @else
                    <x-ui.empty-state icon="layers" title="Belum ada daftar bahan (BOM)" description="Pilih bahan baku di formulir sebelah kanan." />
                @endif
            </x-ui.card>

            @can('manage-spk')
                    @if($spk->permintaanBahan->isEmpty() && $spkTerbuka)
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
                    @else
                        <p class="text-sm text-slate-600">Daftar bahan sudah digunakan. Periksa sisa kebutuhan pada tiap bahan.</p>
                    @endif
            @endcan
        </div>

        <div x-show="tab === 'jadwal'" x-cloak class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <x-ui.card title="Jadwal per tahap">
                @foreach($spk->tahapan as $stage)
                    <div class="mb-3 text-sm">
                        <strong>{{ $stage->nama_tahap_snapshot }}</strong>
                        <p class="text-slate-600">{{ $stage->jadwal_mulai?->format('d/m H:i') ?? 'Belum dijadwalkan' }} {{ $stage->jadwal_selesai?->format('– d/m H:i') }} {{ $stage->alokasiMesin->first()?->mesin?->nama }}</p>
                    </div>
                @endforeach
            </x-ui.card>
            @can('manage-spk')
                <x-ui.card title="Atur jadwal produksi">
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

                        <x-ui.select label="Prioritas" name="prioritas" :selected="$spk->prioritas" :options="['rendah'=>'Rendah','normal'=>'Normal','tinggi'=>'Tinggi','mendesak'=>'Mendesak']" required />
                        <x-ui.input label="Catatan atau alasan perubahan" name="catatan" :required="(bool) $spk->rencana_mulai" />
                        @if($spk->catatan_jadwal)<p class="text-sm">Catatan terakhir · {{ $spk->catatan_jadwal }}</p>@endif
                        <x-ui.button type="submit" variant="primary" icon="calendar">Simpan Jadwal</x-ui.button>
                    </form>
                </x-ui.card>
            @endcan
        </div>
        <div x-show="tab === 'gudang'" x-cloak>
            <div class="grid lg:grid-cols-2 gap-5 items-start">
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
                            @if(! empty($handoverBlockers))
                                <div class="rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-xs text-amber-900">
                                    Selesaikan dulu sebelum serah terima: {{ implode(', ', $handoverBlockers) }}.
                                </div>
                            @endif
                            <div class="flex flex-col sm:flex-row gap-3 sm:items-end">
                                <div class="flex-1">
                                    <x-ui.input label="Catatan Serah Terima (Opsional)" name="catatan" placeholder="Misal: Hasil selesai QC Pra-Packing" />
                                </div>
                                <x-ui.button type="submit" size="sm" variant="primary" icon="package-check">Ajukan Serah Terima ke Gudang</x-ui.button>
                            </div>
                        </form>
                    @elseif($spkTerbuka && ! $waitingWarehouse && ($currentUser->hasRole(\App\Enums\RoleCode::KEPALA_PRODUKSI) || $currentUser->hasRole(\App\Enums\RoleCode::OPERATOR_PRODUKSI)))
                        <div class="mt-4 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB] p-3.5 text-xs text-[#6B7280]">
                            @if($sisaHasilSiapSerah === 0)
                                Tombol serah terima akan aktif setelah tahap akhir <strong class="text-[#253047]">Pemeriksaan Akhir &amp; Pra-Packing</strong> memiliki hasil lolos QC.
                            @else
                                Menunggu operator Pra-Packing atau Kepala Produksi mengajukan serah terima.
                            @endif
                        </div>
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
                                    <input aria-label="Jumlah pengembalian baris {{ $loop->iteration }}" type="number" step="0.0001" min="0" max="{{ $sisaKembali }}" name="items[{{ $line->id }}][qty_diajukan]" value="0" class="w-28 rounded-lg border border-[#E5E7EB] bg-white px-2.5 py-1.5 text-right font-semibold">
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
    @endif
</x-layouts.app>
