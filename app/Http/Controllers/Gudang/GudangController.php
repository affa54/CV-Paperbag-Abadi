<?php

namespace App\Http\Controllers\Gudang;

use App\Enums\RoleCode;
use App\Http\Controllers\Controller;
use App\Models\ItemPersediaan;
use App\Models\LokasiPenyimpanan;
use App\Models\MutasiStok;
use App\Models\PembatalanPenjualan;
use App\Models\PengeluaranBarang;
use App\Models\PengembalianBahan;
use App\Models\PenyiapanBarang;
use App\Models\PermintaanBahan;
use App\Models\Persediaan;
use App\Models\SerahTerimaProduksi;
use App\Models\StockOpname;
use App\Services\SalesService;
use App\Services\WarehouseService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Throwable;

class GudangController extends Controller
{
    public function persediaanIndex(Request $request): View
    {
        abort_unless(auth()->user()->hasRole(
            RoleCode::PIMPINAN,
            RoleCode::ASISTEN_PIMPINAN,
            RoleCode::KEPALA_GUDANG,
            RoleCode::PETUGAS_GUDANG,
            RoleCode::KEPALA_PRODUKSI,
        ), 403);

        $jenis = (string) $request->string('jenis');
        $search = trim((string) $request->string('q'));

        $persediaan = Persediaan::query()
            ->with(['itemPersediaan.bahanBaku', 'itemPersediaan.produk', 'itemPersediaan.detailPenjualan.penjualan', 'itemPersediaan.satuan', 'lokasiPenyimpanan'])
            ->whereHas('itemPersediaan', function ($q) use ($jenis, $search) {
                $q->when($jenis !== '', fn ($sub) => $sub->where('jenis_item', $jenis))
                    ->when($search !== '', function ($sub) use ($search) {
                        $sub->where('kode_item', 'like', "%{$search}%")
                            ->orWhereHas('bahanBaku', fn ($b) => $b->where('nama', 'like', "%{$search}%"))
                            ->orWhereHas('produk', fn ($p) => $p->where('nama', 'like', "%{$search}%"));
                    });
            })
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('gudang.persediaan.index', compact('persediaan', 'jenis', 'search'));
    }

    public function kartuStok(Request $request, ItemPersediaan $item): View
    {
        abort_unless(auth()->user()->hasRole(
            RoleCode::PIMPINAN,
            RoleCode::ASISTEN_PIMPINAN,
            RoleCode::KEPALA_GUDANG,
            RoleCode::PETUGAS_GUDANG,
        ), 403);

        $item->load(['bahanBaku', 'produk', 'detailPenjualan.penjualan', 'satuan']);

        $mutasi = MutasiStok::query()
            ->with(['lokasiPenyimpanan', 'pengguna'])
            ->where('item_persediaan_id', $item->id)
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('dari')))
            ->when($request->filled('sampai'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('sampai')))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('gudang.persediaan.kartu_stok', compact('item', 'mutasi'));
    }

    public function penyerahanBahanIndex(): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::PETUGAS_GUDANG, RoleCode::KEPALA_GUDANG, RoleCode::PIMPINAN), 403);

        $permintaan = PermintaanBahan::query()
            ->with(['spkProduksi', 'detailPermintaan.bahanBaku.satuan', 'penyerahanBahan'])
            ->orderByRaw("CASE WHEN status IN ('menunggu_gudang', 'diserahkan_sebagian') THEN 0 ELSE 1 END")
            ->orderBy('tanggal_dibutuhkan')
            ->paginate(10);

        return view('gudang.penyerahan_bahan.index', compact('permintaan'));
    }

    public function storePenyerahanBahan(Request $request, PermintaanBahan $permintaan, WarehouseService $warehouseService): RedirectResponse
    {
        $this->authorize('execute-warehouse-operations');

        $validated = $request->validate([
            'diterima_oleh_nama' => ['required', 'string', 'max:120'],
            'catatan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.detail_permintaan_bahan_id' => ['required', 'exists:detail_permintaan_bahan,id'],
            'items.*.qty_diserahkan' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $doc = $warehouseService->issueMaterials(
                $permintaan,
                $validated['items'],
                $validated['diterima_oleh_nama'],
                $validated['catatan'] ?? null,
                $request->user()
            );

            return back()->with('status', "Penyerahan bahan {$doc->nomor_penyerahan} berhasil dikonfirmasi.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function pengembalianBahanIndex(): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::PETUGAS_GUDANG, RoleCode::KEPALA_GUDANG, RoleCode::PIMPINAN), 403);

        $pengembalian = PengembalianBahan::query()
            ->with(['spkProduksi', 'detailPengembalian.bahanBaku.satuan', 'pengaju'])
            ->latest()
            ->paginate(10);

        $lokasiBahan = LokasiPenyimpanan::query()->where('zona', 'bahan_baku')->where('is_active', true)->get();

        return view('gudang.pengembalian_bahan.index', compact('pengembalian', 'lokasiBahan'));
    }

    public function confirmPengembalianBahan(Request $request, PengembalianBahan $pengembalian, WarehouseService $warehouseService): RedirectResponse
    {
        $this->authorize('execute-warehouse-operations');

        $validated = $request->validate([
            'catatan_gudang' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.detail_pengembalian_bahan_id' => ['required', 'exists:detail_pengembalian_bahan,id'],
            'items.*.qty_layak' => ['required', 'numeric', 'min:0'],
            'items.*.qty_rusak' => ['required', 'numeric', 'min:0'],
            'items.*.lokasi_penyimpanan_id' => ['nullable', 'exists:lokasi_penyimpanan,id'],
        ]);

        try {
            $warehouseService->confirmMaterialReturn($pengembalian, $validated['items'], $validated['catatan_gudang'] ?? null, $request->user());
            return back()->with('status', "Pengembalian bahan {$pengembalian->nomor_pengembalian} berhasil dikonfirmasi.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function penerimaanHasilIndex(): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::PETUGAS_GUDANG, RoleCode::KEPALA_GUDANG, RoleCode::PIMPINAN), 403);

        $serahTerima = SerahTerimaProduksi::query()
            ->with(['spkProduksi.produk', 'detailSerahTerima.hasilProduksi', 'pengaju'])
            ->latest()
            ->paginate(10);

        $lokasiJadi = LokasiPenyimpanan::query()->where('zona', 'barang_jadi')->where('is_active', true)->get();

        return view('gudang.penerimaan_hasil.index', compact('serahTerima', 'lokasiJadi'));
    }

    public function confirmPenerimaanHasil(Request $request, SerahTerimaProduksi $serahTerima, WarehouseService $warehouseService): RedirectResponse
    {
        $this->authorize('execute-warehouse-operations');

        $validated = $request->validate([
            'catatan_gudang' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.detail_serah_terima_id' => ['required', 'exists:detail_serah_terima_produksi,id'],
            'items.*.qty_diterima' => ['required', 'integer', 'min:0'],
            'items.*.lokasi_penyimpanan_id' => ['nullable', 'exists:lokasi_penyimpanan,id'],
        ]);

        try {
            $warehouseService->confirmProductionHandover($serahTerima, $validated['items'], $validated['catatan_gudang'] ?? null, $request->user());
            return back()->with('status', "Penerimaan hasil {$serahTerima->nomor_serah_terima} berhasil dikonfirmasi.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function penyiapanIndex(): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::PETUGAS_GUDANG, RoleCode::KEPALA_GUDANG, RoleCode::PIMPINAN), 403);

        $penyiapanList = PenyiapanBarang::query()
            ->with(['penjualan.pelanggan', 'detailPenyiapan.persediaan.lokasiPenyimpanan', 'detailPenyiapan.detailPenjualan', 'pengeluaranBarang'])
            ->orderByRaw("CASE WHEN status IN ('menunggu_picking', 'picking', 'packing', 'siap_dikeluarkan') THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(10);

        return view('gudang.penyiapan.index', compact('penyiapanList'));
    }

    public function updatePickingPacking(Request $request, PenyiapanBarang $penyiapan, WarehouseService $warehouseService): RedirectResponse
    {
        $this->authorize('execute-warehouse-operations');

        $validated = $request->validate([
            'catatan_kemasan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.detail_penyiapan_id' => ['required', 'exists:detail_penyiapan,id'],
            'items.*.qty_diambil' => ['required', 'integer', 'min:0'],
            'items.*.qty_dikemas' => ['required', 'integer', 'min:0'],
        ]);

        try {
            $warehouseService->updatePickingPacking($penyiapan, $validated['items'], $validated['catatan_kemasan'] ?? null, $request->user());
            return back()->with('status', "Picking & packing {$penyiapan->nomor_penyiapan} diperbarui.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function confirmDispatch(Request $request, PenyiapanBarang $penyiapan, WarehouseService $warehouseService): RedirectResponse
    {
        $this->authorize('execute-warehouse-operations');

        $validated = $request->validate([
            'tanggal_keluar' => ['required', 'date'],
            'pihak_penerima_gudang' => ['required', 'string', 'max:120'],
            'supir_atau_kurir' => ['nullable', 'string', 'max:120'],
            'catatan' => ['nullable', 'string'],
        ]);

        try {
            $pengeluaran = $warehouseService->confirmDispatch($penyiapan, $validated, $request->user());
            return back()->with('status', "Pengeluaran barang dikonfirmasi. Surat Jalan {$pengeluaran->nomor_surat_jalan} diterbitkan.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function suratJalanPdf(PengeluaranBarang $pengeluaran): Response
    {
        abort_unless(auth()->user()->hasRole(
            RoleCode::PETUGAS_GUDANG,
            RoleCode::KEPALA_GUDANG,
            RoleCode::ADMIN_PENJUALAN,
            RoleCode::PIMPINAN,
        ), 403);

        $pengeluaran->load(['penjualan.pelanggan', 'penjualan.alamatPelanggan', 'detailPengeluaran.detailPenyiapan.detailPenjualan', 'konfirmator']);
        $pdf = Pdf::loadView('pdf.surat_jalan', compact('pengeluaran'));

        return $pdf->download("Surat-Jalan-{$pengeluaran->nomor_surat_jalan}.pdf");
    }

    public function opnameIndex(): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::KEPALA_GUDANG, RoleCode::ASISTEN_PIMPINAN, RoleCode::PIMPINAN), 403);

        $opnameList = StockOpname::query()
            ->with(['lokasiPenyimpanan', 'pembuat', 'penyetuju', 'detailOpname.persediaan.itemPersediaan.bahanBaku', 'detailOpname.persediaan.itemPersediaan.produk'])
            ->latest()
            ->paginate(10);

        $persediaanList = Persediaan::query()
            ->with(['itemPersediaan.bahanBaku', 'itemPersediaan.produk', 'lokasiPenyimpanan'])
            ->orderBy('id')
            ->limit(40)
            ->get();

        $lokasiList = LokasiPenyimpanan::query()->where('is_active', true)->orderBy('nama')->get();

        return view('gudang.opname.index', compact('opnameList', 'persediaanList', 'lokasiList'));
    }

    public function storeOpname(Request $request, WarehouseService $warehouseService): RedirectResponse
    {
        $this->authorize('manage-warehouse-procurement');

        $validated = $request->validate([
            'tanggal_opname' => ['required', 'date'],
            'lokasi_penyimpanan_id' => ['nullable', 'exists:lokasi_penyimpanan,id'],
            'catatan' => ['nullable', 'string'],
            'ajukan' => ['required', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.persediaan_id' => ['required', 'exists:persediaan,id'],
            'items.*.stok_fisik' => ['required', 'numeric', 'min:0'],
            'items.*.alasan' => ['nullable', 'string'],
        ]);

        try {
            $opname = $warehouseService->createStockOpname(
                $validated['items'],
                $validated['lokasi_penyimpanan_id'] ?? null,
                $validated['tanggal_opname'],
                $validated['catatan'] ?? null,
                (bool) $validated['ajukan'],
                $request->user()
            );

            return back()->with('status', "Stock opname {$opname->nomor_opname} berhasil dicatat.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function approveOpname(Request $request, StockOpname $opname, WarehouseService $warehouseService): RedirectResponse
    {
        $this->authorize('approve-stock-adjustment');

        $validated = $request->validate([
            'decision' => ['required', 'in:disetujui,ditolak'],
            'catatan_persetujuan' => ['nullable', 'string'],
        ]);

        try {
            $warehouseService->approveStockOpname($opname, $validated['decision'], $validated['catatan_persetujuan'] ?? null, $request->user());
            return back()->with('status', "Stock opname {$opname->nomor_opname} telah {$validated['decision']}.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function pembatalanIndex(): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::KEPALA_GUDANG, RoleCode::PIMPINAN), 403);

        $pembatalanList = PembatalanPenjualan::query()
            ->with(['penjualan.pelanggan', 'pengaju', 'konfirmator'])
            ->latest()
            ->paginate(10);

        return view('gudang.pembatalan.index', compact('pembatalanList'));
    }

    public function confirmPembatalan(Request $request, PembatalanPenjualan $pembatalan, SalesService $salesService): RedirectResponse
    {
        $this->authorize('manage-warehouse-procurement');

        $validated = $request->validate([
            'approve' => ['required', 'boolean'],
            'catatan_konfirmasi' => ['nullable', 'string'],
        ]);

        try {
            $salesService->confirmCancellation($pembatalan, (bool) $validated['approve'], $validated['catatan_konfirmasi'] ?? null, $request->user());
            return back()->with('status', "Konfirmasi pembatalan {$pembatalan->nomor_pembatalan} diproses.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
