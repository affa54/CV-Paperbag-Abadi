<?php

namespace App\Http\Controllers\Produksi;

use App\Enums\RoleCode;
use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\Mesin;
use App\Models\PenugasanOperator;
use App\Models\PermintaanProduksi;
use App\Models\Produk;
use App\Models\ProgresProduksi;
use App\Models\Rework;
use App\Models\SpkProduksi;
use App\Models\SpkTahap;
use App\Models\TahapProduksi;
use App\Models\User;
use App\Services\BomService;
use App\Services\HandoverService;
use App\Services\QcService;
use App\Services\ReworkService;
use App\Services\SchedulingService;
use App\Services\SpkService;
use App\Services\StockService;
use App\Support\AuditLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Throwable;

class ProduksiController extends Controller
{
    public function permintaanIndex(): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::KEPALA_PRODUKSI, RoleCode::PIMPINAN), 403);

        $permintaan = PermintaanProduksi::query()
            ->with(['detailPenjualan.penjualan.pelanggan', 'revisiCustom.desainCustom', 'spkProduksi'])
            ->orderByDesc('created_at')
            ->paginate(12);

        $tahapMaster = TahapProduksi::query()->where('is_active', true)->orderBy('urutan_default')->get();

        return view('produksi.permintaan_index', compact('permintaan', 'tahapMaster'));
    }

    public function validatePermintaan(Request $request, PermintaanProduksi $permintaan, SpkService $spkService): RedirectResponse
    {
        $this->authorize('manage-spk');

        $validated = $request->validate([
            'decision' => ['required', 'in:disetujui,dikembalikan,ditolak'],
            'catatan_validasi' => ['nullable', 'string'],
        ]);

        try {
            $spkService->validatePermintaanCustom($permintaan, $validated['decision'], $validated['catatan_validasi'] ?? null, $request->user());
            return back()->with('status', "Permintaan {$permintaan->nomor_permintaan} telah {$validated['decision']}.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function storeSpkCustom(Request $request, PermintaanProduksi $permintaan, SpkService $spkService): RedirectResponse
    {
        $this->authorize('manage-spk');

        $validated = $request->validate([
            'prioritas' => ['required', 'in:rendah,normal,tinggi,mendesak'],
            'tanggal_target_selesai' => ['required', 'date'],
            'instruksi_kerja' => ['nullable', 'string'],
            'tahap_ids' => ['required', 'array', 'min:1'],
            'tahap_ids.*' => ['exists:tahap_produksi,id'],
        ]);

        try {
            $spk = $spkService->issueSpkCustom($permintaan, $validated, $validated['tahap_ids'], $request->user());
            return redirect()->route('produksi.spk.show', $spk)->with('status', "SPK Custom {$spk->nomor_spk} berhasil diterbitkan.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function spkIndex(Request $request): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::KEPALA_PRODUKSI, RoleCode::PIMPINAN), 403);

        $jenis = (string) $request->string('jenis');
        $status = (string) $request->string('status');

        $spkList = SpkProduksi::query()
            ->with(['produk', 'permintaanProduksi.detailPenjualan.penjualan.pelanggan'])
            ->when($jenis !== '', fn ($q) => $q->where('jenis_spk', $jenis))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        $produkList = Produk::query()->where('jenis_produk', 'ready_stock')->where('is_active', true)->orderBy('nama')->get();
        $tahapMaster = TahapProduksi::query()->where('is_active', true)->orderBy('urutan_default')->get();

        return view('produksi.spk_index', compact('spkList', 'produkList', 'tahapMaster', 'jenis', 'status'));
    }

    public function storeSpkRestock(Request $request, SpkService $spkService): RedirectResponse
    {
        $this->authorize('manage-spk');

        $validated = $request->validate([
            'produk_id' => ['required', 'exists:produk,id'],
            'jumlah_target' => ['required', 'integer', 'min:1'],
            'prioritas' => ['required', 'in:rendah,normal,tinggi,mendesak'],
            'tanggal_target_selesai' => ['required', 'date'],
            'instruksi_kerja' => ['nullable', 'string'],
            'tahap_ids' => ['required', 'array', 'min:1'],
            'tahap_ids.*' => ['exists:tahap_produksi,id'],
        ]);

        $produk = Produk::query()->findOrFail($validated['produk_id']);
        $spk = $spkService->issueSpkRestock($produk, $validated, $validated['tahap_ids'], $request->user());

        return redirect()->route('produksi.spk.show', $spk)->with('status', "SPK RESTOCK {$spk->nomor_spk} berhasil diterbitkan.");
    }

    public function spkShow(SpkProduksi $spk, StockService $stockService): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::KEPALA_PRODUKSI, RoleCode::PIMPINAN, RoleCode::OPERATOR_PRODUKSI, RoleCode::STAF_QC), 403);

        $spk->load([
            'produk',
            'permintaanProduksi.detailPenjualan.penjualan.pelanggan',
            'penerbit',
            'penutup',
            'tahapan.penugasanOperator.operator',
            'tahapan.pengajuanQc.pemeriksaanQc',
            'tahapan.alokasiMesin.mesin',
            'bomAktif.detailBom.bahanBaku.satuan',
            'permintaanBahan.detailPermintaan.bahanBaku.satuan',
            'hasilProduksi',
            'serahTerimaProduksi.detailSerahTerima',
            'pengembalianBahan.detailPengembalian.bahanBaku',
        ]);

        $bahanList = BahanBaku::query()->with('satuan')->where('is_active', true)->orderBy('nama')->get()
            ->map(function (BahanBaku $b) use ($stockService) {
                $b->setAttribute('stok_tersedia_live', $stockService->availableForBahan($b->id));
                return $b;
            });

        $operators = User::query()
            ->where('is_active', true)
            ->whereHas('role', fn ($q) => $q->where('kode', RoleCode::OPERATOR_PRODUKSI->value))
            ->orderBy('name')
            ->get();

        $mesinList = Mesin::query()->where('status', 'aktif')->orderBy('nama')->get();

        return view('produksi.spk_show', compact('spk', 'bahanList', 'operators', 'mesinList'));
    }

    public function spkPdf(SpkProduksi $spk): Response
    {
        abort_unless(auth()->user()->hasRole(RoleCode::KEPALA_PRODUKSI, RoleCode::PIMPINAN), 403);

        $spk->load(['tahapan', 'bomAktif.detailBom.bahanBaku.satuan', 'penerbit']);
        $pdf = Pdf::loadView('pdf.spk', compact('spk'));

        return $pdf->download("SPK-{$spk->nomor_spk}.pdf");
    }

    public function scheduleSpk(Request $request, SpkProduksi $spk, SchedulingService $schedulingService): RedirectResponse
    {
        $this->authorize('manage-spk');

        $validated = $request->validate([
            'rencana_mulai' => ['required', 'date'],
            'rencana_selesai' => ['required', 'date', 'after_or_equal:rencana_mulai'],
            'catatan' => ['nullable', 'string'],
            'tahap' => ['nullable', 'array'],
            'tahap.*.spk_tahap_id' => ['required_with:tahap', 'exists:spk_tahap,id'],
            'tahap.*.rencana_mulai' => ['required_with:tahap', 'date'],
            'tahap.*.rencana_selesai' => ['required_with:tahap', 'date'],
            'tahap.*.mesin_id' => ['nullable', 'exists:mesin,id'],
            'mesin_per_tahap' => ['nullable', 'array'],
        ]);

        try {
            $mulai = \Carbon\Carbon::parse($validated['rencana_mulai'])->startOfDay()->setHour(8);
            $selesai = \Carbon\Carbon::parse($validated['rencana_selesai'])->startOfDay()->setHour(17);
            if ($selesai->lessThanOrEqualTo($mulai)) {
                $selesai = $mulai->copy()->addHours(8);
            }

            $tahapInput = $validated['tahap'] ?? [];
            if (empty($tahapInput)) {
                $spk->load('tahapan');
                $count = max(1, $spk->tahapan->count());
                $totalMinutes = max(60, $mulai->diffInMinutes($selesai));
                $slice = (int) floor($totalMinutes / $count);
                $mesinMap = $validated['mesin_per_tahap'] ?? [];

                foreach ($spk->tahapan as $idx => $tahap) {
                    $tStart = $mulai->copy()->addMinutes($idx * $slice);
                    $tEnd = ($idx === $count - 1) ? $selesai->copy() : $mulai->copy()->addMinutes(($idx + 1) * $slice);
                    $tahapInput[] = [
                        'spk_tahap_id' => $tahap->id,
                        'rencana_mulai' => $tStart->toDateTimeString(),
                        'rencana_selesai' => $tEnd->toDateTimeString(),
                        'urutan_antrean' => $idx + 1,
                        'mesin_id' => ! empty($mesinMap[$tahap->id]) ? (int) $mesinMap[$tahap->id] : null,
                    ];
                }
            }

            $schedulingService->scheduleSpk($spk, [
                'rencana_mulai' => $mulai->toDateTimeString(),
                'rencana_selesai' => $selesai->toDateTimeString(),
                'catatan' => $validated['catatan'] ?? null,
            ], $tahapInput, $request->user());

            return back()->with('status', 'Jadwal produksi berhasil disimpan.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function saveBom(Request $request, SpkProduksi $spk, BomService $bomService): RedirectResponse
    {
        $this->authorize('manage-spk');

        $validated = $request->validate([
            'catatan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.bahan_baku_id' => ['required', 'exists:bahan_baku,id'],
            'items.*.kebutuhan_per_unit' => ['required', 'numeric', 'gt:0'],
            'items.*.toleransi_persen' => ['nullable', 'numeric', 'min:0', 'max:50'],
        ]);

        $bomService->saveBom($spk, $validated['items'], $validated['catatan'] ?? null, $request->user());

        return back()->with('status', 'BOM produksi berhasil ditetapkan (versi baru tersimpan).');
    }

    public function storePermintaanBahan(Request $request, SpkProduksi $spk, BomService $bomService): RedirectResponse
    {
        $this->authorize('manage-spk');

        $validated = $request->validate([
            'tanggal_dibutuhkan' => ['required', 'date'],
            'catatan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.bahan_baku_id' => ['required', 'exists:bahan_baku,id'],
            'items.*.detail_bom_id' => ['nullable', 'exists:detail_bom,id'],
            'items.*.qty_diminta' => ['required', 'numeric', 'gt:0'],
        ]);

        try {
            $permintaan = $bomService->createMaterialRequest(
                $spk,
                $validated['items'],
                $validated['tanggal_dibutuhkan'],
                $validated['catatan'] ?? null,
                $request->user()
            );
            return back()->with('status', "Permintaan bahan {$permintaan->nomor_permintaan} dikirim ke Gudang.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function assignOperators(Request $request, SpkTahap $tahap, SpkService $spkService): RedirectResponse
    {
        $this->authorize('manage-spk');

        $validated = $request->validate([
            'operator_ids' => ['required', 'array', 'min:1'],
            'operator_ids.*' => ['exists:users,id'],
            'catatan_tugas' => ['nullable', 'string'],
        ]);

        $spkService->assignOperators($tahap, $validated['operator_ids'], $validated['catatan_tugas'] ?? null, $request->user());

        return back()->with('status', "Operator berhasil ditugaskan ke tahap {$tahap->nama_tahap_snapshot}.");
    }

    public function closeSpk(Request $request, SpkProduksi $spk, SpkService $spkService): RedirectResponse
    {
        $this->authorize('manage-spk');

        try {
            $spkService->closeSpk($spk, $request->input('catatan_penutupan'), $request->user());
            return back()->with('status', "SPK {$spk->nomor_spk} berhasil ditutup.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function operatorTasks(Request $request): View
    {
        $this->authorize('execute-production-task');

        $userId = $request->user()->id;

        $penugasan = PenugasanOperator::query()
            ->with([
                'spkTahap.spkProduksi.permintaanBahan.penyerahanBahan.detailPenyerahan.persediaan.itemPersediaan.bahanBaku',
                'spkTahap.progresProduksi' => fn ($q) => $q->where('operator_id', $userId)->latest(),
                'spkTahap.pengajuanQc',
            ])
            ->where('operator_id', $userId)
            ->orderByDesc('ditugaskan_at')
            ->get();

        $reworkList = Rework::query()
            ->with(['spkTahap.spkProduksi', 'pemeriksaanQc'])
            ->where(fn ($q) => $q->where('ditugaskan_ke', $userId)->orWhereNull('ditugaskan_ke'))
            ->whereIn('status', ['menunggu_perbaikan', 'sedang_diperbaiki'])
            ->latest()
            ->get();

        return view('produksi.operator_tasks', compact('penugasan', 'reworkList'));
    }

    public function storeProgres(Request $request, SpkTahap $tahap): RedirectResponse
    {
        $this->authorize('execute-production-task');

        $assigned = PenugasanOperator::query()
            ->where('spk_tahap_id', $tahap->id)
            ->where('operator_id', $request->user()->id)
            ->exists();

        if (! $assigned) {
            abort(403, 'Anda hanya dapat memperbarui progres untuk pekerjaan yang ditugaskan kepada Anda.');
        }

        $validated = $request->validate([
            'waktu_mulai' => ['required', 'date'],
            'waktu_selesai' => ['nullable', 'date'],
            'qty_dikerjakan' => ['required', 'integer', 'min:1'],
            'qty_selesai' => ['required', 'integer', 'min:0', 'lte:qty_dikerjakan'],
            'hambatan' => ['nullable', 'string'],
            'catatan' => ['nullable', 'string'],
        ]);

        ProgresProduksi::create($validated + [
            'spk_tahap_id' => $tahap->id,
            'operator_id' => $request->user()->id,
        ]);

        PenugasanOperator::query()
            ->where('spk_tahap_id', $tahap->id)
            ->where('operator_id', $request->user()->id)
            ->update(['status' => 'berjalan']);

        if ($tahap->status === 'menunggu') {
            $tahap->update(['status' => 'berjalan']);
        }

        AuditLogger::record('catat_progres_produksi', $request->user(), $tahap->spkProduksi, $tahap->spkProduksi->nomor_spk);

        return back()->with('status', 'Progres pekerjaan berhasil dicatat.');
    }

    public function submitQc(Request $request, SpkTahap $tahap, QcService $qcService): RedirectResponse
    {
        $this->authorize('execute-production-task');

        $assigned = PenugasanOperator::query()
            ->where('spk_tahap_id', $tahap->id)
            ->where('operator_id', $request->user()->id)
            ->exists();

        if (! $assigned) {
            abort(403, 'Anda tidak ditugaskan pada tahapan ini.');
        }

        $validated = $request->validate([
            'qty_diajukan' => ['required', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string'],
        ]);

        try {
            $pengajuan = $qcService->submitForQc($tahap, (int) $validated['qty_diajukan'], $validated['catatan'] ?? null, $request->user());
            return back()->with('status', "Pengajuan QC {$pengajuan->nomor_pengajuan_qc} dikirim ke antrean Staf QC.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function submitRework(Request $request, Rework $rework, ReworkService $reworkService): RedirectResponse
    {
        $this->authorize('execute-production-task');

        $validated = $request->validate([
            'qty_diperbaiki' => ['required', 'integer', 'min:1'],
            'tindakan_perbaikan' => ['required', 'string'],
            'catatan' => ['nullable', 'string'],
        ]);

        try {
            $pengajuan = $reworkService->recordAndSubmitReQc($rework, $validated, $request->user());
            return back()->with('status', "Perbaikan dicatat dan diajukan QC Ulang ({$pengajuan->nomor_pengajuan_qc}).");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function submitHandover(Request $request, SpkProduksi $spk, HandoverService $handoverService): RedirectResponse
    {
        abort_unless($request->user()->hasRole(RoleCode::OPERATOR_PRODUKSI, RoleCode::KEPALA_PRODUKSI), 403);

        try {
            $serah = $handoverService->submitHandover($spk, $request->input('catatan'), $request->user());
            return back()->with('status', "Pengajuan serah terima {$serah->nomor_serah_terima} dikirim ke Gudang.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function storePengembalianBahan(Request $request, SpkProduksi $spk, HandoverService $handoverService): RedirectResponse
    {
        abort_unless($request->user()->hasRole(RoleCode::OPERATOR_PRODUKSI, RoleCode::KEPALA_PRODUKSI), 403);

        $validated = $request->validate([
            'catatan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.detail_penyerahan_bahan_id' => ['required', 'exists:detail_penyerahan_bahan,id'],
            'items.*.qty_diajukan' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $doc = $handoverService->requestMaterialReturn($spk, $validated['items'], $validated['catatan'] ?? null, $request->user());
            return back()->with('status', "Pengajuan pengembalian sisa bahan {$doc->nomor_pengembalian} dikirim ke Gudang.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
