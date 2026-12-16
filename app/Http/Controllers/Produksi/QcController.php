<?php

namespace App\Http\Controllers\Produksi;

use App\Enums\RoleCode;
use App\Enums\StatusQc;
use App\Http\Controllers\Controller;
use App\Models\KategoriCacat;
use App\Models\PemeriksaanQc;
use App\Models\PengajuanQc;
use App\Models\RusakPermanen;
use App\Services\QcService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QcController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::STAF_QC, RoleCode::KEPALA_PRODUKSI, RoleCode::PIMPINAN), 403);

        $antrean = PengajuanQc::query()
            ->with(['spkProduksi', 'spkTahap', 'pengaju', 'pemeriksaanQc'])
            ->when($request->filled('spk'), fn ($q) => $q->whereHas('spkProduksi', fn ($q) => $q->where('nomor_spk','like','%'.$request->string('spk').'%')))
            ->when($request->filled('tahap'), fn ($q) => $q->whereHas('spkTahap', fn ($q) => $q->where('nama_tahap_snapshot','like','%'.$request->string('tahap').'%')))
            ->when($request->filled('jenis'), fn ($q) => $q->where('jenis_pengajuan', $request->string('jenis')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByRaw("CASE WHEN status = 'menunggu_qc' THEN 0 WHEN status = 'sedang_diperiksa' THEN 1 ELSE 2 END")
            ->orderBy('waktu_pengajuan')
            ->paginate(12)->withQueryString();

        $qcSummary = [
            'menunggu' => PengajuanQc::query()->where('status', StatusQc::MENUNGGU_QC->value)->count(),
            'sebagian' => PengajuanQc::query()->where('status', StatusQc::SEDANG_DIPERIKSA->value)->count(),
            'selesai' => PengajuanQc::query()->where('status', StatusQc::SELESAI->value)->count(),
            'total_diperiksa' => (int) PemeriksaanQc::query()->sum('qty_diperiksa'),
            'total_lolos' => (int) PemeriksaanQc::query()->sum('qty_lolos'),
            'total_gagal' => (int) PemeriksaanQc::query()->sum('qty_gagal'),
        ];

        return view('qc.index', compact('antrean', 'qcSummary'));
    }

    public function show(PengajuanQc $pengajuan): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::STAF_QC, RoleCode::KEPALA_PRODUKSI, RoleCode::PIMPINAN), 403);

        $pengajuan->load([
            'spkProduksi.permintaanProduksi.revisiCustom.desainCustom',
            'spkTahap',
            'pengaju',
            'rework',
            'batchProduksi', 'pemeriksaanQc.rework', 'pemeriksaanQc.rusakPermanen',
            'pemeriksaanQc.stafQc',
            'pemeriksaanQc.detailCacat.kategoriCacat',
        ]);

        $sudahDiperiksa = (int) $pengajuan->pemeriksaanQc->sum('qty_diperiksa');
        $sisaDiperiksa = max(0, $pengajuan->qty_diajukan - $sudahDiperiksa);
        $kategoriCacat = KategoriCacat::query()->where('is_active', true)->orderBy('nama')->get();

        return view('qc.show', compact('pengajuan', 'sisaDiperiksa', 'kategoriCacat'));
    }

    public function storeInspection(Request $request, PengajuanQc $pengajuan, QcService $qcService): RedirectResponse
    {
        $this->authorize('perform-qc');

        $validated = $request->validate([
            'qty_diperiksa' => ['required', 'integer', 'min:1'],
            'qty_lolos' => ['required', 'integer', 'min:0'],
            'qty_gagal' => ['required', 'integer', 'min:0'],
            'sisa_sebelum' => ['required', 'integer', 'min:1'],
            'cacat' => ['exclude_if:qty_gagal,0', 'nullable', 'array'],
            'cacat.*.kategori_cacat_id' => ['required','distinct','exists:kategori_cacat,id,is_active,1'],
            'cacat.*.qty_cacat' => ['required','integer','min:1'],
            'cacat.*.dugaan_penyebab' => ['required','string','max:255'],
            'cacat.*.tindakan_disarankan' => ['required','in:rework,rusak_permanen'],
            'kategori_cacat_id' => ['nullable', 'exists:kategori_cacat,id'],
            'dugaan_penyebab' => ['nullable', 'string'],
            'tindakan_disarankan' => ['nullable', 'in:rework,rusak_permanen'],
            'instruksi_perbaikan' => ['nullable', 'string'],
            'catatan' => ['nullable', 'string'],
            'lampiran_foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $pemeriksaan = $qcService->recordInspection($pengajuan, $validated, $request->file('lampiran_foto'), $request->user());
        return back()->with('status', "Pemeriksaan {$pemeriksaan->nomor_pemeriksaan_qc} tersimpan.");
    }

    public function rusakPermanenIndex(): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::STAF_QC, RoleCode::KEPALA_PRODUKSI, RoleCode::PIMPINAN), 403);

        $daftarRusak = RusakPermanen::query()
            ->with(['pemeriksaanQc.pengajuanQc.spkProduksi', 'kategoriCacat', 'pengaju', 'pemutus'])
            ->latest()
            ->paginate(12);

        $pemeriksaanGagal = PemeriksaanQc::query()
            ->with(['pengajuanQc.spkProduksi', 'pengajuanQc.spkTahap', 'rework', 'rusakPermanen'])
            ->where('qty_gagal', '>', 0)
            ->latest()
            ->limit(50)
            ->get()
            ->map(function (PemeriksaanQc $pemeriksaan) {
                $work = $pemeriksaan->rework->first();
                if (! $work || ! in_array($work->status, ['menunggu_perbaikan', 'sedang_diperbaiki'], true)) {
                    return null;
                }
                if ($pemeriksaan->rusakPermanen->where('status', 'menunggu_keputusan')->isNotEmpty()) {
                    return null;
                }

                $disetujuiRusak = (int) $pemeriksaan->rusakPermanen->where('status', 'disetujui')->sum('qty_rusak');
                $sisa = $work->qty_gagal_awal - $work->qty_diperbaiki - $disetujuiRusak;
                if ($sisa <= 0) {
                    return null;
                }

                $pemeriksaan->setAttribute('sisa_gagal_tersedia', $sisa);

                return $pemeriksaan;
            })
            ->filter()
            ->values();

        $kategoriCacat = KategoriCacat::query()->where('is_active', true)->orderBy('nama')->get();

        return view('qc.rusak_permanen', compact('daftarRusak', 'pemeriksaanGagal', 'kategoriCacat'));
    }

    public function storeRusakPermanen(Request $request, QcService $qcService): RedirectResponse
    {
        $this->authorize('perform-qc');

        $validated = $request->validate([
            'pemeriksaan_qc_id' => ['required', 'exists:pemeriksaan_qc,id'],
            'kategori_cacat_id' => ['required', 'exists:kategori_cacat,id'],
            'qty_rusak' => ['required', 'integer', 'min:1'],
            'alasan' => ['required', 'string'],
            'bukti_foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $pemeriksaan = PemeriksaanQc::query()->findOrFail($validated['pemeriksaan_qc_id']);

        $rusak = $qcService->submitPermanentDefect($pemeriksaan, $validated, $request->file('bukti_foto'), $request->user());
        return back()->with('status', "Pengajuan rusak permanen {$rusak->nomor_rusak} dikirim ke Kepala Produksi.");
    }

    public function decideRusakPermanen(Request $request, RusakPermanen $rusak, QcService $qcService): RedirectResponse
    {
        $this->authorize('decide-permanent-defect');

        $validated = $request->validate([
            'decision' => ['required', 'in:disetujui,ditolak'],
            'catatan_keputusan' => ['required', 'string'],
        ]);

        $qcService->decidePermanentDefect($rusak, $validated['decision'], $validated['catatan_keputusan'] ?? null, $request->user());
        return back()->with('status', "Keputusan {$rusak->nomor_rusak} telah ditetapkan.");
    }
}
