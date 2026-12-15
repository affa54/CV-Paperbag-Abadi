<?php

namespace App\Http\Controllers\Penjualan;

use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\OpsiCustom;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\PenawaranHarga;
use App\Models\Pengiriman;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\RevisiCustom;
use App\Services\PricingService;
use App\Services\SalesService;
use App\Services\StockService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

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

    public function createReadyStock(StockService $stockService, ?Penjualan $draft = null): View
    {
        $this->authorize('create', Penjualan::class);
        if ($draft) {
            $this->authorize('update', $draft);
            abort_unless($draft->canEditReadyDraft(), 409, 'Draf sudah diproses atau memiliki pembayaran.');
        }

        $pelangganList = Pelanggan::query()->with('alamat')->where('is_active', true)->orderBy('nama')->get();

        $produkList = Produk::query()
            ->with('hargaAktif')
            ->where('jenis_produk', 'ready_stock')
            ->where('is_active', true)
            ->orderBy('nama')
            ->get();
        $stockService->loadProductStock($produkList);

        return view('penjualan.create_ready_stock', compact('pelangganList', 'produkList', 'draft'));
    }

    private function deliveryRules(): array
    {
        return [
            'form_id' => ['sometimes', 'uuid', 'unique:penjualan,form_id'],
            'pelanggan_id' => ['required', 'integer', 'exists:pelanggan,id,is_active,1'],
            'simpan_alamat' => ['sometimes', 'boolean'],
            'alamat_pelanggan_id' => ['exclude_unless:metode_penyerahan,dikirim', 'nullable', 'integer', 'exists:alamat_pelanggan,id'],
            'alamat_pengiriman' => ['exclude_unless:metode_penyerahan,dikirim', 'required_without:alamat_pelanggan_id', 'nullable', 'string', 'max:1000'],
            'nama_penerima' => ['exclude_unless:metode_penyerahan,dikirim', 'nullable', 'string', 'max:120'],
            'telepon_penerima' => ['exclude_unless:metode_penyerahan,dikirim', 'nullable', 'string', 'max:30'],
        ];
    }

    public function storeReadyStock(Request $request, SalesService $salesService, ?Penjualan $draft = null): RedirectResponse
    {
        $this->authorize('create', Penjualan::class);
        if ($draft) {
            $this->authorize('update', $draft);
        }

        $validated = $request->validate([
            ...$this->deliveryRules(),
            'sumber_pelayanan' => ['required', 'in:whatsapp,datang_langsung'],
            'metode_penyerahan' => ['required', 'in:dikirim,ambil_sendiri'],
            'versi_draf' => [$draft ? 'required' : 'prohibited', 'string', 'size:64'],
            'tanggal_transaksi' => ['required', 'date'],
            'jadwal_pengiriman' => ['nullable', 'date', 'after_or_equal:tanggal_transaksi'],
            'biaya_tambahan' => ['nullable', 'numeric', 'min:0'],
            'diskon' => ['nullable', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string'],
            'aksi' => ['required', 'in:draf,sahkan'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.produk_id' => ['required', 'distinct', 'exists:produk,id,jenis_produk,ready_stock,is_active,1'],
            'items.*.jumlah_pcs' => ['required', 'integer', 'min:1'],
        ], ['form_id.unique' => 'Pesanan ini sudah tersimpan. Periksa daftar transaksi sebelum membuat pesanan baru.', 'alamat_pengiriman.required_without' => 'Ketik alamat pengiriman atau gunakan alamat pelanggan yang tersimpan.']);

        $penjualan = $salesService->createReadyStock(
            $validated,
            $validated['aksi'] === 'sahkan',
            $request->user(),
            $draft,
        );

        return redirect()
            ->route('penjualan.show', $penjualan)
            ->with('status', $validated['aksi'] === 'sahkan'
                ? "Penjualan {$penjualan->nomor_penjualan} disahkan dan stok berhasil dialokasikan ke Gudang."
                : "Draf penjualan {$penjualan->nomor_penjualan} berhasil disimpan tanpa mengubah stok.");
    }

    public function createCustom(): View
    {
        $this->authorize('create', Penjualan::class);

        $pelangganList = Pelanggan::query()->with('alamat')->where('is_active', true)->orderBy('nama')->get();
        $produkList = Produk::query()->where('is_active', true)->where('jenis_produk', 'custom_template')->orderBy('nama')->get();
        $bahanList = BahanBaku::query()->where('is_active', true)->orderBy('nama')->get();
        $opsiList = OpsiCustom::query()
            ->where('is_active', true)
            ->orderBy('kategori')
            ->orderBy('nama_opsi')
            ->get();

        return view('penjualan.create_custom', compact('pelangganList', 'produkList', 'bahanList', 'opsiList'));
    }

    public function estimasi(Request $request, PricingService $pricing): JsonResponse
    {
        $data = $request->validate([
            'jumlah_pcs' => 'required|integer|min:1',
            'opsi_ids' => 'nullable|array',
            'opsi_ids.*' => 'integer|distinct|exists:opsi_custom,id',
            'produk_id' => 'nullable|integer|exists:produk,id,jenis_produk,custom_template,is_active,1',
            'bahan_baku_id' => 'nullable|integer|exists:bahan_baku,id',
        ]);

        return response()->json($pricing->calculateCustomPrice($data['jumlah_pcs'], $data['opsi_ids'] ?? [], $data['produk_id'] ?? null, $data['bahan_baku_id'] ?? null));

    }

    public function storeCustom(Request $request, SalesService $salesService): RedirectResponse
    {
        $this->authorize('create', Penjualan::class);

        $validated = $request->validate([
            ...$this->deliveryRules(),
            'sumber_pelayanan' => ['required', 'in:whatsapp,datang_langsung'],
            'metode_penyerahan' => ['required', 'in:dikirim,ambil_sendiri'],
            'produk_id' => ['nullable', 'exists:produk,id,jenis_produk,custom_template,is_active,1'],
            'jenis_produk' => ['required', 'string', 'max:120'],
            'panjang_cm' => ['required', 'numeric', 'min:1'],
            'lebar_cm' => ['required', 'numeric', 'min:1'],
            'tinggi_cm' => ['required', 'numeric', 'min:1'],
            'bahan_baku_id' => ['nullable', 'exists:bahan_baku,id,is_active,1'],
            'spesifikasi_bahan' => ['required', 'string', 'max:160'],
            'warna' => ['nullable', 'string', 'max:80'],
            'cetakan' => ['nullable', 'string', 'max:120'],
            'tali' => ['nullable', 'string', 'max:120'],
            'finishing' => ['nullable', 'string', 'max:120'],
            'jumlah_pcs' => ['required', 'integer', 'min:1'],
            'target_selesai' => ['nullable', 'date', 'after_or_equal:today'],
            'jadwal_pengiriman' => ['nullable', 'date', 'after_or_equal:today'],
            'catatan_khusus' => ['nullable', 'string'],
            'opsi_ids' => ['nullable', 'array'],
            'opsi_ids.*' => ['integer', 'distinct', 'exists:opsi_custom,id,is_active,1'],
            'harga_kesepakatan_total' => ['prohibited'],
            'desain_file' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'extensions:pdf,png,jpg,jpeg,webp', 'max:10240'],
            'catatan_desain' => ['nullable', 'string'],
        ], ['form_id.unique' => 'Pesanan ini sudah tersimpan. Periksa daftar transaksi sebelum membuat pesanan baru.', 'alamat_pengiriman.required_without' => 'Ketik alamat pengiriman atau gunakan alamat pelanggan yang tersimpan.']);

        $penjualan = $salesService->createCustomOrder(
            $validated,
            $request->file('desain_file'),
            $request->user(),
        );

        return redirect()
            ->route('penjualan.show', $penjualan)
            ->with('status', "Pesanan Custom {$penjualan->nomor_penjualan} dan penawaran harga berhasil dibuat.");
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
            'persetujuanPelanggan.pencatat', 'persetujuanPelanggan.desainCustom', 'persetujuanPelanggan.penawaranHarga',
            'pembayaran.pencatat',
            'pembayaran.verifikator',
            'pembatalan.pengaju', 'pembatalan.konfirmator',
            'alokasiStok.persediaan.lokasiPenyimpanan',
            'penyiapanBarang.detailPenyiapan',
            'pengeluaranBarang',
            'pengiriman.pengeluaranBarang',
            'riwayatStatus.user',
        ]);

        $pembayaranTercatat = (float) $penjualan->pembayaran->where('status_verifikasi', '!=', 'ditolak')->sum('nominal');
        $pembayaranTervalidasi = $penjualan->verifiedTotal();
        $sisaPembayaran = max(0.0, (float) $penjualan->total_harga - $pembayaranTervalidasi);

        $opsiRevisi = $penjualan->jenis_penjualan === 'custom' && (! $penjualan->disahkan_at || $penjualan->status->value === 'disahkan')
            ? OpsiCustom::where('is_active', true)->orderBy('kategori')->orderBy('nama_opsi')->get() : collect();

        return view('penjualan.show', compact(
            'penjualan',
            'opsiRevisi',
            'pembayaranTercatat',
            'pembayaranTervalidasi',
            'sisaPembayaran',
        ));
    }

    public function sahkan(Request $request, Penjualan $penjualan, SalesService $salesService): RedirectResponse
    {
        $this->authorize('update', $penjualan);

        if ($penjualan->jenis_penjualan === 'ready_stock') {
            $salesService->sahkanReadyStock($penjualan, $request->user());
            $msg = "Penjualan Ready Stock {$penjualan->nomor_penjualan} disahkan.";
        } else {
            $salesService->sahkanCustom($penjualan, $request->user());
            $msg = "Penjualan Custom {$penjualan->nomor_penjualan} disahkan dan permintaan produksi dikirim ke Kepala Produksi.";
        }

        return back()->with('status', $msg);
    }

    public function uploadDesain(Request $request, RevisiCustom $revisi, SalesService $salesService): RedirectResponse
    {
        $this->authorize('update', $revisi->detailPenjualan->penjualan);

        $validated = $request->validate([
            'desain_file' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'extensions:pdf,png,jpg,jpeg,webp', 'max:10240'],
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
            'kanal_persetujuan' => ['required', 'in:whatsapp,tatap_muka,dokumen,email,lainnya'],
            'desain_custom_id' => ['required', 'integer'],
            'penawaran_harga_id' => ['required', 'integer'],
            'disetujui_pada' => ['required', 'date', 'before_or_equal:now'],
            'bukti_file' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'extensions:pdf,png,jpg,jpeg,webp', 'max:4096'],
            'bukti_harga' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'extensions:pdf,png,jpg,jpeg,webp', 'max:4096'],
            'catatan' => ['nullable', 'string'],
        ]);

        $salesService->recordCustomerApproval($penjualan, $validated, $request->file('bukti_file'), $request->user());

        return back()->with('status', 'Persetujuan pelanggan atas desain dan harga telah dicatat.');
    }

    public function storePembayaran(Request $request, Penjualan $penjualan, SalesService $salesService): RedirectResponse
    {
        $this->authorize('update', $penjualan);

        $validated = $request->validate([
            'tanggal_bayar' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'nominal' => ['required', 'numeric', 'decimal:0,2', 'min:1'],
            'saldo_sebelum' => ['nullable', 'numeric', 'min:0'],
            'metode_pembayaran' => ['required', 'in:transfer,tunai,qris'],
            'jenis_pembayaran' => ['required', 'in:dp,termin,pelunasan'],
            'bukti_file' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'extensions:pdf,png,jpg,jpeg,webp', 'max:4096'],
            'catatan' => ['nullable', 'string'],
        ]);

        $validated['saldo_sebelum'] ??= $validated['nominal'];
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

        $salesService->verifyPayment($pembayaran, $validated['status_verifikasi'], $validated['catatan'] ?? null, $request->user());

        return back()->with('status', "Pembayaran {$pembayaran->nomor_pembayaran} telah {$validated['status_verifikasi']}.");
    }

    public function requestPembatalan(Request $request, Penjualan $penjualan, SalesService $salesService): RedirectResponse
    {
        $this->authorize('update', $penjualan);

        $validated = $request->validate([
            'alasan' => ['required', 'string', 'min:5'],
        ]);

        $salesService->requestCancellation($penjualan, $validated['alasan'], $request->user());

        return back()->with('status', 'Pengajuan pembatalan berhasil diproses.');
    }

    public function confirmSchedule(Request $request, Penjualan $penjualan, SalesService $salesService): RedirectResponse
    {
        $this->authorize('update', $penjualan);

        $data = $request->validate([
            'tanggal_disepakati' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);
        $salesService->confirmSchedule($penjualan, $data['tanggal_disepakati'], $request->user());

        return back()->with('status', 'Jadwal penyerahan telah dikonfirmasi.');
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

        $salesService->updateDelivery($pengiriman, $validated, $request->user());

        return back()->with('status', 'Data pengiriman berhasil diperbarui.');
    }

    public function confirmPenerimaanPelanggan(Request $request, Pengiriman $pengiriman, SalesService $salesService): RedirectResponse
    {
        $this->authorize('update', $pengiriman->penjualan);

        $validated = $request->validate([
            'tanggal_diterima' => ['required', 'date', 'before_or_equal:now'],
            'nama_penerima' => ['required', 'string', 'max:120'],
            'bukti_file' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'extensions:pdf,png,jpg,jpeg,webp', 'max:4096'],
            'catatan' => ['nullable', 'string'],
        ]);

        $salesService->confirmCustomerReceipt($pengiriman, $validated, $request->file('bukti_file'), $request->user());

        return back()->with('status', 'Bukti penerimaan pelanggan tercatat. Transaksi dinyatakan selesai.');
    }

    public function penawaran(Penjualan $penjualan, PenawaranHarga $penawaran): Response
    {
        $this->authorize('view', $penjualan);
        abort_unless($penawaran->penjualan_id === $penjualan->id, 404);
        $revision = $penawaran->revisiCustom()->with('detailBiayaCustom')->firstOrFail();

        return Pdf::loadView('pdf.penawaran', ['sale' => $penjualan, 'offer' => $penawaran, 'revision' => $revision])
            ->setPaper('a4')->stream('Penawaran-'.$penawaran->nomor_penawaran.'.pdf');
    }

    public function nota(Penjualan $penjualan): Response
    {
        $this->authorize('view', $penjualan);
        abort_unless($penjualan->canIssueReceipt(), 409, 'Nota hanya tersedia untuk penjualan yang telah disahkan.');
        $penjualan->load(['pelanggan', 'alamatPelanggan', 'detailPenjualan', 'pembayaran', 'pengesah']);

        return Pdf::loadView('pdf.nota', ['sale' => $penjualan])
            ->setPaper('a4')->download('Nota-'.str_replace('/', '-', $penjualan->nomor_penjualan).'.pdf');
    }

    public function revisi(Request $request, Penjualan $penjualan, SalesService $sales): RedirectResponse
    {
        $this->authorize('update', $penjualan);
        $data = $request->validate([
            'jumlah_pcs' => 'required|integer|min:1',
            'harga_kesepakatan_total' => ['prohibited'],
            'target_selesai' => 'required|date|after_or_equal:today',
            'catatan_khusus' => [$penjualan->disahkan_at ? 'required' : 'nullable', 'string', 'max:1000'],
            'bukti_perubahan' => [$penjualan->disahkan_at ? 'required' : 'nullable', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'extensions:pdf,png,jpg,jpeg,webp', 'max:4096'],
            'panjang_cm' => ['sometimes', 'required', 'numeric', 'min:1'],
            'lebar_cm' => ['sometimes', 'required', 'numeric', 'min:1'],
            'tinggi_cm' => ['sometimes', 'required', 'numeric', 'min:1'],
            'spesifikasi_bahan' => ['sometimes', 'required', 'string', 'max:160'],
            'warna' => ['nullable', 'string', 'max:80'],
            'cetakan' => ['nullable', 'string', 'max:120'],
            'tali' => ['nullable', 'string', 'max:120'],
            'finishing' => ['nullable', 'string', 'max:120'],
            'opsi_ids' => ['sometimes', 'array'],
            'opsi_ids.*' => ['integer', 'distinct', 'exists:opsi_custom,id,is_active,1'],
        ]);
        $data['opsi_ids'] ??= [];
        $sales->createRevision($penjualan->detailPenjualan()->firstOrFail(), $data, $request->user());

        return back()->with('status', 'Revisi dan penawaran baru dicatat. Unggah desain dan bukti untuk versi ini.');
    }
}
