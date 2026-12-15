<x-layouts.app
    title="Detail Penjualan {{ $penjualan->nomor_penjualan }}"
    pageTitle="{{ $penjualan->nomor_penjualan }} — {{ $penjualan->pelanggan?->nama }}"
    pageDescription="{{ $penjualan->jenis_penjualan === 'custom' ? 'Pesanan Custom' : 'Pesanan Ready Stock' }} • Tanggal {{ $penjualan->tanggal_transaksi?->format('d/m/Y') }} • Total Rp {{ number_format((float) $penjualan->total_harga, 0, ',', '.') }}"
    :breadcrumbs="[['label' => 'Penjualan', 'url' => route('penjualan.index')], ['label' => $penjualan->nomor_penjualan]]"
>
    <x-slot:primaryAction>
        <x-ui.badge :variant="$penjualan->status->badgeVariant()">{{ $penjualan->status->label() }}</x-ui.badge>
    </x-slot:primaryAction>

    @php
        $detailCustom = $penjualan->detailPenjualan->first();
        $revisiAktif = $detailCustom?->revisiCustom?->where('is_aktif', true)->first();
        $punyaDesain = $revisiAktif ? $revisiAktif->desainCustom->isNotEmpty() : false;
        $punyaPersetujuan = $revisiAktif ? $penjualan->persetujuanPelanggan->where('revisi_custom_id', $revisiAktif->id)->isNotEmpty() : false;
        $kirim = $penjualan->pengiriman->first();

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
                4 => ['Langkah 4 dari 6: Sedang Diproses Produksi & Gudang', 'Pesanan sedang dikerjakan divisi terkait. Anda dapat memantau perkembangannya pada tab Pengiriman & Riwayat.'],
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

    {{-- Panduan Step-by-Step --}}
    <x-ui.step-progress
        :steps="$steps"
        :currentStep="$currentStep"
        :hintTitle="$hintTitle"
        :hintText="$hintText"
    />

    {{-- Kotak Aksi Fokus (Hanya menampilkan 1 aksi yang relevan dengan tahap sekarang!) --}}
    @can('update', $penjualan)
        @if($penjualan->status !== \App\Enums\StatusPenjualan::DIBATALKAN && $penjualan->status !== \App\Enums\StatusPenjualan::SELESAI)
            @if($penjualan->jenis_penjualan === 'custom' && $currentStep === 1 && $revisiAktif)
                <x-ui.card title="Langkah 1: Unggah File Desain Custom">
                    <form method="POST" action="{{ route('penjualan.custom.desain.store', $revisiAktif) }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                        @csrf
                        <x-ui.input label="Pilih File Desain (PDF / PNG / JPG / WEBP)" name="desain_file" type="file" accept=".pdf,.png,.jpg,.jpeg,.webp" required />
                        <x-ui.input label="Catatan Desain (Opsional)" name="catatan_desain" placeholder="Contoh: Logo depan belakang..." />
                        <x-ui.button type="submit" variant="primary" icon="upload">Unggah Desain</x-ui.button>
                    </form>
                </x-ui.card>
            @elseif($penjualan->jenis_penjualan === 'custom' && $currentStep === 2 && $revisiAktif)
                <x-ui.card title="Langkah 2: Catat Persetujuan Pelanggan">
                    <form method="POST" action="{{ route('penjualan.persetujuan.store', $penjualan) }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                        @csrf
                        <x-ui.select label="Disetujui Lewat" name="kanal_persetujuan" :options="['whatsapp' => 'WhatsApp', 'tatap_muka' => 'Tatap Muka']" required />
                        <x-ui.input label="Tanggal Disetujui" name="disetujui_pada" type="date" :value="now()->toDateString()" required />
                        <x-ui.input label="Bukti Chat / Foto (Opsional)" name="bukti_file" type="file" accept=".pdf,.png,.jpg,.jpeg,.webp" />
                        <x-ui.button type="submit" variant="primary" icon="check">Simpan Persetujuan</x-ui.button>
                    </form>
                </x-ui.card>
            @elseif(($penjualan->jenis_penjualan === 'custom' && $currentStep === 3) || ($penjualan->jenis_penjualan === 'ready_stock' && $currentStep === 1))
                <x-ui.card title="Sahkan Transaksi Penjualan">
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

    {{-- Tab Informasi Detail (Menghindari layar penuh informasi sekaligus) --}}
    <div x-data="{ tab: 'ringkasan' }" class="space-y-4">
        <div class="flex flex-wrap gap-2 border-b border-[#E5E7EB] pb-2">
            <button type="button" x-on:click="tab = 'ringkasan'"
                :class="tab === 'ringkasan' ? 'bg-[#333E5B] text-white' : 'bg-white text-[#6B7280] hover:text-[#253047] border border-[#E5E7EB]'"
                class="px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                Ringkasan Pesanan & Desain
            </button>
            <button type="button" x-on:click="tab = 'pembayaran'"
                :class="tab === 'pembayaran' ? 'bg-[#333E5B] text-white' : 'bg-white text-[#6B7280] hover:text-[#253047] border border-[#E5E7EB]'"
                class="px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                Pembayaran (Sisa: Rp {{ number_format($sisaPembayaran, 0, ',', '.') }})
            </button>
            <button type="button" x-on:click="tab = 'riwayat'"
                :class="tab === 'riwayat' ? 'bg-[#333E5B] text-white' : 'bg-white text-[#6B7280] hover:text-[#253047] border border-[#E5E7EB]'"
                class="px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                Status Gudang, Produksi & Riwayat
            </button>
        </div>

        {{-- Tab 1: Ringkasan Pesanan & Desain --}}
        <div x-show="tab === 'ringkasan'" class="space-y-6">
            <x-ui.card title="Rincian Produk" :padding="false">
                <x-ui.table :headers="['Produk / Item', 'Ukuran & Bahan', 'Jumlah', 'Harga Satuan', 'Subtotal']">
                    @foreach($penjualan->detailPenjualan as $detail)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $detail->nama_item_snapshot }}</td>
                            <td class="px-4 py-3 text-xs text-[#6B7280]">{{ $detail->ukuran_snapshot }} • {{ $detail->bahan_snapshot }}</td>
                            <td class="px-4 py-3 font-semibold">{{ number_format($detail->jumlah_pcs) }} pcs</td>
                            <td class="px-4 py-3">Rp {{ number_format((float) $detail->harga_satuan_snapshot, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 font-semibold">Rp {{ number_format((float) $detail->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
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
                                    <a href="{{ asset('storage/'.$desain->file_path) }}" target="_blank" class="text-[#2563EB] hover:underline font-medium">
                                        {{ $desain->nama_file_asli }}
                                    </a>
                                </div>
                                <x-ui.badge :variant="$desain->status_desain === 'disetujui' ? 'green' : 'yellow'">
                                    {{ ucfirst(str_replace('_', ' ', $desain->status_desain)) }}
                                </x-ui.badge>
                            </div>
                        @empty
                            <p class="text-xs text-[#6B7280]">Belum ada desain yang diunggah.</p>
                        @endforelse
                    </div>

                    @if($punyaDesain && auth()->user()->can('update', $penjualan))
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
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <x-ui.stat-card label="Total Transaksi" value="Rp {{ number_format((float) $penjualan->total_harga, 0, ',', '.') }}" icon="receipt" />
                <x-ui.stat-card label="Tercatat" value="Rp {{ number_format($pembayaranTercatat, 0, ',', '.') }}" icon="wallet" tone="info" />
                <x-ui.stat-card label="Tervalidasi" value="Rp {{ number_format($pembayaranTervalidasi, 0, ',', '.') }}" icon="badge-check" tone="success" />
                <x-ui.stat-card label="Sisa Tagihan" value="Rp {{ number_format($sisaPembayaran, 0, ',', '.') }}" icon="clock" :tone="$sisaPembayaran > 0 ? 'warning' : 'success'" />
            </div>

            <x-ui.card title="Riwayat Pembayaran" :padding="false">
                <x-ui.table :headers="['No. Bayar', 'Tanggal', 'Jenis & Metode', 'Nominal', 'Status', 'Validasi']">
                    @forelse($penjualan->pembayaran as $bayar)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $bayar->nomor_pembayaran }}</td>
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
                                    <form method="POST" action="{{ route('penjualan.pembayaran.verify', $bayar) }}">
                                        @csrf
                                        <input type="hidden" name="status_verifikasi" value="tervalidasi">
                                        <x-ui.button type="submit" size="sm" variant="primary">Validasi</x-ui.button>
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
                            <x-ui.input label="Nominal (Rp)" name="nominal" type="number" required />
                            <x-ui.select label="Metode" name="metode_pembayaran" :options="['transfer' => 'Transfer', 'tunai' => 'Tunai', 'qris' => 'QRIS']" required />
                            <x-ui.select label="Jenis" name="jenis_pembayaran" :options="['dp' => 'DP', 'termin' => 'Termin', 'pelunasan' => 'Pelunasan']" required />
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
                                        @if($req->spkProduksi)
                                            → {{ $req->spkProduksi->nomor_spk }} ({{ $req->spkProduksi->status->label() }})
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
