<x-layouts.app
    title="Pekerjaan Saya"
    pageTitle="Pekerjaan Saya — Operator Produksi"
    pageDescription="Fokus pada tugas yang siap dikerjakan atau perbaikan terlebih dahulu. Detail acuan dan riwayat tetap tersedia di setiap kartu."
    :breadcrumbs="[['label' => 'Pekerjaan Saya']]"
>
    @php
        $taskRows = $penugasan->map(function ($tugas) {
            $tahap = $tugas->spkTahap;
            $spk = $tahap?->spkProduksi;
            $sisa = $tahap ? $tahap->sisaPekerjaan() : 0;
            $siap = $tahap ? $tahap->siapQc(auth()->user()) : 0;
            $batas = $tahap ? $tahap->batasPekerjaan() : 0;
            $kapasitasBahan = $spk ? $spk->kapasitasBahan() : 0;
            $progress = $tahap?->progresProduksi->first();
            $myProgress = $tahap ? (int) $tahap->progresProduksi->sum('qty_selesai') : 0;
            $myQcList = $tahap ? $tahap->pengajuanQc->where('diajukan_oleh', auth()->id()) : collect();
            $hasOpenMyQc = $myQcList->contains(fn ($qc) => $qc->status !== \App\Enums\StatusQc::SELESAI);

            $spkTerbuka = $spk && ! in_array($spk->status, [\App\Enums\StatusSpk::DISERAHKAN, \App\Enums\StatusSpk::DITUTUP], true);
            $isPraPacking = $tahap?->titik_qc_kode === 'qc_pra_packing';
            $openQcCount = $spk
                ? $spk->tahapan->flatMap->pengajuanQc->where('status', '!=', \App\Enums\StatusQc::SELESAI)->count()
                : 0;
            $openReworkCount = $spk
                ? $spk->tahapan->flatMap->pengajuanQc->flatMap->pemeriksaanQc->flatMap->rework->whereNotIn('status', ['selesai_lolos', 'rusak_permanen', 'diteruskan'])->count()
                : 0;
            $pendingRusakCount = $spk
                ? $spk->tahapan->flatMap->pengajuanQc->flatMap->pemeriksaanQc->flatMap->rusakPermanen->where('status', 'menunggu_keputusan')->count()
                : 0;

            $handoverBlockers = [];
            if ($openQcCount > 0) {
                $handoverBlockers[] = "{$openQcCount} antrean QC belum selesai";
            }
            if ($openReworkCount > 0) {
                $handoverBlockers[] = "{$openReworkCount} rework terbuka";
            }
            if ($pendingRusakCount > 0) {
                $handoverBlockers[] = "{$pendingRusakCount} usulan rusak permanen menunggu keputusan";
            }

            $waitingWarehouse = $spk ? $spk->serahTerimaProduksi->contains('status', 'menunggu_gudang') : false;
            $sisaHasilSiapSerah = $spk
                ? (int) $spk->hasilProduksi->sum(fn ($h) => max(0, $h->qty_hasil_baik - $h->qty_sudah_diserahkan))
                : 0;

            $siapSerah = $isPraPacking && $spkTerbuka && ($tahap->qty_lolos_qc > 0) && $sisaHasilSiapSerah > 0 && ! $waitingWarehouse && empty($handoverBlockers);
            $perluAksi = $spkTerbuka && ($sisa > 0 || ($tahap?->wajib_qc && $siap > 0) || $siapSerah);

            if (! $spkTerbuka) {
                $statusLabel = 'SPK Selesai';
                $statusVariant = 'green';
                $alasanTunggu = 'Hasil SPK ini sudah diserahterimakan atau SPK telah ditutup.';
            } elseif ($siapSerah) {
                $statusLabel = 'Siap Serah Terima';
                $statusVariant = 'green';
                $alasanTunggu = null;
            } elseif ($tahap?->wajib_qc && $siap > 0) {
                $statusLabel = 'Siap Ajukan QC';
                $statusVariant = 'yellow';
                $alasanTunggu = null;
            } elseif ($sisa > 0) {
                $statusLabel = 'Siap Dikerjakan';
                $statusVariant = 'blue';
                $alasanTunggu = null;
            } elseif ($hasOpenMyQc) {
                $statusLabel = 'Menunggu QC';
                $statusVariant = 'purple';
                $alasanTunggu = 'Hasil pekerjaan sudah dikirim ke antrean Staf QC. Pantau hasilnya sebelum lanjut ke tahap berikutnya.';
            } elseif ($isPraPacking && $waitingWarehouse) {
                $statusLabel = 'Menunggu Konfirmasi Gudang';
                $statusVariant = 'purple';
                $alasanTunggu = 'Serah terima hasil sudah diajukan dan menunggu konfirmasi Petugas Gudang.';
            } elseif ($isPraPacking && $sisaHasilSiapSerah > 0 && ! empty($handoverBlockers)) {
                $statusLabel = 'Menunggu Tahap Lain';
                $statusVariant = 'yellow';
                $alasanTunggu = 'Hasil Pra-Packing sudah lolos QC, tetapi serah terima menunggu: '.implode(', ', $handoverBlockers).'.';
            } elseif ($kapasitasBahan <= 0) {
                $statusLabel = 'Menunggu Bahan';
                $statusVariant = 'yellow';
                $alasanTunggu = 'Minta Kepala Produksi memeriksa daftar kebutuhan (BOM) dan penyerahan bahan dari Gudang.';
            } elseif ($tahap && $tahap->target_qty > 0 && $tahap->qty_lolos_qc >= $tahap->target_qty) {
                $statusLabel = 'Tahap Selesai';
                $statusVariant = 'green';
                $alasanTunggu = 'Seluruh target pada tahap ini telah selesai.';
            } else {
                $statusLabel = 'Menunggu Tahap Sebelumnya';
                $statusVariant = 'slate';
                $alasanTunggu = 'Belum ada kuota siap dikerjakan. Tahap akan terbuka setelah tahap sebelumnya selesai atau lolos QC.';
            }

            $persenLolos = ($tahap && $tahap->target_qty > 0)
                ? min(100, (int) round(($tahap->qty_lolos_qc / $tahap->target_qty) * 100))
                : 0;

            return compact(
                'tugas', 'tahap', 'spk', 'sisa', 'siap', 'batas', 'kapasitasBahan',
                'progress', 'myProgress', 'myQcList', 'spkTerbuka', 'isPraPacking',
                'handoverBlockers', 'waitingWarehouse', 'sisaHasilSiapSerah',
                'siapSerah', 'perluAksi', 'statusLabel', 'statusVariant',
                'alasanTunggu', 'persenLolos'
            );
        });

        $siapDikerjakanCount = $taskRows->where('perluAksi', true)->count();
        $menungguCount = $taskRows->where('perluAksi', false)->count();
        $reworkCount = $reworkList->count();
        $defaultTab = $siapDikerjakanCount > 0 ? 'aksi' : 'semua';

        $returnableOrders = $penugasan
            ->pluck('spkTahap.spkProduksi')
            ->filter(fn ($order) => $order && $order->status !== \App\Enums\StatusSpk::DITUTUP)
            ->unique('id')
            ->map(function ($order) {
                $lines = $order->permintaanBahan
                    ->flatMap->penyerahanBahan
                    ->flatMap->detailPenyerahan
                    ->filter(function ($line) {
                        $left = max(0, $line->qty_diserahkan - $line->pengembalian->sum('qty_diajukan'));

                        return $left > 0;
                    });

                return ['order' => $order, 'lines' => $lines];
            })
            ->filter(fn ($entry) => $entry['lines']->isNotEmpty())
            ->values();
    @endphp

    <div class="space-y-6" x-data="{ tab: @js($defaultTab) }">
        <div class="rounded-xl border border-[#E5E7EB] bg-white px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex flex-wrap items-center gap-2 text-[#253047]">
                <span class="font-semibold text-[#333E5B]">Alur Operator:</span>
                <span class="px-2 py-0.5 rounded bg-[#F6F7FB] border border-[#E5E7EB]">1. Catat Progres (Kumulatif)</span>
                <span class="text-[#6B7280]">→</span>
                <span class="px-2 py-0.5 rounded bg-[#F6F7FB] border border-[#E5E7EB]">2. Ajukan Pemeriksaan QC</span>
                <span class="text-[#6B7280]">→</span>
                <span class="px-2 py-0.5 rounded bg-[#F6F7FB] border border-[#E5E7EB]">3. Kerjakan Rework / Serah Terima</span>
            </div>
            <div class="flex items-center gap-3 text-[#6B7280]">
                <span>Siap aksi: <strong class="text-[#253047]">{{ $siapDikerjakanCount }}</strong></span>
                @if($reworkCount > 0)
                    <span class="text-amber-700 font-semibold">Rework prioritas: {{ $reworkCount }}</span>
                @endif
            </div>
        </div>

        @if($reworkList->isNotEmpty())
            <x-ui.card title="Prioritas — Daftar Perbaikan (Rework)" subtitle="Selesaikan unit gagal QC sesuai instruksi lalu ajukan QC ulang.">
                <div class="space-y-4">
                    @foreach($reworkList as $rw)
                        @php $rwSpk = $rw->spkTahap?->spkProduksi; @endphp
                        <form method="POST" action="{{ route('produksi.operator.rework', $rw) }}" class="p-4 rounded-xl border border-amber-300 bg-amber-50/60 space-y-3">
                            @csrf
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <p class="text-sm font-semibold text-[#253047]">
                                        {{ $rw->nomor_rework }} — {{ $rwSpk?->nomor_spk }} ({{ $rw->spkTahap?->nama_tahap_snapshot }})
                                    </p>
                                    @if($rwSpk?->nama_produk_snapshot)
                                        <p class="text-xs text-[#6B7280]">{{ $rwSpk->nama_produk_snapshot }}</p>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2">
                                    @if($rwSpk)
                                        <x-ui.button :href="route('produksi.spk.show', $rwSpk)" size="sm" variant="secondary">Detail SPK</x-ui.button>
                                    @endif
                                    <x-ui.badge variant="yellow">Perlu Perbaikan: {{ $rw->sisaPerbaikan() }} pcs</x-ui.badge>
                                </div>
                            </div>
                            <p class="text-xs text-amber-950 bg-white/80 border border-amber-200 rounded-lg px-3 py-2">
                                <strong>Instruksi QC:</strong> {{ $rw->instruksi_perbaikan }}
                            </p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                                <x-ui.input label="Jumlah Diperbaiki" name="qty_diperbaiki" type="number" min="1" :value="$rw->sisaPerbaikan()" :max="$rw->sisaPerbaikan()" suffix="pcs" required />
                                <x-ui.input label="Tindakan Perbaikan" name="tindakan_perbaikan" placeholder="Contoh: Lem ulang bagian samping" required />
                                <x-ui.button type="submit" size="md" variant="primary" icon="rotate-ccw">Selesai & Ajukan QC Ulang</x-ui.button>
                            </div>
                        </form>
                    @endforeach
                </div>
            </x-ui.card>
        @endif

        @if($penugasan->isNotEmpty())
            <div class="section-tabs">
                <button type="button" :aria-pressed="tab === 'aksi'" x-on:click="tab = 'aksi'">
                    Siap Dikerjakan ({{ $siapDikerjakanCount }})
                </button>
                <button type="button" :aria-pressed="tab === 'menunggu'" x-on:click="tab = 'menunggu'">
                    Menunggu / Selesai ({{ $menungguCount }})
                </button>
                <button type="button" :aria-pressed="tab === 'semua'" x-on:click="tab = 'semua'">
                    Semua Tugas ({{ $taskRows->count() }})
                </button>
            </div>
        @endif

        <div class="space-y-4">
            @forelse($taskRows as $row)
                @php
                    $tahap = $row['tahap'];
                    $spk = $row['spk'];
                    $sisa = $row['sisa'];
                    $siap = $row['siap'];
                    $progress = $row['progress'];
                    $initialMode = ($tahap?->wajib_qc && $siap > 0 && $sisa === 0) ? 'qc' : 'progres';
                @endphp

                <div x-show="tab === 'semua' || (tab === 'aksi' && {{ $row['perluAksi'] ? 'true' : 'false' }}) || (tab === 'menunggu' && {{ $row['perluAksi'] ? 'false' : 'true' }})">
                    <x-ui.card
                        title="{{ $spk?->nomor_spk }} — {{ $tahap?->nama_tahap_snapshot }}"
                        subtitle="{{ $spk?->nama_produk_snapshot }} · Target: {{ number_format($tahap?->target_qty ?? 0) }} pcs · Lolos QC: {{ number_format($tahap?->qty_lolos_qc ?? 0) }} pcs"
                    >
                        <x-slot:actions>
                            @if($spk)
                                <x-ui.button :href="route('produksi.spk.show', $spk)" size="sm" variant="secondary">Detail SPK</x-ui.button>
                            @endif
                            <x-ui.badge :variant="$row['statusVariant']">{{ $row['statusLabel'] }}</x-ui.badge>
                        </x-slot:actions>

                        @if($spk?->instruksi_kerja)
                            <p class="mb-3 text-xs text-[#253047] bg-[#F6F7FB] border border-[#E5E7EB] rounded-lg px-3 py-2">
                                <span class="font-semibold text-[#333E5B]">Instruksi kerja:</span> {{ $spk->instruksi_kerja }}
                            </p>
                        @endif

                        <div class="mb-4 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[#253047]">
                                    <span>Progres saya: <strong>{{ number_format($row['myProgress']) }} pcs</strong></span>
                                    <span>Bahan cukup: <strong>{{ number_format($row['kapasitasBahan']) }} tas</strong></span>
                                    <span>Batas tahap: <strong>{{ number_format($row['batas']) }} pcs</strong></span>
                                    <span>Sisa dikerjakan: <strong>{{ number_format($sisa) }} pcs</strong></span>
                                    @if($tahap?->wajib_qc)
                                        <span>Siap QC: <strong class="{{ $siap > 0 ? 'text-amber-700' : '' }}">{{ number_format($siap) }} pcs</strong></span>
                                    @endif
                                </div>
                                <span class="text-[#6B7280]">{{ number_format($tahap?->qty_lolos_qc ?? 0) }} / {{ number_format($tahap?->target_qty ?? 0) }} pcs lolos QC ({{ $row['persenLolos'] }}%)</span>
                            </div>
                            <div class="quantity-track">
                                <span style="width: {{ $row['persenLolos'] }}%"></span>
                            </div>
                            @if($progress)
                                <p class="text-[11px] text-[#6B7280]">
                                    Terakhir dicatat {{ $progress->updated_at->format('d/m/Y H:i') }}@if($progress->hambatan) · Hambatan: {{ $progress->hambatan }}@endif
                                </p>
                            @endif
                        </div>

                        @if($row['perluAksi'])
                            <div
                                x-data="{
                                    mode: '{{ $initialMode }}',
                                    qtyDikerjakan: @js($progress?->qty_dikerjakan ?? ''),
                                    qtySelesai: @js($progress?->qty_selesai ?? ''),
                                    selesaiEdited: @js($progress?->qty_selesai !== null),
                                }"
                                class="space-y-4"
                            >
                                <div class="flex flex-wrap gap-2">
                                    @if($sisa > 0)
                                        <button type="button" x-on:click="mode = 'progres'"
                                            :class="mode === 'progres' ? 'bg-[#333E5B] text-white' : 'bg-[#F6F7FB] text-[#253047] border border-[#E5E7EB]'"
                                            class="px-3.5 py-2 rounded-lg text-xs font-semibold">
                                            1. Catat Progres Kerja (Sisa {{ number_format($sisa) }} pcs)
                                        </button>
                                    @endif
                                    @if($tahap?->wajib_qc && $siap > 0)
                                        <button type="button" x-on:click="mode = 'qc'"
                                            :class="mode === 'qc' ? 'bg-[#333E5B] text-white' : 'bg-[#F6F7FB] text-[#253047] border border-[#E5E7EB]'"
                                            class="px-3.5 py-2 rounded-lg text-xs font-semibold">
                                            {{ $sisa > 0 ? '2.' : 'Langkah Berikutnya:' }} Ajukan Pemeriksaan QC ({{ number_format($siap) }} pcs)
                                        </button>
                                    @endif
                                </div>

                                @if($sisa > 0)
                                    <form x-show="mode === 'progres'" method="POST" action="{{ route('produksi.operator.progres', $tahap) }}" class="space-y-3 p-4 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB]">
                                        @csrf
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <x-ui.input
                                                label="Total dikerjakan"
                                                name="qty_dikerjakan"
                                                type="number"
                                                :min="max(1, (int) ($progress?->qty_dikerjakan ?? 1))"
                                                :max="$sisa + ($progress?->qty_selesai ?? 0)"
                                                :value="$progress?->qty_dikerjakan"
                                                suffix="pcs"
                                                hint="Isi total kumulatif. Maksimal saat ini {{ number_format($sisa + ($progress?->qty_selesai ?? 0)) }} pcs."
                                                x-model="qtyDikerjakan"
                                                x-on:input="if (!selesaiEdited) qtySelesai = qtyDikerjakan"
                                                required
                                            />
                                            <x-ui.input
                                                label="Total selesai"
                                                name="qty_selesai"
                                                type="number"
                                                :min="(int) ($progress?->qty_selesai ?? 0)"
                                                :max="$sisa + ($progress?->qty_selesai ?? 0)"
                                                :value="$progress?->qty_selesai"
                                                suffix="pcs"
                                                hint="Terisi otomatis dari Total dikerjakan (ubah bila ada setengah jadi)."
                                                x-model="qtySelesai"
                                                x-on:input="selesaiEdited = true"
                                                required
                                            />
                                        </div>
                                        <x-ui.input label="Hambatan / Catatan (Opsional)" name="hambatan" placeholder="Kosongkan jika lancar" />

                                        <details class="text-xs text-[#6B7280]">
                                            <summary class="cursor-pointer font-medium text-[#333E5B] hover:underline">
                                                Ubah waktu mulai & selesai (otomatis terisi waktu sekarang)
                                            </summary>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                                                <x-ui.input label="Waktu Mulai" name="waktu_mulai" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" required />
                                                <x-ui.input label="Waktu Selesai" name="waktu_selesai" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" />
                                            </div>
                                        </details>

                                        <x-ui.button type="submit" size="sm" variant="primary" icon="save">Simpan Progres</x-ui.button>
                                    </form>
                                @endif

                                @if($tahap?->wajib_qc && $siap > 0)
                                    <form x-show="mode === 'qc'" x-cloak method="POST" action="{{ route('produksi.operator.ajukan-qc', $tahap) }}" class="space-y-3 p-4 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB]">
                                        @csrf
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <x-ui.input label="Jumlah Siap Diperiksa QC" name="qty_diajukan" type="number" min="1" :max="$siap" :value="$siap" suffix="pcs" required />
                                            <x-ui.input label="Catatan Pengajuan (Opsional)" name="catatan" placeholder="Kosongkan jika standar" />
                                        </div>
                                        <x-ui.button type="submit" size="sm" variant="primary" icon="search-check">Kirim ke Antrean QC</x-ui.button>
                                    </form>
                                @endif
                            </div>
                        @elseif($row['alasanTunggu'])
                            <div class="p-3 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB] text-xs text-[#253047]">
                                {{ $row['alasanTunggu'] }}
                            </div>
                        @endif

                        @if($row['isPraPacking'] && $row['spkTerbuka'] && $tahap->qty_lolos_qc > 0)
                            @if($row['siapSerah'])
                                <form method="POST" action="{{ route('produksi.spk.serah-terima', $spk) }}" class="mt-4 p-4 rounded-xl bg-green-50 border border-green-200 flex flex-wrap items-center justify-between gap-3">
                                    @csrf
                                    <div class="text-xs text-green-900">
                                        <p class="font-semibold">Tahap Akhir Lolos QC Pra-Packing ({{ number_format($row['sisaHasilSiapSerah']) }} pcs siap diserahkan)</p>
                                        <p>Klik tombol untuk mengajukan serah terima hasil baik ke Gudang.</p>
                                    </div>
                                    <x-ui.button type="submit" size="sm" variant="primary" icon="package-check">Ajukan Serah Terima ke Gudang</x-ui.button>
                                </form>
                            @elseif($row['waitingWarehouse'])
                                <div class="mt-4 p-3 rounded-xl bg-blue-50 border border-blue-200 text-xs text-blue-900">
                                    Serah terima hasil sudah diajukan ke Gudang dan menunggu konfirmasi Petugas Gudang.
                                </div>
                            @elseif($row['sisaHasilSiapSerah'] > 0 && ! empty($row['handoverBlockers']))
                                <div class="mt-4 p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                                    <strong>Serah terima belum dapat diajukan:</strong> {{ implode('; ', $row['handoverBlockers']) }}.
                                </div>
                            @endif
                        @endif

                        <details class="mt-4 pt-3 border-t border-[#E5E7EB] text-xs">
                            <summary class="cursor-pointer font-semibold text-[#333E5B] hover:underline">
                                Lihat acuan kerja, standar QC & riwayat pengajuan
                                @if($row['myQcList']->isNotEmpty())
                                    ({{ $row['myQcList']->count() }} pengajuan)
                                @endif
                            </summary>
                            <div class="mt-3 space-y-3">
                                @if($spk)
                                    <x-ui.acuan :spk="$spk" />
                                @endif
                                <div class="p-3 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB] space-y-1 text-[#253047]">
                                    <p><strong>Standar mutu QC:</strong> {{ $tahap?->standar_qc_snapshot }}</p>
                                    <p class="text-[#6B7280]">{{ $tahap?->wajib_qc ? 'Tahap ini wajib pemeriksaan QC sebelum lanjut.' : 'Tahap ini tidak memerlukan pemeriksaan QC.' }}</p>
                                </div>
                                @if($row['myQcList']->isNotEmpty())
                                    <div class="space-y-1.5">
                                        <p class="font-semibold text-[#333E5B]">Riwayat Pengajuan QC Saya</p>
                                        @foreach($row['myQcList'] as $qc)
                                            <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 rounded-lg bg-[#F6F7FB] border border-[#E5E7EB]">
                                                <span>
                                                    <strong>{{ $qc->nomor_pengajuan_qc }}</strong> · {{ $qc->batchProduksi?->kode_batch }}
                                                    · {{ $qc->status->label() }}
                                                </span>
                                                <span>
                                                    Lolos <strong>{{ $qc->pemeriksaanQc->sum('qty_lolos') }}</strong> · Gagal <strong>{{ $qc->pemeriksaanQc->sum('qty_gagal') }}</strong>
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </details>
                    </x-ui.card>
                </div>
            @empty
                <x-ui.card>
                    <x-ui.empty-state icon="clipboard-list" title="Belum ada penugasan tahapan produksi" description="Penugasan tahapan dari Kepala Produksi akan tampil di sini." />
                </x-ui.card>
            @endforelse
        </div>

        @foreach($returnableOrders as $entry)
            @php $order = $entry['order']; @endphp
            <details class="rounded-xl bg-white p-4 border border-line">
                <summary class="cursor-pointer font-semibold text-sm text-[#253047]">
                    Kembalikan sisa bahan · {{ $order->nomor_spk }} ({{ $order->nama_produk_snapshot }})
                </summary>
                <form method="POST" action="{{ route('produksi.spk.pengembalian-bahan', $order) }}" class="grid sm:grid-cols-2 gap-4 mt-3">
                    @csrf
                    @foreach($entry['lines'] as $line)
                        @php $left = max(0, $line->qty_diserahkan - $line->pengembalian->sum('qty_diajukan')); @endphp
                        <div>
                            <input type="hidden" name="items[{{ $line->id }}][detail_penyerahan_bahan_id]" value="{{ $line->id }}">
                            <x-ui.input label="{{ $line->penyerahanBahan->nomor_penyerahan }} · {{ $line->persediaan->itemPersediaan->bahanBaku->nama }} · Maks. {{ $left }}" name="items[{{ $line->id }}][qty_diajukan]" type="number" min="0" :max="$left" value="0" step="0.0001" />
                        </div>
                    @endforeach
                    <x-ui.input label="Catatan pengembalian" name="catatan" />
                    <div class="sm:col-span-2">
                        <x-ui.button type="submit">Ajukan pengembalian</x-ui.button>
                    </div>
                </form>
            </details>
        @endforeach
    </div>
</x-layouts.app>
