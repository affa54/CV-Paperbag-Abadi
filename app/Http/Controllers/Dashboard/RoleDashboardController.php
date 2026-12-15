<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\StatusPengadaan;
use App\Enums\StatusPenjualan;
use App\Enums\StatusQc;
use App\Enums\StatusSpk;
use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\Pelanggan;
use App\Models\PembatalanPenjualan;
use App\Models\Pembayaran;
use App\Models\PemeriksaanQc;
use App\Models\PenerimaanSupplier;
use App\Models\PengajuanQc;
use App\Models\PengembalianBahan;
use App\Models\Pengiriman;
use App\Models\Penjualan;
use App\Models\PenugasanOperator;
use App\Models\PenyiapanBarang;
use App\Models\PermintaanBahan;
use App\Models\PermintaanProduksi;
use App\Models\Produk;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\Rework;
use App\Models\RusakPermanen;
use App\Models\SerahTerimaProduksi;
use App\Models\SpkProduksi;
use App\Models\StockOpname;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RoleDashboardController extends Controller
{
    public function pimpinan(): View
    {
        $bulanIni = now()->startOfMonth();

        $monthly = Penjualan::query()->whereNotNull('disahkan_at')
            ->whereNotIn('status',[StatusPenjualan::DIBATALKAN,StatusPenjualan::MENUNGGU_PEMBATALAN])
            ->whereBetween('tanggal_transaksi', [$bulanIni->toDateString(),today()->toDateString()]);
        $totalPenjualanBulanIni = (float) (clone $monthly)->sum('total_harga');
        $pembayaranSah = Pembayaran::where('status_verifikasi','tervalidasi')
            ->whereIn('penjualan_id', (clone $monthly)->select('id'))->sum('nominal');
        $komposisiPenjualan = [
            'ready_stock' => (clone $monthly)->where('jenis_penjualan','ready_stock')->count(),
            'custom' => (clone $monthly)->where('jenis_penjualan','custom')->count(),
        ];

        $penjualanBelumTerpenuhi = Penjualan::query()
            ->whereNotIn('status', [StatusPenjualan::DRAF->value, StatusPenjualan::SELESAI->value, StatusPenjualan::DIBATALKAN->value])
            ->count();

        $spkAktif = SpkProduksi::query()
            ->whereNotIn('status', [StatusSpk::DRAF->value, StatusSpk::DITUTUP->value])
            ->count();

        $spkLewatTenggat = SpkProduksi::query()
            ->whereNotIn('status', [StatusSpk::DISERAHKAN->value, StatusSpk::DITUTUP->value])
            ->whereDate('tanggal_target_selesai', '<', now()->toDateString())
            ->count();

        $qcAgg = PemeriksaanQc::query()
            ->whereBetween('waktu_selesai',[$bulanIni,now()])
            ->selectRaw('COALESCE(SUM(qty_diperiksa), 0) as total_diperiksa, COALESCE(SUM(qty_gagal), 0) as total_gagal')
            ->first();

        $tingkatGagalQc = ($qcAgg && $qcAgg->total_diperiksa > 0)
            ? round(($qcAgg->total_gagal / $qcAgg->total_diperiksa) * 100, 1)
            : 0.0;

        $rusakPermanenTotal = (int) RusakPermanen::query()
            ->whereBetween('diputuskan_at',[$bulanIni,now()])
            ->where('status', 'disetujui')
            ->sum('qty_rusak');

        $bahanMenipis = BahanBaku::query()
            ->leftJoin('item_persediaan', 'item_persediaan.bahan_baku_id', '=', 'bahan_baku.id')
            ->leftJoin('persediaan', 'persediaan.item_persediaan_id', '=', 'item_persediaan.id')
            ->where('bahan_baku.is_active', true)
            ->groupBy('bahan_baku.id', 'bahan_baku.kode_bahan', 'bahan_baku.nama', 'bahan_baku.stok_minimum')
            ->select([
                'bahan_baku.id',
                'bahan_baku.kode_bahan',
                'bahan_baku.nama',
                'bahan_baku.stok_minimum',
                DB::raw('COALESCE(SUM(persediaan.stok_layak - persediaan.stok_teralokasi), 0) as stok_tersedia'),
            ])
            ->havingRaw('COALESCE(SUM(persediaan.stok_layak - persediaan.stok_teralokasi), 0) < bahan_baku.stok_minimum')
            ->get();

        $prTerbuka = PurchaseRequisition::query()
            ->whereIn('status', [StatusPengadaan::MENUNGGU_PERSETUJUAN->value, StatusPengadaan::DISETUJUI_SEBAGIAN->value, StatusPengadaan::DISETUJUI->value])
            ->count();

        $poTerbuka = PurchaseOrder::query()
            ->whereIn('status', [StatusPengadaan::DITERBITKAN->value, StatusPengadaan::DITERIMA_SEBAGIAN->value, StatusPengadaan::MENUNGGU_KLAIM->value])
            ->count();

        $kendalaOperasional = [
            'spk_lewat_tenggat' => $spkLewatTenggat,
            'bahan_menipis' => $bahanMenipis->count(),
            'rusak_permanen_menunggu' => RusakPermanen::query()->where('status', 'menunggu_keputusan')->count(),
            'pembatalan_menunggu' => PembatalanPenjualan::query()->where('status', 'menunggu_konfirmasi')->count(),
        ];

        return view('dashboards.pimpinan', compact(
            'totalPenjualanBulanIni',
            'pembayaranSah',
            'komposisiPenjualan',
            'penjualanBelumTerpenuhi',
            'spkAktif',
            'spkLewatTenggat',
            'tingkatGagalQc',
            'rusakPermanenTotal',
            'bahanMenipis',
            'prTerbuka',
            'poTerbuka',
            'kendalaOperasional',
        ));
    }

    public function asistenPimpinan(): View
    {
        $prMenunggu = PurchaseRequisition::query()
            ->with(['pembuat', 'detailPr.bahanBaku'])
            ->where('status', StatusPengadaan::MENUNGGU_PERSETUJUAN->value)
            ->orderBy('tanggal_dibutuhkan')
            ->limit(8)
            ->get();

        $opnameMenunggu = StockOpname::query()
            ->with(['pembuat', 'lokasiPenyimpanan'])
            ->where('status', StatusPengadaan::MENUNGGU_PERSETUJUAN->value)
            ->orderByDesc('tanggal_opname')
            ->limit(8)
            ->get();

        $pembayaranMenunggu = Pembayaran::query()
            ->with(['penjualan.pelanggan', 'pencatat'])
            ->where('status_verifikasi', 'menunggu_verifikasi')
            ->orderByDesc('tanggal_bayar')
            ->limit(8)
            ->get();

        $stats = [
            'pr_menunggu' => PurchaseRequisition::query()->where('status', StatusPengadaan::MENUNGGU_PERSETUJUAN->value)->count(),
            'opname_menunggu' => StockOpname::query()->where('status', StatusPengadaan::MENUNGGU_PERSETUJUAN->value)->count(),
            'pembayaran_menunggu' => Pembayaran::query()->where('status_verifikasi', 'menunggu_verifikasi')->count(),
            'produk_aktif' => Produk::query()->where('is_active', true)->count(),
        ];

        return view('dashboards.asisten_pimpinan', compact('prMenunggu', 'opnameMenunggu', 'pembayaranMenunggu', 'stats'));
    }

    public function penjualan(): View
    {
        $stats = [
            'draf' => Penjualan::query()->where('status', StatusPenjualan::DRAF->value)->count(),
            'menunggu_persetujuan' => Penjualan::query()->where('status', StatusPenjualan::MENUNGGU_PERSETUJUAN_PELANGGAN->value)->count(),
            'dalam_proses' => Penjualan::query()->whereIn('status', [
                StatusPenjualan::DISAHKAN->value,
                StatusPenjualan::DIPROSES_GUDANG->value,
                StatusPenjualan::DALAM_PRODUKSI->value,
            ])->count(),
            'siap_atau_dikirim' => Pengiriman::query()->whereIn('status', ['siap_diambil', 'dalam_pengiriman'])->count(),
            'total_pelanggan' => Pelanggan::query()->where('is_active', true)->count(),
        ];

        $transaksiTerbaru = Penjualan::query()
            ->with(['pelanggan', 'pengiriman'])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('dashboards.penjualan', compact('stats', 'transaksiTerbaru'));
    }

    public function kepalaProduksi(): View
    {
        $stats = [
            'permintaan_custom' => PermintaanProduksi::query()->where('status', 'menunggu_validasi')->count(),
            'spk_aktif' => SpkProduksi::query()->whereNotIn('status', [StatusSpk::DRAF->value, StatusSpk::DITUTUP->value])->count(),
            'spk_lewat_tenggat' => SpkProduksi::query()
                ->whereNotIn('status', [StatusSpk::DISERAHKAN->value, StatusSpk::DITUTUP->value])
                ->whereDate('tanggal_target_selesai', '<', now()->toDateString())
                ->count(),
            'rusak_permanen_menunggu' => RusakPermanen::query()->where('status', 'menunggu_keputusan')->count(),
        ];

        $permintaanCustom = PermintaanProduksi::query()
            ->with(['detailPenjualan.penjualan.pelanggan', 'revisiCustom'])
            ->where('status', 'menunggu_validasi')
            ->orderBy('target_selesai')
            ->limit(8)
            ->get();

        $spkAktifList = SpkProduksi::query()
            ->with(['produk', 'permintaanProduksi'])
            ->whereNotIn('status', [StatusSpk::DITUTUP->value])
            ->orderBy('tanggal_target_selesai')
            ->limit(8)
            ->get();

        return view('dashboards.kepala_produksi', compact('stats', 'permintaanCustom', 'spkAktifList'));
    }

    public function operatorProduksi(Request $request): View
    {
        $userId = $request->user()->id;

        $pekerjaanSaya = PenugasanOperator::query()
            ->with(['spkTahap.spkProduksi'])
            ->where('operator_id', $userId)
            ->whereHas('spkTahap.spkProduksi', fn ($q) => $q->whereNotIn('status',['ditutup','diserahkan']))
            ->whereIn('status', ['ditugaskan', 'berjalan'])
            ->orderByDesc('ditugaskan_at')
            ->get();

        $reworkSaya = Rework::query()
            ->with(['spkTahap.spkProduksi', 'pemeriksaanQc'])
            ->where('ditugaskan_ke', $userId)
            ->whereIn('status', ['menunggu_perbaikan', 'sedang_diperbaiki'])
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        $stats = [
            'tugas_aktif' => $pekerjaanSaya->count(),
            'rework_aktif' => $reworkSaya->count(),
            'qc_menunggu' => PengajuanQc::query()
                ->where('diajukan_oleh', $userId)
                ->where('status', StatusQc::MENUNGGU_QC->value)
                ->count(),
        ];

        return view('dashboards.operator_produksi', compact('pekerjaanSaya', 'reworkSaya', 'stats'));
    }

    public function stafQc(): View
    {
        $antreanQc = PengajuanQc::query()
            ->with(['spkProduksi', 'spkTahap', 'pengaju','pemeriksaanQc'])
            ->whereIn('status', [StatusQc::MENUNGGU_QC->value, StatusQc::SEDANG_DIPERIKSA->value])
            ->orderBy('waktu_pengajuan')
            ->limit(10)
            ->get();

        $stats = [
            'menunggu_qc' => PengajuanQc::query()->where('status', StatusQc::MENUNGGU_QC->value)->count(),
            'sedang_diperiksa' => PengajuanQc::query()->where('status', StatusQc::SEDANG_DIPERIKSA->value)->count(),
            'qc_ulang_menunggu' => PengajuanQc::query()
                ->where('jenis_pengajuan', 'ulang')
                ->where('status', StatusQc::MENUNGGU_QC->value)
                ->count(),
            'rusak_permanen_diajukan' => RusakPermanen::query()->where('status', 'menunggu_keputusan')->count(),
        ];

        return view('dashboards.staf_qc', compact('antreanQc', 'stats'));
    }

    public function kepalaGudang(): View
    {
        $bahanMenipis = BahanBaku::query()
            ->leftJoin('item_persediaan', 'item_persediaan.bahan_baku_id', '=', 'bahan_baku.id')
            ->leftJoin('persediaan', 'persediaan.item_persediaan_id', '=', 'item_persediaan.id')
            ->where('bahan_baku.is_active', true)
            ->groupBy('bahan_baku.id', 'bahan_baku.kode_bahan', 'bahan_baku.nama', 'bahan_baku.stok_minimum')
            ->select([
                'bahan_baku.id',
                'bahan_baku.kode_bahan',
                'bahan_baku.nama',
                'bahan_baku.stok_minimum',
                DB::raw('COALESCE(SUM(persediaan.stok_layak - persediaan.stok_teralokasi), 0) as stok_tersedia'),
            ])
            ->havingRaw('COALESCE(SUM(persediaan.stok_layak - persediaan.stok_teralokasi), 0) < bahan_baku.stok_minimum')
            ->limit(10)
            ->get();

        $stats = [
            'bahan_menipis' => $bahanMenipis->count(),
            'pr_draf' => PurchaseRequisition::query()->where('status', StatusPengadaan::DRAF->value)->count(),
            'po_terbuka' => PurchaseOrder::query()->whereIn('status', [StatusPengadaan::DITERBITKAN->value, StatusPengadaan::DITERIMA_SEBAGIAN->value])->count(),
            'pembatalan_menunggu' => PembatalanPenjualan::query()->where('perlu_konfirmasi_gudang', true)->where('status', 'menunggu_konfirmasi')->count(),
            'opname_draf' => StockOpname::query()->where('status', StatusPengadaan::DRAF->value)->count(),
        ];

        return view('dashboards.kepala_gudang', compact('bahanMenipis', 'stats'));
    }

    public function petugasGudang(): View
    {
        $stats = [
            'permintaan_bahan' => PermintaanBahan::query()->whereIn('status', ['menunggu_gudang', 'diserahkan_sebagian'])->count(),
            'pengembalian_bahan' => PengembalianBahan::query()->where('status', 'menunggu_konfirmasi')->count(),
            'serah_terima_produksi' => SerahTerimaProduksi::query()->where('status', 'menunggu_gudang')->count(),
            'penyiapan_barang' => PenyiapanBarang::query()->whereIn('status', ['menunggu_picking', 'picking', 'packing', 'siap_dikeluarkan'])->count(),
            'po_terbuka' => PurchaseOrder::query()->whereIn('status', [StatusPengadaan::DITERBITKAN->value, StatusPengadaan::DITERIMA_SEBAGIAN->value])->count(),
        ];

        $antreanPenyiapan = PenyiapanBarang::query()
            ->with(['penjualan.pelanggan'])
            ->whereIn('status', ['menunggu_picking', 'picking', 'packing', 'siap_dikeluarkan'])
            ->orderBy('created_at')
            ->limit(6)
            ->get();

        $antreanPermintaanBahan = PermintaanBahan::query()
            ->with(['spkProduksi'])
            ->whereIn('status', ['menunggu_gudang', 'diserahkan_sebagian'])
            ->orderBy('tanggal_dibutuhkan')
            ->limit(6)
            ->get();

        return view('dashboards.petugas_gudang', compact('stats', 'antreanPenyiapan', 'antreanPermintaanBahan'));
    }
}
