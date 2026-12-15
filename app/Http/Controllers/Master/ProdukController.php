<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Persediaan;
use App\Models\Produk;
use App\Models\Satuan;
use App\Services\StockService;
use App\Support\AuditLogger;
use App\Support\PrivateFile;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProdukController extends Controller
{
    private function catalog(string $search, string $type, bool $available): Builder
    {
        return Produk::query()
            ->with(['satuan', 'hargaAktif'])
            ->when($search !== '', fn ($query) => $query->where(function ($match) use ($search): void {
                $match->where('nama', 'like', "%{$search}%")
                    ->orWhere('kode_produk', 'like', "%{$search}%")
                    ->orWhere('bahan_utama', 'like', "%{$search}%")
                    ->orWhere('ukuran_teks', 'like', "%{$search}%")
                    ->orWhere('warna_default', 'like', "%{$search}%");
            }))
            ->when($type !== '', fn ($query) => $query->where('jenis_produk', $type))
            ->when($available, fn ($query) => $query->where('is_active', true)->whereIn('id',
                Persediaan::query()->join('item_persediaan as item', 'item.id', '=', 'persediaan.item_persediaan_id')
                    ->where('item.jenis_item', 'ready_stock')->groupBy('item.produk_id')
                    ->havingRaw('SUM(stok_layak - stok_teralokasi) >= 1')->select('item.produk_id')
            ))
            ->orderByDesc('is_active')->orderByDesc('jenis_produk')->orderBy('nama')->orderBy('id');
    }

    public function index(Request $request, StockService $stockService): View
    {
        $this->authorize('viewAny', Produk::class);

        $search = trim((string) $request->string('q'));
        $jenis = (string) $request->string('jenis');

        $produk = $this->catalog($search, $jenis, $request->boolean('tersedia'))->paginate(12)->withQueryString();
        $stockService->loadProductStock($produk->getCollection());

        return view('master.produk.index', [
            'produk' => $produk,
            'satuanList' => Satuan::query()->where('is_active', true)->orderBy('nama')->get(),
            'search' => $search,
            'jenis' => $jenis,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Produk::class);

        $validated = $request->validate([
            'kode_produk' => ['required', 'string', 'max:40', 'unique:produk,kode_produk'],
            'nama' => ['required', 'string', 'max:160'],
            'jenis_produk' => ['required', 'in:ready_stock,custom_template'],
            'satuan_id' => ['required', 'exists:satuan,id'],
            'ukuran_teks' => ['required', 'string', 'max:80'],
            'panjang_cm' => ['nullable', 'numeric', 'min:0'],
            'lebar_cm' => ['nullable', 'numeric', 'min:0'],
            'tinggi_cm' => ['nullable', 'numeric', 'min:0'],
            'bahan_utama' => ['required', 'string', 'max:100'],
            'gramatur' => ['nullable', 'string', 'max:40'],
            'warna_default' => ['nullable', 'string', 'max:60'],
            'jenis_tali_default' => ['nullable', 'string', 'max:80'],
            'finishing_default' => ['nullable', 'string', 'max:80'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        return DB::transaction(function () use ($validated, $request) {
            $fotoPath = $request->hasFile('foto')
                ? PrivateFile::store($request->file('foto'), 'produk')
                : null;

            $produk = Produk::create([
                'kode_produk' => strtoupper(trim($validated['kode_produk'])),
                'nama' => $validated['nama'],
                'jenis_produk' => $validated['jenis_produk'],
                'satuan_id' => $validated['satuan_id'],
                'ukuran_teks' => $validated['ukuran_teks'],
                'panjang_cm' => $validated['panjang_cm'] ?? null,
                'lebar_cm' => $validated['lebar_cm'] ?? null,
                'tinggi_cm' => $validated['tinggi_cm'] ?? null,
                'bahan_utama' => $validated['bahan_utama'],
                'gramatur' => $validated['gramatur'] ?? null,
                'warna_default' => $validated['warna_default'] ?? null,
                'jenis_tali_default' => $validated['jenis_tali_default'] ?? null,
                'finishing_default' => $validated['finishing_default'] ?? null,
                'stok_minimum' => $validated['stok_minimum'],
                'foto_path' => $fotoPath,
                'deskripsi' => $validated['deskripsi'] ?? null,
                'is_active' => true,
                'created_by' => $request->user()->id,
            ]);

            AuditLogger::record('create_produk', $request->user(), $produk, $produk->kode_produk, null, $produk->only(['kode_produk', 'nama', 'jenis_produk']), $request);

            return back()->with('status', "Produk {$produk->nama} berhasil ditambahkan ke katalog.");
        });
    }

    public function update(Request $request, Produk $produk): RedirectResponse
    {
        $this->authorize('update', $produk);

        $validated = $request->validate([
            'kode_produk' => ['required', 'string', 'max:40', Rule::unique('produk', 'kode_produk')->ignore($produk->id)],
            'nama' => ['required', 'string', 'max:160'],
            'jenis_produk' => ['required', 'in:ready_stock,custom_template'],
            'satuan_id' => ['required', 'exists:satuan,id'],
            'ukuran_teks' => ['required', 'string', 'max:80'],
            'bahan_utama' => ['required', 'string', 'max:100'],
            'gramatur' => ['nullable', 'string', 'max:40'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        $request->validate(['foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048']]);
        if ($produk->jenis_produk !== $validated['jenis_produk'] && ($produk->detailPenjualan()->exists() || $produk->itemPersediaan()->exists() || $produk->hargaProduk()->exists())) {
            return back()->with('error', 'Jenis produk yang sudah digunakan tidak dapat diubah.');
        }

        return DB::transaction(function () use ($produk, $validated, $request) {
            if ($request->hasFile('foto')) {
                $validated['foto_path'] = PrivateFile::store($request->file('foto'), 'produk');
            }
            $old = $produk->only(['kode_produk', 'nama', 'ukuran_teks', 'bahan_utama', 'is_active']);
            $produk->update($validated + ['kode_produk' => strtoupper(trim($validated['kode_produk']))]);

            AuditLogger::record('update_produk', $request->user(), $produk, $produk->kode_produk, $old, $produk->only(['kode_produk', 'nama', 'is_active']), $request);

            return back()->with('status', "Informasi katalog {$produk->nama} berhasil diperbarui.");
        });
    }

    public function katalogPdf(Request $request, StockService $stockService): Response
    {
        $this->authorize('viewAny', Produk::class);

        $filters = $request->validate([
            'produk_ids' => ['nullable', 'array'],
            'produk_ids.*' => ['integer', 'distinct', 'exists:produk,id,is_active,1'],
            'q' => ['nullable', 'string'],
            'jenis' => ['nullable', 'in:ready_stock,custom_template'],
        ]);
        $ids = $filters['produk_ids'] ?? [];
        $items = $this->catalog($filters['q'] ?? '', $filters['jenis'] ?? '', $request->boolean('tersedia'))
            ->where('is_active', true)
            ->when($ids, fn ($query) => $query->whereIn('id', $ids))
            ->get();
        if ($items->isEmpty()) {
            return back()->with('error', 'Tidak ada produk aktif untuk dicetak.');
        }

        $stockService->loadProductStock($items);

        $pdf = Pdf::loadView('pdf.katalog_produk', [
            'items' => $items,
            'tanggalCetak' => now()->format('d/m/Y H:i'),
        ]);

        if ($request->boolean('preview')) {
            return $pdf->stream('Katalog-Produk-Paperbag-Abadi.pdf');
        }

        return $pdf->download('Katalog-Produk-Paperbag-Abadi.pdf');
    }
}
