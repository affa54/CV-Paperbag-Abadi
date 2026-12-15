<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\Supplier;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            'bahanList' => BahanBaku::with('satuan')->orderBy('nama')->get(),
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
            'pasokan' => ['nullable', 'array'],
            'pasokan.*.harga_estimasi' => ['nullable', 'numeric', 'min:0'],
            'pasokan.*.min_order_qty' => ['nullable', 'numeric', 'min:0'],
            'pasokan.*.lead_time_hari' => ['nullable', 'integer', 'min:0'],
            'pasokan.*.is_utama' => ['nullable', 'boolean'],
        ]);

        return DB::transaction(function () use ($validated, $request) {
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

            $this->syncPasokan($supplier, $validated);

            AuditLogger::record('create_supplier', $request->user(), $supplier, $supplier->kode_supplier, null, $supplier->only(['kode_supplier', 'nama']), $request);

            return back()->with('status', "Supplier {$supplier->nama} berhasil ditambahkan.");
        });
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
            'pasokan' => ['nullable', 'array'],
            'pasokan.*.harga_estimasi' => ['nullable', 'numeric', 'min:0'],
            'pasokan.*.min_order_qty' => ['nullable', 'numeric', 'min:0'],
            'pasokan.*.lead_time_hari' => ['nullable', 'integer', 'min:0'],
            'pasokan.*.is_utama' => ['nullable', 'boolean'],
        ]);

        return DB::transaction(function () use ($supplier, $validated, $request) {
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

            if (! $supplier->is_active && $supplier->bahanBaku()->wherePivot('is_utama', true)->exists()) {
                throw new \RuntimeException('Pindahkan pemasok utama pada master bahan sebelum menonaktifkan pemasok.');
            }
            if (isset($validated['pasokan']) || isset($validated['bahan_ids'])) {
                $this->syncPasokan($supplier, $validated);
            }

            AuditLogger::record('update_supplier', $request->user(), $supplier, $supplier->kode_supplier, null, $supplier->only(['kode_supplier', 'nama', 'is_active']), $request);

            return back()->with('status', "Data supplier {$supplier->nama} berhasil diperbarui.");
        });
    }

    private function syncPasokan(Supplier $supplier, array $data): void
    {
        $rows = [];
        $current = $supplier->bahanBaku()->wherePivot('is_utama', true)->pluck('bahan_baku.id')->all();
        if (array_diff($current, $data['bahan_ids'] ?? [])) {
            throw new \RuntimeException('Tetapkan pemasok utama pengganti sebelum melepas bahan.');
        }
        foreach ($data['bahan_ids'] ?? [] as $id) {
            $attributes = $data['pasokan'][$id] ?? [];
            $material = BahanBaku::lockForUpdate()->findOrFail($id);
            $primary = $material->supplier()->wherePivot('is_utama', true)->first();
            if (! empty($attributes['is_utama']) && $primary && ! $primary->is($supplier)) {
                throw new \RuntimeException('Pemasok utama '.$material->nama.' sudah ditetapkan. Ubah melalui master bahan.');
            }
            $rows[$id] = [
                'harga_estimasi' => $attributes['harga_estimasi'] ?? 0,
                'lead_time_hari' => $attributes['lead_time_hari'] ?? 0,
                'min_order_qty' => $attributes['min_order_qty'] ?? 1,
                'is_utama' => $supplier->is_active && (! $primary || $primary->is($supplier)),
            ];
        }
        $supplier->bahanBaku()->sync($rows);
    }
}
