<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Produk;
use App\Models\Satuan;
use App\Services\StockService;
use App\Support\AuditLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProdukController extends Controller
{
    public function index(Request $request, StockService $stockService): View
    {
        $this->authorize('viewAny', Produk::class);

        $search = trim((string) $request->string('q'));
        $jenis = (string) $request->string('jenis');

        $produk = Produk::query()
            ->with(['satuan', 'hargaProduk' => fn ($q) => $q->where('is_active', true)->whereDate('berlaku_mulai','<=',today())->where(fn ($q) => $q->whereNull('berlaku_sampai')->orWhereDate('berlaku_sampai','>=',today()))->orderBy('min_qty')->orderByDesc('berlaku_mulai')->orderByDesc('id')])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('kode_produk', 'like', "%{$search}%")
                        ->orWhere('bahan_utama', 'like', "%{$search}%");
                });
            })
            ->when($jenis !== '', fn ($q) => $q->where('jenis_produk', $jenis))
            ->orderBy('nama')
            ->paginate(12)
            ->withQueryString();

        $produk->getCollection()->transform(function (Produk $item) use ($stockService) {
            $item->setAttribute('stok_tersedia_live', $stockService->availableForProduk($item->id));
            return $item;
        });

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

        return \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $request) {
        $fotoPath = $request->hasFile('foto')
            ? \App\Support\PrivateFile::store($request->file('foto'), 'produk')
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
        return \Illuminate\Support\Facades\DB::transaction(function () use ($produk, $validated, $request) {
        if ($request->hasFile('foto')) {
            $validated['foto_path'] = \App\Support\PrivateFile::store($request->file('foto'), 'produk');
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

        $ids = array_filter((array) $request->input('produk_ids', []));

        $items = Produk::query()
            ->with(['satuan', 'hargaProduk' => fn ($q) => $q->where('is_active', true)->whereDate('berlaku_mulai','<=',today())->where(fn ($q) => $q->whereNull('berlaku_sampai')->orWhereDate('berlaku_sampai','>=',today()))->orderBy('min_qty')->orderByDesc('berlaku_mulai')->orderByDesc('id')])
            ->where('is_active', true)
            ->when(count($ids) > 0, fn ($q) => $q->whereIn('id', $ids))
            ->orderBy('nama')
            ->get()
            ->map(function (Produk $item) use ($stockService) {
                $item->setAttribute('stok_tersedia_live', $stockService->availableForProduk($item->id));
                return $item;
            });

        $pdf = Pdf::loadView('pdf.katalog_produk', [
            'items' => $items,
            'tanggalCetak' => now()->format('d/m/Y H:i'),
        ]);

        return $pdf->download('Katalog-Produk-Paperbag-Abadi.pdf');
    }
}
