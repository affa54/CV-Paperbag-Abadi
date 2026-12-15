<?php

namespace App\Http\Controllers\Produksi;

use App\Enums\RoleCode;
use App\Http\Controllers\Controller;
use App\Models\KategoriCacat;
use App\Models\PemeriksaanQc;
use App\Models\PengajuanQc;
use App\Models\RusakPermanen;
use App\Services\QcService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class QcController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::STAF_QC, RoleCode::KEPALA_PRODUKSI, RoleCode::PIMPINAN), 403);

        $antrean = PengajuanQc::query()
            ->with(['spkProduksi', 'spkTahap', 'pengaju', 'pemeriksaanQc'])
            ->orderByRaw("CASE WHEN status = 'menunggu_qc' THEN 0 WHEN status = 'sedang_diperiksa' THEN 1 ELSE 2 END")
            ->orderBy('waktu_pengajuan')
            ->paginate(12);

        $kategoriCacat = KategoriCacat::query()->where('is_active', true)->orderBy('nama')->get();

        return view('qc.index', compact('antrean', 'kategoriCacat'));
    }

    public function show(PengajuanQc $pengajuan): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::STAF_QC, RoleCode::KEPALA_PRODUKSI, RoleCode::PIMPINAN), 403);

        $pengajuan->load([
            'spkProduksi.permintaanProduksi.revisiCustom.desainCustom',
            'spkTahap',
            'pengaju',
            'rework',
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
            'kategori_cacat_id' => ['nullable', 'exists:kategori_cacat,id'],
            'dugaan_penyebab' => ['nullable', 'string'],
            'tindakan_disarankan' => ['nullable', 'in:rework,rusak_permanen'],
            'instruksi_perbaikan' => ['nullable', 'string'],
            'catatan' => ['nullable', 'string'],
            'lampiran_foto' => ['nullable', 'image', 'max:4096'],
        ]);

        try {
            $pemeriksaan = $qcService->recordInspection($pengajuan, $validated, $request->file('lampiran_foto'), $request->user());
            return back()->with('status', "Pemeriksaan {$pemeriksaan->nomor_pemeriksaan_qc} tersimpan.");
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function rusakPermanenIndex(): View
    {
        abort_unless(auth()->user()->hasRole(RoleCode::STAF_QC, RoleCode::KEPALA_PRODUKSI, RoleCode::PIMPINAN), 403);

        $daftarRusak = RusakPermanen::query()
            ->with(['pemeriksaanQc.pengajuanQc.spkProduksi', 'kategoriCacat', 'pengaju', 'pemutus'])
            ->latest()
            ->paginate(12);

        $pemeriksaanGagal = PemeriksaanQc::query()
            ->with(['pengajuanQc.spkProduksi', 'pengajuanQc.spkTahap'])
            ->where('qty_gagal', '>', 0)
            ->latest()
            ->limit(20)
            ->get();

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
            'bukti_foto' => ['nullable', 'image', 'max:4096'],
        ]);

        $pemeriksaan = PemeriksaanQc::query()->findOrFail($validated['pemeriksaan_qc_id']);

        try {
            $rusak = $qcService->submitPermanentDefect($pemeriksaan, $validated, $request->file('bukti_foto'), $request->user());
            return back()->with('status', "Pengajuan rusak permanen {$rusak->nomor_rusak} dikirim ke Kepala Produksi.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function decideRusakPermanen(Request $request, RusakPermanen $rusak, QcService $qcService): RedirectResponse
    {
        $this->authorize('decide-permanent-defect');

        $validated = $request->validate([
            'decision' => ['required', 'in:disetujui,ditolak'],
            'catatan_keputusan' => ['nullable', 'string'],
        ]);

        try {
            $qcService->decidePermanentDefect($rusak, $validated['decision'], $validated['catatan_keputusan'] ?? null, $request->user());
            return back()->with('status', "Keputusan {$rusak->nomor_rusak} telah ditetapkan.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
