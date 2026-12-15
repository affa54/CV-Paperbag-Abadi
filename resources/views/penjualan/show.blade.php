<x-layouts.app
    title="Detail Penjualan {{ $penjualan->nomor_penjualan }}"
    :pageTitle="$penjualan->namaPemesan()"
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
        $punyaDesain = (bool) \App\Support\PrivateFile::disk($desainTerbaru?->file_path);
        $punyaPersetujuan = (bool) $revisiAktif?->desainSah();
        $kirim = $penjualan->pengiriman->first();
        $dikembalikan = $revisiAktif ? $detailCustom->permintaanProduksi->where('revisi_custom_id',$revisiAktif->id)->firstWhere('status','dikembalikan') : null;
        $request = $revisiAktif ? $detailCustom->permintaanProduksi->firstWhere('revisi_custom_id', $revisiAktif->id) : null;
        $work = $request?->spkProduksi;
        $blocker = \App\Services\PaymentTerms::blocker($penjualan, (bool) $penjualan->disahkan_at);
        $canApprove = ! $dikembalikan && ! $blocker && ! $penjualan->disahkan_at && (! $revisiAktif || $punyaPersetujuan);
        $percent = \App\Services\PaymentTerms::percentage($penjualan);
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
                3 => ['Pengesahan pesanan', $blocker ?? 'Persetujuan pelanggan lengkap. Teruskan kebutuhan ke Kepala Produksi.'],
                4 => match(true) {
                    $detailCustom->status_pemenuhan === 'kurang_target' => ['Hasil produksi kurang', 'Penyiapan ditahan. Koordinasikan kekurangan dengan Kepala Produksi.'],
                    $request?->status === 'ditolak' => ['Permintaan ditolak Produksi', $request->catatan_validasi],
                    $penjualan->penyiapanBarang->isNotEmpty() => ['Penyiapan di Gudang', 'Petugas Gudang memeriksa barang dan menyiapkan surat jalan.'],
                    ! $work && $request?->status === 'menunggu_validasi' => ['Menunggu validasi Produksi', 'Kepala Produksi perlu memeriksa spesifikasi dan desain.'],
                    ! $work => ['Menunggu surat perintah kerja', 'Kepala Produksi belum menerbitkan SPK.'],
                    $work->status->value === 'berjalan' && !$work->bomAktif && !$work->aktual_mulai => ['SPK terbit', $work->nomor_spk.' · Kepala Produksi perlu menetapkan kebutuhan bahan.'],
                    $work->status->value === 'berjalan' && !$work->kapasitasBahan() => ['Menunggu bahan', $work->nomor_spk.' · Periksa penyerahan dari Gudang.'],
                    $work->status->value === 'berjalan' && !$work->aktual_mulai && !$work->tahapan->contains(fn ($stage) => $stage->qty_lolos_qc > 0) => ['Bahan siap', $work->nomor_spk.' · Menunggu progres pertama dari operator.'],
                    $work->status->value === 'pemeriksaan_qc' => ['Pemeriksaan mutu dan perbaikan', $work->nomor_spk.' · '.$work->jumlah_selesai_baik.' tas lolos pemeriksaan akhir.'],
                    $work->status->value === 'draf' => ['Draf SPK', $work->nomor_spk.' · Kepala Produksi perlu menerbitkan SPK.'],
                    $work->status->value === 'dijadwalkan' => ['Produksi dijadwalkan', $work->nomor_spk.' · Menunggu kesiapan bahan dan operator.'],
                    $work->status->value === 'menunggu_serah_terima' => ['Menunggu penerimaan Gudang', $work->nomor_spk.' · Periksa jumlah baik yang diterima.'],
                    default => [$work->status->label(), $work->nomor_spk.' · Lihat hasil akhir pada tab Riwayat.'],
                },
                5 => ['Langkah 5 dari 6: Catat Penerimaan Pelanggan', 'Barang sudah keluar dari Gudang. Konfirmasi setelah pelanggan menerima barang.'],
                default => ['Pesanan Selesai', 'Seluruh tahapan pesanan Custom ini telah selesai.'],
            };
        } else {
            $steps = ['Sahkan Penjualan', 'Penyiapan Gudang', 'Dikirim / Diambil', 'Selesai'];
            $currentStep = match ($penjualan->status) {
                \App\Enums\StatusPenjualan::SELESAI => 5,
                \App\Enums\StatusPenjualan::DIKIRIM, \App\Enums\StatusPenjualan::SIAP_DIKIRIM, \App\Enums\StatusPenjualan::SIAP_DIAMBIL => 3,
                \App\Enums\StatusPenjualan::DIPROSES_GUDANG, \App\Enums\StatusPenjualan::DISAHKAN => 2,
                default => 1,
            };

            [$hintTitle, $hintText] = match ($currentStep) {
                1 => ['Pengesahan Ready Stock', $blocker ?? 'Sahkan pesanan untuk mengalokasikan stok dan meminta Gudang menyiapkan barang.'],
                2 => ['Langkah 2 dari 4: Menunggu Penyiapan Gudang', 'Gudang sedang melakukan picking, packing, dan penerbitan Surat Jalan.'],
                3 => ['Langkah 3 dari 4: Konfirmasi Barang Diterima Pelanggan', 'Setelah pelanggan menerima barang, catat nama penerima dan tanggal diterima di bawah ini.'],
                default => ['Pesanan Selesai', 'Transaksi Ready Stock telah diterima pelanggan dan selesai.'],
            };
        }
        if ($penjualan->penyiapanBarang->contains('status','siap_dikeluarkan')) {
            $hintTitle = 'Barang siap dikeluarkan';
            $hintText = $blocker ?? 'Petugas Gudang dapat menerbitkan surat jalan.';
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
        >
            @can('update', $penjualan)
                @if($penjualan->canEditReadyDraft())
                    <x-ui.button :href="route('penjualan.ready-stock.edit', $penjualan)" variant="secondary">Ubah draf</x-ui.button>
                @endif
                @if($canApprove)
                    <form method="POST" action="{{ route('penjualan.sahkan', $penjualan) }}" data-confirm="Sahkan transaksi ini?">
                        @csrf
                        <x-ui.button type="submit" icon="check">Sahkan Penjualan</x-ui.button>
                    </form>
                @endif
            @endcan
        </x-ui.step-progress>
    @endif


    @if($kirim?->bukti_penerimaan_path)<x-ui.berkas jenis="penerimaan" :id="$kirim->id" :path="$kirim->bukti_penerimaan_path" label="Bukti penerimaan pelanggan" />@endif
    @if($revisiAktif && ! $punyaPersetujuan && $penjualan->disahkan_at)
        <x-ui.alert type="warning">Arsip lama tidak memiliki desain atau bukti persetujuan yang dapat diperiksa. Konfirmasikan arsip kepada Admin Penjualan.</x-ui.alert>
    @endif
    @php
        $proposal = $detailCustom?->revisiCustom->where('memengaruhi_produksi', true)->whereNotNull('bukti_perubahan_path')->where('is_aktif', false)->whereIn('status',['menunggu_persetujuan','disetujui'])->first();
        $draftVersion = $proposal ?? $revisiAktif;
        $desainTerbaru = $draftVersion?->desainCustom->sortByDesc('versi_desain')->first();
        $penawaran = $penjualan->penawaranHarga->sortByDesc('id')->firstWhere('revisi_custom_id', $draftVersion?->id);
    @endphp
    @if($proposal)
        <x-ui.alert type="warning">Usulan v{{ $proposal->versi }} · Selisih {{ number_format($proposal->harga_kesepakatan_total - $penjualan->total_harga, 2, ',', '.') }} rupiah. Acuan v{{ $revisiAktif->versi }} tetap berlaku sampai Kepala Produksi menyetujui perubahan.</x-ui.alert>
    @endif
    @if($penawaran && (!$penjualan->disahkan_at || $proposal))
        <a class="block w-fit text-sm underline font-semibold" target="_blank" rel="noopener" href="{{ route('penjualan.penawaran', [$penjualan, $penawaran]) }}">Buka penawaran {{ $penawaran->nomor_penawaran }} (PDF)</a>
    @endif
    @can('update', $penjualan)
        @if(!$dikembalikan && !in_array($penjualan->status,[\App\Enums\StatusPenjualan::DIBATALKAN,\App\Enums\StatusPenjualan::MENUNGGU_PEMBATALAN,\App\Enums\StatusPenjualan::SELESAI]))
            @if($penjualan->jenis_penjualan === 'custom' && ($currentStep === 1 || ($proposal && !$desainTerbaru)) && $revisiAktif)
                <x-ui.card>
                    <form method="POST" action="{{ route('penjualan.custom.desain.store', $draftVersion) }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                        @csrf
                        <x-ui.input label="Pilih File Desain (PDF / PNG / JPG / WEBP)" name="desain_file" type="file" accept=".pdf,.png,.jpg,.jpeg,.webp" required />
                        <x-ui.input label="Catatan Desain (Opsional)" name="catatan_desain" placeholder="Contoh: Logo depan belakang..." />
                        <x-ui.button type="submit" variant="primary" icon="upload">Unggah Desain</x-ui.button>
                    </form>
                </x-ui.card>
            @elseif($penjualan->jenis_penjualan === 'custom' && ($currentStep === 2 || ($proposal?->status === 'menunggu_persetujuan' && $desainTerbaru)) && $revisiAktif)
                <x-ui.card>
                    <form method="POST" action="{{ route('penjualan.persetujuan.store', $penjualan) }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                        @csrf
                    <div class="md:col-span-4">
                        <strong>Persetujuan desain v{{ $desainTerbaru->versi_desain }} dan penawaran {{ $penawaran?->nomor_penawaran }}</strong>
                    <p>Lampirkan bukti desain dan bukti harga Rp {{ number_format($penawaran?->total_penawaran, 2, ',', '.') }} secara terpisah.</p>
                    </div>
                    <input type="hidden" name="desain_custom_id" value="{{ $desainTerbaru->id }}">
                    <input type="hidden" name="penawaran_harga_id" value="{{ $penawaran?->id }}">
                    <x-ui.select label="Kanal persetujuan" name="kanal_persetujuan" :options="['whatsapp'=>'WhatsApp', 'dokumen'=>'Dokumen bertanda tangan', 'tatap_muka'=>'Tatap muka', 'email'=>'Email', 'lainnya'=>'Lainnya']" required />
                        <x-ui.input label="Tanggal Disetujui" name="disetujui_pada" type="date" :value="now()->toDateString()" required />
                    <x-ui.input label="Bukti desain (maks. 4 MB)" name="bukti_file" type="file" accept=".pdf,.png,.jpg,.jpeg,.webp" required />
                    <x-ui.input label="Bukti harga (maks. 4 MB)" name="bukti_harga" type="file" accept=".pdf,.png,.jpg,.jpeg,.webp" required />
                        <x-ui.button type="submit" variant="primary" icon="check">Simpan Persetujuan</x-ui.button>
                    </form>
                </x-ui.card>

            @elseif($kirim && $kirim->pengeluaran_barang_id && $kirim->status !== 'diterima_pelanggan')
                <x-ui.card title="Catat Pengiriman & Penerimaan Pelanggan">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                @if($kirim->metode_penyerahan === 'dikirim')
                        <form method="POST" action="{{ route('penjualan.pengiriman.update', $kirim) }}" class="space-y-3 p-4 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB]">
                            @csrf
                            <p class="text-xs font-semibold text-[#253047]">Info Kurir / Resi (Opsional)</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="hidden" name="metode_penyerahan" value="dikirim">
                                <x-ui.input label="Tanggal Kirim" name="tanggal_kirim" type="date" :value="$kirim->tanggal_kirim?->toDateString() ?? now()->toDateString()" required />
                                <x-ui.input label="Ekspedisi / Kurir" name="pihak_pengirim" :value="$kirim->pihak_pengirim" />
                                <x-ui.input label="Nomor Resi" name="nomor_resi" :value="$kirim->nomor_resi" />
                            </div>
                            <x-ui.button type="submit" size="sm" variant="secondary">Simpan Info Pengiriman</x-ui.button>
                        </form>
                @endif

                        <form method="POST" action="{{ route('penjualan.pengiriman.terima', $kirim) }}" enctype="multipart/form-data" class="space-y-3 p-4 rounded-xl bg-green-50/70 border border-green-200">
                            @csrf
                            <p class="text-xs font-semibold text-green-900">Konfirmasi Barang Diterima Pelanggan</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <x-ui.input label="Nama Penerima" name="nama_penerima" required />
                                <x-ui.input label="Tanggal Diterima" name="tanggal_diterima" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" required />
                            </div>
                            <x-ui.input label="Bukti Penerimaan" name="bukti_file" type="file" accept=".pdf,.png,.jpg,.jpeg,.webp" required />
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
            <button type="button" @click="tab = 'riwayat'" :aria-pressed="tab === 'riwayat'">Riwayat</button>
        </div>

        {{-- Tab 1: Ringkasan Pesanan & Desain --}}
        <div x-show="tab === 'ringkasan'" class="space-y-6">
            @php
                $rupiah = static fn ($value): string => 'Rp '.number_format((float) $value, (float) $value == (int) $value ? 0 : 2, ',', '.');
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
                    <div class="mt-4 pt-3 border-t border-line space-y-2">
                        <p>Terverifikasi <strong>{{ $rupiah($pembayaranTervalidasi) }}</strong> · Sisa <strong>{{ $rupiah($sisaPembayaran) }}</strong></p>
                        <p class="text-slate-600">{{ $percent === null ? 'Syarat pembayaran belum ditetapkan.' : ($percent ? 'Minimal '.$percent.'% sebelum pengesahan. ' : '').'Lunas sebelum barang keluar.' }}</p>
                        @if($sisaPembayaran > 0 && $penjualan->status->value !== 'dibatalkan')
                            <button type="button" class="underline font-semibold" @click="tab = 'pembayaran'">Buka pembayaran</button>
                        @endif
                    </div>
                    </section>
                    <section class="p-5 leading-relaxed break-words">
                        @if($penjualan->metode_penyerahan === 'ambil_sendiri')
                            <h2 class="font-bold text-base mb-2">Ambil sendiri</h2>
                            <p>{{ $penjualan->namaPemesan() }} · {{ $penjualan->teleponPemesan() }}</p>
                        @else
                            <h2 class="font-bold text-base mb-2">Dikirim ke</h2>
                            @if($destination = $penjualan->tujuan())
                                <p class="font-semibold">{{ $destination->nama_penerima }}</p>
                                <p>{{ $destination->no_telepon }}</p>
                                <p class="text-slate-600 whitespace-pre-line">{{ $destination->tujuan() }}</p>
                            @else
                                <p>Alamat belum tercatat.</p>
                            @endif
                        @endif
                        @php
                            $requested = $penjualan->tanggal_diminta ?? ($penjualan->jenis_penjualan === 'ready_stock' ? $penjualan->jadwal_pengiriman : null);
                            $agreed = $penjualan->tanggal_disepakati;
                            $waiting = $penjualan->canIssueReceipt() && !$kirim?->pengeluaran_barang_id;
                        @endphp
                        @if($revisiAktif?->target_selesai)
                            <p class="mt-2">Target produksi · {{ $revisiAktif->target_selesai->format('d/m/Y') }}</p>
                        @endif
                        @if($requested)
                            <p class="mt-2">Diminta pelanggan · {{ $requested->format('d/m/Y') }}</p>
                        @endif
                        @if($agreed)
                            <p class="mt-2 font-medium">Disepakati · {{ $agreed->format('d/m/Y') }}
                                @if($waiting && $agreed->isBefore(today()))
                                    <strong class="text-red-700">Terlambat {{ (int) $agreed->diffInDays(today()) }} hari</strong>
                                @endif
                            </p>
                        @elseif($waiting)
                            @can('update', $penjualan)
                                <details class="mt-3">
                                    <summary class="font-semibold cursor-pointer">Konfirmasi jadwal penyerahan</summary>
                                    <form method="POST" action="{{ route('penjualan.jadwal', $penjualan) }}" class="mt-3 space-y-2" data-confirm="Simpan tanggal yang telah disepakati pelanggan?">
                                        @csrf
                                        <x-ui.input type="date" name="tanggal_disepakati" label="Tanggal yang disepakati" :min="today()->toDateString()" :value="$requested?->toDateString()" required />
                                        <x-ui.button type="submit" size="sm">Simpan jadwal</x-ui.button>
                                    </form>
                                </details>
                            @endcan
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
                        <p>Harga dasar {{ $rupiah($revisiAktif->harga_dasar_per_pcs) }} × {{ $revisiAktif->jumlah_pcs }} tas · Tambahan {{ $rupiah($revisiAktif->total_biaya_opsi) }}</p>
                        @foreach($revisiAktif->detailBiayaCustom as $biaya)
                            <p>{{ $biaya->nama_opsi_snapshot }} · {{ $biaya->jumlah_pengali }} × Rp {{ number_format($biaya->nominal_snapshot, 2, ',', '.') }}</p>
                        @endforeach
                        @foreach($detailCustom->revisiCustom as $version)
                            <details class="border-t border-line py-2">
                                <summary>Spesifikasi v{{ $version->versi }} · {{ $version->jumlah_pcs }} pcs · {{ $version->is_aktif ? 'Aktif' : 'Arsip' }}</summary>
                            @if($version->bukti_perubahan_path)<x-ui.berkas jenis="perubahan" :id="$version->id" :path="$version->bukti_perubahan_path" label="Bukti perubahan" />@endif
                            @foreach($detailCustom->permintaanProduksi->where('revisi_custom_id',$version->id) as $review)
                                <p>{{ $review->nomor_permintaan }} · {{ str_replace('_',' ',$review->status) }} · {{ $review->catatan_validasi }} {{ $review->validator?->name }} {{ $review->divalidasi_at?->format('d/m/Y H:i') }}</p>
                            @endforeach
                                <p>{{ $version->spesifikasi_bahan }} · {{ $version->warna }} · {{ $version->cetakan }} · {{ $version->catatan_khusus }}</p>
                                @foreach($penjualan->penawaranHarga->where('revisi_custom_id', $version->id) as $offer)
                                    <p>{{ $offer->nomor_penawaran }} · Rp {{ number_format($offer->total_penawaran, 2, ',', '.') }} · sampai {{ $offer->berlaku_sampai?->format('d/m/Y') }}</p>
                                <a class="font-semibold underline" target="_blank" rel="noopener" href="{{ route('penjualan.penawaran', [$penjualan, $offer]) }}">Buka penawaran PDF</a>
                                @if($offer->bukti_harga_path)
                                    <x-ui.berkas jenis="harga" :id="$offer->id" :path="$offer->bukti_harga_path" label="Bukti harga" compact />
                                @endif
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
                    @if(!$proposal && ($dapatDirevisi || ($penjualan->status->value === 'disahkan' && !$work)))
                                <details>
                                    <summary>Revisi spesifikasi dan terbitkan penawaran baru</summary>
                                    <form method="POST" enctype="multipart/form-data" action="{{ route('penjualan.revisi', $penjualan) }}" class="grid sm:grid-cols-2 gap-3 mt-3" data-confirm="Harga akan dihitung ulang. Desain dan bukti baru diperlukan. Lanjutkan?">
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

                                    <x-ui.input name="catatan_khusus" label="Alasan revisi" required />
                                    <x-ui.input type="file" name="bukti_perubahan" label="Bukti permintaan revisi" :required="(bool) $penjualan->disahkan_at" />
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
                            <td class="px-4 py-3 font-medium">{{ $bayar->nomor_pembayaran }}<p class="text-xs">Dicatat {{ $bayar->pencatat?->name }}</p>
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
                                    <p class="text-xs">{{ $bayar->verifikator?->name ?? 'Menunggu pemeriksaan' }} {{ $bayar->diverifikasi_at?->format('d/m/Y H:i') }}</p>
                                    @if($bayar->catatan)<p class="text-xs mt-1 whitespace-pre-line">{{ $bayar->catatan }}</p>@endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-ui.empty-state icon="wallet" title="Belum ada pembayaran tercatat" /></td></tr>
                    @endforelse
                </x-ui.table>

                @can('update', $penjualan)
                    @if($pembayaranTercatat < $penjualan->total_harga && !in_array($penjualan->status->value, ['selesai','dibatalkan','menunggu_pembatalan']))
                    <div class="p-4 border-t border-[#E5E7EB] bg-[#F6F7FB]">
                        <form method="POST" action="{{ route('penjualan.pembayaran.store', $penjualan) }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
                            @csrf
                            <x-ui.input label="Tanggal" name="tanggal_bayar" type="date" :value="today()->toDateString()" :max="today()->toDateString()" required />
                            <input type="hidden" name="saldo_sebelum" value="{{ round($penjualan->total_harga - $pembayaranTercatat,2) }}">
                            <x-ui.input label="Nominal (Rp)" name="nominal" type="number" min="1" step="0.01" :max="max(0,round($penjualan->total_harga - $pembayaranTercatat,2))" required />
                            <x-ui.select label="Metode" name="metode_pembayaran" :options="['transfer' => 'Transfer', 'tunai' => 'Tunai', 'qris' => 'QRIS']" required />
                            <x-ui.select label="Jenis" name="jenis_pembayaran" :options="['dp' => 'DP', 'termin' => 'Termin', 'pelunasan' => 'Pelunasan']" required />
                            <x-ui.input label="Bukti pembayaran (maks. 4 MB)" name="bukti_file" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" />
                            <x-ui.button type="submit" variant="primary">Catat Bayar</x-ui.button>
                        </form>
                    </div>
                    @endif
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
                @if($batal = $penjualan->pembatalan)
                    <x-ui.card title="Pembatalan terakhir">
                        <p class="text-sm font-semibold">{{ $batal->nomor_pembatalan }} · {{ ucfirst(str_replace('_',' ', $batal->status)) }}</p>
                        <p class="text-sm mt-2">{{ $batal->alasan }}</p>
                        <p class="text-xs mt-1">{{ $batal->pengaju?->name }} · {{ $batal->created_at->format('d/m/Y H:i') }}</p>
                        @if($batal->dikonfirmasi_at)
                            <p class="text-sm mt-2">{{ $batal->catatan_konfirmasi }}</p>
                            <p class="text-xs mt-1">{{ $batal->konfirmator?->name }} · {{ $batal->dikonfirmasi_at->format('d/m/Y H:i') }}</p>
                        @endif
                    </x-ui.card>
                @endif
                <x-ui.card title="Info Pelanggan">
                    <dl class="space-y-2 text-xs">
                        <div><dt class="text-[#6B7280]">Nama</dt><dd class="font-semibold">{{ $penjualan->namaPemesan() }}</dd></div>
                        <div><dt class="text-[#6B7280]">Telepon / WA</dt><dd>{{ $penjualan->teleponPemesan() }}</dd></div>
                        <div><dt class="text-[#6B7280]">Metode Penyerahan</dt><dd class="capitalize">{{ str_replace('_', ' ', $penjualan->metode_penyerahan) }}</dd></div>

                    </dl>
                </x-ui.card>

                @can('update', $penjualan)
                    @if(!$kirim?->pengeluaran_barang_id && (!$revisiAktif || !$penjualan->disahkan_at) && ! in_array($penjualan->status, [\App\Enums\StatusPenjualan::SELESAI, \App\Enums\StatusPenjualan::DIBATALKAN, \App\Enums\StatusPenjualan::MENUNGGU_PEMBATALAN]))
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
