# Catatan finalisasi ISCP PERT 11

## Fase 0 · 16 Desember 2026, 01.10 WIB

- Titik awal `main` dan `origin/main` di `69c729b` setelah 21 berkas katalog dan pemesanan. Status bersih, tidak ada perubahan terpisah di staging. `Start-Expo.cmd`, panduan, diagram PERT 11 dan rincian kebutuhan menjadi acuan.
- Kedua login pada port 8000 dan 8185 memberi HTTP 200. Basis kerja memiliki satu migrasi harga tertunda. Basis expo memakai SQLite terpisah. PHPUnit memakai SQLite di memori.
- Versi pemesanan sudah menjalankan `php vendor/bin/phpunit --colors=never` dengan 44 tes, 504 pemeriksaan lulus. `npm.cmd run build`, Pint dan pemeriksaan diff berhasil. Chrome pada salinan expo menyimpan dua pesanan dan memeriksa alamat pada tab ringkasan, termasuk tampilan ponsel. FR-PJ-01–04 dan 06 masih sebagian.
- Tahap berikutnya memeriksa T01–04, kebijakan pembayaran, harga dan bukti per versi. Angka DP untuk demo tidak dianggap keputusan operasional. Rincian FR, AC, NFR dan batas pengujian akan dicatat di matriks terpisah.

## Fase 1 · 16 Desember 2026, 01.26 WIB · main 69c729b

- Pemeriksaan T01–04 pada basis kerja mengonfirmasi total manual Rp100.000 menggantikan Rp2.825.000 (500 × Rp3.800 + Rp925.000). Tidak ada tarif dimensi terpisah. Riwayat lama dipertahankan. Dua salinan SQLite berhasil dipulihkan dalam memori, integritas OK tanpa pelanggaran FK.
- Migrasi add_order_controls, config/payments, PaymentTerms, SalesService, PricingService, SpkService, WarehouseService, pengendali Penjualan, master produk, dokumen, formulir dan tes. FR-PJ-04, 06–14 dan PD-07 mendapat pengujian. Nilai DP operasional masih terbuka. Perubahan sesudah SPK ditolak agar riwayat pekerjaan aman.
- PHPUnit filter EndToEndIntegration, OperationalIntegrity, SalesModule dan OrderEntry lulus 25 tes dengan 280 pemeriksaan. Setelah revisi tambahan, filter PertEleven, SalesModule dan OrderEntry lulus 13 tes dengan 113 pemeriksaan. Hasil tidak dijumlahkan karena cakupan beririsan.
- Berikutnya periksa batas progres dari bahan dan hasil tahap sebelumnya, QC wajib, stok kurang dan persetujuan Gudang.

## Fase 2 · 16 Desember 2026, 01.28 WIB · main 69c729b

- SpkProduksi, SpkTahap, SpkService, BomService, QcService, HandoverService, WarehouseService, kontroler Produksi dan Laporan, tampilan tugas serta seeder. FR-PD-05–06 dan 11–18 diuji sebagian dengan pembatasan bahan bersih dan hasil sebelumnya, satu operator, hasil akhir unik dan pemeriksaan sebelum terima.
- PHPUnit filter OperationalIntegrity, EndToEndIntegration, ProductionAndQc dan PertEleven lulus 21 tes, 327 pemeriksaan. Antrean 850, sesi 475 + 25, sisa 350, pemeriksaan ulang 25 dan stok masuk 850. SPK dengan kekurangan karena rusak tetap terpisah dari pemenuhan penjualan. Penggantian barang rusak yang akan menambah target memerlukan keputusan bisnis.
- Berikutnya uji penerimaan parsial, restock dalam proses dan pemasok utama.

## Fase 3 · 16 Desember 2026, 01.31 WIB · main 69c729b

- PengadaanController, master bahan dan supplier, rekomendasi, tes WarehouseAndProcurement dan kontrol pembatalan. AC-GD-01, 02, 06, 15–18 serta regresi lulus pada filter WarehouseAndProcurement, PertEleven, SalesModule, OperationalIntegrity dan ProductionAndQc. Total 30 tes, 280 pemeriksaan. PR dua baris, PO 100, diterima 60 dengan 10 gagal, retur dan ganti 10, masuk lagi 40 menghasilkan kenaikan layak tepat 100.
- Setelah cadangan kedua dan pemeriksaan SQL, migrasi additive selesai pada kedua SQLite. 12 migrasi di basis kerja. Tidak ada seed atau transaksi uji di basis kerja. Build Vite berhasil dengan peringatan opsional fontaine.
- Berikutnya siapkan latihan EXPO terpisah, uji browser dan validasi matriks.

## Fase 4 · 16 Desember 2026, 01.59 WIB · main 69c729b

- Perubahan pada Blade Penjualan, Produksi, QC, Gudang, laporan, komponen bersama, app.js, ExpoScenarioSeeder dan Start-Expo.cmd. Chrome headless pada salinan SQLite. Delapan login, 68 kombinasi halaman dan peran, 1366 × 768, 820 × 1180, 390 × 844. Dua putaran masing-masing 204 pemeriksaan tanpa masalah struktur layar atau galat JS yang terdeteksi. Respons lebih dari tiga detik turun dari delapan ke dua pada uji dengan OPcache. Uji khusus 11 navigasi SPK mendapat 446–719 ms. AC-NFR-UM-04-01 masih sebagian.
- Dua penyimpanan nyata dari browser di salinan demo, sembilan pemeriksaan termasuk alamat di ringkasan, total Rp324.500 dan Rp2.200.000 sesuai input. Formulir versi berikutnya mendapat token unik dan jadwal diminta terpisah dari tanggal konfirmasi. Migrasi add_delivery_commitment_to_penjualan setelah uji pemulihan kedua berkas. Skema terakhir di dua basis memiliki 14 migrasi dan nol pelanggaran FK, tetap 11 transaksi kerja dan 12 demo. Launcher mendeteksi server aktif, seeder berulang aman.
- PHPUnit terarah PertElevenTest 4 tes dan 106 pemeriksaan, filter laporan dan demo 2 tes dan 68 pemeriksaan lulus. AC-PJ-14-01, AC-PD-03-03 dan aliran T2 terbukti. Uji ekspor belum membandingkan setiap sel PDF. Berikutnya regresi penuh, verifikasi setelah build dan dokumentasi batas uji.

## Fase 5 · 16 Desember 2026, 02.23 WIB · main 69c729b

- Finalisasi pengubahan draf Ready Stock, validasi versi dan formulir, antrean pembatalan, keputusan pembayaran, filter laporan dan pencatatan tanggal. Perubahan termasuk PenjualanController, GudangController, LaporanController, SalesService, Penjualan, bootstrap/app.php, routes/web.php, Blade terkait dan tes. Saat uji ulang, konflik PUT sempat memunculkan galat server karena penanganan penolakan hanya mencakup POST. Penanganan PUT sudah diperbaiki dan diuji.
- Pemetaan selesai di [FR_TRACEABILITY.md](FR_TRACEABILITY.md) dengan 341 kode unik sesuai teks lampiran. 195 kriteria sesuai teruji, 143 sebagian, 3 memerlukan penyelarasan. Dari 57 FR ada 6 teruji lengkap, 50 sebagian dan 1 konflik. Dari 20 NFR ada 5 teruji lengkap, 13 sebagian dan 2 konflik. Bukti per butir, peran, jalur dan prioritas uji tersisa ada pada matriks. [ISCP_ALIGNMENT.md](ISCP_ALIGNMENT.md) memuat 11 SUP, 46 relasi konseptual, 277 atribut rancangan F.6, 83 tabel dan 952 kolom aktual, panduan EXPO serta batasan. [DAFTAR_LAYANAN.txt](DAFTAR_LAYANAN.txt) berisi 53 entri menu lintas 8 peran dan nama 83 tabel.
- `php vendor/bin/phpunit --colors=never` selesai dengan 52 lulus, 0 gagal dan 725 pemeriksaan. `npm.cmd run build` berhasil, 2.187 modul, peringatan opsional fontaine. `vendor/bin/pint --dirty --format agent` melalui pint.bat dan lint 41 PHP non-Blade berhasil. `php artisan route:list --except-vendor --no-interaction` menghasilkan 116 rute. `git diff --check` bersih. Tanpa perubahan dependensi, staging, commit atau push.
- Chrome terakhir pada salinan EXPO dengan OPcache melewati 207 pemeriksaan tampilan dari 69 kombinasi peran dan halaman. Navigasi terlama 1,65 detik. Sembilan pemeriksaan tambahan Penjualan memastikan batas tanggal dan saldo untuk pembayaran. Uji edit draf mempertahankan dua produk, alamat dan nomor. Kedua login port 8000 dan 8185 merespons HTTP 200. Server EXPO yang sudah aktif dibiarkan berjalan, opsi OPcache pada launcher berlaku saat memulai server baru.
- Perlu persetujuan angka DP operasional dan penanganan kekurangan hasil. Tinjau histori lama, bukti pembayaran, definisi riwayat progres dan wewenang harga dalam naskah. Pengujian lanjutan meliputi percobaan bersamaan, pembandingan PDF, evaluasi aksesibilitas dengan pengguna, dan pemulihan aplikasi lengkap termasuk berkas privat. Hasil di atas berlaku lokal.
