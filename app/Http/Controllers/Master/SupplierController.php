<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\Supplier;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Supplier::class);

        $search = trim((string) $request->string('q'));

        $suppliers = Supplier::query()
            ->with(['bahanBaku.satuan'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('kode_supplier', 'like', "%{$search}%")
                        ->orWhere('kota', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama')
            ->paginate(12)
            ->withQueryString();

        return view('master.supplier.index', [
            'suppliers' => $suppliers,
            'bahanList' => BahanBaku::query()->where('is_active', true)->orderBy('nama')->get(),
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Supplier::class);

        $validated = $request->validate([
            'kode_supplier' => ['required', 'string', 'max:40', 'unique:supplier,kode_supplier'],
            'nama' => ['required', 'string', 'max:160'],
            'alamat' => ['required', 'string'],
            'kota' => ['nullable', 'string', 'max:100'],
            'kontak_person' => ['nullable', 'string', 'max:120'],
            'no_telepon' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'bahan_ids' => ['nullable', 'array'],
            'bahan_ids.*' => ['exists:bahan_baku,id'],
            'lead_time_hari' => ['nullable', 'integer', 'min:0'],
        ]);

        $supplier = Supplier::create([
            'kode_supplier' => strtoupper(trim($validated['kode_supplier'])),
            'nama' => $validated['nama'],
            'alamat' => $validated['alamat'],
            'kota' => $validated['kota'] ?? null,
            'kontak_person' => $validated['kontak_person'] ?? null,
            'no_telepon' => $validated['no_telepon'],
            'email' => $validated['email'] ?? null,
            'is_active' => true,
        ]);

        if (! empty($validated['bahan_ids'])) {
            $syncData = [];
            foreach ($validated['bahan_ids'] as $bahanId) {
                $syncData[$bahanId] = [
                    'lead_time_hari' => (int) ($validated['lead_time_hari'] ?? 3),
                    'harga_estimasi' => 0,
                    'min_order_qty' => 1,
                ];
            }
            $supplier->bahanBaku()->sync($syncData);
        }

        AuditLogger::record('create_supplier', $request->user(), $supplier, $supplier->kode_supplier, null, $supplier->only(['kode_supplier', 'nama']), $request);

        return back()->with('status', "Supplier {$supplier->nama} berhasil ditambahkan.");
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $this->authorize('update', $supplier);

        $validated = $request->validate([
            'kode_supplier' => ['required', 'string', 'max:40', Rule::unique('supplier', 'kode_supplier')->ignore($supplier->id)],
            'nama' => ['required', 'string', 'max:160'],
            'alamat' => ['required', 'string'],
            'kota' => ['nullable', 'string', 'max:100'],
            'kontak_person' => ['nullable', 'string', 'max:120'],
            'no_telepon' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'is_active' => ['required', 'boolean'],
            'bahan_ids' => ['nullable', 'array'],
            'bahan_ids.*' => ['exists:bahan_baku,id'],
        ]);

        $supplier->update([
            'kode_supplier' => strtoupper(trim($validated['kode_supplier'])),
            'nama' => $validated['nama'],
            'alamat' => $validated['alamat'],
            'kota' => $validated['kota'] ?? null,
            'kontak_person' => $validated['kontak_person'] ?? null,
            'no_telepon' => $validated['no_telepon'],
            'email' => $validated['email'] ?? null,
            'is_active' => (bool) $validated['is_active'],
        ]);

        if (array_key_exists('bahan_ids', $validated)) {
            $supplier->bahanBaku()->sync($validated['bahan_ids'] ?? []);
        }

        AuditLogger::record('update_supplier', $request->user(), $supplier, $supplier->kode_supplier, null, $supplier->only(['kode_supplier', 'nama', 'is_active']), $request);

        return back()->with('status', "Data supplier {$supplier->nama} berhasil diperbarui.");
    }
}
