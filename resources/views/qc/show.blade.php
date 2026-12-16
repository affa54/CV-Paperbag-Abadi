<x-layouts.app
    title="Pemeriksaan QC {{ $pengajuan->nomor_pengajuan_qc }}"
    :pageTitle="'QC · '.($pengajuan->spkTahap?->nama_tahap_snapshot ?? 'Pemeriksaan')"
    pageDescription="{{ $pengajuan->spkProduksi?->nomor_spk }} · {{ $pengajuan->nomor_pengajuan_qc }}"
    :breadcrumbs="[['label' => 'Antrean QC', 'url' => route('qc.index')], ['label' => $pengajuan->nomor_pengajuan_qc]]"
>
    <x-ui.acuan :spk="$pengajuan->spkProduksi" />
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <x-ui.card title="Sisa pemeriksaan {{ number_format($sisaDiperiksa, 0, ',', '.') }} pcs">
                <p class="text-sm mb-2">Sudah diperiksa {{ $pengajuan->qty_diajukan - $sisaDiperiksa }} dari {{ $pengajuan->qty_diajukan }} pcs</p>
                <progress class="quantity-track" aria-label="Sudah diperiksa" max="{{ $pengajuan->qty_diajukan }}" value="{{ $pengajuan->qty_diajukan - $sisaDiperiksa }}"></progress>
                <p class="mt-4 text-sm"><strong>Standar mutu</strong></p>
                <p class="text-sm mt-1">{{ $pengajuan->spkTahap?->standar_qc_snapshot ?? 'Standar belum tercatat. Hubungi Kepala Produksi.' }}</p>
                <p class="mt-3 text-xs text-slate-600">QC {{ $pengajuan->jenis_pengajuan }} · {{ $pengajuan->batchProduksi?->kode_batch }} · {{ $pengajuan->pengaju?->name }} · {{ $pengajuan->waktu_pengajuan->format('d/m/Y H:i') }}</p>
            </x-ui.card>

            @if($sisaDiperiksa > 0 && auth()->user()->can('perform-qc'))
                <x-ui.card title="Isi Hasil Pemeriksaan" subtitle="Isi jumlah yang diperiksa dan yang lolos. Sistem menghitung selisihnya.">
                    <form
                        method="POST"
                        action="{{ route('qc.inspect.store', $pengajuan) }}"
                        enctype="multipart/form-data"
                        x-data="{
                            diperiksa: {{ $sisaDiperiksa }},
                            lolos: {{ $sisaDiperiksa }},
                        defects: [{}],
                            get gagal() {
                                return Math.max(0, Number(this.diperiksa || 0) - Number(this.lolos || 0));
                            }
                        }"
                        class="space-y-4"
                    >
                        @csrf
                        <input type="hidden" name="sisa_sebelum" value="{{ $sisaDiperiksa }}">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <x-ui.input label="Jumlah Diperiksa" name="qty_diperiksa" type="number" min="1" max="{{ $sisaDiperiksa }}" x-model.number="diperiksa" suffix="pcs" required />
                            <x-ui.input label="Jumlah Lolos" name="qty_lolos" type="number" min="0" x-bind:max="diperiksa" x-model.number="lolos" suffix="pcs" required />
                            <div class="space-y-1.5">
                                <label for="qty-gagal" class="block text-sm font-medium text-[#253047]">Jumlah Gagal (Otomatis)</label>
                                <input id="qty-gagal" type="number" name="qty_gagal" :value="gagal" readonly class="w-full rounded-lg border border-[#E5E7EB] bg-[#F6F7FB] px-3.5 py-2.5 text-sm font-bold text-[#DC2626]">
                            </div>
                        </div>

                        <div x-show="gagal > 0" x-cloak class="p-4 rounded-xl bg-red-50/60 border border-red-200 space-y-3">
                        <p class="text-sm">Satu cacat utama per unit gagal. Jumlah seluruh kategori harus sama dengan jumlah gagal.</p>
                        <template x-if="gagal > 0">
                            <div class="space-y-3">
                                <template x-for="(row, i) in defects" :key="i">
                                    <div class="grid gap-3 sm:grid-cols-2 text-sm">
                                        <label>Kategori
                                            <select :name="'cacat['+i+'][kategori_cacat_id]'" required class="block w-full rounded border border-line bg-white p-2">
                                                <option value="">Pilih kategori</option>
                                                @foreach($kategoriCacat as $cat)<option value="{{ $cat->id }}">{{ $cat->nama }}</option>@endforeach
                                            </select>
                                        </label>
                                        <label>Jumlah unit<input class="block w-full bg-white border border-line p-2 rounded" type="number" required min="1" :max="gagal" :name="'cacat['+i+'][qty_cacat]'"></label>
                                        <label>Dugaan penyebab<input class="block w-full bg-white border border-line p-2 rounded" placeholder="Mesin, bahan atau proses" required :name="'cacat['+i+'][dugaan_penyebab]'"></label>
                                        <label>Saran tindakan
                                            <select :name="'cacat['+i+'][tindakan_disarankan]'" class="block w-full rounded border border-line p-2 bg-white" required>
                                                <option value="rework">Perbaikan</option>
                                                <option value="rusak_permanen">Usulkan rusak permanen</option>
                                            </select>
                                        </label>
                                    </div>
                                </template>
                                <button type="button" class="underline mr-4" x-on:click="defects.push({})">Tambah kategori</button>
                                <button type="button" x-show="defects.length > 1" class="underline" x-on:click="defects.pop()">Hapus terakhir</button>
                                <x-ui.input label="Instruksi tindak lanjut" name="instruksi_perbaikan" required />
                            </div>
                        </template>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-ui.input label="Catatan (wajib jika gagal)" name="catatan" x-bind:required="gagal > 0" />
                            <x-ui.input label="Foto Bukti (Opsional)" name="lampiran_foto" type="file" accept="image/*" />
                        </div>

                        <x-ui.button type="submit" variant="primary" size="lg" icon="check-circle-2">Simpan Hasil Pemeriksaan</x-ui.button>
                    </form>
                </x-ui.card>
            @endif
        </div>

        <x-ui.card title="Riwayat Pemeriksaan">
            @forelse($pengajuan->pemeriksaanQc as $pem)
                <div class="p-3.5 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB] text-xs space-y-1.5 mb-3">
                    <div class="flex items-center justify-between">
                        <span class="font-bold">{{ $pem->nomor_pemeriksaan_qc }}</span>
                    @if($pem->lampiran_foto_path)<x-ui.berkas jenis="qc" :id="$pem->id" :path="$pem->lampiran_foto_path" label="Bukti pemeriksaan" compact />@endif
                        <x-ui.badge :variant="$pem->hasil->badgeVariant()">{{ $pem->hasil->label() }}</x-ui.badge>
                    </div>
                    <p>Diperiksa: <strong>{{ $pem->qty_diperiksa }}</strong> | Lolos: <strong class="text-[#16A34A]">{{ $pem->qty_lolos }}</strong> | Gagal: <strong class="text-[#DC2626]">{{ $pem->qty_gagal }}</strong></p>
                    <p>{{ $pem->waktu_selesai?->format('d/m/Y H:i') }} · {{ $pem->catatan }}</p>
                    @foreach($pem->detailCacat as $defect)
                        <p>{{ $defect->kategoriCacat->nama }} · {{ $defect->qty_cacat }} pcs · {{ $defect->dugaan_penyebab }} · {{ str_replace('_',' ', $defect->tindakan_disarankan) }}</p>
                    @endforeach
                    @foreach($pem->rework as $rw)
                        <p>
                            {{ $rw->nomor_rework }} · {{ str_replace('_',' ', $rw->status) }} · {{ $rw->qty_diperbaiki }} diperbaiki
                            @if(auth()->user()->can('perform-qc') && in_array($rw->status, ['menunggu_perbaikan', 'sedang_diperbaiki'], true) && $rw->sisaPerbaikan() > 0)
                                · <a href="{{ route('qc.rusak-permanen.index') }}" class="underline font-medium text-[#DC2626]">Ajukan rusak permanen</a>
                            @endif
                        </p>
                    @endforeach
                    @foreach($pem->rusakPermanen as $reject)<p>Rusak {{ $reject->qty_rusak }} pcs · {{ $reject->status }} · {{ $reject->catatan_keputusan }}</p>@endforeach
                    <p class="text-[#6B7280]">Pemeriksa: {{ $pem->stafQc?->name }}</p>
                </div>
            @empty
                <x-ui.empty-state icon="search-check" title="Belum ada pemeriksaan" />
            @endforelse
        </x-ui.card>
    </div>
</x-layouts.app>
