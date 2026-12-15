<?php

use App\Enums\RoleCode;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BerkasController;
use App\Http\Controllers\Dashboard\RoleDashboardController;
use App\Http\Controllers\Gudang\GudangController;
use App\Http\Controllers\Gudang\PengadaanController;
use App\Http\Controllers\Laporan\LaporanController;
use App\Http\Controllers\Master\BahanBakuController;
use App\Http\Controllers\Master\PelangganController;
use App\Http\Controllers\Master\ProdukController;
use App\Http\Controllers\Master\SupplierController;
use App\Http\Controllers\Master\UserManagementController;
use App\Http\Controllers\Penjualan\HargaController;
use App\Http\Controllers\Penjualan\PenjualanController;
use App\Http\Controllers\Produksi\ProduksiController;
use App\Http\Controllers\Produksi\QcController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    $user = $request->user();

    if (! $user) {
        return redirect()->route('login');
    }

    return redirect()->route($user->dashboardRouteName());
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:12,1')->name('login.store');
});

Route::middleware(['auth', 'active.user'])->group(function (): void {
    Route::get('/berkas/{jenis}/{id}', BerkasController::class)->whereNumber('id')->name('berkas');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', function (Request $request) {
        return redirect()->route($request->user()->dashboardRouteName());
    })->name('dashboard');

    // 8 Role Dashboards
    Route::get('/pimpinan/dashboard', [RoleDashboardController::class, 'pimpinan'])
        ->middleware('role:'.RoleCode::PIMPINAN->value)
        ->name('dashboard.pimpinan');

    Route::get('/asisten-pimpinan/dashboard', [RoleDashboardController::class, 'asistenPimpinan'])
        ->middleware('role:'.RoleCode::ASISTEN_PIMPINAN->value)
        ->name('dashboard.asisten-pimpinan');

    Route::get('/penjualan/dashboard', [RoleDashboardController::class, 'penjualan'])
        ->middleware('role:'.RoleCode::ADMIN_PENJUALAN->value)
        ->name('dashboard.penjualan');

    Route::get('/produksi/dashboard', [RoleDashboardController::class, 'kepalaProduksi'])
        ->middleware('role:'.RoleCode::KEPALA_PRODUKSI->value)
        ->name('dashboard.produksi');

    Route::get('/operator/dashboard', [RoleDashboardController::class, 'operatorProduksi'])
        ->middleware('role:'.RoleCode::OPERATOR_PRODUKSI->value)
        ->name('dashboard.operator');

    Route::get('/qc/dashboard', [RoleDashboardController::class, 'stafQc'])
        ->middleware('role:'.RoleCode::STAF_QC->value)
        ->name('dashboard.qc');

    Route::get('/gudang/dashboard', [RoleDashboardController::class, 'kepalaGudang'])
        ->middleware('role:'.RoleCode::KEPALA_GUDANG->value)
        ->name('dashboard.gudang');

    Route::get('/petugas-gudang/dashboard', [RoleDashboardController::class, 'petugasGudang'])
        ->middleware('role:'.RoleCode::PETUGAS_GUDANG->value)
        ->name('dashboard.petugas-gudang');

    // Master Data & Akun Pegawai
    Route::prefix('master')->name('master.')->group(function (): void {
        Route::middleware('role:'.RoleCode::ASISTEN_PIMPINAN->value)->group(function (): void {
            Route::get('/pegawai', [UserManagementController::class, 'index'])->name('users.index');
            Route::post('/pegawai', [UserManagementController::class, 'store'])->name('users.store');
            Route::put('/pegawai/{user}', [UserManagementController::class, 'update'])->name('users.update');
        });

        Route::middleware('role:'.implode(',', [RoleCode::ADMIN_PENJUALAN->value, RoleCode::ASISTEN_PIMPINAN->value, RoleCode::PIMPINAN->value]))->group(function (): void {
            Route::get('/pelanggan', [PelangganController::class, 'index'])->name('pelanggan.index');
            Route::get('/pelanggan/{pelanggan}', [PelangganController::class, 'show'])->name('pelanggan.show');
        });

        Route::middleware('role:'.RoleCode::ADMIN_PENJUALAN->value)->group(function (): void {
            Route::post('/pelanggan', [PelangganController::class, 'store'])->name('pelanggan.store');
            Route::put('/pelanggan/{pelanggan}', [PelangganController::class, 'update'])->name('pelanggan.update');
            Route::post('/pelanggan/{pelanggan}/alamat', [PelangganController::class, 'storeAlamat'])->name('pelanggan.alamat.store');
        });

        Route::middleware('role:'.implode(',', [RoleCode::PIMPINAN->value, RoleCode::ASISTEN_PIMPINAN->value, RoleCode::ADMIN_PENJUALAN->value, RoleCode::KEPALA_PRODUKSI->value, RoleCode::KEPALA_GUDANG->value]))->group(function (): void {
            Route::get('/produk', [ProdukController::class, 'index'])->name('produk.index');
            Route::post('/produk/katalog-pdf', [ProdukController::class, 'katalogPdf'])->name('produk.katalog-pdf');
        });

        Route::middleware('role:'.implode(',', [RoleCode::ASISTEN_PIMPINAN->value, RoleCode::ADMIN_PENJUALAN->value]))->group(function (): void {
            Route::post('/produk', [ProdukController::class, 'store'])->name('produk.store');
            Route::put('/produk/{produk}', [ProdukController::class, 'update'])->name('produk.update');
        });

        Route::middleware('role:'.implode(',', [RoleCode::PIMPINAN->value, RoleCode::ASISTEN_PIMPINAN->value, RoleCode::KEPALA_PRODUKSI->value, RoleCode::KEPALA_GUDANG->value, RoleCode::PETUGAS_GUDANG->value]))->group(function (): void {
            Route::get('/bahan-baku', [BahanBakuController::class, 'index'])->name('bahan.index');
        });

        Route::middleware('role:'.RoleCode::KEPALA_GUDANG->value)->group(function (): void {
            Route::post('/bahan-baku', [BahanBakuController::class, 'store'])->name('bahan.store');
            Route::put('/bahan-baku/{bahan}', [BahanBakuController::class, 'update'])->name('bahan.update');
            Route::post('/supplier', [SupplierController::class, 'store'])->name('supplier.store');
            Route::put('/supplier/{supplier}', [SupplierController::class, 'update'])->name('supplier.update');
        });

        Route::middleware('role:'.implode(',', [RoleCode::PIMPINAN->value, RoleCode::ASISTEN_PIMPINAN->value, RoleCode::KEPALA_GUDANG->value, RoleCode::PETUGAS_GUDANG->value]))->group(function (): void {
            Route::get('/supplier', [SupplierController::class, 'index'])->name('supplier.index');
        });
    });

    // Penetapan Harga & Modul Penjualan
    Route::prefix('penjualan')->name('penjualan.')->group(function (): void {
        Route::middleware('can:manage-pricing')->group(function (): void {
            Route::get('/harga', [HargaController::class, 'index'])->name('harga.index');
            Route::post('/harga/produk', [HargaController::class, 'storeHargaProduk'])->name('harga.produk.store');
            Route::post('/harga/dasar-custom', [HargaController::class, 'storeHargaDasarCustom'])->name('harga.dasar-custom.store');
            Route::post('/harga/tarif-custom', [HargaController::class, 'storeTarifCustom'])->name('harga.tarif-custom.store');
            Route::post('/harga/{usulan}/keputusan', [HargaController::class, 'decide'])->middleware('can:approve-pricing')->name('harga.decide');
        });

        Route::middleware('role:'.RoleCode::ASISTEN_PIMPINAN->value)->group(function (): void {
            Route::post('/pembayaran/{pembayaran}/verify', [PenjualanController::class, 'verifyPembayaran'])->name('pembayaran.verify');
        });

        Route::middleware('role:'.implode(',', [RoleCode::PIMPINAN->value, RoleCode::ASISTEN_PIMPINAN->value, RoleCode::ADMIN_PENJUALAN->value]))->group(function (): void {
            Route::get('/transaksi', [PenjualanController::class, 'index'])->name('index');
            Route::get('/transaksi/{penjualan}', [PenjualanController::class, 'show'])->name('show');
            Route::get('/transaksi/{penjualan}/nota', [PenjualanController::class, 'nota'])->name('nota');
            Route::get('/transaksi/{penjualan}/penawaran/{penawaran}', [PenjualanController::class, 'penawaran'])->name('penawaran');
        });

        Route::middleware('role:'.RoleCode::ADMIN_PENJUALAN->value)->group(function (): void {
            Route::get('/ready-stock/buat', [PenjualanController::class, 'createReadyStock'])->name('ready-stock.create');
            Route::post('/ready-stock', [PenjualanController::class, 'storeReadyStock'])->name('ready-stock.store');
            Route::get('/ready-stock/{draft}/ubah', [PenjualanController::class, 'createReadyStock'])->name('ready-stock.edit');
            Route::put('/ready-stock/{draft}', [PenjualanController::class, 'storeReadyStock'])->name('ready-stock.update');
            Route::get('/custom/buat', [PenjualanController::class, 'createCustom'])->name('custom.create');
            Route::post('/custom/estimasi', [PenjualanController::class, 'estimasi'])->name('custom.estimasi');
            Route::post('/custom', [PenjualanController::class, 'storeCustom'])->name('custom.store');
            Route::post('/transaksi/{penjualan}/sahkan', [PenjualanController::class, 'sahkan'])->name('sahkan');
            Route::post('/transaksi/{penjualan}/jadwal', [PenjualanController::class, 'confirmSchedule'])->name('jadwal');
            Route::post('/transaksi/{penjualan}/revisi', [PenjualanController::class, 'revisi'])->name('revisi');
            Route::post('/custom/revisi/{revisi}/desain', [PenjualanController::class, 'uploadDesain'])->name('custom.desain.store');
            Route::post('/transaksi/{penjualan}/persetujuan', [PenjualanController::class, 'storePersetujuan'])->name('persetujuan.store');
            Route::post('/transaksi/{penjualan}/pembayaran', [PenjualanController::class, 'storePembayaran'])->name('pembayaran.store');
            Route::post('/transaksi/{penjualan}/pembatalan', [PenjualanController::class, 'requestPembatalan'])->name('pembatalan.store');
            Route::post('/pengiriman/{pengiriman}', [PenjualanController::class, 'updatePengiriman'])->name('pengiriman.update');
            Route::post('/pengiriman/{pengiriman}/terima', [PenjualanController::class, 'confirmPenerimaanPelanggan'])->name('pengiriman.terima');
        });
    });

    // Modul Produksi
    Route::prefix('produksi')->name('produksi.')->group(function (): void {
        Route::middleware('role:'.implode(',', [RoleCode::KEPALA_PRODUKSI->value, RoleCode::PIMPINAN->value]))->group(function (): void {
            Route::get('/permintaan-custom', [ProduksiController::class, 'permintaanIndex'])->name('permintaan.index');
            Route::get('/spk', [ProduksiController::class, 'spkIndex'])->name('spk.index');
            Route::get('/spk/{spk}/pdf', [ProduksiController::class, 'spkPdf'])->name('spk.pdf');
        });

        Route::middleware('role:'.implode(',', [RoleCode::KEPALA_PRODUKSI->value, RoleCode::PIMPINAN->value, RoleCode::OPERATOR_PRODUKSI->value, RoleCode::STAF_QC->value]))->group(function (): void {
            Route::get('/spk/{spk}', [ProduksiController::class, 'spkShow'])->name('spk.show');
        });

        Route::middleware('role:'.RoleCode::KEPALA_PRODUKSI->value)->group(function (): void {
            Route::post('/permintaan-custom/{permintaan}/validasi', [ProduksiController::class, 'validatePermintaan'])->name('permintaan.validate');
            Route::post('/permintaan-custom/{permintaan}/terbitkan-spk', [ProduksiController::class, 'storeSpkCustom'])->name('permintaan.terbitkan-spk');
            Route::post('/spk/restock', [ProduksiController::class, 'storeSpkRestock'])->name('spk.restock.store');
            Route::post('/spk/{spk}/terbitkan', [ProduksiController::class, 'publishDraft'])->name('spk.publish');
            Route::post('/spk/{spk}/jadwal', [ProduksiController::class, 'scheduleSpk'])->name('spk.schedule');
            Route::post('/spk/{spk}/bom', [ProduksiController::class, 'saveBom'])->name('spk.bom.store');
            Route::post('/spk/{spk}/permintaan-bahan', [ProduksiController::class, 'storePermintaanBahan'])->name('spk.permintaan-bahan.store');
            Route::post('/tahap/{tahap}/operator', [ProduksiController::class, 'assignOperators'])->name('tahap.assign');
            Route::post('/spk/{spk}/tutup', [ProduksiController::class, 'closeSpk'])->name('spk.close');
        });

        Route::middleware('role:'.RoleCode::OPERATOR_PRODUKSI->value)->group(function (): void {
            Route::get('/pekerjaan-saya', [ProduksiController::class, 'operatorTasks'])->name('operator.tasks');
            Route::post('/tahap/{tahap}/progres', [ProduksiController::class, 'storeProgres'])->name('operator.progres');
            Route::post('/tahap/{tahap}/ajukan-qc', [ProduksiController::class, 'submitQc'])->name('operator.ajukan-qc');
            Route::post('/rework/{rework}', [ProduksiController::class, 'submitRework'])->name('operator.rework');
        });

        Route::middleware('role:'.implode(',', [RoleCode::OPERATOR_PRODUKSI->value, RoleCode::KEPALA_PRODUKSI->value]))->group(function (): void {
            Route::post('/spk/{spk}/serah-terima', [ProduksiController::class, 'submitHandover'])->name('spk.serah-terima');
            Route::post('/spk/{spk}/pengembalian-bahan', [ProduksiController::class, 'storePengembalianBahan'])->name('spk.pengembalian-bahan');
        });
    });

    // Modul Quality Control
    Route::prefix('qc')->name('qc.')->group(function (): void {
        Route::middleware('role:'.implode(',', [RoleCode::STAF_QC->value, RoleCode::KEPALA_PRODUKSI->value, RoleCode::PIMPINAN->value]))->group(function (): void {
            Route::get('/antrean', [QcController::class, 'index'])->name('index');
            Route::get('/antrean/{pengajuan}', [QcController::class, 'show'])->name('show');
            Route::get('/rusak-permanen', [QcController::class, 'rusakPermanenIndex'])->name('rusak-permanen.index');
        });

        Route::middleware('role:'.RoleCode::STAF_QC->value)->group(function (): void {
            Route::post('/antrean/{pengajuan}/periksa', [QcController::class, 'storeInspection'])->name('inspect.store');
            Route::post('/rusak-permanen', [QcController::class, 'storeRusakPermanen'])->name('rusak-permanen.store');
        });

        Route::middleware('role:'.RoleCode::KEPALA_PRODUKSI->value)->group(function (): void {
            Route::post('/rusak-permanen/{rusak}/keputusan', [QcController::class, 'decideRusakPermanen'])->name('rusak-permanen.decide');
        });
    });

    // Modul Gudang & Pengadaan
    Route::prefix('gudang')->name('gudang.')->group(function (): void {
        Route::middleware('role:'.implode(',', [RoleCode::PIMPINAN->value, RoleCode::ASISTEN_PIMPINAN->value, RoleCode::KEPALA_GUDANG->value, RoleCode::PETUGAS_GUDANG->value, RoleCode::KEPALA_PRODUKSI->value]))->group(function (): void {
            Route::get('/persediaan', [GudangController::class, 'persediaanIndex'])->name('persediaan.index');
            Route::get('/persediaan/{item}/kartu-stok', [GudangController::class, 'kartuStok'])->name('persediaan.kartu-stok');
        });

        Route::middleware('role:'.implode(',', [RoleCode::PETUGAS_GUDANG->value, RoleCode::KEPALA_GUDANG->value, RoleCode::PIMPINAN->value]))->group(function (): void {
            Route::get('/penyerahan-bahan', [GudangController::class, 'penyerahanBahanIndex'])->name('penyerahan-bahan.index');
            Route::get('/pengembalian-bahan', [GudangController::class, 'pengembalianBahanIndex'])->name('pengembalian-bahan.index');
            Route::get('/penerimaan-hasil', [GudangController::class, 'penerimaanHasilIndex'])->name('penerimaan-hasil.index');
            Route::get('/penyiapan', [GudangController::class, 'penyiapanIndex'])->name('penyiapan.index');
            Route::get('/penerimaan-supplier', [PengadaanController::class, 'penerimaanSupplierIndex'])->name('penerimaan-supplier.index');
            Route::get('/klaim-supplier', [PengadaanController::class, 'klaimIndex'])->name('klaim.index');
        });

        Route::middleware('role:'.implode(',', [RoleCode::PETUGAS_GUDANG->value, RoleCode::KEPALA_GUDANG->value, RoleCode::ADMIN_PENJUALAN->value, RoleCode::PIMPINAN->value]))->group(function (): void {
            Route::get('/surat-jalan/{pengeluaran}/pdf', [GudangController::class, 'suratJalanPdf'])->name('surat-jalan.pdf');
        });

        Route::middleware('role:'.RoleCode::PETUGAS_GUDANG->value)->group(function (): void {
            Route::post('/penyerahan-bahan/{permintaan}', [GudangController::class, 'storePenyerahanBahan'])->name('penyerahan-bahan.store');
            Route::post('/pengembalian-bahan/{pengembalian}/konfirmasi', [GudangController::class, 'confirmPengembalianBahan'])->name('pengembalian-bahan.confirm');
            Route::post('/penerimaan-hasil/{serahTerima}/konfirmasi', [GudangController::class, 'confirmPenerimaanHasil'])->name('penerimaan-hasil.confirm');
            Route::post('/penyiapan/{penyiapan}/picking-packing', [GudangController::class, 'updatePickingPacking'])->name('penyiapan.picking-packing');
            Route::post('/penyiapan/{penyiapan}/dispatch', [GudangController::class, 'confirmDispatch'])->name('penyiapan.dispatch');
            Route::post('/penerimaan-supplier/{po}', [PengadaanController::class, 'storePenerimaanSupplier'])->name('penerimaan-supplier.store');
            Route::post('/klaim-supplier/{klaim}/retur', [PengadaanController::class, 'storeReturSupplier'])->name('klaim.retur');
        });

        Route::middleware('role:'.implode(',', [RoleCode::KEPALA_GUDANG->value, RoleCode::ASISTEN_PIMPINAN->value, RoleCode::PIMPINAN->value]))->group(function (): void {
            Route::get('/stock-opname', [GudangController::class, 'opnameIndex'])->name('opname.index');
            Route::get('/purchase-requisition', [PengadaanController::class, 'prIndex'])->name('pr.index');
            Route::get('/purchase-requisition/{pr}', [PengadaanController::class, 'prShow'])->name('pr.show');
        });

        Route::middleware('role:'.implode(',', [RoleCode::KEPALA_GUDANG->value, RoleCode::KEPALA_PRODUKSI->value, RoleCode::ASISTEN_PIMPINAN->value, RoleCode::PIMPINAN->value]))->group(function (): void {
            Route::get('/rekomendasi', [PengadaanController::class, 'rekomendasi'])->name('rekomendasi.index');
        });

        Route::middleware('role:'.implode(',', [RoleCode::KEPALA_GUDANG->value, RoleCode::PETUGAS_GUDANG->value, RoleCode::ASISTEN_PIMPINAN->value, RoleCode::PIMPINAN->value]))->group(function (): void {
            Route::get('/purchase-order', [PengadaanController::class, 'poIndex'])->name('po.index');
            Route::get('/purchase-order/{po}/pdf', [PengadaanController::class, 'poPdf'])->name('po.pdf');
        });

        Route::middleware('role:'.RoleCode::KEPALA_GUDANG->value)->group(function (): void {
            Route::post('/stock-opname', [GudangController::class, 'storeOpname'])->name('opname.store');
            Route::get('/pembatalan-penjualan', [GudangController::class, 'pembatalanIndex'])->name('pembatalan.index');
            Route::post('/pembatalan-penjualan/{pembatalan}/konfirmasi', [GudangController::class, 'confirmPembatalan'])->name('pembatalan.confirm');
            Route::post('/purchase-requisition', [PengadaanController::class, 'storePr'])->name('pr.store');
            Route::post('/purchase-requisition/{pr}/ajukan', [PengadaanController::class, 'submitPr'])->name('pr.submit');
            Route::post('/purchase-requisition/{pr}/po', [PengadaanController::class, 'storePo'])->name('po.store');
        });

        Route::middleware('role:'.RoleCode::ASISTEN_PIMPINAN->value)->group(function (): void {
            Route::post('/stock-opname/{opname}/keputusan', [GudangController::class, 'approveOpname'])->name('opname.approve');
            Route::post('/purchase-requisition/{pr}/keputusan', [PengadaanController::class, 'decidePr'])->name('pr.decide');
        });
    });

    // Modul Laporan PDF & Excel
    Route::prefix('laporan')->name('laporan.')->group(function (): void {
        Route::get('/penjualan', [LaporanController::class, 'penjualan'])
            ->middleware('role:'.implode(',', [RoleCode::PIMPINAN->value, RoleCode::ASISTEN_PIMPINAN->value, RoleCode::ADMIN_PENJUALAN->value]))
            ->name('penjualan');

        Route::get('/produksi', [LaporanController::class, 'produksi'])
            ->middleware('role:'.implode(',', [RoleCode::PIMPINAN->value, RoleCode::ASISTEN_PIMPINAN->value, RoleCode::KEPALA_PRODUKSI->value]))
            ->name('produksi');

        Route::get('/gudang', [LaporanController::class, 'gudang'])
            ->middleware('role:'.implode(',', [RoleCode::PIMPINAN->value, RoleCode::ASISTEN_PIMPINAN->value, RoleCode::KEPALA_GUDANG->value]))
            ->name('gudang');
    });
});
