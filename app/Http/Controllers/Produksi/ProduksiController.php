<?php

namespace App\Http\Controllers\Produksi;

use App\Enums\RoleCode;
use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\Mesin;
use App\Models\PenugasanOperator;
use App\Models\PermintaanProduksi;
use App\Models\Produk;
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
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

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

        $spkService->validatePermintaanCustom($permintaan, $validated['decision'], $validated['catatan_validasi'] ?? null, $request->user());

        return back()->with('status', "Permintaan {$permintaan->nomor_permintaan} telah {$validated['decision']}.");
    }

    private function routeRules(): array
    {
        return [
            'aksi' => ['sometimes', 'in:draf,terbit'],
            'rute' => ['sometimes', 'array'],
            'rute.*.urutan' => ['nullable', 'integer', 'min:1', 'max:99'],
            'rute.*.tenaga' => ['nullable', 'integer', 'min:1', 'max:999'],
            'rute.*.standar' => ['nullable', 'string', 'max:1000'],
            'rute.*.tanpa_qc' => ['nullable', 'boolean'],
            'rute.*.alasan' => ['nullable', 'string', 'max:255'],
            'tahap_ids' => ['required', 'array', 'min:1'],
            'tahap_ids.*' => ['integer', 'distinct', 'exists:tahap_produksi,id,is_active,1'],
        ];
    }

    public function publishDraft(Request $request, SpkProduksi $spk, SpkService $service): RedirectResponse
    {
        $this->authorize('manage-spk');
        $service->publishDraft($spk, $request->user());

        return back()->with('status', 'SPK '.$spk->nomor_spk.' diterbitkan.');
    }

    public function storeSpkCustom(Request $request, PermintaanProduksi $permintaan, SpkService $spkService): RedirectResponse
    {
        $this->authorize('manage-spk');

        $validated = $request->validate([
            'prioritas' => ['required', 'in:rendah,normal,tinggi,mendesak'],
            'tanggal_target_selesai' => ['required', 'date'],
            'instruksi_kerja' => ['nullable', 'string'],
            ...$this->routeRules(),
        ]);

        $spk = $spkService->issueSpkCustom($permintaan, $validated, $validated['tahap_ids'], $request->user());

        return redirect()->route('produksi.spk.show', $spk)->with('status', $spk->diterbitkan_at ? 'SPK Custom diterbitkan.' : 'Draf SPK disimpan.');
    }

    public function spkIndex(Request $request): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::KEPALA_PRODUKSI, RoleCode::PIMPINAN), 403);

        $jenis = (string) $request->string('jenis');
        $status = (string) $request->string('status');

        $spkList = SpkProduksi::query()
            ->with(['produk', 'permintaanProduksi.detailPenjualan.penjualan.pelanggan', 'tahapan.penugasanOperator.operator', 'bomAktif.detailBom', 'permintaanBahan.detailPermintaan', 'pengembalianBahan.detailPengembalian'])
            ->when($jenis !== '', fn ($q) => $q->where('jenis_spk', $jenis))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($request->filled('q'), fn ($q) => $q->where('nomor_spk', 'like', '%'.$request->string('q').'%'))
            ->when($request->filled('prioritas'), fn ($q) => $q->where('prioritas', $request->string('prioritas')))
            ->when($request->filled('target'), fn ($q) => $q->whereDate('tanggal_target_selesai', $request->string('target')))
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        $produkList = Produk::query()->where('jenis_produk', 'ready_stock')->where('is_active', true)->orderBy('nama')->get();
        app(StockService::class)->loadProductStock($produkList);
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
            ...$this->routeRules(),
        ]);

        $produk = Produk::query()->findOrFail($validated['produk_id']);
        $spk = $spkService->issueSpkRestock($produk, $validated, $validated['tahap_ids'], $request->user());

        return redirect()->route('produksi.spk.show', $spk)->with('status', $spk->diterbitkan_at ? 'SPK restock diterbitkan.' : 'Draf SPK disimpan.');
    }

    public function spkShow(SpkProduksi $spk, StockService $stockService): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::KEPALA_PRODUKSI, RoleCode::PIMPINAN, RoleCode::OPERATOR_PRODUKSI, RoleCode::STAF_QC), 403);
        abort_if(auth()->user()->hasRole(RoleCode::OPERATOR_PRODUKSI) && ! $spk->ditugaskanKe(auth()->user()), 403);

        $spk->load([
            'produk',
            'permintaanProduksi.detailPenjualan.penjualan.pelanggan',
            'permintaanProduksi.revisiCustom.desainCustom',
            'penerbit',
            'penutup',
            'tahapan.penugasanOperator.operator',
            'tahapan.pengajuanQc.pemeriksaanQc.rework',
            'tahapan.pengajuanQc.pemeriksaanQc.rusakPermanen',
            'tahapan.alokasiMesin.mesin', 'tahapan.progresProduksi',
            'bomAktif.detailBom.bahanBaku.satuan',
            'permintaanBahan.detailPermintaan.bahanBaku.satuan',
            'permintaanBahan.penyerahanBahan.detailPenyerahan.persediaan.itemPersediaan.bahanBaku.satuan',
            'permintaanBahan.penyerahanBahan.detailPenyerahan.pengembalian',
            'hasilProduksi',
            'serahTerimaProduksi.detailSerahTerima',
            'pengembalianBahan.detailPengembalian.bahanBaku.satuan',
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

        abort_unless($spk->diterbitkan_at, 409, 'Terbitkan SPK sebelum mencetak.');
        $spk->load(['tahapan', 'bomAktif.detailBom.bahanBaku.satuan', 'penerbit']);
        $pdf = Pdf::loadView('pdf.spk', compact('spk'));

        return $pdf->download("SPK-{$spk->nomor_spk}.pdf");
    }

    public function scheduleSpk(Request $request, SpkProduksi $spk, SchedulingService $schedulingService): RedirectResponse
    {
        $this->authorize('manage-spk');

        $validated = $request->validate([
            'prioritas' => ['sometimes', 'in:rendah,normal,tinggi,mendesak'],
            'rencana_mulai' => ['required', 'date'],
            'rencana_selesai' => ['required', 'date', 'after_or_equal:rencana_mulai'],
            'catatan' => ['nullable', 'string'],
            'tahap' => ['nullable', 'array'],
            'tahap.*.spk_tahap_id' => ['required_with:tahap', 'exists:spk_tahap,id'],
            'tahap.*.rencana_mulai' => ['required_with:tahap', 'date'],
            'tahap.*.rencana_selesai' => ['required_with:tahap', 'date'],
            'tahap.*.mesin_id' => ['nullable', 'exists:mesin,id'],
            'mesin_per_tahap' => ['nullable', 'array'],
            'mesin_per_tahap.*' => ['nullable', 'integer', 'exists:mesin,id,status,aktif'],
        ]);

        $mulai = Carbon::parse($validated['rencana_mulai'])->startOfDay()->setHour(8);
        $selesai = Carbon::parse($validated['rencana_selesai'])->startOfDay()->setHour(17);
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
            if (array_diff(array_keys($mesinMap), $spk->tahapan->modelKeys())) {
                throw new \RuntimeException('Tahap mesin tidak termasuk SPK.');
            }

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
            'prioritas' => $validated['prioritas'] ?? $spk->prioritas,
            'rencana_mulai' => $mulai->toDateTimeString(),
            'rencana_selesai' => $selesai->toDateTimeString(),
            'catatan' => $validated['catatan'] ?? null,
        ], $tahapInput, $request->user());

        return back()->with('status', 'Jadwal produksi berhasil disimpan.');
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

        $permintaan = $bomService->createMaterialRequest(
            $spk,
            $validated['items'],
            $validated['tanggal_dibutuhkan'],
            $validated['catatan'] ?? null,
            $request->user()
        );

        return back()->with('status', "Permintaan bahan {$permintaan->nomor_permintaan} dikirim ke Gudang.");
    }

    public function assignOperators(Request $request, SpkTahap $tahap, SpkService $spkService): RedirectResponse
    {
        $this->authorize('manage-spk');

        $validated = $request->validate([
            'operator_ids' => ['required', 'array', 'size:1'],
            'operator_ids.*' => ['exists:users,id'],
            'catatan_tugas' => ['nullable', 'string'],
        ]);

        $spkService->assignOperators($tahap, $validated['operator_ids'], $validated['catatan_tugas'] ?? null, $request->user());

        return back()->with('status', "Operator berhasil ditugaskan ke tahap {$tahap->nama_tahap_snapshot}.");
    }

    public function closeSpk(Request $request, SpkProduksi $spk, SpkService $spkService): RedirectResponse
    {
        $this->authorize('manage-spk');

        $data = $request->validate(['catatan_penutupan' => ['nullable', 'string', 'max:1000']]);
        $spkService->closeSpk($spk, $data['catatan_penutupan'] ?? null, $request->user());

        return back()->with('status', "SPK {$spk->nomor_spk} berhasil ditutup.");
    }

    public function operatorTasks(Request $request): View
    {
        $this->authorize('execute-production-task');

        $userId = $request->user()->id;

        $penugasan = PenugasanOperator::query()
            ->with([
                'spkTahap.spkProduksi.produk',
                'spkTahap.spkProduksi.permintaanProduksi.revisiCustom.desainCustom',
                'spkTahap.spkProduksi.tahapan.pengajuanQc.pemeriksaanQc.rework',
                'spkTahap.spkProduksi.tahapan.pengajuanQc.pemeriksaanQc.rusakPermanen',
                'spkTahap.spkProduksi.hasilProduksi',
                'spkTahap.spkProduksi.serahTerimaProduksi',
                'spkTahap.spkProduksi.bomAktif.detailBom', 'spkTahap.spkProduksi.permintaanBahan.detailPermintaan',
                'spkTahap.spkProduksi.pengembalianBahan.detailPengembalian', 'spkTahap.spkProduksi.tahapan.progresProduksi',
                'spkTahap.spkProduksi.permintaanBahan.penyerahanBahan.detailPenyerahan.persediaan.itemPersediaan.bahanBaku.satuan',
                'spkTahap.pengajuanQc.batchProduksi', 'spkTahap.pengajuanQc.pemeriksaanQc.rework',
                'spkTahap.pengajuanQc.pemeriksaanQc.rusakPermanen',
                'spkTahap.progresProduksi' => fn ($q) => $q->where('operator_id', $userId)->latest(),
                'spkTahap.spkProduksi.permintaanBahan.penyerahanBahan.detailPenyerahan.pengembalian',
            ])
            ->where('operator_id', $userId)
            ->whereHas('spkTahap.spkProduksi', fn ($q) => $q->whereNotIn('status', ['diserahkan', 'ditutup']))
            ->orderByDesc('ditugaskan_at')
            ->get();

        $reworkList = Rework::query()
            ->with(['spkTahap.spkProduksi', 'pemeriksaanQc'])
            ->whereHas('spkTahap.penugasanOperator', fn ($q) => $q->where('operator_id', $userId))
            ->where('ditugaskan_ke', $userId)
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
            'waktu_selesai' => ['nullable', 'date', 'after_or_equal:waktu_mulai'],
            'qty_dikerjakan' => ['required', 'integer', 'min:1'],
            'qty_selesai' => ['required', 'integer', 'min:0', 'lte:qty_dikerjakan'],
            'hambatan' => ['nullable', 'string'],
            'catatan' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($tahap, $request, $validated) {
            $tahap = SpkTahap::lockForUpdate()->findOrFail($tahap->id);
            $tahap->spkProduksi->ensureOpen();
            abort_unless($tahap->penugasanOperator()->where('operator_id', $request->user()->id)->exists(), 403);
            $previous = $tahap->progresProduksi()->where('operator_id', $request->user()->id)->latest('id')->first();
            $priorCompleted = $tahap->progresProduksi->sum('qty_selesai') - ($previous?->qty_selesai ?? 0);
            if ($tahap->batasPekerjaan() < $validated['qty_dikerjakan'] + $priorCompleted
                || $validated['qty_dikerjakan'] < ($previous?->qty_dikerjakan ?? 0) || $validated['qty_selesai'] < ($previous?->qty_selesai ?? 0)) {
                throw new \RuntimeException('Periksa jumlah kumulatif, penyerahan bahan dan hasil tahap sebelumnya. Progres tidak boleh berkurang.');
            }
            if ($previous) {
                $previous->update($validated);
            } else {
                $tahap->progresProduksi()->create($validated + ['operator_id' => $request->user()->id]);
            }
            if (! $tahap->wajib_qc && $tahap->progresProduksi()->sum('qty_selesai') >= $tahap->target_qty) {
                $tahap->update(['status' => 'selesai']);
            }
            if (! $tahap->spkProduksi->aktual_mulai) {
                $tahap->spkProduksi->update(['aktual_mulai' => $validated['waktu_mulai']]);
            }

            PenugasanOperator::query()
                ->where('spk_tahap_id', $tahap->id)
                ->where('operator_id', $request->user()->id)
                ->update(['status' => 'berjalan']);

            if ($tahap->status === 'menunggu') {
                $tahap->update(['status' => 'berjalan']);
            }

            AuditLogger::record('catat_progres_produksi', $request->user(), $tahap->spkProduksi, $tahap->spkProduksi->nomor_spk);
        });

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

        $pengajuan = $qcService->submitForQc($tahap, (int) $validated['qty_diajukan'], $validated['catatan'] ?? null, $request->user());

        return back()->with('status', "Pengajuan QC {$pengajuan->nomor_pengajuan_qc} dikirim ke antrean Staf QC.");
    }

    public function submitRework(Request $request, Rework $rework, ReworkService $reworkService): RedirectResponse
    {
        $this->authorize('execute-production-task');

        $validated = $request->validate([
            'qty_diperbaiki' => ['required', 'integer', 'min:1'],
            'tindakan_perbaikan' => ['required', 'string'],
            'catatan' => ['nullable', 'string'],
        ]);

        $pengajuan = $reworkService->recordAndSubmitReQc($rework, $validated, $request->user());

        return back()->with('status', "Perbaikan dicatat dan diajukan QC Ulang ({$pengajuan->nomor_pengajuan_qc}).");
    }

    public function submitHandover(Request $request, SpkProduksi $spk, HandoverService $handoverService): RedirectResponse
    {
        abort_unless($request->user()->hasRole(RoleCode::OPERATOR_PRODUKSI, RoleCode::KEPALA_PRODUKSI), 403);

        $serah = $handoverService->submitHandover($spk, $request->input('catatan'), $request->user());

        return back()->with('status', "Pengajuan serah terima {$serah->nomor_serah_terima} dikirim ke Gudang.");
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

        $doc = $handoverService->requestMaterialReturn($spk, $validated['items'], $validated['catatan'] ?? null, $request->user());

        return back()->with('status', "Pengajuan pengembalian sisa bahan {$doc->nomor_pengembalian} dikirim ke Gudang.");
    }
}
