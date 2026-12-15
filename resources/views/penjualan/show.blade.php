<x-layouts.app
    title="Detail Penjualan {{ $penjualan->nomor_penjualan }}"
    pageTitle="{{ $penjualan->pelanggan?->nama }}"
    pageDescription="{{ $penjualan->nomor_penjualan }} · {{ $penjualan->jenis_penjualan === 'custom' ? 'Pesanan Custom' : 'Pesanan Ready Stock' }} • Tanggal {{ $penjualan->tanggal_transaksi?->format('d/m/Y') }} • Total Rp {{ number_format((float) $penjualan->total_harga, 0, ',', '.') }}"
    :breadcrumbs="[['label' => 'Penjualan', 'url' => route('penjualan.index')], ['label' => $penjualan->nomor_penjualan]]"
>
    <x-slot:primaryAction>
        <x-ui.badge :variant="$penjualan->status->badgeVariant()">{{ $penjualan->status->label() }}</x-ui.badge>
        @if($penjualan->canIssueReceipt())
            <x-ui.button :href="route('penjualan.nota', $penjualan)" icon="file-down">Unduh nota PDF</x-ui.button>
        @endif
    </x-slot:primaryAction>

    @php
        $detailCustom = $penjualan->detailPenjualan->first();
        $revisiAktif = $detailCustom?->revisiCustom?->where('is_aktif', true)->first();
        $desainTerbaru = $revisiAktif?->desainCustom->sortByDesc('versi_desain')->first();
        $penawaran = $penjualan->penawaranHarga->where('revisi_custom_id', $revisiAktif?->id)->sortByDesc('id')->first();
        $punyaDesain = (bool) \App\Support\PrivateFile::disk($desainTerbaru?->file_path);
        $punyaPersetujuan = (bool) $revisiAktif?->desainSah();
        $kirim = $penjualan->pengiriman->first();
        $dikembalikan = $revisiAktif ? $detailCustom->permintaanProduksi->where('revisi_custom_id',$revisiAktif->id)->firstWhere('status','dikembalikan') : null;
        $dapatDirevisi = ! $penjualan->disahkan_at && in_array($penjualan->status, [\App\Enums\StatusPenjualan::DRAF, \App\Enums\StatusPenjualan::MENUNGGU_PERSETUJUAN_PELANGGAN], true);

        if ($penjualan->jenis_penjualan === 'custom') {
            $steps = ['Unggah Desain', 'Persetujuan Pelanggan', 'Sahkan Pesanan', 'Proses Produksi', 'Siap / Dikirim', 'Selesai'];
            $currentStep = match (true) {
                $penjualan->status === \App\Enums\StatusPenjualan::SELESAI => 7,
                in_array($penjualan->status, [\App\Enums\StatusPenjualan::DIKIRIM, \App\Enums\StatusPenjualan::SIAP_DIAMBIL, \App\Enums\StatusPenjualan::SIAP_DIKIRIM]) => 5,
                in_array($penjualan->status, [\App\Enums\StatusPenjualan::DISAHKAN, \App\Enums\StatusPenjualan::DALAM_PRODUKSI, \App\Enums\StatusPenjualan::DIPROSES_GUDANG]) => 4,
                $punyaPersetujuan => 3,
                $punyaDesain => 2,
                default => 1,
            };

            [$hintTitle, $hintText] = match ($currentStep) {
                1 => ['Langkah 1 dari 6: Unggah File Desain Custom', 'Pilih file desain dari pelanggan (PDF/gambar), lalu klik Unggah Desain.'],
                2 => ['Langkah 2 dari 6: Catat Persetujuan Pelanggan', 'Pastikan pelanggan sudah menyetujui desain & harga, lalu catat persetujuannya di bawah ini.'],
                3 => ['Langkah 3 dari 6: Sahkan Penjualan', 'Persetujuan pelanggan sudah tercatat. Klik Sahkan Penjualan untuk mengirim kebutuhan ke Kepala Produksi.'],
                4 => ['Langkah 4 dari 6: Sedang Diproses Produksi & Gudang', 'Pesanan sedang dikerjakan divisi terkait. Anda dapat memantau perkembangannya pada tab Pemenuhan dan riwayat.'],
                5 => ['Langkah 5 dari 6: Catat Penerimaan Pelanggan', 'Barang sudah keluar dari Gudang. Konfirmasi setelah pelanggan menerima barang.'],
                default => ['Pesanan Selesai', 'Seluruh tahapan pesanan Custom ini telah selesai.'],
            };
        } else {
            $steps = ['Sahkan Penjualan', 'Penyiapan Gudang', 'Dikirim / Diambil', 'Selesai'];
            $currentStep = match ($penjualan->status) {
                \App\Enums\StatusPenjualan::SELESAI => 5,
                \App\Enums\StatusPenjualan::DIKIRIM, \App\Enums\StatusPenjualan::SIAP_DIAMBIL => 3,
                \App\Enums\StatusPenjualan::DIPROSES_GUDANG, \App\Enums\StatusPenjualan::DISAHKAN => 2,
                default => 1,
            };

            [$hintTitle, $hintText] = match ($currentStep) {
                1 => ['Langkah 1 dari 4: Sahkan Penjualan Ready Stock', 'Transaksi masih berstatus Draf. Klik Sahkan Penjualan untuk mengunci stok dan mengirim instruksi ke Gudang.'],
                2 => ['Langkah 2 dari 4: Menunggu Penyiapan Gudang', 'Gudang sedang melakukan picking, packing, dan penerbitan Surat Jalan.'],
                3 => ['Langkah 3 dari 4: Konfirmasi Barang Diterima Pelanggan', 'Setelah pelanggan menerima barang, catat nama penerima dan tanggal diterima di bawah ini.'],
                default => ['Pesanan Selesai', 'Transaksi Ready Stock telah diterima pelanggan dan selesai.'],
            };
        }
    @endphp

    @if($dikembalikan)
        <x-ui.alert type="warning">Produksi mengembalikan permintaan {{ $dikembalikan->nomor_permintaan }}. {{ $dikembalikan->catatan_validasi }} Buat revisi spesifikasi untuk pengajuan berikutnya.</x-ui.alert>
    @elseif(!in_array($penjualan->status,[\App\Enums\StatusPenjualan::DIBATALKAN,\App\Enums\StatusPenjualan::MENUNGGU_PEMBATALAN]))
    <x-ui.step-progress
        :steps="$steps"
        :currentStep="$currentStep"
        :hintTitle="$hintTitle"
        :hintText="$hintText"
    />
    @endif


    @if($kirim?->bukti_penerimaan_path)<x-ui.berkas jenis="penerimaan" :id="$kirim->id" :path="$kirim->bukti_penerimaan_path" label="Bukti penerimaan pelanggan" />@endif
    @if($revisiAktif && ! $punyaPersetujuan && $penjualan->disahkan_at)
        <x-ui.alert type="warning">Arsip lama tidak memiliki desain atau bukti persetujuan yang dapat diperiksa. Konfirmasikan arsip kepada Admin Penjualan.</x-ui.alert>
    @endif
    @can('update', $penjualan)
        @if(!$dikembalikan && !in_array($penjualan->status,[\App\Enums\StatusPenjualan::DIBATALKAN,\App\Enums\StatusPenjualan::MENUNGGU_PEMBATALAN,\App\Enums\StatusPenjualan::SELESAI]))
            @if($penjualan->jenis_penjualan === 'custom' && $currentStep === 1 && $revisiAktif)
                <x-ui.card>
                    <form method="POST" action="{{ route('penjualan.custom.desain.store', $revisiAktif) }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                        @csrf
                        <x-ui.input label="Pilih File Desain (PDF / PNG / JPG / WEBP)" name="desain_file" type="file" accept=".pdf,.png,.jpg,.jpeg,.webp" required />
                        <x-ui.input label="Catatan Desain (Opsional)" name="catatan_desain" placeholder="Contoh: Logo depan belakang..." />
                        <x-ui.button type="submit" variant="primary" icon="upload">Unggah Desain</x-ui.button>
                    </form>
                </x-ui.card>
            @elseif($penjualan->jenis_penjualan === 'custom' && $currentStep === 2 && $revisiAktif)
                <x-ui.card>
                    <form method="POST" action="{{ route('penjualan.persetujuan.store', $penjualan) }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                        @csrf
                    <div class="md:col-span-4">
                        <strong>Persetujuan gabungan desain v{{ $desainTerbaru->versi_desain }} dan penawaran {{ $penawaran?->nomor_penawaran }}</strong>
                        <p>Arsipkan bukti yang mencakup desain serta harga Rp {{ number_format($penawaran?->total_penawaran, 2, ',', '.') }}.</p>
                    </div>
                    <input type="hidden" name="desain_custom_id" value="{{ $desainTerbaru->id }}">
                    <input type="hidden" name="penawaran_harga_id" value="{{ $penawaran?->id }}">
                    <x-ui.select label="Kanal persetujuan" name="kanal_persetujuan" :options="['whatsapp'=>'WhatsApp', 'dokumen'=>'Dokumen bertanda tangan', 'tatap_muka'=>'Tatap muka', 'email'=>'Email', 'lainnya'=>'Lainnya']" required />
                        <x-ui.input label="Tanggal Disetujui" name="disetujui_pada" type="date" :value="now()->toDateString()" required />
                    <x-ui.input label="Bukti desain dan harga (maks. 4 MB)" name="bukti_file" type="file" accept=".pdf,.png,.jpg,.jpeg,.webp" required />
                        <x-ui.button type="submit" variant="primary" icon="check">Simpan Persetujuan</x-ui.button>
                    </form>
                </x-ui.card>
            @elseif(($penjualan->jenis_penjualan === 'custom' && $currentStep === 3) || ($penjualan->jenis_penjualan === 'ready_stock' && $currentStep === 1))
                <x-ui.card>
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <p class="text-sm text-[#6B7280]">
                            {{ $penjualan->jenis_penjualan === 'custom'
                                ? 'Semua syarat desain dan persetujuan pelanggan sudah lengkap. Klik tombol di samping untuk meneruskan pesanan ke Kepala Produksi.'
                                : 'Klik tombol di samping untuk mengunci stok tersedia dan mengirim instruksi penyiapan barang ke Gudang.' }}
                        </p>
                        <form method="POST" action="{{ route('penjualan.sahkan', $penjualan) }}" onsubmit="return confirm('Yakin sahkan transaksi ini sekarang?');">
                            @csrf
                            <x-ui.button type="submit" variant="primary" size="lg" icon="check-circle-2">
                                Sahkan Penjualan
                            </x-ui.button>
                        </form>
                    </div>
                </x-ui.card>
            @elseif($kirim && $kirim->pengeluaran_barang_id && $kirim->status !== 'diterima_pelanggan')
                <x-ui.card title="Catat Pengiriman & Penerimaan Pelanggan">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <form method="POST" action="{{ route('penjualan.pengiriman.update', $kirim) }}" class="space-y-3 p-4 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB]">
                            @csrf
                            <p class="text-xs font-semibold text-[#253047]">Info Kurir / Resi (Opsional)</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <x-ui.select label="Metode" name="metode_penyerahan" :selected="$kirim->metode_penyerahan" :options="['dikirim' => 'Dikirim', 'ambil_sendiri' => 'Ambil Sendiri']" required />
                                <x-ui.input label="Tanggal Kirim" name="tanggal_kirim" type="date" :value="$kirim->tanggal_kirim?->toDateString() ?? now()->toDateString()" required />
                                <x-ui.input label="Ekspedisi / Kurir" name="pihak_pengirim" :value="$kirim->pihak_pengirim" />
                                <x-ui.input label="Nomor Resi" name="nomor_resi" :value="$kirim->nomor_resi" />
                            </div>
                            <x-ui.button type="submit" size="sm" variant="secondary">Simpan Info Pengiriman</x-ui.button>
                        </form>

                        <form method="POST" action="{{ route('penjualan.pengiriman.terima', $kirim) }}" enctype="multipart/form-data" class="space-y-3 p-4 rounded-xl bg-green-50/70 border border-green-200">
                            @csrf
                            <p class="text-xs font-semibold text-green-900">Konfirmasi Barang Diterima Pelanggan</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <x-ui.input label="Nama Penerima" name="nama_penerima" required />
                                <x-ui.input label="Tanggal Diterima" name="tanggal_diterima" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" required />
                            </div>
                            <x-ui.input label="Bukti Penerimaan (Opsional)" name="bukti_file" type="file" accept=".pdf,.png,.jpg,.jpeg,.webp" />
                            <x-ui.button type="submit" size="sm" variant="primary" icon="check">Konfirmasi Diterima & Selesai</x-ui.button>
                        </form>
                    </div>
                </x-ui.card>
            @endif
        @endif
    @endcan

    <div x-data="{ tab: '{{ $errors->hasAny(['nominal','tanggal_bayar','metode_pembayaran']) ? 'pembayaran' : 'ringkasan' }}' }" class="space-y-5">
        <div class="section-tabs" role="group" aria-label="Detail transaksi">
            <button type="button" @click="tab = 'ringkasan'" :aria-pressed="tab === 'ringkasan'">Pesanan dan produk</button>
            <button type="button" @click="tab = 'pembayaran'" :aria-pressed="tab === 'pembayaran'">Pembayaran</button>
            <button type="button" @click="tab = 'riwayat'" :aria-pressed="tab === 'riwayat'">Pemenuhan dan riwayat</button>
        </div>

        {{-- Tab 1: Ringkasan Pesanan & Desain --}}
        <div x-show="tab === 'ringkasan'" class="space-y-6">
            @php
                $rupiah = static fn (string $value): string => 'Rp '.number_format((float) $value, str_ends_with($value, '.00') ? 0 : 2, ',', '.');
            @endphp
            <x-ui.card :padding="false">
                <div class="grid xl:grid-cols-[minmax(0,1fr)_19rem] divide-y xl:divide-y-0 xl:divide-x divide-line text-sm">
                    <section class="p-5">
                        <h2 class="font-bold text-base">Rincian produk</h2>
                        <ul class="divide-y divide-line">
                            @foreach($penjualan->detailPenjualan as $detail)
                                <li class="flex gap-3 items-start py-4 last:pb-0">
                                    @if($detail->produk)
                                        <div class="shrink-0 text-center">
                                            <img src="{{ \App\Support\ProductImage::source($detail->produk) }}" alt=""
                                                class="size-16 object-contain bg-[#f3f1eb] rounded-lg">
                                            @if($penjualan->jenis_penjualan === 'custom')
                                                <span class="text-xs text-slate-600">Contoh</span>
                                            @endif
                                        </div>
                                    @endif
                                    <div class="flex-1 grid sm:grid-cols-[1fr_auto] gap-2">
                                        <div>
                                            <strong>{{ $detail->nama_item_snapshot }}</strong>
                                            <p class="mt-1 text-slate-600">{{ $detail->ukuran_snapshot }} · {{ $detail->bahan_snapshot }}</p>
                                            <p class="mt-1">{{ number_format($detail->jumlah_pcs, 0, ',', '.') }} pcs × {{ $rupiah($detail->harga_satuan_snapshot) }}</p>
                                        </div>
                                        <strong>{{ $rupiah($detail->subtotal) }}</strong>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        @if($penjualan->biaya_tambahan > 0 || $penjualan->diskon > 0)
                            <dl class="mt-4 pt-3 border-t border-line space-y-1">
                                @if($penjualan->biaya_tambahan > 0)
                                    <div class="flex justify-between"><dt>Biaya tambahan</dt><dd>{{ $rupiah($penjualan->biaya_tambahan) }}</dd></div>
                                @endif
                                @if($penjualan->diskon > 0)
                                    <div class="flex justify-between"><dt>Diskon</dt><dd>− {{ $rupiah($penjualan->diskon) }}</dd></div>
                                @endif
                                <div class="flex justify-between font-bold"><dt>Total</dt><dd>{{ $rupiah($penjualan->total_harga) }}</dd></div>
                            </dl>
                        @endif
                    </section>
                    <section class="p-5 leading-relaxed break-words">
                        @if($penjualan->metode_penyerahan === 'ambil_sendiri')
                            <h2 class="font-bold text-base mb-2">Ambil sendiri</h2>
                            <p>{{ $penjualan->pelanggan?->nama }} · {{ $penjualan->pelanggan?->no_telepon }}</p>
                        @else
                            <h2 class="font-bold text-base mb-2">Dikirim ke</h2>
                            @if($destination = $penjualan->alamatPelanggan)
                                <p class="font-semibold">{{ $destination->nama_penerima }}</p>
                                <p>{{ $destination->no_telepon }}</p>
                                <p class="text-slate-600 whitespace-pre-line">{{ $destination->tujuan() }}</p>
                            @else
                                <p>Alamat belum tercatat.</p>
                            @endif
                        @endif
                        @if($penjualan->jadwal_pengiriman)
                            <p class="mt-2 font-medium">{{ $penjualan->jenis_penjualan === 'custom' ? 'Target selesai' : 'Jadwal' }} · {{ $penjualan->jadwal_pengiriman->format('d/m/Y') }}</p>
                        @endif
                        @if($penjualan->catatan)
                            <p class="mt-2 whitespace-pre-line">{{ $penjualan->catatan }}</p>
                        @endif
                    </section>
                </div>
            </x-ui.card>

            @if($penjualan->jenis_penjualan === 'custom' && $revisiAktif)
                <x-ui.card title="Spesifikasi & File Desain (Versi {{ $revisiAktif->versi }})">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs mb-4">
                        <div><span class="text-[#6B7280]">Warna</span><strong class="block mt-0.5">{{ $revisiAktif->warna ?? '-' }}</strong></div>
                        <div><span class="text-[#6B7280]">Cetakan</span><strong class="block mt-0.5">{{ $revisiAktif->cetakan ?? '-' }}</strong></div>
                        <div><span class="text-[#6B7280]">Tali</span><strong class="block mt-0.5">{{ $revisiAktif->tali ?? '-' }}</strong></div>
                        <div><span class="text-[#6B7280]">Finishing</span><strong class="block mt-0.5">{{ $revisiAktif->finishing ?? '-' }}</strong></div>
                    </div>

                    <div class="space-y-2">
                        @forelse($revisiAktif->desainCustom as $desain)
                            <div class="flex items-center justify-between p-3 rounded-lg bg-[#F6F7FB] border border-[#E5E7EB] text-xs">
                                <div>
                                    <span class="font-semibold">Desain v{{ $desain->versi_desain }}:</span>
                                    <x-ui.berkas jenis="desain" :id="$desain->id" :path="$desain->file_path" :label="$desain->nama_file_asli" />
                                </div>
                                <x-ui.badge :variant="$desain->status_desain === 'disetujui' ? 'green' : 'yellow'">
                                    {{ ucfirst(str_replace('_', ' ', $desain->status_desain)) }}
                                </x-ui.badge>
                            </div>
                        @empty
                            <p class="text-xs text-[#6B7280]">Belum ada desain yang diunggah.</p>
                        @endforelse
                    </div>
                    <div class="space-y-2 text-sm mt-4">
                        <p>Target {{ $revisiAktif->target_selesai?->format('d/m/Y') ?? 'belum ditetapkan' }} · Kalkulasi Rp {{ number_format($revisiAktif->harga_kalkulasi_total, 2, ',', '.') }} · Kesepakatan Rp {{ number_format($revisiAktif->harga_kesepakatan_total, 2, ',', '.') }}</p>
                        @foreach($revisiAktif->detailBiayaCustom as $biaya)
                            <p>{{ $biaya->nama_opsi_snapshot }} · {{ $biaya->jumlah_pengali }} × Rp {{ number_format($biaya->nominal_snapshot, 2, ',', '.') }}</p>
                        @endforeach
                        @foreach($detailCustom->revisiCustom as $version)
                            <details class="border-t border-line py-2">
                                <summary>Spesifikasi v{{ $version->versi }} · {{ $version->jumlah_pcs }} pcs · {{ $version->is_aktif ? 'Aktif' : 'Arsip' }}</summary>
                                <p>{{ $version->spesifikasi_bahan }} · {{ $version->warna }} · {{ $version->cetakan }} · {{ $version->catatan_khusus }}</p>
                                @foreach($penjualan->penawaranHarga->where('revisi_custom_id', $version->id) as $offer)
                                    <p>{{ $offer->nomor_penawaran }} · Rp {{ number_format($offer->total_penawaran, 2, ',', '.') }} · sampai {{ $offer->berlaku_sampai?->format('d/m/Y') }}</p>
                                @endforeach
                                @if(! $version->is_aktif)
                                    @foreach($version->desainCustom as $file)
                                        <x-ui.berkas jenis="desain" :id="$file->id" :path="$file->file_path" :label="$file->nama_file_asli" compact />
                                    @endforeach
                                @endif
                                @foreach($penjualan->persetujuanPelanggan->where('revisi_custom_id', $version->id) as $approval)
                                    <p>Desain v{{ $approval->desainCustom?->versi_desain }} · {{ $approval->penawaranHarga?->nomor_penawaran }} · {{ $approval->kanal_persetujuan }} · {{ $approval->disetujui_pada?->format('d/m/Y H:i') }} · {{ $approval->pencatat?->name }}</p>
                                    <x-ui.berkas jenis="persetujuan" :id="$approval->id" :path="$approval->bukti_path" label="Bukti persetujuan" compact />
                                @endforeach
                            </details>
                        @endforeach
                        @can('update', $penjualan)
                            @if($dapatDirevisi)
                                <details>
                                    <summary>Revisi spesifikasi dan terbitkan penawaran baru</summary>
                                    <form method="POST" action="{{ route('penjualan.revisi', $penjualan) }}" class="grid sm:grid-cols-2 gap-3 mt-3" data-confirm="Harga akan dihitung ulang. Desain dan bukti baru diperlukan. Lanjutkan?">
                                        @csrf
                                        <x-ui.input name="jumlah_pcs" label="Jumlah" type="number" :value="$revisiAktif->jumlah_pcs" min="1" required />
                                        <x-ui.input name="target_selesai" label="Target" type="date" :value="$revisiAktif->target_selesai?->format('Y-m-d')" required />
                                <x-ui.input name="panjang_cm" label="Panjang (cm)" type="number" step="0.01" min="1" :value="$revisiAktif->panjang_cm" required />
                                <x-ui.input name="lebar_cm" label="Lebar (cm)" type="number" step="0.01" min="1" :value="$revisiAktif->lebar_cm" required />
                                <x-ui.input name="tinggi_cm" label="Tinggi (cm)" type="number" step="0.01" min="1" :value="$revisiAktif->tinggi_cm" required />
                                <x-ui.input name="spesifikasi_bahan" label="Spesifikasi bahan" :value="$revisiAktif->spesifikasi_bahan" required />
                                <x-ui.input name="tali" label="Tali" :value="$revisiAktif->tali" />
                                <x-ui.input name="finishing" label="Finishing" :value="$revisiAktif->finishing" />
                                        <x-ui.input name="warna" label="Warna" :value="$revisiAktif->warna" />
                                        <x-ui.input name="cetakan" label="Cetakan" :value="$revisiAktif->cetakan" />
                                <fieldset class="sm:col-span-2">
                                    <legend class="font-medium mb-2">Opsi yang dihitung dalam penawaran baru</legend>
                                    @foreach($opsiRevisi as $opsi)
                                        <label class="inline-flex items-center gap-2 mr-4 py-1">
                                            <input type="checkbox" name="opsi_ids[]" value="{{ $opsi->id }}" @checked($revisiAktif->detailBiayaCustom->contains('opsi_custom_id', $opsi->id))>
                                            {{ $opsi->nama_opsi }}
                                        </label>
                                    @endforeach
                                </fieldset>
                                        <x-ui.input name="harga_kesepakatan_total" label="Kesepakatan (kosong untuk tarif saat ini)" type="number" min="1" step="0.01" />
                                        <x-ui.input name="catatan_khusus" label="Catatan revisi" />
                                        <x-ui.button type="submit">Buat revisi</x-ui.button>
                                    </form>
                                </details>
                            @endif
                        @endcan
                    </div>
                    @if($dapatDirevisi && !$dikembalikan && $punyaDesain && auth()->user()->can('update', $penjualan))
                        <div class="mt-4 pt-3 border-t border-[#E5E7EB]" x-data="{ showUploadRevisi: false }">
                            <button type="button" x-on:click="showUploadRevisi = !showUploadRevisi" class="text-xs font-semibold text-[#333E5B] hover:underline">
                                + Unggah Revisi Desain Baru
                            </button>
                            <form x-show="showUploadRevisi" x-cloak method="POST" action="{{ route('penjualan.custom.desain.store', $revisiAktif) }}" enctype="multipart/form-data" class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                                @csrf
                                <x-ui.input label="File Revisi Desain" name="desain_file" type="file" accept=".pdf,.png,.jpg,.jpeg,.webp" required />
                                <x-ui.input label="Catatan Revisi" name="catatan_desain" />
                                <x-ui.button type="submit" size="sm" variant="secondary">Unggah Revisi</x-ui.button>
                            </form>
                        </div>
                    @endif
                </x-ui.card>
            @endif
        </div>

        {{-- Tab 2: Pembayaran --}}
        <div x-show="tab === 'pembayaran'" x-cloak class="space-y-6">
            <x-ui.card>
                <div class="grid sm:grid-cols-2 gap-5 text-sm items-center">
                    <div>
                        <p class="text-slate-600">Sisa tagihan setelah verifikasi</p>
                        <strong class="block text-2xl mt-1">Rp {{ number_format($sisaPembayaran, 2, ',', '.') }}</strong>
                    </div>
                    <div>
                        <p class="mb-2">Terverifikasi Rp {{ number_format($pembayaranTervalidasi, 2, ',', '.') }} dari Rp {{ number_format($penjualan->total_harga, 2, ',', '.') }}</p>
                        <progress class="quantity-track" aria-label="Pembayaran terverifikasi" max="{{ max(1,$penjualan->total_harga) }}" value="{{ $pembayaranTervalidasi }}"></progress>
                        @if($pembayaranTercatat > $pembayaranTervalidasi)
                            <p class="text-amber-900 mt-2">Rp {{ number_format($pembayaranTercatat - $pembayaranTervalidasi, 2, ',', '.') }} masih menunggu verifikasi.</p>
                        @endif
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Riwayat Pembayaran" :padding="false">
                <x-ui.table :headers="['No. Bayar', 'Tanggal', 'Jenis & Metode', 'Nominal', 'Status', 'Validasi']">
                    @forelse($penjualan->pembayaran as $bayar)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $bayar->nomor_pembayaran }}<p class="text-xs">Dicatat {{ $bayar->pencatat?->name }} · Pemeriksa {{ $bayar->verifikator?->name ?? '—' }}</p>
                            @if($bayar->bukti_path)<x-ui.berkas jenis="pembayaran" :id="$bayar->id" :path="$bayar->bukti_path" label="Bukti pembayaran" compact />@endif</td>
                            <td class="px-4 py-3">{{ $bayar->tanggal_bayar?->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-xs uppercase">{{ $bayar->jenis_pembayaran }} • {{ $bayar->metode_pembayaran }}</td>
                            <td class="px-4 py-3 font-semibold">Rp {{ number_format((float) $bayar->nominal, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">
                                <x-ui.badge :variant="$bayar->status_verifikasi === 'tervalidasi' ? 'green' : ($bayar->status_verifikasi === 'ditolak' ? 'red' : 'yellow')">
                                    {{ ucfirst(str_replace('_', ' ', $bayar->status_verifikasi)) }}
                                </x-ui.badge>
                            </td>
                            <td class="px-4 py-3">
                                @if($bayar->status_verifikasi === 'menunggu_verifikasi' && auth()->user()->can('verify-payment'))
                                    <form data-confirm="Simpan keputusan pembayaran ini?" method="POST" action="{{ route('penjualan.pembayaran.verify', $bayar) }}">
                                        @csrf
                                        <x-ui.input label="Catatan verifikasi" name="catatan" />
                                        <x-ui.button type="submit" name="status_verifikasi" value="tervalidasi" size="sm">Validasi</x-ui.button>
                                        <x-ui.button type="submit" name="status_verifikasi" value="ditolak" size="sm" variant="secondary">Tolak</x-ui.button>
                                    </form>
                                @else
                                    <span class="text-xs text-[#6B7280]">{{ $bayar->verifikator?->name ?? '-' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-ui.empty-state icon="wallet" title="Belum ada pembayaran tercatat" /></td></tr>
                    @endforelse
                </x-ui.table>

                @can('update', $penjualan)
                    <div class="p-4 border-t border-[#E5E7EB] bg-[#F6F7FB]">
                        <form method="POST" action="{{ route('penjualan.pembayaran.store', $penjualan) }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
                            @csrf
                            <x-ui.input label="Tanggal" name="tanggal_bayar" type="date" :value="now()->toDateString()" required />
                            <input type="hidden" name="saldo_sebelum" value="{{ round($penjualan->total_harga - $pembayaranTercatat,2) }}">
                            <x-ui.input label="Nominal (Rp)" name="nominal" type="number" min="1" step="0.01" :max="max(0,round($penjualan->total_harga - $pembayaranTercatat,2))" required />
                            <x-ui.select label="Metode" name="metode_pembayaran" :options="['transfer' => 'Transfer', 'tunai' => 'Tunai', 'qris' => 'QRIS']" required />
                            <x-ui.select label="Jenis" name="jenis_pembayaran" :options="['dp' => 'DP', 'termin' => 'Termin', 'pelunasan' => 'Pelunasan']" required />
                            <x-ui.input label="Bukti pembayaran (maks. 4 MB)" name="bukti_file" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" />
                            <x-ui.button type="submit" variant="primary">Catat Bayar</x-ui.button>
                        </form>
                    </div>
                @endcan
            </x-ui.card>
        </div>

        {{-- Tab 3: Status Gudang, Produksi, Timeline & Pembatalan --}}
        <div x-show="tab === 'riwayat'" x-cloak class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <x-ui.card title="Status Divisi Terkait">
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <dt class="text-[#6B7280]">Status Penyiapan Gudang</dt>
                            <dd class="font-semibold mt-0.5">{{ ucfirst(str_replace('_', ' ', $penjualan->penyiapanBarang->first()?->status ?? 'Belum ada instruksi')) }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#6B7280]">Nomor Surat Jalan</dt>
                            <dd class="font-semibold mt-0.5">
                                @if($kirim?->pengeluaranBarang)
                                    {{ $kirim->pengeluaranBarang->nomor_surat_jalan }}
                                    (<a href="{{ route('gudang.surat-jalan.pdf', $kirim->pengeluaranBarang) }}" class="text-[#2563EB] hover:underline">Cetak PDF</a>)
                                @else
                                    Belum diterbitkan
                                @endif
                            </dd>
                        </div>
                        @foreach($penjualan->detailPenjualan as $det)
                            @foreach($det->permintaanProduksi as $req)
                                <div>
                                    <dt class="text-[#6B7280]">Permintaan Produksi & SPK</dt>
                                    <dd class="font-semibold mt-0.5">
                                        {{ $req->nomor_permintaan }}
                                        · {{ ucfirst(str_replace('_',' ', $req->status)) }} {{ $req->catatan_validasi }}
                                        @if($req->spkProduksi)
                                        → @if(auth()->user()->hasRole(\App\Enums\RoleCode::PIMPINAN))
                                            <a class="underline" href="{{ route('produksi.spk.show',$req->spkProduksi) }}">{{ $req->spkProduksi->nomor_spk }}</a>
                                        @else
                                            {{ $req->spkProduksi->nomor_spk }}
                                        @endif
                                        ({{ $req->spkProduksi->status->label() }})
                                        <p class="font-normal">Lolos akhir {{ $req->spkProduksi->jumlah_selesai_baik }} / {{ $req->spkProduksi->jumlah_target }} pcs</p>
                                        @endif
                                    </dd>
                                </div>
                            @endforeach
                        @endforeach
                    </dl>
                </x-ui.card>

                <x-ui.card title="Timeline Perjalanan Transaksi">
                    @php
                        $timelineItems = $penjualan->riwayatStatus->map(fn($r) => [
                            'title' => ucfirst(str_replace('_', ' ', $r->status_ke)),
                            'time' => $r->created_at?->format('d/m/Y H:i'),
                            'description' => $r->keterangan,
                            'actor' => $r->user?->name,
                        ])->toArray();
                    @endphp
                    <x-ui.timeline :items="$timelineItems" />
                </x-ui.card>
            </div>

            <div class="space-y-6">
                <x-ui.card title="Info Pelanggan">
                    <dl class="space-y-2 text-xs">
                        <div><dt class="text-[#6B7280]">Nama</dt><dd class="font-semibold">{{ $penjualan->pelanggan?->nama }}</dd></div>
                        <div><dt class="text-[#6B7280]">Telepon / WA</dt><dd>{{ $penjualan->pelanggan?->no_telepon }}</dd></div>
                        <div><dt class="text-[#6B7280]">Metode Penyerahan</dt><dd class="capitalize">{{ str_replace('_', ' ', $penjualan->metode_penyerahan) }}</dd></div>

                    </dl>
                </x-ui.card>

                @can('update', $penjualan)
                    @if(! in_array($penjualan->status, [\App\Enums\StatusPenjualan::SELESAI, \App\Enums\StatusPenjualan::DIBATALKAN, \App\Enums\StatusPenjualan::MENUNGGU_PEMBATALAN]))
                        <x-ui.card title="Batalkan Transaksi">
                            <form method="POST" action="{{ route('penjualan.pembatalan.store', $penjualan) }}" class="space-y-3" onsubmit="return confirm('Yakin mengajukan pembatalan transaksi ini?');">
                                @csrf
                                <x-ui.input label="Alasan Pembatalan" name="alasan" required />
                                <x-ui.button type="submit" variant="danger" size="sm" class="w-full">Ajukan Pembatalan</x-ui.button>
                            </form>
                        </x-ui.card>
                    @endif
                @endcan
            </div>
        </div>
    </div>
</x-layouts.app>
