<?php

namespace App\Http\Controllers\Gudang;

use App\Enums\RoleCode;
use App\Enums\StatusPengadaan;
use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\DetailPo;
use App\Models\KlaimSupplier;
use App\Models\LokasiPenyimpanan;
use App\Models\Produk;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\SpkProduksi;
use App\Models\Supplier;
use App\Services\ProcurementService;
use App\Services\StockService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PengadaanController extends Controller
{
    public function rekomendasi(StockService $stockService, ProcurementService $procurement): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::KEPALA_GUDANG, RoleCode::KEPALA_PRODUKSI, RoleCode::ASISTEN_PIMPINAN, RoleCode::PIMPINAN), 403);

        $rekomendasiBahan = BahanBaku::query()
            ->with(['satuan'])
            ->where('is_active', true)
            ->orderBy('nama')
            ->get()
            ->map(function (BahanBaku $b) use ($stockService, $procurement) {
                $tersedia = $stockService->availableForBahan($b->id);
                $kebutuhanSpk = $procurement->outstandingMaterials($b);
                $openPo = DetailPo::where('bahan_baku_id', $b->id)->whereHas('purchaseOrder', fn ($q) => $q->whereIn('status', [
                    StatusPengadaan::DITERBITKAN, StatusPengadaan::DITERIMA_SEBAGIAN, StatusPengadaan::MENUNGGU_KLAIM,
                ]))->get()->sum(fn ($line) => max(0, $line->qty_dipesan - $line->qty_diterima_lolos));
                $b->setAttribute('po_terbuka', $openPo);
                $kekurangan = max(0, $b->stok_minimum + $kebutuhanSpk - $tersedia - $openPo);

                $b->setAttribute('stok_tersedia_live', $tersedia);
                $b->setAttribute('kebutuhan_spk_live', $kebutuhanSpk);
                $b->setAttribute('saran_beli', $kekurangan);

                return $b;
            })
            ->filter(fn (BahanBaku $b) => $b->stok_tersedia_live < (float) $b->stok_minimum || $b->saran_beli > 0)
            ->values();

        $inProgress = SpkProduksi::where('jenis_spk', 'restock')->whereNotIn('status', ['draf', 'diserahkan', 'ditutup'])
            ->with('serahTerimaProduksi.detailSerahTerima')->get()->groupBy('produk_id')
            ->map(fn ($orders) => $orders->sum(fn ($order) => max(0, $order->jumlah_target - $order->jumlah_rusak_permanen
                - $order->serahTerimaProduksi->flatMap->detailSerahTerima->sum('qty_diterima'))));
        $rekomendasiProduk = Produk::query()
            ->with('satuan')
            ->where('jenis_produk', 'ready_stock')
            ->where('is_active', true)
            ->get();
        $stockService->loadProductStock($rekomendasiProduk);
        $rekomendasiProduk = $rekomendasiProduk->map(function (Produk $p) use ($inProgress) {
            $remaining = $inProgress->get($p->id, 0);
            $p->setAttribute('dalam_produksi', $remaining);
            $p->setAttribute('saran_restock', max(0, $p->stok_minimum - $p->stok_tersedia_live - $remaining));

            return $p;
        })
            ->filter(fn (Produk $p) => $p->stok_tersedia_live < $p->stok_minimum)
            ->values();

        return view('gudang.pengadaan.rekomendasi', compact('rekomendasiBahan', 'rekomendasiProduk'));
    }

    public function prIndex(): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::KEPALA_GUDANG, RoleCode::ASISTEN_PIMPINAN, RoleCode::PIMPINAN), 403);

        $prList = PurchaseRequisition::query()
            ->with(['pembuat', 'penyetuju', 'detailPr.bahanBaku.satuan'])
            ->latest()
            ->paginate(12);

        $bahanList = BahanBaku::query()->with('satuan')->where('is_active', true)->orderBy('nama')->get();

        return view('gudang.pengadaan.pr_index', compact('prList', 'bahanList'));
    }

    public function storePr(Request $request, ProcurementService $procurementService): RedirectResponse
    {
        $this->authorize('manage-warehouse-procurement');

        $validated = $request->validate([
            'tanggal_dibutuhkan' => ['required', 'date'],
            'alasan' => ['required', 'string'],
            'ajukan' => ['required', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.bahan_baku_id' => ['required', 'exists:bahan_baku,id'],
            'items.*.qty_diminta' => ['required', 'numeric', 'gt:0'],
        ]);

        $pr = $procurementService->createPr($validated, $validated['items'], (bool) $validated['ajukan'], $request->user());

        return redirect()->route('gudang.pr.show', $pr)->with('status', "Purchase Requisition {$pr->nomor_pr} berhasil disimpan.");
    }

    public function submitPr(Request $request, PurchaseRequisition $pr, ProcurementService $procurement): RedirectResponse
    {
        $this->authorize('manage-warehouse-procurement');
        $procurement->submitPr($pr, $request->user());

        return back()->with('status', 'PR diajukan kepada Asisten Pimpinan.');
    }

    public function prShow(PurchaseRequisition $pr): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::KEPALA_GUDANG, RoleCode::ASISTEN_PIMPINAN, RoleCode::PIMPINAN), 403);

        $pr->load(['pembuat', 'penyetuju', 'detailPr.bahanBaku.satuan', 'detailPr.detailPo', 'purchaseOrders.supplier']);
        $suppliers = Supplier::query()->where('is_active', true)->orderBy('nama')->get();

        return view('gudang.pengadaan.pr_show', compact('pr', 'suppliers'));
    }

    public function decidePr(Request $request, PurchaseRequisition $pr, ProcurementService $procurementService): RedirectResponse
    {
        $this->authorize('approve-pr');

        $validated = $request->validate([
            'decision' => ['required', 'in:disetujui,ditolak'],
            'catatan_keputusan' => ['nullable', 'string'],
            'qty_disetujui' => ['nullable', 'array'],
            'qty_disetujui.*' => ['numeric', 'min:0'],
        ]);

        $procurementService->decidePr(
            $pr,
            $validated['qty_disetujui'] ?? [],
            $validated['decision'],
            $validated['catatan_keputusan'] ?? null,
            $request->user()
        );

        return back()->with('status', "Keputusan PR {$pr->nomor_pr} berhasil disimpan.");
    }

    public function poIndex(): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::KEPALA_GUDANG, RoleCode::PETUGAS_GUDANG, RoleCode::ASISTEN_PIMPINAN, RoleCode::PIMPINAN), 403);

        $poList = PurchaseOrder::query()
            ->with(['purchaseRequisition', 'supplier', 'penerimaanSupplier.penerima', 'detailPo.bahanBaku.satuan'])
            ->latest()
            ->paginate(12);

        return view('gudang.pengadaan.po_index', compact('poList'));
    }

    public function storePo(Request $request, PurchaseRequisition $pr, ProcurementService $procurementService): RedirectResponse
    {
        $this->authorize('manage-warehouse-procurement');

        $validated = $request->validate([
            'supplier_id' => ['required', 'exists:supplier,id'],
            'eta' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.detail_pr_id' => ['required', 'exists:detail_pr,id'],
            'items.*.qty_dipesan' => ['required', 'numeric', 'min:0'],
            'items.*.harga_satuan' => ['required', 'numeric', 'min:0'],
        ]);

        $po = $procurementService->createPo($pr, $validated, $validated['items'], $request->user());

        return redirect()->route('gudang.po.index')->with('status', "PO {$po->nomor_po} berhasil diterbitkan.");
    }

    public function poPdf(PurchaseOrder $po): Response
    {
        abort_unless(auth()->user()->hasRole(RoleCode::KEPALA_GUDANG, RoleCode::ASISTEN_PIMPINAN, RoleCode::PIMPINAN), 403);

        $po->load(['supplier', 'purchaseRequisition', 'detailPo.bahanBaku.satuan', 'pembuat']);
        $pdf = Pdf::loadView('pdf.purchase_order', compact('po'));

        return $pdf->download("PO-{$po->nomor_po}.pdf");
    }

    public function penerimaanSupplierIndex(): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::PETUGAS_GUDANG, RoleCode::KEPALA_GUDANG, RoleCode::PIMPINAN), 403);

        $poTerbuka = PurchaseOrder::query()
            ->with(['supplier', 'detailPo.bahanBaku.satuan', 'klaimSupplier', 'detailPo.detailPenerimaan.penerimaanSupplier'])
            ->whereIn('status', [StatusPengadaan::DITERBITKAN->value, StatusPengadaan::DITERIMA_SEBAGIAN->value, StatusPengadaan::MENUNGGU_KLAIM->value])
            ->latest()
            ->get();

        $lokasiBahan = LokasiPenyimpanan::query()->where('zona', 'bahan_baku')->where('is_active', true)->get();

        return view('gudang.pengadaan.penerimaan_supplier', compact('poTerbuka', 'lokasiBahan'));
    }

    public function storePenerimaanSupplier(Request $request, PurchaseOrder $po, ProcurementService $procurementService): RedirectResponse
    {
        $this->authorize('execute-warehouse-operations');

        $validated = $request->validate([
            'tanggal_terima' => ['required', 'date'],
            'nomor_surat_jalan_supplier' => ['nullable', 'string', 'max:80'],
            'klaim_supplier_id' => ['nullable', 'exists:klaim_supplier,id'],
            'catatan' => ['nullable', 'string'],
            'lanjutan_id' => ['nullable', 'integer'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.detail_po_id' => ['required', 'exists:detail_po,id'],
            'items.*.qty_datang' => ['required', 'numeric', 'min:0'],
            'items.*.qty_diperiksa' => ['required', 'numeric', 'min:0'],
            'items.*.qty_lolos' => ['required', 'numeric', 'min:0'],
            'items.*.qty_gagal' => ['required', 'numeric', 'min:0'],
            'items.*.lokasi_penyimpanan_id' => ['nullable', 'exists:lokasi_penyimpanan,id'],
            'items.*.catatan_qc' => ['nullable', 'string'],
            'items.*.bukti_file' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,pdf', 'extensions:png,jpg,jpeg,webp,pdf', 'max:4096'],
            'items.*.kondisi' => ['nullable', 'string', 'max:100'],
        ]);

        $doc = $procurementService->receiveFromSupplier($po, $validated, $validated['items'], $request->user());

        return back()->with('status', "Penerimaan & Inbound QC {$doc->nomor_penerimaan} tersimpan.");
    }

    public function klaimIndex(): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::PETUGAS_GUDANG, RoleCode::KEPALA_GUDANG, RoleCode::PIMPINAN), 403);

        $klaimList = KlaimSupplier::query()
            ->with(['penerimaanSupplier', 'purchaseOrder', 'supplier', 'bahanBaku.satuan', 'returSupplier', 'penggantianSupplier'])
            ->latest()
            ->paginate(12);

        return view('gudang.pengadaan.klaim_index', compact('klaimList'));
    }

    public function storeReturSupplier(Request $request, KlaimSupplier $klaim, ProcurementService $procurementService): RedirectResponse
    {
        $this->authorize('execute-warehouse-operations');

        $validated = $request->validate([
            'qty_retur' => ['required', 'numeric', 'gt:0'],
            'catatan' => ['nullable', 'string'],
        ]);

        $retur = $procurementService->confirmReturnToSupplier($klaim, (float) $validated['qty_retur'], $validated['catatan'] ?? null, $request->user());

        return back()->with('status', "Retur {$retur->nomor_retur} dikonfirmasi; stok karantina berkurang.");
    }
}
