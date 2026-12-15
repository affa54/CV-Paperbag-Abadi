<?php

namespace App\Http\Controllers\Laporan;

use App\Enums\RoleCode;
use App\Enums\StatusSpk;
use App\Http\Controllers\Controller;
use App\Models\DetailCacatQc;
use App\Models\MutasiStok;
use App\Models\Pelanggan;
use App\Models\PemeriksaanQc;
use App\Models\Penjualan;
use App\Models\Persediaan;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\Rework;
use App\Models\SpkProduksi;
use App\Support\SpreadsheetExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function penjualan(Request $request): View|Response|StreamedResponse
    {
        abort_unless(auth()->user()->hasRole(RoleCode::PIMPINAN, RoleCode::ASISTEN_PIMPINAN, RoleCode::ADMIN_PENJUALAN), 403);

        [$dari, $sampai] = $this->period($request);
        $jenis = (string) $request->string('jenis');
        $pelangganId = $request->integer('pelanggan_id');

        $query = Penjualan::query()
            ->with(['pelanggan', 'pembayaran'])
            ->when($dari !== '', fn ($q) => $q->whereDate('tanggal_transaksi', '>=', $dari))
            ->when($sampai !== '', fn ($q) => $q->whereDate('tanggal_transaksi', '<=', $sampai))
            ->when($jenis !== '', fn ($q) => $q->where('jenis_penjualan', $jenis))
            ->when($pelangganId > 0, fn ($q) => $q->where('pelanggan_id', $pelangganId))
            ->orderByDesc('tanggal_transaksi');

        $rows = $query->get();

        $confirmed = $rows->filter(fn ($row) => $row->canIssueReceipt());
        $total = $confirmed->sum('total_harga');
        $verified = $confirmed->sum(fn ($row) => $row->verifiedTotal());
        if ($request->filled('export')) {
            $list = $rows->map(fn ($row) => [
                $row->nomor_penjualan, $row->tanggal_transaksi->format('d/m/Y'), $row->pelanggan->nama,
                $row->jenis_penjualan === 'custom' ? 'Custom' : 'Ready Stock', $row->status->label(),
                (float) $row->total_harga, $row->verifiedTotal(),
            ])->all();
            $list[] = ['Total transaksi sah', '', '', '', '', $total, $verified];

            return $this->export($request, 'Penjualan', [
                'Penjualan' => [['Nomor', 'Tanggal', 'Pelanggan', 'Jenis', 'Status', 'Total (Rp)', 'Tervalidasi (Rp)'], $list],
            ]);
        }
        $pelangganList = Pelanggan::query()->orderBy('nama')->get();

        return view('laporan.penjualan', compact('total', 'verified', 'rows', 'pelangganList', 'dari', 'sampai', 'jenis', 'pelangganId'));
    }

    public function produksi(Request $request): View|Response|StreamedResponse
    {
        abort_unless(auth()->user()->hasRole(RoleCode::PIMPINAN, RoleCode::ASISTEN_PIMPINAN, RoleCode::KEPALA_PRODUKSI), 403);

        [$dari, $sampai] = $this->period($request);

        $request->validate([
            'jenis_spk' => ['nullable', 'in:custom,restock'],
            'status' => ['nullable', Rule::enum(StatusSpk::class)],
            'tenggat' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $spkRows = SpkProduksi::query()
            ->when($request->filled('jenis_spk'), fn ($q) => $q->where('jenis_spk', $request->input('jenis_spk')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('tenggat'), fn ($q) => $q->whereDate('tanggal_target_selesai', '<=', $request->input('tenggat')))
            ->with(['serahTerimaProduksi.detailSerahTerima'])
            ->when($dari !== '', fn ($q) => $q->whereDate('created_at', '>=', $dari))
            ->when($sampai !== '', fn ($q) => $q->whereDate('created_at', '<=', $sampai))
            ->orderByDesc('created_at')
            ->get();

        $qcTahap = PemeriksaanQc::query()
            ->join('pengajuan_qc as pengajuan', 'pengajuan.id', '=', 'pemeriksaan_qc.pengajuan_qc_id')
            ->join('spk_tahap as tahap', 'tahap.id', '=', 'pengajuan.spk_tahap_id')
            ->whereIn('pengajuan.spk_produksi_id', $spkRows->modelKeys())
            ->selectRaw('tahap.nama_tahap_snapshot as nama, COUNT(*) as sesi, SUM(qty_diperiksa) as diperiksa, SUM(qty_lolos) as lolos, SUM(qty_gagal) as gagal')
            ->groupBy('tahap.nama_tahap_snapshot')
            ->orderByRaw('MIN(tahap.urutan)')
            ->get();

        $ringkasan = [
            'spk_custom' => $spkRows->where('jenis_spk', 'custom')->count(),
            'spk_restock' => $spkRows->where('jenis_spk', 'restock')->count(),
            'total_rework' => Rework::whereHas('spkTahap', fn ($q) => $q->whereIn('spk_produksi_id', $spkRows->modelKeys()))->count(),
            'total_rusak_permanen' => $spkRows->sum('jumlah_rusak_permanen'),
            'sesi_pemeriksaan' => (int) $qcTahap->sum('sesi'),
            'hasil_akhir_baik' => $spkRows->sum('jumlah_selesai_baik'),
            'qc_diperiksa' => (int) $qcTahap->sum('diperiksa'),
            'qc_gagal' => (int) $qcTahap->sum('gagal'),
        ];

        $cacatRingkasan = DetailCacatQc::query()
            ->whereHas('pemeriksaanQc.pengajuanQc', fn ($q) => $q->whereIn('spk_produksi_id', $spkRows->modelKeys()))
            ->with('kategoriCacat')
            ->selectRaw('kategori_cacat_id, SUM(qty_cacat) as total_cacat')
            ->groupBy('kategori_cacat_id')
            ->get();

        if ($request->filled('export')) {
            return $this->export($request, 'Produksi', [
                'Produksi' => [
                    ['Nomor SPK', 'Jenis', 'Produk', 'Target', 'Hasil Baik', 'Rusak Permanen', 'Diterima Gudang', 'Tenggat', 'Status'],
                    $spkRows->map(fn ($s) => [
                        $s->nomor_spk, strtoupper($s->jenis_spk), $s->nama_produk_snapshot, $s->jumlah_target,
                        $s->jumlah_selesai_baik, $s->jumlah_rusak_permanen,
                        $s->serahTerimaProduksi->sum(fn ($st) => $st->detailSerahTerima->sum('qty_diterima')),
                        $s->tanggal_target_selesai?->format('d/m/Y'), $s->status->label(),
                    ])->all(),
                ],
                'QC untuk SPK terpilih' => [['Indikator', 'Jumlah'], collect($ringkasan)->merge($qcTahap->flatMap(fn ($row) => [
                    $row->nama.' · lolos' => (int) $row->lolos,
                    $row->nama.' · gagal' => (int) $row->gagal,
                ]))->map(fn ($value, $key) => [str_replace('_', ' ', $key), $value])->values()->all()],
                'Cacat' => [['Kategori', 'Unit gagal'], $cacatRingkasan->map(fn ($row) => [$row->kategoriCacat->nama, (int) $row->total_cacat])->all()],
            ]);
        }

        return view('laporan.produksi', compact('spkRows', 'qcTahap', 'ringkasan', 'cacatRingkasan', 'dari', 'sampai'));
    }

    public function gudang(Request $request): View|Response|StreamedResponse
    {
        abort_unless(auth()->user()->hasRole(RoleCode::PIMPINAN, RoleCode::ASISTEN_PIMPINAN, RoleCode::KEPALA_GUDANG), 403);

        [$dari, $sampai] = $this->period($request);

        $request->validate(['jenis_item' => ['nullable', 'in:custom,ready_stock,bahan_baku']]);
        $jenis = $request->input('jenis_item');
        $persediaan = Persediaan::query()
            ->when($jenis, fn ($q) => $q->whereHas('itemPersediaan', fn ($item) => $item->where('jenis_item', $jenis)))
            ->with(['itemPersediaan.bahanBaku', 'itemPersediaan.produk', 'itemPersediaan.satuan', 'itemPersediaan.detailPenjualan.penjualan', 'lokasiPenyimpanan'])
            ->get();

        $mutasi = MutasiStok::query()
            ->when($jenis, fn ($q) => $q->whereHas('itemPersediaan', fn ($item) => $item->where('jenis_item', $jenis)))
            ->with(['itemPersediaan.bahanBaku', 'itemPersediaan.produk', 'itemPersediaan.detailPenjualan.penjualan', 'pengguna'])
            ->when($dari !== '', fn ($q) => $q->whereDate('created_at', '>=', $dari))
            ->when($sampai !== '', fn ($q) => $q->whereDate('created_at', '<=', $sampai))
            ->orderByDesc('id')

            ->get();

        $prCount = PurchaseRequisition::query()
            ->when($dari, fn ($q) => $q->whereDate('tanggal_pr', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('tanggal_pr', '<=', $sampai))->count();
        $poList = PurchaseOrder::with('supplier')
            ->when($dari, fn ($q) => $q->whereDate('tanggal_po', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('tanggal_po', '<=', $sampai))->latest()->get();
        if ($request->filled('export')) {
            return $this->export($request, 'Gudang', [
                'Persediaan saat ini' => [
                    ['Kode', 'Nama', 'Jenis', 'Lokasi', 'Fisik', 'Layak', 'Teralokasi', 'Tersedia', 'Karantina', 'Satuan'],
                    $persediaan->map(fn ($p) => [
                        $p->itemPersediaan->kode_item, $p->itemPersediaan->namaTampil(), $p->itemPersediaan->jenis_item,
                        $p->lokasiPenyimpanan->nama, (float) $p->stok_fisik, (float) $p->stok_layak, (float) $p->stok_teralokasi,
                        $p->stok_tersedia, (float) $p->stok_karantina, $p->itemPersediaan->satuan?->kode,
                    ])->all(),
                ],
                'Mutasi' => [
                    ['Tanggal', 'Dokumen', 'Item', 'Jenis', 'Jumlah', 'Pengguna'],
                    $mutasi->map(fn ($m) => [
                        $m->created_at->format('d/m/Y H:i'), $m->nomor_dokumen_sumber, $m->itemPersediaan->namaTampil(),
                        $m->jenis_mutasi->label(), (float) $m->kuantitas, $m->pengguna?->name,
                    ])->all(),
                ],
                'Pengadaan' => [
                    ['Nomor PO', 'Tanggal', 'Pemasok', 'Status', 'Total (Rp)'],
                    $poList->map(fn ($po) => [
                        $po->nomor_po, $po->tanggal_po->format('d/m/Y'), $po->supplier->nama, $po->status->label(), (float) $po->total_nilai,
                    ])->push(['PR '.$prCount.' · PO '.$poList->count(), '', '', '', $poList->sum('total_nilai')])->all(),
                ],
            ]);
        }

        return view('laporan.gudang', compact('persediaan', 'mutasi', 'prCount', 'poList', 'dari', 'sampai'));
    }

    private function period(Request $request): array
    {
        $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', ...($request->filled('dari') ? ['after_or_equal:dari'] : [])],
            'jenis' => 'nullable|in:custom,ready_stock',
            'pelanggan_id' => 'nullable|integer|exists:pelanggan,id',
            'export' => 'nullable|in:pdf,excel',
        ]);

        return [(string) $request->string('dari'), (string) $request->string('sampai')];
    }

    private function export(Request $request, string $name, array $sections): Response|StreamedResponse
    {
        $period = ($request->input('dari') ?: 'Awal').' – '.($request->input('sampai') ?: 'Sekarang');
        if ($request->input('export') === 'excel') {
            return SpreadsheetExporter::download('Laporan-'.$name.'.xlsx', $period, $sections);
        }

        return Pdf::loadView('pdf.laporan', [
            'judul' => 'CV Paperbag Abadi · Laporan '.$name, 'period' => $period, 'sections' => $sections,
        ])->setPaper('a4', 'landscape')->download('Laporan-'.$name.'.pdf');
    }
}
