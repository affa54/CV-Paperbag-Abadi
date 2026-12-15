<?php

namespace App\Http\Controllers\Penjualan;

use App\Enums\RoleCode;
use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\DetailPenjualan;
use App\Models\OpsiCustom;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pengiriman;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\RevisiCustom;
use App\Models\Satuan;
use App\Services\PricingService;
use App\Services\SalesService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class PenjualanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Penjualan::class);

        $search = trim((string) $request->string('q'));
        $jenis = (string) $request->string('jenis');
        $status = (string) $request->string('status');
        $dari = (string) $request->string('dari');
        $sampai = (string) $request->string('sampai');

        $transaksi = Penjualan::query()
            ->with(['pelanggan', 'pengiriman'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where('nomor_penjualan', 'like', "%{$search}%")
                    ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', "%{$search}%"));
            })
            ->when($jenis !== '', fn ($q) => $q->where('jenis_penjualan', $jenis))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($dari !== '', fn ($q) => $q->whereDate('tanggal_transaksi', '>=', $dari))
            ->when($sampai !== '', fn ($q) => $q->whereDate('tanggal_transaksi', '<=', $sampai))
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('penjualan.index', compact('transaksi', 'search', 'jenis', 'status', 'dari', 'sampai'));
    }

    public function createReadyStock(StockService $stockService, PricingService $pricingService): View
    {
        $this->authorize('create', Penjualan::class);

        $pelangganList = Pelanggan::query()->with('alamat')->where('is_active', true)->orderBy('nama')->get();

        $produkList = Produk::query()
            ->with(['satuan', 'hargaProduk' => fn ($q) => $q->where('is_active', true)->orderBy('min_qty')])
            ->where('jenis_produk', 'ready_stock')
            ->where('is_active', true)
            ->orderBy('nama')
            ->get()
            ->map(function (Produk $produk) use ($stockService) {
                $produk->setAttribute('stok_tersedia_live', $stockService->availableForProduk($produk->id));
                $produk->setAttribute('harga_aktif', (float) ($produk->hargaProduk->first()?->harga_satuan ?? 0));
                return $produk;
            });

        return view('penjualan.create_ready_stock', compact('pelangganList', 'produkList'));
    }

    public function storeReadyStock(Request $request, SalesService $salesService): RedirectResponse
    {
        $this->authorize('create', Penjualan::class);

        $validated = $request->validate([
            'pelanggan_id' => ['required', 'exists:pelanggan,id'],
            'alamat_pelanggan_id' => ['nullable', 'exists:alamat_pelanggan,id'],
            'sumber_pelayanan' => ['required', 'in:whatsapp,datang_langsung'],
            'metode_penyerahan' => ['required', 'in:dikirim,ambil_sendiri'],
            'tanggal_transaksi' => ['required', 'date'],
            'jadwal_pengiriman' => ['nullable', 'date'],
            'biaya_tambahan' => ['nullable', 'numeric', 'min:0'],
            'diskon' => ['nullable', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string'],
            'aksi' => ['required', 'in:draf,sahkan'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.produk_id' => ['required', 'exists:produk,id'],
            'items.*.jumlah_pcs' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $penjualan = $salesService->createReadyStock(
                $validated,
                $validated['aksi'] === 'sahkan',
                $request->user()
            );

            return redirect()
                ->route('penjualan.show', $penjualan)
                ->with('status', $validated['aksi'] === 'sahkan'
                    ? "Penjualan {$penjualan->nomor_penjualan} disahkan dan stok berhasil dialokasikan ke Gudang."
                    : "Draf penjualan {$penjualan->nomor_penjualan} berhasil disimpan tanpa mengubah stok.");
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function createCustom(PricingService $pricingService): View
    {
        $this->authorize('create', Penjualan::class);

        $pelangganList = Pelanggan::query()->with('alamat')->where('is_active', true)->orderBy('nama')->get();
        $produkList = Produk::query()->where('is_active', true)->orderBy('nama')->get();
        $bahanList = BahanBaku::query()->where('is_active', true)->orderBy('nama')->get();
        $opsiList = OpsiCustom::query()
            ->with(['tarifCustom' => fn ($q) => $q->where('is_active', true)->orderBy('min_qty')])
            ->where('is_active', true)
            ->orderBy('kategori')
            ->orderBy('nama_opsi')
            ->get();

        return view('penjualan.create_custom', compact('pelangganList', 'produkList', 'bahanList', 'opsiList'));
    }

    public function storeCustom(Request $request, SalesService $salesService): RedirectResponse
    {
        $this->authorize('create', Penjualan::class);

        $validated = $request->validate([
            'pelanggan_id' => ['required', 'exists:pelanggan,id'],
            'alamat_pelanggan_id' => ['nullable', 'exists:alamat_pelanggan,id'],
            'sumber_pelayanan' => ['required', 'in:whatsapp,datang_langsung'],
            'metode_penyerahan' => ['required', 'in:dikirim,ambil_sendiri'],
            'produk_id' => ['nullable', 'exists:produk,id'],
            'jenis_produk' => ['required', 'string', 'max:120'],
            'panjang_cm' => ['required', 'numeric', 'min:1'],
            'lebar_cm' => ['required', 'numeric', 'min:1'],
            'tinggi_cm' => ['required', 'numeric', 'min:1'],
            'bahan_baku_id' => ['nullable', 'exists:bahan_baku,id'],
            'spesifikasi_bahan' => ['required', 'string', 'max:160'],
            'warna' => ['nullable', 'string', 'max:80'],
            'cetakan' => ['nullable', 'string', 'max:120'],
            'tali' => ['nullable', 'string', 'max:120'],
            'finishing' => ['nullable', 'string', 'max:120'],
            'jumlah_pcs' => ['required', 'integer', 'min:1'],
            'target_selesai' => ['nullable', 'date'],
            'catatan_khusus' => ['nullable', 'string'],
            'opsi_ids' => ['nullable', 'array'],
            'opsi_ids.*' => ['exists:opsi_custom,id'],
            'harga_kesepakatan_total' => ['nullable', 'numeric', 'min:0'],
            'desain_file' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'max:10240'],
            'catatan_desain' => ['nullable', 'string'],
        ]);

        try {
            $penjualan = $salesService->createCustomOrder(
                $validated,
                $request->file('desain_file'),
                $request->user(),
            );

            return redirect()
                ->route('penjualan.show', $penjualan)
                ->with('status', "Pesanan Custom {$penjualan->nomor_penjualan} dan penawaran harga berhasil dibuat.");
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(Penjualan $penjualan): View
    {
        $this->authorize('view', $penjualan);

        $penjualan->load([
            'pelanggan.alamat',
            'alamatPelanggan',
            'pembuat',
            'pengesah',
            'detailPenjualan.produk',
            'detailPenjualan.revisiCustom.detailBiayaCustom',
            'detailPenjualan.revisiCustom.desainCustom',
            'detailPenjualan.permintaanProduksi.spkProduksi.tahapan',
            'penawaranHarga',
            'persetujuanPelanggan',
            'pembayaran.pencatat',
            'pembayaran.verifikator',
            'pembatalan',
            'alokasiStok.persediaan.lokasiPenyimpanan',
            'penyiapanBarang.detailPenyiapan',
            'pengeluaranBarang',
            'pengiriman.pengeluaranBarang',
            'riwayatStatus.user',
        ]);

        $pembayaranTercatat = (float) $penjualan->pembayaran->sum('nominal');
        $pembayaranTervalidasi = (float) $penjualan->pembayaran->where('status_verifikasi', 'tervalidasi')->sum('nominal');
        $sisaPembayaran = max(0.0, (float) $penjualan->total_harga - $pembayaranTervalidasi);

        return view('penjualan.show', compact(
            'penjualan',
            'pembayaranTercatat',
            'pembayaranTervalidasi',
            'sisaPembayaran',
        ));
    }

    public function sahkan(Request $request, Penjualan $penjualan, SalesService $salesService): RedirectResponse
    {
        $this->authorize('update', $penjualan);

        try {
            if ($penjualan->jenis_penjualan === 'ready_stock') {
                $salesService->sahkanReadyStock($penjualan, $request->user());
                $msg = "Penjualan Ready Stock {$penjualan->nomor_penjualan} disahkan.";
            } else {
                $salesService->sahkanCustom($penjualan, $request->user());
                $msg = "Penjualan Custom {$penjualan->nomor_penjualan} disahkan dan permintaan produksi dikirim ke Kepala Produksi.";
            }

            return back()->with('status', $msg);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function uploadDesain(Request $request, RevisiCustom $revisi, SalesService $salesService): RedirectResponse
    {
        $this->authorize('update', $revisi->detailPenjualan->penjualan);

        $validated = $request->validate([
            'desain_file' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'max:10240'],
            'catatan_desain' => ['nullable', 'string'],
        ], [
            'desain_file.required' => 'Pilih file desain terlebih dahulu sebelum menekan tombol Unggah.',
            'desain_file.mimes' => 'Format file desain harus PDF, PNG, JPG, JPEG, atau WEBP.',
            'desain_file.max' => 'Ukuran file desain maksimal 10 MB.',
        ]);

        $salesService->uploadDesain($revisi, $request->file('desain_file'), $validated['catatan_desain'] ?? null, $request->user());

        return back()->with('status', 'Versi desain baru berhasil diunggah.');
    }

    public function storePersetujuan(Request $request, Penjualan $penjualan, SalesService $salesService): RedirectResponse
    {
        $this->authorize('update', $penjualan);

        $validated = $request->validate([
            'kanal_persetujuan' => ['required', 'in:whatsapp,tatap_muka'],
            'disetujui_pada' => ['required', 'date'],
            'bukti_file' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:4096'],
            'catatan' => ['nullable', 'string'],
        ]);

        try {
            $salesService->recordCustomerApproval($penjualan, $validated, $request->file('bukti_file'), $request->user());
            return back()->with('status', 'Persetujuan pelanggan atas desain dan harga telah dicatat.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function storePembayaran(Request $request, Penjualan $penjualan, SalesService $salesService): RedirectResponse
    {
        $this->authorize('update', $penjualan);

        $validated = $request->validate([
            'tanggal_bayar' => ['required', 'date'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'metode_pembayaran' => ['required', 'in:transfer,tunai,qris'],
            'jenis_pembayaran' => ['required', 'in:dp,termin,pelunasan'],
            'bukti_file' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:4096'],
            'catatan' => ['nullable', 'string'],
        ]);

        $salesService->recordPayment($penjualan, $validated, $request->file('bukti_file'), $request->user());

        return back()->with('status', 'Bukti pembayaran dicatat dan menunggu verifikasi Asisten Pimpinan.');
    }

    public function verifyPembayaran(Request $request, Pembayaran $pembayaran, SalesService $salesService): RedirectResponse
    {
        $this->authorize('verify-payment');

        $validated = $request->validate([
            'status_verifikasi' => ['required', 'in:tervalidasi,ditolak'],
            'catatan' => ['nullable', 'string'],
        ]);

        try {
            $salesService->verifyPayment($pembayaran, $validated['status_verifikasi'], $validated['catatan'] ?? null, $request->user());
            return back()->with('status', "Pembayaran {$pembayaran->nomor_pembayaran} telah {$validated['status_verifikasi']}.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function requestPembatalan(Request $request, Penjualan $penjualan, SalesService $salesService): RedirectResponse
    {
        $this->authorize('update', $penjualan);

        $validated = $request->validate([
            'alasan' => ['required', 'string', 'min:5'],
        ]);

        try {
            $salesService->requestCancellation($penjualan, $validated['alasan'], $request->user());
            return back()->with('status', 'Pengajuan pembatalan berhasil diproses.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function updatePengiriman(Request $request, Pengiriman $pengiriman, SalesService $salesService): RedirectResponse
    {
        $this->authorize('update', $pengiriman->penjualan);

        $validated = $request->validate([
            'metode_penyerahan' => ['required', 'in:dikirim,ambil_sendiri'],
            'pihak_pengirim' => ['nullable', 'string', 'max:120'],
            'nomor_resi' => ['nullable', 'string', 'max:100'],
            'tanggal_kirim' => ['required', 'date'],
            'catatan' => ['nullable', 'string'],
        ]);

        try {
            $salesService->updateDelivery($pengiriman, $validated, $request->user());
            return back()->with('status', 'Data pengiriman berhasil diperbarui.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function confirmPenerimaanPelanggan(Request $request, Pengiriman $pengiriman, SalesService $salesService): RedirectResponse
    {
        $this->authorize('update', $pengiriman->penjualan);

        $validated = $request->validate([
            'tanggal_diterima' => ['required', 'date'],
            'nama_penerima' => ['required', 'string', 'max:120'],
            'bukti_file' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:4096'],
            'catatan' => ['nullable', 'string'],
        ]);

        try {
            $salesService->confirmCustomerReceipt($pengiriman, $validated, $request->file('bukti_file'), $request->user());
            return back()->with('status', 'Bukti penerimaan pelanggan tercatat. Transaksi dinyatakan selesai.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
