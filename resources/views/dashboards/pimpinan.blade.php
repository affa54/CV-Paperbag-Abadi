<x-layouts.app
    title="Ringkasan Kinerja Perusahaan"
    pageTitle="Ringkasan Kinerja Perusahaan"
    pageDescription="Pemantauan strategis Penjualan, Produksi, Quality Control, dan Gudang dalam mode baca."
    :breadcrumbs="[['label' => 'Ringkasan Kinerja']]"
>
    <x-slot:primaryAction>
        <x-ui.button :href="route('penjualan.harga.index')">Keputusan harga</x-ui.button>
    </x-slot:primaryAction>
    <div class="text-sm text-slate-700">
        <a class="underline" href="{{ route('laporan.penjualan', ['dari'=>today()->startOfMonth()->toDateString(),'sampai'=>today()->toDateString()]) }}">Transaksi sah bulan ini</a>
        · Pembayaran terverifikasi Rp {{ number_format($pembayaranSah,2,',','.') }} · {{ $penjualanBelumTerpenuhi }} pesanan terbuka semua periode
    </div>

    {{-- KPI Strategis --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.stat-card
            label="Penjualan Bulan Berjalan"
            value="Rp {{ number_format($totalPenjualanBulanIni, 0, ',', '.') }}"
                hint="Berdasarkan tanggal transaksi yang disahkan"
            icon="banknote"
            tone="info"
        />
        <x-ui.stat-card
            label="SPK Produksi Aktif"
            value="{{ number_format($spkAktif) }}"
            hint="{{ $spkLewatTenggat }} SPK melewati tenggat"
            icon="factory"
            :tone="$spkLewatTenggat > 0 ? 'warning' : 'default'"
        />
        <x-ui.stat-card
                label="Gagal QC bulan ini"
            value="{{ number_format($tingkatGagalQc, 1, ',', '.') }}%"
            hint="{{ number_format($rusakPermanenTotal) }} pcs rusak permanen disetujui"
            icon="shield-alert"
            :tone="$tingkatGagalQc > 5 ? 'danger' : 'success'"
        />
        <x-ui.stat-card
            label="PR & PO Terbuka"
            value="{{ number_format($prTerbuka + $poTerbuka) }}"
            hint="{{ $prTerbuka }} PR • {{ $poTerbuka }} PO berjalan"
            icon="shopping-cart"
        />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Grafik Perbandingan Ready Stock vs Custom --}}
        <x-ui.card title="Perbandingan Jenis Penjualan" subtitle="Bulan ini · Ready Stock {{ $komposisiPenjualan['ready_stock'] }} · Custom {{ $komposisiPenjualan['custom'] }}">
            <div class="h-60 flex items-center justify-center">
                @if(array_sum($komposisiPenjualan))
                <canvas id="chartKomposisiPenjualan"></canvas>
                @else<p class="text-sm text-slate-600">Belum ada transaksi sah bulan ini.</p>@endif
            </div>
        </x-ui.card>

        {{-- Ringkasan Kendala Operasional Antardivisi --}}
        <x-ui.card title="Kendala Operasional Antardivisi" subtitle="Kondisi yang memerlukan perhatian manajemen atau tindak lanjut divisi." class="lg:col-span-2">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="p-4 rounded-xl border border-[#E5E7EB] bg-[#F6F7FB] flex items-center justify-between">
                    <div>
                        <p class="text-xs text-[#6B7280]">SPK Melewati Tenggat</p>
                        <p class="mt-1 text-xl font-bold text-[#253047]">{{ $kendalaOperasional['spk_lewat_tenggat'] }}</p>
                    </div>
                    <x-ui.badge :variant="$kendalaOperasional['spk_lewat_tenggat'] > 0 ? 'red' : 'green'">
                        {{ $kendalaOperasional['spk_lewat_tenggat'] > 0 ? 'Perlu Perhatian' : 'Terkendali' }}
                    </x-ui.badge>
                </div>

                <div class="p-4 rounded-xl border border-[#E5E7EB] bg-[#F6F7FB] flex items-center justify-between">
                    <div>
                        <p class="text-xs text-[#6B7280]">Bahan Baku Di Bawah Minimum</p>
                        <p class="mt-1 text-xl font-bold text-[#253047]">{{ $kendalaOperasional['bahan_menipis'] }}</p>
                    </div>
                    <x-ui.badge :variant="$kendalaOperasional['bahan_menipis'] > 0 ? 'yellow' : 'green'">
                        {{ $kendalaOperasional['bahan_menipis'] > 0 ? 'Stok Menipis' : 'Aman' }}
                    </x-ui.badge>
                </div>

                <div class="p-4 rounded-xl border border-[#E5E7EB] bg-[#F6F7FB] flex items-center justify-between">
                    <div>
                        <p class="text-xs text-[#6B7280]">Produk Rusak Menunggu Keputusan</p>
                        <p class="mt-1 text-xl font-bold text-[#253047]">{{ $kendalaOperasional['rusak_permanen_menunggu'] }}</p>
                    </div>
                    <x-ui.badge :variant="$kendalaOperasional['rusak_permanen_menunggu'] > 0 ? 'yellow' : 'green'">
                        {{ $kendalaOperasional['rusak_permanen_menunggu'] > 0 ? 'Menunggu' : 'Selesai' }}
                    </x-ui.badge>
                </div>

                <div class="p-4 rounded-xl border border-[#E5E7EB] bg-[#F6F7FB] flex items-center justify-between">
                    <div>
                        <p class="text-xs text-[#6B7280]">Pembatalan Menunggu Gudang</p>
                        <p class="mt-1 text-xl font-bold text-[#253047]">{{ $kendalaOperasional['pembatalan_menunggu'] }}</p>
                    </div>
                    <x-ui.badge :variant="$kendalaOperasional['pembatalan_menunggu'] > 0 ? 'yellow' : 'green'">
                        {{ $kendalaOperasional['pembatalan_menunggu'] > 0 ? 'Menunggu' : 'Tidak Ada' }}
                    </x-ui.badge>
                </div>
            </div>
        </x-ui.card>
    </div>

    {{-- Bahan Baku di Bawah Batas Minimum --}}
    <x-ui.card title="Bahan Baku di Bawah Batas Minimum" subtitle="Daftar bahan baku yang tersedia kurang dari batas minimum gudang." :padding="false">
        @if($bahanMenipis->isEmpty())
            <x-ui.empty-state
                icon="check-circle-2"
                title="Tidak ada bahan baku di bawah batas minimum"
                description="Seluruh bahan baku yang aktif berada dalam kondisi aman atau belum memiliki transaksi stok."
            />
        @else
            <x-ui.table :headers="['Kode Bahan', 'Nama Bahan', 'Stok Tersedia', 'Batas Minimum', 'Status']">
                @foreach($bahanMenipis as $bahan)
                    <tr>
                        <td class="px-4 py-3 font-medium text-[#253047]">{{ $bahan->kode_bahan }}</td>
                        <td class="px-4 py-3">{{ $bahan->nama }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $bahan->stok_tersedia, 2, ',', '.') }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $bahan->stok_minimum, 2, ',', '.') }}</td>
                        <td class="px-4 py-3">
                            <x-ui.badge variant="red">Perlu Pengadaan</x-ui.badge>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>

    @push('scripts')
        <script>
            document.addEventListener('chart-ready', function ({ detail: Chart }) {
                const canvas = document.getElementById('chartKomposisiPenjualan');
                if (!canvas) return;

                const readyCount = {{ (int) $komposisiPenjualan['ready_stock'] }};
                const customCount = {{ (int) $komposisiPenjualan['custom'] }};

                new Chart(canvas, {
                    type: 'doughnut',
                    data: {
                        labels: ['Ready Stock', 'Custom'],
                        datasets: [{
                            data: [readyCount, customCount],
                            backgroundColor: ['#333E5B', '#F4C542'],
                            borderWidth: 0,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' },
                            tooltip: {
                                enabled: !(readyCount === 0 && customCount === 0)
                            }
                        }
                    }
                });
            });
        </script>
    @endpush
</x-layouts.app>
