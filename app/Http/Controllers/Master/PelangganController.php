<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\AlamatPelanggan;
use App\Models\Pelanggan;
use App\Support\AuditLogger;
use App\Support\DocumentNumberGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PelangganController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Pelanggan::class);

        $search = trim((string) $request->string('q'));
        $status = (string) $request->string('status');

        $pelanggan = Pelanggan::query()
            ->with(['alamat'])
            ->withCount('penjualan')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('no_telepon', 'like', "%{$search}%")
                        ->orWhere('whatsapp', 'like', "%{$search}%")
                        ->orWhere('kode_pelanggan', 'like', "%{$search}%");
                });
            })
            ->when($status === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when($status === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('master.pelanggan.index', compact('pelanggan', 'search', 'status'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Pelanggan::class);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'tipe_pelanggan' => ['required', 'in:individu,perusahaan'],
            'no_telepon' => ['required', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'catatan' => ['nullable', 'string'],
            'label_alamat' => ['required', 'string', 'max:80'],
            'alamat_lengkap' => ['required', 'string'],
            'kota' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'string', 'max:15'],
        ]);

        $pelanggan = DB::transaction(function () use ($validated, $request) {
            $kode = DocumentNumberGenerator::next('pelanggan', 'kode_pelanggan', 'PLG');

            $pelanggan = Pelanggan::create([
                'kode_pelanggan' => $kode,
                'nama' => $validated['nama'],
                'tipe_pelanggan' => $validated['tipe_pelanggan'],
                'no_telepon' => $validated['no_telepon'],
                'whatsapp' => $validated['whatsapp'] ?? $validated['no_telepon'],
                'email' => $validated['email'] ?? null,
                'catatan' => $validated['catatan'] ?? null,
                'is_active' => true,
                'created_by' => $request->user()->id,
            ]);

            AlamatPelanggan::create([
                'pelanggan_id' => $pelanggan->id,
                'label_alamat' => $validated['label_alamat'],
                'nama_penerima' => $validated['nama'],
                'no_telepon' => $validated['no_telepon'],
                'alamat_lengkap' => $validated['alamat_lengkap'],
                'kota' => $validated['kota'] ?? null,
                'kode_pos' => $validated['kode_pos'] ?? null,
                'is_default' => true,
            ]);

            AuditLogger::record('create_pelanggan', $request->user(), $pelanggan, $pelanggan->kode_pelanggan, null, $pelanggan->toArray(), $request);

            return $pelanggan;
        });

        return redirect()->route('master.pelanggan.show', $pelanggan)
            ->with('status', "Pelanggan {$pelanggan->nama} berhasil ditambahkan.");
    }

    public function show(Pelanggan $pelanggan): View
    {
        $this->authorize('view', $pelanggan);

        $pelanggan->load(['alamat', 'penjualan' => fn ($q) => $q->latest()->limit(10)]);

        return view('master.pelanggan.show', compact('pelanggan'));
    }

    public function update(Request $request, Pelanggan $pelanggan): RedirectResponse
    {
        $this->authorize('update', $pelanggan);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'tipe_pelanggan' => ['required', 'in:individu,perusahaan'],
            'no_telepon' => ['required', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'catatan' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);

        $old = $pelanggan->only(['nama', 'tipe_pelanggan', 'no_telepon', 'is_active']);
        $pelanggan->update($validated);

        AuditLogger::record('update_pelanggan', $request->user(), $pelanggan, $pelanggan->kode_pelanggan, $old, $validated, $request);

        return back()->with('status', "Data pelanggan {$pelanggan->nama} berhasil diperbarui.");
    }

    public function storeAlamat(Request $request, Pelanggan $pelanggan): RedirectResponse
    {
        $this->authorize('update', $pelanggan);

        $validated = $request->validate([
            'label_alamat' => ['required', 'string', 'max:80'],
            'nama_penerima' => ['required', 'string', 'max:120'],
            'no_telepon' => ['required', 'string', 'max:30'],
            'alamat_lengkap' => ['required', 'string'],
            'kota' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'string', 'max:15'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($pelanggan, $validated, $request) {
            $isDefault = (bool) ($validated['is_default'] ?? false);
            if ($isDefault) {
                $pelanggan->alamat()->update(['is_default' => false]);
            }

            $pelanggan->alamat()->create([
                'label_alamat' => $validated['label_alamat'],
                'nama_penerima' => $validated['nama_penerima'],
                'no_telepon' => $validated['no_telepon'],
                'alamat_lengkap' => $validated['alamat_lengkap'],
                'kota' => $validated['kota'] ?? null,
                'kode_pos' => $validated['kode_pos'] ?? null,
                'is_default' => $isDefault,
            ]);

            AuditLogger::record('add_alamat_pelanggan', $request->user(), $pelanggan, $pelanggan->kode_pelanggan, null, $validated, $request);
        });

        return back()->with('status', 'Alamat pengiriman baru berhasil ditambahkan.');
    }
}
