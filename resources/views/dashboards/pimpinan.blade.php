<x-layouts.app
    title="Ringkasan Kinerja Perusahaan"
    pageTitle="Ringkasan perusahaan"
    pageDescription="Pantau pekerjaan yang tertunda dan hasil penjualan bulan ini."
    :breadcrumbs="[['label' => 'Ringkasan Kinerja']]"
>
    <x-slot:primaryAction>
        <x-ui.button :href="route('penjualan.harga.index')">Keputusan harga</x-ui.button>
    </x-slot:primaryAction>
    <div class="grid gap-5 xl:grid-cols-[1.08fr_1fr] items-start">
        <div class="space-y-5">
            <x-ui.work-queue title="Perlu perhatian" :items="[
                [$kendalaOperasional['harga'], 'Usulan harga menunggu keputusan Anda', route('penjualan.harga.index')],
                [$kendalaOperasional['spk_lewat_tenggat'], 'Surat perintah kerja melewati tenggat', route('produksi.spk.index')],
                [$kendalaOperasional['bahan_menipis'], 'Bahan perlu diisi kembali', '#bahan-menipis'],
                [$kendalaOperasional['rusak_permanen_menunggu'], 'Usulan kerusakan menunggu keputusan Produksi', route('qc.rusak-permanen.index')],
                [$kendalaOperasional['pembatalan_menunggu'], 'Pembatalan menunggu konfirmasi Gudang', route('penjualan.index', ['status' => 'menunggu_pembatalan'])],
            ]" />
            @if($bahanMenipis->total())
                <x-ui.stock-alerts :materials="$bahanMenipis" />
            @endif
        </div>
        <x-ui.card class="self-stretch">
            <div class="flex items-center justify-between gap-3 text-sm">
                <h2 class="text-base font-bold tracking-tight">Penjualan sah</h2>
                <span class="text-slate-600">{{ today()->locale('id')->translatedFormat('F Y') }}</span>
            </div>
            <div class="flex flex-wrap gap-5 items-center my-5">
                <div class="flex-1">
                    <p class="text-[1.75rem] font-bold tracking-tight">Rp {{ number_format($totalPenjualanBulanIni, 0, ',', '.') }}</p>
                    <p class="mt-1 text-sm text-slate-600">Pembayaran terverifikasi</p>
                    <p class="text-base font-semibold text-emerald-800">Rp {{ number_format($pembayaranSah, 0, ',', '.') }}</p>
                </div>
                @if(array_sum($komposisiPenjualan))
                    <div class="size-28 relative">
                        <canvas id="chartKomposisiPenjualan" aria-hidden="true"></canvas>
                    </div>
                @endif
            </div>
            <div class="flex flex-wrap gap-x-6 gap-y-2 mb-4 text-sm">
                @foreach(['ready_stock'=>'Ready Stock', 'custom'=>'Custom'] as $type => $label)
                    <span class="flex items-center gap-2"><span @class(['size-2.5 rounded-sm', 'bg-brand' => $loop->first, 'bg-accent' => $loop->last])></span>
                        {{ $label }} · {{ $komposisiPenjualan[$type] }} pesanan
                    </span>
                @endforeach
            </div>
            <a class="detail-link text-sm inline-block mt-3" href="{{ route('laporan.penjualan', ['dari'=>today()->startOfMonth()->toDateString(),'sampai'=>today()->toDateString()]) }}">Buka laporan penjualan</a>
        </x-ui.card>
    </div>



    <x-ui.card title="Pekerjaan yang masih berjalan" :padding="false">
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 divide-y lg:divide-y-0 lg:divide-x divide-line">
            <a class="work-link" href="{{ route('penjualan.index') }}">
                <span><strong>{{ $penjualanBelumTerpenuhi }} pesanan terbuka</strong><small>Semua periode, di luar draf</small></span>
                <i data-lucide="chevron-right" class="size-4"></i>
            </a>
            <a class="work-link" href="{{ route('produksi.spk.index') }}">
                <span><strong>{{ $spkAktif }} SPK aktif</strong><small>Belum diserahkan ke gudang</small></span>
                <i data-lucide="chevron-right" class="size-4"></i>
            </a>
            <a class="work-link" href="{{ route('gudang.po.index') }}">
                <span><strong>{{ $poTerbuka }} pesanan pemasok terbuka</strong><small>Termasuk klaim yang belum selesai</small></span>
                <i data-lucide="chevron-right" class="size-4"></i>
            </a>
        </div>
        <details class="border-t border-line px-5 py-4 text-sm">
            <summary class="font-semibold text-brand">Rincian mutu dan pengadaan</summary>
            <p class="mt-4 mb-2">
                @if($qcAgg->total_diperiksa)
                    Bulan ini {{ $qcAgg->total_gagal }} dari {{ $qcAgg->total_diperiksa }} pemeriksaan unit gagal ({{ number_format($tingkatGagalQc, 1, ',', '.') }}%). Hitungan mencakup pemeriksaan ulang.
                @else
                    Belum ada pemeriksaan bulan ini.
                @endif
                {{ $rusakPermanenTotal }} pcs ditetapkan rusak permanen bulan ini.
                <a class="detail-link" href="{{ route('laporan.produksi') }}">Laporan produksi dan QC</a>
            </p>
            <a class="detail-link" href="{{ route('gudang.pr.index') }}">{{ $prTerbuka }} permintaan pembelian menunggu persetujuan</a>
        </details>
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
                        cutout: '72%',
                        animation: false,
                        plugins: {
                            legend: { display: false },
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
