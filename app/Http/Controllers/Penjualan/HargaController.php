<?php

namespace App\Http\Controllers\Penjualan;

use App\Http\Controllers\Controller;
use App\Models\HargaDasarCustom;
use App\Models\HargaProduk;
use App\Models\OpsiCustom;
use App\Models\Produk;
use App\Models\TarifCustom;
use App\Services\PricingService;
use App\Models\UsulanHarga;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HargaController extends Controller
{
    public function index(): View
    {
        $this->authorize('manage-pricing');

        return view('penjualan.harga.index', [
            'usulan' => Schema::hasTable('usulan_harga') ? UsulanHarga::with(['pencatat', 'pemutus'])->orderByRaw("case when status = 'menunggu' then 0 else 1 end")->latest('id')->paginate(12)->withQueryString() : null,
            'produkList' => Produk::query()->where('is_active', true)->orderBy('nama')->get(),
            'hargaProdukList' => HargaProduk::query()->with(['produk', 'ditetapkanOleh'])->orderByDesc('is_active')->orderByDesc('id')->paginate(15, ['*'], 'ready')->withQueryString(),
            'hargaDasarCustomList' => HargaDasarCustom::query()->with(['produk', 'bahanBaku', 'ditetapkanOleh'])->orderByDesc('is_active')->orderByDesc('id')->paginate(15, ['*'], 'dasar')->withQueryString(),
            'opsiCustomList' => OpsiCustom::query()->where('is_active', true)->orderBy('kategori')->orderBy('nama_opsi')->get(),
            'tarifCustomList' => TarifCustom::query()->with(['opsiCustom', 'ditetapkanOleh'])->orderByDesc('is_active')->orderByDesc('id')->paginate(15, ['*'], 'tarif')->withQueryString(),
        ]);
    }

    public function storeHargaProduk(Request $request): RedirectResponse
    {
        $this->authorize('manage-pricing');

        $validated = $request->validate([
            'produk_id' => ['required', 'exists:produk,id,jenis_produk,ready_stock,is_active,1'],
            'min_qty' => ['required', 'integer', 'min:1'],
            'max_qty' => ['nullable', 'integer', 'gte:min_qty'],
            'harga_satuan' => ['required', 'numeric', 'decimal:0,2', 'min:1'],
            'berlaku_mulai' => ['required', 'date'],
            'berlaku_sampai' => ['nullable', 'date', 'after_or_equal:berlaku_mulai'],
            'catatan' => ['nullable', 'string'],
        ]);

        return $this->record('harga_produk', $validated, $request);
    }

    public function storeHargaDasarCustom(Request $request): RedirectResponse
    {
        $this->authorize('manage-pricing');

        $validated = $request->validate([
            'kode_aturan' => ['required', 'string', 'max:40', 'unique:harga_dasar_custom,kode_aturan'],
            'nama_aturan' => ['required', 'string', 'max:150'],
            'produk_id' => ['nullable', 'exists:produk,id,jenis_produk,custom_template,is_active,1'],
            'min_qty' => ['required', 'integer', 'min:1'],
            'max_qty' => ['nullable', 'integer', 'gte:min_qty'],
            'harga_dasar_per_pcs' => ['required', 'numeric', 'decimal:0,2', 'min:1'],
            'berlaku_mulai' => ['required', 'date'],
            'berlaku_sampai' => ['nullable', 'date', 'after_or_equal:berlaku_mulai'],
            'catatan' => ['nullable', 'string'],
        ]);

        return $this->record('harga_dasar_custom', $validated, $request);
    }

    public function storeTarifCustom(Request $request): RedirectResponse
    {
        $this->authorize('manage-pricing');

        $validated = $request->validate([
            'opsi_custom_id' => ['required', 'exists:opsi_custom,id,is_active,1'],
            'tipe_tarif' => ['required', 'in:per_pcs,biaya_tetap'],
            'min_qty' => ['required', 'integer', 'min:1'],
            'max_qty' => ['nullable', 'integer', 'gte:min_qty'],
            'nominal' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'berlaku_mulai' => ['required', 'date'],
            'berlaku_sampai' => ['nullable', 'date', 'after_or_equal:berlaku_mulai'],
            'catatan' => ['nullable', 'string'],
        ]);

        return $this->record('tarif_custom', $validated, $request);
    }
    private function record(string $jenis, array $data, Request $request): RedirectResponse
    {
        abort_unless(Schema::hasTable('usulan_harga'), 503, 'Migrasi harga belum diterapkan.');
        $draft = app(PricingService::class)->record($jenis, $data, $request->user());

        return back()->with('status', $draft->status === 'menunggu' ? 'Usulan dicatat untuk keputusan Pimpinan.' : 'Harga ditetapkan sesuai masa berlaku.');
    }

    public function decide(UsulanHarga $usulan, Request $request, PricingService $pricing): RedirectResponse
    {
        $this->authorize('approve-pricing');
        $data = $request->validate(['keputusan' => 'required|in:setuju,tolak']);
        $pricing->decide($usulan, $data['keputusan'] === 'setuju', $request->user());

        return back()->with('status', 'Keputusan harga tersimpan.');
    }
}
