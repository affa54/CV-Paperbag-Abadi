<?php

namespace App\Http\Controllers\Laporan;

use App\Enums\RoleCode;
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
use App\Models\RusakPermanen;
use App\Models\SpkProduksi;
use App\Support\SpreadsheetExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function penjualan(Request $request): View|Response|StreamedResponse
    {
        abort_unless(auth()->user()->hasRole(RoleCode::PIMPINAN, RoleCode::ASISTEN_PIMPINAN, RoleCode::ADMIN_PENJUALAN), 403);

        $dari = (string) $request->string('dari');
        $sampai = (string) $request->string('sampai');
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

        if ($request->string('export')->toString() === 'excel') {
            return SpreadsheetExporter::download(
                'Laporan-Penjualan.xlsx',
                'Laporan Penjualan',
                ['Nomor Penjualan', 'Tanggal', 'Pelanggan', 'Jenis', 'Status', 'Total Transaksi', 'Pembayaran Tervalidasi'],
                $rows->map(fn ($r) => [
                    $r->nomor_penjualan,
                    $r->tanggal_transaksi?->format('d/m/Y'),
                    $r->pelanggan?->nama,
                    $r->jenis_penjualan === 'custom' ? 'Custom' : 'Ready Stock',
                    $r->status->label(),
                    (float) $r->total_harga,
                    (float) $r->pembayaran->where('status_verifikasi', 'tervalidasi')->sum('nominal'),
                ])->all(),
            );
        }

        if ($request->string('export')->toString() === 'pdf') {
            $pdf = Pdf::loadView('pdf.laporan', [
                'judul' => 'Laporan Penjualan CV Paperbag Abadi',
                'headers' => ['Nomor', 'Tanggal', 'Pelanggan', 'Jenis', 'Status', 'Total', 'Tervalidasi'],
                'rows' => $rows->map(fn ($r) => [
                    $r->nomor_penjualan,
                    $r->tanggal_transaksi?->format('d/m/Y'),
                    $r->pelanggan?->nama,
                    $r->jenis_penjualan === 'custom' ? 'Custom' : 'Ready Stock',
                    $r->status->label(),
                    'Rp '.number_format((float) $r->total_harga, 0, ',', '.'),
                    'Rp '.number_format((float) $r->pembayaran->where('status_verifikasi', 'tervalidasi')->sum('nominal'), 0, ',', '.'),
                ])->all(),
            ]);

            return $pdf->download('Laporan-Penjualan.pdf');
        }

        $pelangganList = Pelanggan::query()->orderBy('nama')->get();

        return view('laporan.penjualan', compact('rows', 'pelangganList', 'dari', 'sampai', 'jenis', 'pelangganId'));
    }

    public function produksi(Request $request): View|Response|StreamedResponse
    {
        abort_unless(auth()->user()->hasRole(RoleCode::PIMPINAN, RoleCode::ASISTEN_PIMPINAN, RoleCode::KEPALA_PRODUKSI), 403);

        $dari = (string) $request->string('dari');
        $sampai = (string) $request->string('sampai');

        $spkRows = SpkProduksi::query()
            ->with(['serahTerimaProduksi.detailSerahTerima'])
            ->when($dari !== '', fn ($q) => $q->whereDate('created_at', '>=', $dari))
            ->when($sampai !== '', fn ($q) => $q->whereDate('created_at', '<=', $sampai))
            ->orderByDesc('created_at')
            ->get();

        $qcAgg = PemeriksaanQc::query()
            ->selectRaw('COALESCE(SUM(qty_diperiksa), 0) as diperiksa, COALESCE(SUM(qty_lolos), 0) as lolos, COALESCE(SUM(qty_gagal), 0) as gagal')
            ->first();

        $ringkasan = [
            'spk_custom' => $spkRows->where('jenis_spk', 'custom')->count(),
            'spk_restock' => $spkRows->where('jenis_spk', 'restock')->count(),
            'total_rework' => Rework::query()->count(),
            'total_rusak_permanen' => (int) RusakPermanen::query()->where('status', 'disetujui')->sum('qty_rusak'),
            'qc_diperiksa' => (int) ($qcAgg->diperiksa ?? 0),
            'qc_gagal' => (int) ($qcAgg->gagal ?? 0),
        ];

        $cacatRingkasan = DetailCacatQc::query()
            ->with('kategoriCacat')
            ->selectRaw('kategori_cacat_id, SUM(qty_cacat) as total_cacat')
            ->groupBy('kategori_cacat_id')
            ->get();

        if ($request->string('export')->toString() === 'excel') {
            return SpreadsheetExporter::download(
                'Laporan-Produksi.xlsx',
                'Laporan Produksi & QC',
                ['Nomor SPK', 'Jenis', 'Produk', 'Target', 'Hasil Baik', 'Rusak Permanen', 'Diterima Gudang', 'Tenggat', 'Status'],
                $spkRows->map(fn ($s) => [
                    $s->nomor_spk,
                    strtoupper($s->jenis_spk),
                    $s->nama_produk_snapshot,
                    $s->jumlah_target,
                    $s->jumlah_selesai_baik,
                    $s->jumlah_rusak_permanen,
                    $s->serahTerimaProduksi->sum(fn ($st) => $st->detailSerahTerima->sum('qty_diterima')),
                    $s->tanggal_target_selesai?->format('d/m/Y'),
                    $s->status->label(),
                ])->all(),
            );
        }

        if ($request->string('export')->toString() === 'pdf') {
            $pdf = Pdf::loadView('pdf.laporan', [
                'judul' => 'Laporan Produksi & QC CV Paperbag Abadi',
                'headers' => ['No. SPK', 'Jenis', 'Produk', 'Target', 'Baik', 'Rusak', 'Tenggat', 'Status'],
                'rows' => $spkRows->map(fn ($s) => [
                    $s->nomor_spk,
                    strtoupper($s->jenis_spk),
                    $s->nama_produk_snapshot,
                    $s->jumlah_target,
                    $s->jumlah_selesai_baik,
                    $s->jumlah_rusak_permanen,
                    $s->tanggal_target_selesai?->format('d/m/Y'),
                    $s->status->label(),
                ])->all(),
            ]);

            return $pdf->download('Laporan-Produksi.pdf');
        }

        return view('laporan.produksi', compact('spkRows', 'ringkasan', 'cacatRingkasan', 'dari', 'sampai'));
    }

    public function gudang(Request $request): View|Response|StreamedResponse
    {
        abort_unless(auth()->user()->hasRole(RoleCode::PIMPINAN, RoleCode::ASISTEN_PIMPINAN, RoleCode::KEPALA_GUDANG), 403);

        $dari = (string) $request->string('dari');
        $sampai = (string) $request->string('sampai');

        $persediaan = Persediaan::query()
            ->with(['itemPersediaan.bahanBaku', 'itemPersediaan.produk', 'itemPersediaan.satuan', 'lokasiPenyimpanan'])
            ->get();

        $mutasi = MutasiStok::query()
            ->with(['itemPersediaan.bahanBaku', 'itemPersediaan.produk', 'pengguna'])
            ->when($dari !== '', fn ($q) => $q->whereDate('created_at', '>=', $dari))
            ->when($sampai !== '', fn ($q) => $q->whereDate('created_at', '<=', $sampai))
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $prCount = PurchaseRequisition::query()->count();
        $poList = PurchaseOrder::query()->with('supplier')->latest()->limit(20)->get();

        if ($request->string('export')->toString() === 'excel') {
            return SpreadsheetExporter::download(
                'Laporan-Gudang-Persediaan.xlsx',
                'Laporan Persediaan & Mutasi Gudang',
                ['Kode Item', 'Nama Item', 'Jenis', 'Lokasi', 'Stok Fisik', 'Layak', 'Teralokasi', 'Tersedia', 'Karantina'],
                $persediaan->map(function ($p) {
                    $item = $p->itemPersediaan;
                    $nama = $item?->bahanBaku?->nama ?? $item?->produk?->nama ?? $item?->kode_item;
                    return [
                        $item?->kode_item,
                        $nama,
                        $item?->jenis_item,
                        $p->lokasiPenyimpanan?->nama,
                        (float) $p->stok_fisik,
                        (float) $p->stok_layak,
                        (float) $p->stok_teralokasi,
                        $p->stok_tersedia,
                        (float) $p->stok_karantina,
                    ];
                })->all(),
            );
        }

        if ($request->string('export')->toString() === 'pdf') {
            $pdf = Pdf::loadView('pdf.laporan', [
                'judul' => 'Laporan Persediaan Gudang CV Paperbag Abadi',
                'headers' => ['Kode', 'Nama Item', 'Lokasi', 'Fisik', 'Layak', 'Teralokasi', 'Tersedia', 'Karantina'],
                'rows' => $persediaan->map(function ($p) {
                    $item = $p->itemPersediaan;
                    $nama = $item?->bahanBaku?->nama ?? $item?->produk?->nama ?? $item?->kode_item;
                    return [
                        $item?->kode_item,
                        $nama,
                        $p->lokasiPenyimpanan?->nama,
                        number_format((float) $p->stok_fisik, 2, ',', '.'),
                        number_format((float) $p->stok_layak, 2, ',', '.'),
                        number_format((float) $p->stok_teralokasi, 2, ',', '.'),
                        number_format($p->stok_tersedia, 2, ',', '.'),
                        number_format((float) $p->stok_karantina, 2, ',', '.'),
                    ];
                })->all(),
            ]);

            return $pdf->download('Laporan-Gudang.pdf');
        }

        return view('laporan.gudang', compact('persediaan', 'mutasi', 'prCount', 'poList', 'dari', 'sampai'));
    }
}
