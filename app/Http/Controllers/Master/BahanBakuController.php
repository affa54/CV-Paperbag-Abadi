<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\LokasiPenyimpanan;
use App\Models\Satuan;
use App\Models\Supplier;
use App\Services\StockService;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BahanBakuController extends Controller
{
    public function index(Request $request, StockService $stockService): View
    {
        $this->authorize('viewAny', BahanBaku::class);

        $search = trim((string) $request->string('q'));
        $kategori = (string) $request->string('kategori');

        $bahanList = BahanBaku::query()
            ->with(['satuan', 'lokasiDefault', 'supplier'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('kode_bahan', 'like', "%{$search}%");
                });
            })
            ->when($kategori !== '', fn ($q) => $q->where('kategori', $kategori))
            ->orderBy('nama')
            ->paginate(12)
            ->withQueryString();

        $bahanList->getCollection()->transform(function (BahanBaku $b) use ($stockService) {
            $b->setAttribute('stok_tersedia_live', $stockService->availableForBahan($b->id));

            return $b;
        });

        return view('master.bahan.index', [
            'bahanList' => $bahanList,
            'suppliers' => Supplier::where('is_active', true)->orderBy('nama')->pluck('nama', 'id'),
            'satuanList' => Satuan::query()->where('is_active', true)->orderBy('nama')->get(),
            'lokasiList' => LokasiPenyimpanan::query()->where('zona', 'bahan_baku')->where('is_active', true)->orderBy('nama')->get(),
            'search' => $search,
            'kategori' => $kategori,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', BahanBaku::class);

        $validated = $request->validate([
            'kode_bahan' => ['required', 'string', 'max:40', 'unique:bahan_baku,kode_bahan'],
            'nama' => ['required', 'string', 'max:160'],
            'kategori' => ['required', 'in:kertas,tali,lem,tinta,aksesoris,packaging'],
            'satuan_id' => ['required', 'exists:satuan,id,is_active,1'],
            'lokasi_default_id' => ['required', 'exists:lokasi_penyimpanan,id,is_active,1,zona,bahan_baku'],
            'supplier_id' => ['required', 'integer', 'exists:supplier,id,is_active,1'],
            'stok_minimum' => ['required', 'numeric', 'min:0'],
            'lead_time_hari' => ['required', 'integer', 'min:0'],
            'spesifikasi' => ['nullable', 'string'],
        ]);

        return DB::transaction(function () use ($request, $validated): RedirectResponse {
            $primary = (int) $validated['supplier_id'];
            unset($validated['supplier_id']);
            $bahan = BahanBaku::create($validated + [
                'kode_bahan' => strtoupper(trim($validated['kode_bahan'])),
                'is_active' => true,
            ]);
            $bahan->setPrimarySupplier($primary);

            AuditLogger::record('create_bahan_baku', $request->user(), $bahan, $bahan->kode_bahan, null, $bahan->only(['kode_bahan', 'nama', 'stok_minimum']), $request);

            return back()->with('status', "Master bahan baku {$bahan->nama} berhasil ditambahkan.");
        });
    }

    public function update(Request $request, BahanBaku $bahan): RedirectResponse
    {
        $this->authorize('update', $bahan);

        $validated = $request->validate([
            'kode_bahan' => ['required', 'string', 'max:40', Rule::unique('bahan_baku', 'kode_bahan')->ignore($bahan->id)],
            'nama' => ['required', 'string', 'max:160'],
            'kategori' => ['required', 'in:kertas,tali,lem,tinta,aksesoris,packaging'],
            'satuan_id' => ['required', 'exists:satuan,id,is_active,1'],
            'lokasi_default_id' => ['required', 'exists:lokasi_penyimpanan,id,is_active,1,zona,bahan_baku'],
            'supplier_id' => ['required', 'integer', 'exists:supplier,id,is_active,1'],
            'stok_minimum' => ['required', 'numeric', 'min:0'],
            'lead_time_hari' => ['required', 'integer', 'min:0'],
            'spesifikasi' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);

        return DB::transaction(function () use ($request, $validated, $bahan): RedirectResponse {
            $bahan = BahanBaku::lockForUpdate()->findOrFail($bahan->id);
            if ((int) $validated['satuan_id'] !== $bahan->satuan_id && $bahan->itemPersediaan()->exists()) {
                throw new \RuntimeException('Satuan bahan sudah digunakan pada persediaan dan tidak dapat diganti.');
            }
            $bahan->setPrimarySupplier((int) $validated['supplier_id']);
            unset($validated['supplier_id']);
            $old = $bahan->only(['kode_bahan', 'nama', 'stok_minimum', 'is_active']);
            $bahan->update($validated + ['kode_bahan' => strtoupper(trim($validated['kode_bahan']))]);

            AuditLogger::record('update_bahan_baku', $request->user(), $bahan, $bahan->kode_bahan, $old, $bahan->only(['kode_bahan', 'nama', 'stok_minimum', 'is_active']), $request);

            return back()->with('status', "Master bahan {$bahan->nama} berhasil diperbarui.");
        });
    }
}
