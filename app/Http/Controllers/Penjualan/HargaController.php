<?php

namespace App\Http\Controllers\Penjualan;

use App\Http\Controllers\Controller;
use App\Models\HargaDasarCustom;
use App\Models\HargaProduk;
use App\Models\OpsiCustom;
use App\Models\Produk;
use App\Models\TarifCustom;
use App\Services\PricingService;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HargaController extends Controller
{
    public function index(): View
    {
        $this->authorize('manage-pricing');

        return view('penjualan.harga.index', [
            'produkList' => Produk::query()->where('is_active', true)->orderBy('nama')->get(),
            'hargaProdukList' => HargaProduk::query()->with(['produk', 'ditetapkanOleh'])->orderByDesc('is_active')->orderByDesc('id')->limit(25)->get(),
            'hargaDasarCustomList' => HargaDasarCustom::query()->with(['produk', 'ditetapkanOleh'])->orderByDesc('is_active')->orderByDesc('id')->get(),
            'opsiCustomList' => OpsiCustom::query()->where('is_active', true)->orderBy('kategori')->orderBy('nama_opsi')->get(),
            'tarifCustomList' => TarifCustom::query()->with(['opsiCustom', 'ditetapkanOleh'])->orderByDesc('is_active')->orderByDesc('id')->get(),
        ]);
    }

    public function storeHargaProduk(Request $request, PricingService $pricingService): RedirectResponse
    {
        $this->authorize('manage-pricing');

        $validated = $request->validate([
            'produk_id' => ['required', 'exists:produk,id'],
            'min_qty' => ['required', 'integer', 'min:1'],
            'max_qty' => ['nullable', 'integer', 'gte:min_qty'],
            'harga_satuan' => ['required', 'numeric', 'min:1'],
            'berlaku_mulai' => ['required', 'date'],
            'berlaku_sampai' => ['nullable', 'date', 'after_or_equal:berlaku_mulai'],
            'catatan' => ['nullable', 'string'],
        ]);

        $harga = $pricingService->createHargaProduk($validated, $request->user());
        AuditLogger::record('set_harga_produk', $request->user(), $harga, null, null, $validated, $request);

        return back()->with('status', 'Harga produk Ready Stock berhasil ditetapkan.');
    }

    public function storeHargaDasarCustom(Request $request): RedirectResponse
    {
        $this->authorize('manage-pricing');

        $validated = $request->validate([
            'kode_aturan' => ['required', 'string', 'max:40', 'unique:harga_dasar_custom,kode_aturan'],
            'nama_aturan' => ['required', 'string', 'max:150'],
            'produk_id' => ['nullable', 'exists:produk,id'],
            'min_qty' => ['required', 'integer', 'min:1'],
            'max_qty' => ['nullable', 'integer', 'gte:min_qty'],
            'harga_dasar_per_pcs' => ['required', 'numeric', 'min:1'],
            'berlaku_mulai' => ['required', 'date'],
            'berlaku_sampai' => ['nullable', 'date', 'after_or_equal:berlaku_mulai'],
            'catatan' => ['nullable', 'string'],
        ]);

        $aturan = HargaDasarCustom::create($validated + [
            'kode_aturan' => strtoupper(trim($validated['kode_aturan'])),
            'is_active' => true,
            'ditetapkan_oleh' => $request->user()->id,
        ]);

        AuditLogger::record('set_harga_dasar_custom', $request->user(), $aturan, $aturan->kode_aturan, null, $validated, $request);

        return back()->with('status', 'Aturan harga dasar Custom berhasil disimpan.');
    }

    public function storeTarifCustom(Request $request): RedirectResponse
    {
        $this->authorize('manage-pricing');

        $validated = $request->validate([
            'opsi_custom_id' => ['required', 'exists:opsi_custom,id'],
            'tipe_tarif' => ['required', 'in:per_pcs,biaya_tetap'],
            'min_qty' => ['required', 'integer', 'min:1'],
            'max_qty' => ['nullable', 'integer', 'gte:min_qty'],
            'nominal' => ['required', 'numeric', 'min:0'],
            'berlaku_mulai' => ['required', 'date'],
            'berlaku_sampai' => ['nullable', 'date', 'after_or_equal:berlaku_mulai'],
            'catatan' => ['nullable', 'string'],
        ]);

        TarifCustom::query()
            ->where('opsi_custom_id', $validated['opsi_custom_id'])
            ->where('min_qty', $validated['min_qty'])
            ->where('is_active', true)
            ->update(['is_active' => false, 'berlaku_sampai' => now()->toDateString()]);

        $tarif = TarifCustom::create($validated + [
            'is_active' => true,
            'ditetapkan_oleh' => $request->user()->id,
        ]);

        AuditLogger::record('set_tarif_custom', $request->user(), $tarif, null, null, $validated, $request);

        return back()->with('status', 'Tarif opsi Custom berhasil diperbarui.');
    }
}
