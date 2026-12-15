# ISCP PERT 11 · Kebutuhan, bukti dan tindak lanjut

16 Desember 2026 · [Panduan dan skema](ISCP_ALIGNMENT.md) · [Riwayat pengujian](ISCP_PROGRESS.md)

| Cakupan | Sesuai teruji | Sebagian | Konflik atau keputusan terbuka | Jumlah |
|---|---:|---:|---:|---:|
| FR | 6 | 50 | 1 | 57 |
| NFR | 5 | 13 | 2 | 20 |
| AC | 195 | 143 | 3 | 341 |

Setiap baris ringkasan mengikat seluruh AC pada tabel di bawahnya ke peran, halaman masuk, implementasi, data, keluaran dan bukti yang sama. Cari kode AC lengkap untuk membuka persyaratannya. Redaksi AC disalin dari lampiran A dan B PERT 11. Istilah kebijakan di kolom AC tetap sebagaimana sumber. Keputusan bimbingan dicatat terpisah.

**SESUAI TERUJI** berarti perilaku didukung pemeriksaan dalam ruang lingkup contoh lokal. **SEBAGIAN** berarti masih ada variasi tanpa bukti memadai atau fungsi yang belum lengkap. Langkah pemeriksaan atau koreksinya tertulis di kolom terakhir. **KONFLIK/KEPUTUSAN TERBUKA** memerlukan penyelarasan naskah atau keputusan bisnis. Status induk mengikuti AC yang masih terbuka, meskipun alur utama lulus. Tidak ada baris tanpa telaah. Angka ini mengukur cakupan bukti dan tidak dapat dipakai untuk menghitung persentase kesiapan produksi.

## Cara memeriksa bukti

- Kode berangka mengacu pada metode PHPUnit di indeks akhir. Tes fitur mencakup permintaan HTTP dan pemanggilan service di SQLite terisolasi. Tes render saja tidak membuktikan perubahan saldo, isi cetakan atau penolakan akses.
- **B** menunjukkan sampel Chrome delapan peran dan tiga lebar layar. **W** menunjukkan penyimpanan interaktif dua pesanan serta perubahan draf pada salinan EXPO. **D** menunjukkan metadata skema, indeks dan hasil pemeriksaan basis serta pemulihan SQLite. Pemeriksaan visual manual terbatas pada contoh yang tercatat di panduan.
- Nama halaman adalah jalur relatif. `{id}` mewakili kunci dokumen yang dibuka. Rute aksi mengikuti `routes/web.php`. Pengelola basis data menjalankan pemeriksaan cadangan dari lingkungan lokal. Tidak ada menu publik untuk itu.

## Penjualan

### FR-PJ-01 · Pengelolaan Data Pelanggan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Admin Penjualan | `master/pelanggan` | PelangganController, SalesService · pelanggan, alamat_pelanggan | Identitas → tujuan salinan di pesanan | O1 O2 O6 T3 W | SESUAI TERUJI |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PJ-01-01 | Pencarian berdasarkan nama, kode atau nomor telepon tersedia. | SESUAI TERUJI |
| AC-PJ-01-02 | Admin dapat menambah, memperbarui dan menonaktifkan pelanggan dengan nama, nomor telepon dan satu alamat utama. | SESUAI TERUJI |
| AC-PJ-01-03 | Alamat alternatif dapat diisi pada transaksi tanpa menambah daftar alamat pelanggan. | SESUAI TERUJI |
| AC-PJ-01-04 | Perubahan data master tidak mengubah alamat transaksi yang telah disahkan. | SESUAI TERUJI |

Cari melalui tiga kunci, ganti alamat utama, nonaktifkan lalu baca kembali tujuan pesanan lama. Tujuan yang diketik dapat disimpan khusus untuk satu transaksi.

### FR-PJ-02 · Pengelolaan Katalog Produk Ready Stock

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Admin Penjualan | `master/produk` | ProdukController, PricingService, StockService · produk, harga_produk, persediaan | Produk → kartu dan tombol Pesan | O4 B S3 S4 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PJ-02-01 | Admin berizin dapat mencatat kode unik, nama, ukuran, bahan, satuan, foto dan spesifikasi produk. | SEBAGIAN |
| AC-PJ-02-02 | Katalog dapat dicari dan disaring berdasarkan kode, nama, ukuran dan ketersediaan. | SEBAGIAN |
| AC-PJ-02-03 | Harga dan stok berasal dari daftar harga dan persediaan, bukan input bebas pada katalog. | SESUAI TERUJI |
| AC-PJ-02-04 | Produk tidak aktif atau tanpa harga berlaku tidak dapat disahkan dalam penjualan. | SEBAGIAN |
| AC-PJ-02-05 | Produk dapat dinonaktifkan tanpa menghapus transaksi lama. | SEBAGIAN |

Filter tersedia dan gambar lokal. Lengkapi uji unggah, saring ukuran, produk nonaktif dan harga kedaluwarsa.

### FR-PJ-03 · Pembuatan Katalog PDF

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Admin Penjualan | `master/produk` | ProdukController · produk, harga_produk | Pilihan kartu → pratinjau dan katalog PDF | O4 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PJ-03-01 | Admin dapat memilih beberapa produk dan melihat pratinjau. | SEBAGIAN |
| AC-PJ-03-02 | PDF memuat identitas perusahaan, foto, spesifikasi, harga berlaku dan tanggal penerbitan. | SEBAGIAN |
| AC-PJ-03-03 | Pembuatan katalog tidak mengubah transaksi atau stok. | SEBAGIAN |

Ekspor diperiksa pada HTTP. Bandingkan isi setiap halaman dan saldo sebelum serta sesudah cetak.

### FR-PJ-04 · Pencatatan dan Pengesahan Penjualan Ready Stock

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Admin Penjualan | `penjualan/ready-stock/buat` | SalesService, PaymentTerms · penjualan, detail_penjualan, alokasi_stok | Baris × harga → draf atau penyiapan Gudang | O2 O3 O5 T3 S2 S3 S4 I5 W | SESUAI TERUJI |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PJ-04-01 | Admin dapat memilih pelanggan, beberapa produk, jumlah, sumber pelayanan dan metode penyerahan. | SESUAI TERUJI |
| AC-PJ-04-02 | Harga berlaku diambil otomatis; subtotal dan total dihitung sistem. | SESUAI TERUJI |
| AC-PJ-04-03 | Informasi tujuan mencakup nama, telepon, alamat dan tanggal yang diminta; pengambilan sendiri dapat mencatat rencana pengambilan. | SESUAI TERUJI |
| AC-PJ-04-04 | Draf tidak mengubah stok; pengesahan memvalidasi kelengkapan, harga, ketentuan pembayaran yang berlaku dan stok tersedia. | SESUAI TERUJI |
| AC-PJ-04-05 | Pengesahan menghasilkan nomor unik dan alokasi stok tanpa mengurangi stok fisik; data tersedia bagi Gudang. | SESUAI TERUJI |
| AC-PJ-04-06 | Harga dan informasi penerima pada transaksi sah dipertahankan sebagai snapshot; jumlah tidak valid atau melebihi stok ditolak. | SESUAI TERUJI |

Pesanan dua baris, alamat dan jadwal ambil, revisi draf dengan nomor tetap, penolakan versi usang, validasi stok, harga serta DP dan alokasi tunggal diuji.

### FR-PJ-05 · Pengajuan Pembatalan Penjualan Ready Stock

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Admin Penjualan | `penjualan/transaksi/{id}` | SalesService · pembatalan_penjualan, alokasi_stok | Alasan → langsung batal atau keputusan Gudang | S7 T3 | SESUAI TERUJI |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PJ-05-01 | Admin dapat mencatat alasan pembatalan. | SESUAI TERUJI |
| AC-PJ-05-02 | Draf dapat dibatalkan langsung tanpa perubahan stok. | SESUAI TERUJI |
| AC-PJ-05-03 | Transaksi sah memerlukan keputusan Kepala Gudang; transaksi dengan barang sudah keluar tidak dapat dibatalkan melalui layanan ini. | SESUAI TERUJI |
| AC-PJ-05-04 | Status keputusan, identitas dan waktu pembatalan dapat dilihat; transaksi batal tetap tersimpan. | SESUAI TERUJI |

Batal draf seketika, kepala gudang melepas alokasi sekali. Setelah barang keluar permohonan baru ditolak. Catatan, petugas dan waktu dibaca ulang.

### FR-PJ-06 · Pencatatan Spesifikasi dan Perhitungan Harga Custom

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Admin Penjualan | `penjualan/custom/buat` | PricingService, SalesService · harga_dasar_custom, tarif_custom, detail_biaya_custom | Ukuran, bahan, jumlah dan opsi → biaya dan penawaran | T4 W S6 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PJ-06-01 | Admin dapat memilih pelanggan, dimensi, bahan, warna, cetakan, tali, finishing, jumlah, target selesai, gambar referensi dan catatan. | SEBAGIAN |
| AC-PJ-06-02 | Sistem menghitung harga dasar, tarif per produk dan tarif tetap sesuai rentang jumlah yang berlaku. | SESUAI TERUJI |
| AC-PJ-06-03 | Rincian biaya dan total ditampilkan serta disimpan pada draf. | SESUAI TERUJI |
| AC-PJ-06-04 | Kombinasi tanpa tarif, jumlah atau ukuran tidak valid ditolak untuk pengesahan. | SEBAGIAN |
| AC-PJ-06-05 | Admin tidak dapat mengubah tarif master dari formulir transaksi. | SESUAI TERUJI |

Harga manual ditolak. Verifikasi semua cabang tarif bahan dan ukuran dengan daftar resmi. Tanpa tarif dasar perhitungan dihentikan.

### FR-PJ-07 · Pembuatan Penawaran dan Pencatatan Kesepakatan Harga

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Admin Penjualan | `penjualan/transaksi/{id}` | SalesService, pdf/penawaran · penawaran_harga, persetujuan_pelanggan | Versi harga → PDF dan bukti privat | T4 I9 S6 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PJ-07-01 | Penawaran memuat nomor, tanggal, pelanggan, spesifikasi, jumlah, rincian tarif dan total harga. | SEBAGIAN |
| AC-PJ-07-02 | Admin dapat melihat pratinjau, mencetak atau mengunduh PDF. | SEBAGIAN |
| AC-PJ-07-03 | Tanggal, status dan bukti kesepakatan harga dapat dicatat. | SESUAI TERUJI |
| AC-PJ-07-04 | Penawaran baru disimpan sebagai versi baru dan tidak menimpa penawaran yang telah diterbitkan. | SESUAI TERUJI |

Harga lama dan berkas tetap ada. Periksa cetak fisik dan rincian setiap komponen pada PDF.

### FR-PJ-08 · Pengelolaan Desain dan Persetujuan Pelanggan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Admin Penjualan | `penjualan/transaksi/{id}` | SalesService, BerkasController · desain_custom, persetujuan_pelanggan | Desain terversi dan bukti → acuan Produksi | I3 I9 S6 T4 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PJ-08-01 | Admin dapat mengunggah dan melihat atau mengunduh desain dengan nomor versi dan tanggal. | SEBAGIAN |
| AC-PJ-08-02 | Versi lama tetap tersedia ketika desain diperbarui. | SESUAI TERUJI |
| AC-PJ-08-03 | Status dan bukti persetujuan desain dicatat terpisah dari kesepakatan harga. | SEBAGIAN |
| AC-PJ-08-04 | Hanya desain yang disetujui dapat menjadi acuan produksi apabila desain diwajibkan. | SESUAI TERUJI |

Versi lama tidak dapat disahkan. Bukti terpisah dalam satu konfirmasi bertanggal. Validasi kebutuhan dua persetujuan pada waktu berbeda dan tampilan tanggal.

### FR-PJ-09 · Pengesahan Penjualan Custom

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Admin Penjualan | `penjualan/transaksi/{id}` | PaymentTerms, SalesService · penjualan, revisi_custom, permintaan_produksi | Desain dan DP → satu permintaan tanpa SPK otomatis | S5 T4 T2 I3 E1 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PJ-09-01 | Ringkasan spesifikasi, jumlah, harga, desain, target selesai dan penyerahan dapat diperiksa. | SEBAGIAN |
| AC-PJ-09-02 | Sistem menolak pengesahan jika persetujuan atau DP yang diwajibkan belum terpenuhi. | SESUAI TERUJI |
| AC-PJ-09-03 | Nomor penjualan unik dan versi spesifikasi yang sah disimpan. | SESUAI TERUJI |
| AC-PJ-09-04 | Data kebutuhan custom tersedia bagi Kepala Produksi tanpa input ulang; SPK tidak terbit otomatis. | SESUAI TERUJI |
| AC-PJ-09-05 | Pengesahan tidak mengalokasikan produk ready stock atau mengurangi stok bahan. | SEBAGIAN |

DP kurang atau tertunda diblokir. Bandingkan seluruh ringkasan dan saldo bahan sebelum dan setelah pengesahan saja.

### FR-PJ-10 · Pengajuan Perubahan Pesanan Custom

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Admin Penjualan | `penjualan/transaksi/{id}` | SalesService, SpkService · revisi_custom, permintaan_produksi | Alasan dan bukti → kandidat → keputusan Produksi | T4 I9 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PJ-10-01 | Admin dapat mencatat alasan, bukti permintaan dan data revisi. | SESUAI TERUJI |
| AC-PJ-10-02 | Perubahan tarif atau jumlah menghasilkan perhitungan harga baru dan selisih harga. | SEBAGIAN |
| AC-PJ-10-03 | Persetujuan pelanggan atas perubahan yang memerlukan kesepakatan baru dicatat. | SESUAI TERUJI |
| AC-PJ-10-04 | Perubahan setelah pengesahan yang berdampak pada produksi membutuhkan keputusan Kepala Produksi. | SESUAI TERUJI |
| AC-PJ-10-05 | Versi lama tetap menjadi acuan sampai revisi memenuhi seluruh syarat; riwayat versi dan keputusan dapat dilihat. | SESUAI TERUJI |

Dua keputusan mempertahankan versi yang tepat. Tambah uji selisih ketika jumlah dan tarif berubah bersamaan. SPK yang sudah dibuat mengunci revisi.

### FR-PJ-11 · Pencatatan Bukti Pembayaran

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Admin Penjualan | `penjualan/transaksi/{id}` | SalesService · pembayaran, penjualan | Nominal dan bukti → antrean Asisten | I2 T2 T3 B | SESUAI TERUJI |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PJ-11-01 | Admin dapat mencatat transaksi, tanggal, nominal, metode dan bukti pembayaran. | SESUAI TERUJI |
| AC-PJ-11-02 | Pembayaran baru berstatus menunggu pemeriksaan; nominal tidak sah atau melebihi sisa tagihan ditolak. | SESUAI TERUJI |
| AC-PJ-11-03 | Total pembayaran terverifikasi dan sisa tagihan ditampilkan otomatis. | SESUAI TERUJI |
| AC-PJ-11-04 | Riwayat pembayaran serta keputusan pemeriksaan dapat dilihat. | SESUAI TERUJI |

Bukti transfer privat, kas, verifikasi, penolakan, nilai parsial serta catatan pemeriksa pada riwayat diuji.

### FR-PJ-12 · Penerbitan dan Pencetakan Nota Penjualan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Admin Penjualan | `penjualan/transaksi/{id}` | PenjualanController, pdf/nota · penjualan, detail_penjualan, pembayaran | Pesanan sah → nota dan saldo terkini | I2 T3 E1 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PJ-12-01 | Nota memuat nomor, tanggal, pelanggan, rincian produk, harga, pembayaran dan cara penyerahan. | SEBAGIAN |
| AC-PJ-12-02 | Admin dapat melihat, mengunduh dan mencetak nota PDF. | SEBAGIAN |
| AC-PJ-12-03 | Cetak ulang tidak menghasilkan transaksi baru; rincian nota terbit tetap tersedia. | SEBAGIAN |
| AC-PJ-12-04 | Nota tidak otomatis menyatakan pelunasan atau penerimaan barang. | SESUAI TERUJI |

PDF hanya tersedia sesudah sah. Uji cetak ulang per versi. Belum ada arsip biner setiap cetakan, pembayaran dihitung saat cetak.

### FR-PJ-13 · Pemantauan Pemenuhan Penjualan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Admin Penjualan | `penjualan/transaksi` | PenjualanController · penjualan, spk_produksi, penyiapan_barang | Filter dan tenggat → detail hambatan per divisi | T4 E1 B P1 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PJ-13-01 | Daftar transaksi dapat dicari berdasarkan nomor, pelanggan, jenis dan status. | SEBAGIAN |
| AC-PJ-13-02 | Status SPK, progres terkini, QC, penyiapan serta pengeluaran Gudang dapat dilihat sesuai jenis penjualan. | SEBAGIAN |
| AC-PJ-13-03 | Tanggal yang disepakati dan keterlambatan ditampilkan. | SEBAGIAN |
| AC-PJ-13-04 | Admin tidak dapat mengubah hasil QC atau saldo stok dari layanan pemantauan. | SESUAI TERUJI |

Lengkapi skenario filter gabungan, progres tiap tahap dan contoh jadwal lewat setelah konfirmasi.

### FR-PJ-14 · Pencatatan Pengiriman dan Penerimaan Pelanggan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Admin Penjualan | `penjualan/transaksi/{id}` | SalesService, WarehouseService · pengiriman, pengeluaran_barang | Jadwal → keluar → bukti terima → selesai | E1 T2 T3 I5 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PJ-14-01 | Admin dapat mencatat tanggal yang diminta, tanggal yang dikonfirmasi dan metode penyerahan. | SESUAI TERUJI |
| AC-PJ-14-02 | Data pengeluaran dan surat jalan Gudang dapat dilihat tanpa input ulang. | SEBAGIAN |
| AC-PJ-14-03 | Pengiriman aktual hanya dapat dicatat jika seluruh barang transaksi telah dikeluarkan; data mencakup tanggal, kurir dan resi jika ada. | SESUAI TERUJI |
| AC-PJ-14-04 | Pengambilan sendiri dapat dicatat dengan tanggal dan identitas pengambil. | SEBAGIAN |
| AC-PJ-14-05 | Status diterima mensyaratkan tanggal, identitas dan bukti penerimaan; resi saja tidak cukup. | SESUAI TERUJI |
| AC-PJ-14-06 | Status selesai ditetapkan berdasarkan pemenuhan barang, penerimaan dan ketentuan pembayaran perusahaan. | SESUAI TERUJI |

Jadwal terpisah dan terkonfirmasi sebelum keluar. Cek cetak surat jalan serta penerima pada pengambilan langsung dari awal sampai akhir.

### FR-PJ-15 · Laporan Penjualan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Admin Penjualan | `laporan/penjualan` | LaporanController · penjualan, detail_penjualan, pembayaran | Periode → nilai sah, saldo dan ekspor | I10 E2 T2 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PJ-15-01 | Laporan menampilkan jumlah transaksi, jumlah produk, nilai penjualan sah, pembayaran terverifikasi dan sisa tagihan. | SEBAGIAN |
| AC-PJ-15-02 | Draf dan transaksi batal dibedakan dari penjualan sah. | SESUAI TERUJI |
| AC-PJ-15-03 | Rincian transaksi dapat ditelusuri dan laporan dapat dicetak atau diunduh PDF/Excel. | SESUAI TERUJI |

Unduhan dan nilai Excel dicek. Cocokkan jumlah produk per jenis serta angka pada salinan cetak.

### FR-PJ-16 · Pengelolaan Daftar Harga Produk dan Biaya Custom

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Asisten Pimpinan (SRS), Pimpinan (keputusan) | `penjualan/harga` | HargaController, PricingService · usulan_harga, harga_produk, tarif_custom | Usulan Asisten → keputusan Pimpinan → periode tarif | I1 S1 S4 T4 | KONFLIK/KEPUTUSAN TERBUKA |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PJ-16-01 | Asisten Pimpinan dapat menetapkan harga berdasarkan produk, ukuran, bahan, opsi dan rentang jumlah. | KONFLIK/KEPUTUSAN TERBUKA |
| AC-PJ-16-02 | Tarif dapat berupa biaya per produk atau biaya tetap; nilai negatif dan periode berlaku yang bertumpang tindih untuk aturan sama ditolak. | SEBAGIAN |
| AC-PJ-16-03 | Harga baru dicatat sebagai versi atau periode baru dengan identitas penetap dan waktu; harga lama tidak ditimpa. | SESUAI TERUJI |
| AC-PJ-16-04 | Harga transaksi sah tidak berubah akibat pembaruan tarif. | SESUAI TERUJI |
| AC-PJ-16-05 | Admin Penjualan hanya dapat menggunakan harga yang berlaku. | SESUAI TERUJI |

Revisi AC pertama sesuai bimbingan. Tambah variasi rentang jumlah bertumpuk pada setiap kelompok biaya.

### FR-PJ-17 · Pemeriksaan Bukti Pembayaran

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Asisten Pimpinan | `penjualan/transaksi/{id}` | SalesService, BerkasController · pembayaran | Pemeriksaan bukti → keputusan dan saldo | I2 T3 | SESUAI TERUJI |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PJ-17-01 | Pengguna berwenang dapat melihat nominal, bukti, transaksi dan sisa tagihan. | SESUAI TERUJI |
| AC-PJ-17-02 | Keputusan terima atau tolak disimpan dengan identitas, waktu dan catatan. | SESUAI TERUJI |
| AC-PJ-17-03 | Hanya pembayaran yang diterima dihitung sebagai pembayaran sah. | SESUAI TERUJI |
| AC-PJ-17-04 | Pembayaran yang telah diperiksa tidak dapat dihitung ganda. | SESUAI TERUJI |

Asisten membuka bukti dan sisa, identitas dan waktu diverifikasi. Pimpinan ditolak, keputusan kedua tidak menambah saldo.

### FR-PJ-18 · Pemantauan Informasi Penjualan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Pimpinan | `pimpinan/dashboard` | RoleDashboardController, LaporanController · penjualan, pembayaran | Periode → ringkasan dan rincian baca | A3 S1 I10 E2 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PJ-18-01 | Pimpinan dapat melihat nilai penjualan, jumlah transaksi, status pemenuhan dan pembayaran berdasarkan periode. | SEBAGIAN |
| AC-PJ-18-02 | Rincian laporan dapat dilihat dalam mode baca. | SESUAI TERUJI |
| AC-PJ-18-03 | Pimpinan tidak dapat mengubah transaksi melalui layanan ini. | SESUAI TERUJI |

Cocokkan semua nilai pemenuhan pada periode lintas bulan.

## Produksi dan mutu

### FR-PD-01 · Pemeriksaan Kebutuhan Produksi Custom

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Kepala Produksi | `produksi/permintaan-custom` | SpkService · permintaan_produksi, revisi_custom | Pesanan sah → periksa, kembalikan atau siapkan SPK | E1 I9 T4 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PD-01-01 | Daftar kebutuhan memuat pelanggan, spesifikasi, jumlah, desain disetujui dan target selesai. | SEBAGIAN |
| AC-PD-01-02 | Kepala Produksi dapat menyatakan lengkap atau mengembalikan kebutuhan dengan alasan. | SESUAI TERUJI |
| AC-PD-01-03 | Keputusan, identitas pemeriksa dan waktu disimpan pada data persiapan SPK. | SEBAGIAN |
| AC-PD-01-04 | Kebutuhan belum lengkap tidak dapat menjadi SPK terbit. | SESUAI TERUJI |

Pengembalian menghentikan penerbitan. Uji seluruh atribut pemeriksa dan versi lampiran pada daftar.

### FR-PD-02 · Penerbitan SPK Produksi

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Kepala Produksi | `produksi/spk` | SpkService · spk_produksi, permintaan_produksi | Detail disetujui atau kekurangan katalog → draf → terbit | E1 T1 T2 I4 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PD-02-01 | SPK custom mengambil detail penjualan dan versi spesifikasi yang disetujui. | SESUAI TERUJI |
| AC-PD-02-02 | Untuk restock, sistem menampilkan stok tersedia, batas minimum dan produk katalog; Kepala Produksi menentukan jumlah dan alasan kebutuhan. | SEBAGIAN |
| AC-PD-02-03 | SPK memuat nomor unik, jenis, jumlah target, instruksi, prioritas dan target selesai. | SEBAGIAN |
| AC-PD-02-04 | Draf dapat disimpan; penerbitan memerlukan data lengkap dan tidak mengurangi stok bahan. | SESUAI TERUJI |
| AC-PD-02-05 | Satu detail custom memiliki maksimal satu SPK aktif; tambahan pekerjaan tidak boleh menyebabkan target pesanan dihitung ganda. | SESUAI TERUJI |

Uji seluruh data alasan restock dan isi instruksi tercetak. SPK ganda dan terbit ulang ditolak.

### FR-PD-03 · Penetapan Rute Produksi dan Standar QC

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Kepala Produksi | `produksi/spk/{id}` | SpkService, route_fields · spk_tahap, tahap_produksi | Pilihan rute dan alasan → titik QC terkunci | T1 T2 P3 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PD-03-01 | Kepala Produksi dapat memilih tahapan, urutan, standar pemeriksaan dan kebutuhan QC. | SEBAGIAN |
| AC-PD-03-02 | Empat titik QC tersedia: Hasil Cetak, Setelah Pelipatan, Setelah Penalian dan Pra-Packing. | SESUAI TERUJI |
| AC-PD-03-03 | Tiga titik pertama mengikuti rute produk; Pra-Packing selalu wajib. | SESUAI TERUJI |
| AC-PD-03-04 | Pengecualian QC dicatat dengan alasan; rute yang sudah digunakan tidak boleh diubah tanpa pemeriksaan dampak terhadap pekerjaan. | SESUAI TERUJI |
| AC-PD-03-05 | Sistem menampilkan acuan tahap kepada operator dan Staf QC. | SEBAGIAN |

Pra-Packing wajib. Cek penggantian urutan, acuan setiap jenis produk dan tampilan standar pada semua peran.

### FR-PD-04 · Pengaturan Jadwal dan Prioritas Produksi

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Kepala Produksi | `produksi/spk/{id}` | SchedulingService · spk_produksi, spk_tahap, alokasi_mesin | Prioritas dan waktu → jadwal terkini | P4 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PD-04-01 | Daftar SPK menampilkan target, jumlah, kesiapan bahan, status dan penanggung jawab. | SEBAGIAN |
| AC-PD-04-02 | Kepala Produksi dapat menentukan atau memperbarui prioritas, rencana mulai dan selesai, serta alasan perubahan terakhir. | SEBAGIAN |
| AC-PD-04-03 | Tanggal selesai sebelum mulai ditolak; pekerjaan mendekati atau melewati tenggat ditandai. | SEBAGIAN |
| AC-PD-04-04 | Jadwal yang disimpan adalah jadwal terkini, bukan riwayat setiap perubahan atau optimasi otomatis. | SESUAI TERUJI |

Benturan dan urutan diuji. Periksa tenggat lewat, alasan perubahan dan kesiapan pada daftar.

### FR-PD-05 · Penentuan dan Pengajuan Kebutuhan Bahan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Kepala Produksi | `produksi/spk/{id}` | BomService, StockService · bom_produksi, detail_bom, permintaan_bahan | Bahan per unit dan toleransi → permintaan Gudang | E1 G5 I4 I8 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PD-05-01 | Bahan dipilih dari master Gudang; satuan dan stok tersedia ditampilkan. | SEBAGIAN |
| AC-PD-05-02 | Kebutuhan total dapat dihitung dari kebutuhan per unit, jumlah target dan toleransi atau ditetapkan langsung. | SEBAGIAN |
| AC-PD-05-03 | Satu rincian kebutuhan aktif per bahan per SPK dapat disimpan dan diajukan; perubahan tidak boleh mengurangi jumlah di bawah bahan yang telah diserahkan. | SESUAI TERUJI |
| AC-PD-05-04 | Jumlah diminta, diserahkan, dikembalikan dan sisa pemenuhan ditampilkan. | SEBAGIAN |
| AC-PD-05-05 | Pengajuan tersedia bagi Gudang tanpa input ulang dan tidak mengurangi stok fisik. | SESUAI TERUJI |

Periksa pembulatan toleransi, input total langsung dan tampilan sisa setelah retur sebagian.

### FR-PD-06 · Penugasan Penanggung Jawab Tahapan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Kepala Produksi | `produksi/spk/{id}` | ProduksiController, SchedulingService · penugasan_operator, spk_tahap | Satu operator, tenaga dan metode → pekerjaan operator | P2 P4 T1 T2 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PD-06-01 | Kepala Produksi dapat memilih satu operator aktif untuk setiap tahapan dan kelompok pekerjaan. | SESUAI TERUJI |
| AC-PD-06-02 | Kebutuhan jumlah tenaga kerja, metode manual atau mesin, serta nama mesin jika digunakan dapat dicatat sebagai informasi perencanaan. | SEBAGIAN |
| AC-PD-06-03 | Jadwal dan penanggung jawab terkini serta alasan perubahan terakhir dapat dilihat. | SEBAGIAN |
| AC-PD-06-04 | Operator lain dapat membantu secara fisik, tetapi pencatatan dilakukan penanggung jawab yang ditunjuk. | SESUAI TERUJI |
| AC-PD-06-05 | Sistem tidak menyediakan penjadwalan mesin otomatis, roster tenaga kerja atau penggajian. | SEBAGIAN |

Penanggung jawab dijaga. Periksa alasan penggantian, metode mesin dan keterbacaan jumlah tenaga pada jadwal.

### FR-PD-07 · Pemeriksaan Revisi Custom

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Kepala Produksi | `produksi/permintaan-custom` | SpkService, SalesService · revisi_custom, permintaan_produksi | Usulan → terima atau tolak sebelum SPK | T4 I9 E1 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PD-07-01 | Kepala Produksi dapat melihat versi aktif, usulan revisi, alasan dan kondisi pekerjaan. | SEBAGIAN |
| AC-PD-07-02 | Keputusan setuju atau tolak disertai catatan, identitas dan waktu pemeriksaan. | SEBAGIAN |
| AC-PD-07-03 | Revisi belum disetujui tidak menggantikan acuan produksi. | SESUAI TERUJI |
| AC-PD-07-04 | Penerapan revisi yang disetujui harus menjaga jumlah pekerjaan dan hasil yang sudah tercatat; perubahan yang tidak dapat diterapkan secara aman ditolak. | SEBAGIAN |

Acuan berubah hanya sesudah persetujuan. Uji identitas, waktu dan percobaan mengubah SPK berjalan melalui HTTP.

### FR-PD-08 · Keputusan Produk Rusak Permanen

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Kepala Produksi | `qc/rusak-permanen` | QcService · rusak_permanen, pemeriksaan_qc | Usulan QC → keputusan Kepala Produksi | P3 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PD-08-01 | Kepala Produksi dapat melihat hasil gagal, jumlah usulan, alasan dan riwayat rework. | SEBAGIAN |
| AC-PD-08-02 | Satu keputusan final per pengajuan QC dicatat beserta identitas, waktu dan alasan. | SEBAGIAN |
| AC-PD-08-03 | Jumlah disetujui tidak melebihi sisa gagal yang belum ditangani; jumlah tersebut tidak dihitung sebagai produk baik. | SESUAI TERUJI |
| AC-PD-08-04 | Penolakan tidak menghapus kegagalan dan barang tetap memerlukan tindak lanjut. | SEBAGIAN |

90 baik, 10 rusak. Uji penolakan dan keputusan ulang serta ketersediaan riwayat lengkap.

### FR-PD-09 · Pemeriksaan dan Penutupan SPK

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Kepala Produksi | `produksi/spk/{id}` | SpkService, HandoverService · spk_produksi, hasil_produksi | Kuantitas bersih, QC dan penerimaan → tutup SPK | P3 E1 T2 I4 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PD-09-01 | Ringkasan target, hasil baik, rusak permanen, kebutuhan bahan dan penerimaan Gudang tersedia. | SEBAGIAN |
| AC-PD-09-02 | SPK tidak dapat ditutup jika masih ada QC wajib, tindak lanjut gagal, atau serah terima yang belum tuntas. | SESUAI TERUJI |
| AC-PD-09-03 | Jika hasil kurang dari target, Kepala Produksi mencatat alasan dan keputusan; kekurangan custom tetap terlihat sebagai pesanan belum terpenuhi. | SEBAGIAN |
| AC-PD-09-04 | Penutupan menyimpan identitas, waktu dan catatan, tanpa menambah stok secara otomatis. | SEBAGIAN |

Tutup setelah penerimaan. Uji kurang target sampai notifikasi, otorisasi penutupan dan bukti catatan. Pekerjaan pengganti perlu keputusan.

### FR-PD-10 · Pemantauan dan Laporan Produksi

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Kepala Produksi | `laporan/produksi` | LaporanController · spk_produksi, pemeriksaan_qc, rework | Filter SPK → hasil akhir, sesi per tahap dan ekspor | E2 T2 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PD-10-01 | Kepala Produksi dapat menyaring periode, jenis SPK, status dan tenggat. | SEBAGIAN |
| AC-PD-10-02 | Laporan menampilkan target, hasil baik, rusak permanen, jumlah rework, hasil QC per tahap dan penyerahan Gudang. | SESUAI TERUJI |
| AC-PD-10-03 | Jumlah hasil akhir tidak dihitung dengan menjumlahkan kelulusan berbagai tahap QC. | SESUAI TERUJI |
| AC-PD-10-04 | Rincian dokumen sumber tersedia; laporan dapat dicetak atau diunduh PDF/Excel. | SEBAGIAN |

Empat tahap dan QC ulang memberi 2.010 pemeriksaan unit dan 500 baik. Cocokkan seluruh filter positif serta nilai tiap format.

### FR-PD-11 · Informasi Tugas dan Instruksi Kerja

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Operator Produksi | `produksi/pekerjaan-saya` | ProduksiController · penugasan_operator, spk_tahap | Akun → instruksi pekerjaan sendiri | P1 P2 I4 T2 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PD-11-01 | Operator dapat melihat SPK, spesifikasi, desain acuan, tahap, target, jadwal, kebutuhan bahan dan standar QC. | SEBAGIAN |
| AC-PD-11-02 | Daftar tugas dapat disaring berdasarkan status atau nomor SPK. | SEBAGIAN |
| AC-PD-11-03 | Pekerjaan belum dapat dimulai jika syarat bahan atau tahap sebelumnya belum terpenuhi. | SESUAI TERUJI |
| AC-PD-11-04 | Operator tidak dapat mengubah rute, jadwal atau target yang ditetapkan Kepala Produksi. | SESUAI TERUJI |

Uji pencarian nomor dan status bersamaan serta tampilan acuan di tiap kondisi bahan.

### FR-PD-12 · Pencatatan Progres dan Hambatan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Operator Produksi | `produksi/pekerjaan-saya` | ProduksiController · progres_produksi, spk_tahap | Aktivitas kumulatif → sisa siap QC | T2 I4 P2 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PD-12-01 | Operator dapat mencatat waktu mulai, selesai, jumlah kumulatif dikerjakan, jumlah selesai, hambatan dan catatan. | SEBAGIAN |
| AC-PD-12-02 | Jumlah tidak valid atau melebihi target yang sah ditolak; hasil tahap berikutnya tidak melebihi hasil layak tahap sebelumnya. | SESUAI TERUJI |
| AC-PD-12-03 | Identitas penanggung jawab dan waktu pembaruan terakhir ditampilkan. | SEBAGIAN |
| AC-PD-12-04 | Penyelesaian pekerjaan tidak otomatis meloloskan QC; riwayat setiap pembaruan progres tidak disimpan secara terpisah. | SESUAI TERUJI |

Syarat bahan dan tahap diuji. Uji isian hambatan serta identitas dan waktu terakhir setelah penyuntingan.

### FR-PD-13 · Pengajuan Pemeriksaan QC

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Operator Produksi | `produksi/pekerjaan-saya` | QcService · pengajuan_qc, batch_produksi | Hasil belum diperiksa → antrean QC | I4 P3 T2 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PD-13-01 | Operator dapat memilih tahap dan kelompok pekerjaan yang siap diperiksa serta jumlah dan catatan. | SEBAGIAN |
| AC-PD-13-02 | Jumlah pengajuan tidak melebihi hasil yang belum diajukan; pengajuan ganda ditolak. | SESUAI TERUJI |
| AC-PD-13-03 | Pengajuan menyimpan identitas dan waktu serta status Menunggu QC. | SESUAI TERUJI |
| AC-PD-13-04 | Operator tidak dapat menentukan hasil pemeriksaan; pengajuan yang belum diperiksa tetap menunggu meskipun jam kerja berakhir. | SESUAI TERUJI |

Aktor, waktu, status, pengajuan berlebih dan antrean keesokan hari diuji. Periksa pemilihan kelompok kerja pada beberapa batch dalam satu tahap.

### FR-PD-14 · Pencatatan Perbaikan dan Pengajuan QC Ulang

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Operator Produksi | `produksi/pekerjaan-saya` | ReworkService · rework, pengajuan_qc | Instruksi gagal → perbaikan → antrean ulang | I4 T2 P3 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PD-14-01 | Operator dapat melihat pemeriksaan gagal, kategori cacat dan instruksi perbaikan. | SEBAGIAN |
| AC-PD-14-02 | Jumlah diperbaiki, tindakan, waktu dan status dicatat; jumlah tidak melebihi sisa gagal yang belum dialokasikan ke tindak lanjut lain. | SEBAGIAN |
| AC-PD-14-03 | Pengajuan QC ulang memiliki referensi perbaikan dan pemeriksaan asal. | SESUAI TERUJI |
| AC-PD-14-04 | Selesai rework tidak otomatis berarti lolos QC; riwayat perbaikan tidak menimpa hasil QC awal. | SESUAI TERUJI |

Cek batas saat sisa gagal dibagi ke dua tindak lanjut dan tampilan semua kategori.

### FR-PD-15 · Pengajuan Pengembalian Sisa Bahan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Operator Produksi | `produksi/spk/{id}` | HandoverService · pengembalian_bahan, detail_pengembalian_bahan | Penyerahan awal → permohonan retur ke Gudang | P5 I8 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PD-15-01 | Operator dapat melihat bahan yang diterima dan sisa yang dapat dikembalikan. | SESUAI TERUJI |
| AC-PD-15-02 | Jumlah, kondisi, referensi penyerahan dan catatan dapat dicatat. | SEBAGIAN |
| AC-PD-15-03 | Jumlah pengembalian tidak melebihi bahan yang sah dan belum dikembalikan. | SESUAI TERUJI |
| AC-PD-15-04 | Pengajuan tersedia bagi Gudang dan tidak menambah stok sebelum konfirmasi fisik. | SESUAI TERUJI |

Batas retur asal dan pengakuan satu kali diuji. Periksa kondisi dan catatan untuk setiap rincian.

### FR-PD-16 · Pengajuan Penyerahan Hasil Produksi

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Operator Produksi | `produksi/spk/{id}` | HandoverService, QcService · serah_terima_produksi | Hasil Pra-Packing → antrean Gudang | I4 T2 P3 P5 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PD-16-01 | Operator dapat melihat hasil akhir yang sah, jumlah sudah diserahkan dan sisa yang dapat diajukan. | SEBAGIAN |
| AC-PD-16-02 | Sistem menolak pengajuan jika QC wajib termasuk Pra-Packing belum terpenuhi atau tindak lanjut gagal dalam SPK belum tuntas. | SESUAI TERUJI |
| AC-PD-16-03 | Jumlah diajukan tidak melebihi hasil baik yang belum diajukan atau diserahkan. | SESUAI TERUJI |
| AC-PD-16-04 | Dokumen sumber, identitas pengaju, jumlah, waktu dan status tersedia bagi Gudang; pengajuan tidak langsung menambah stok. | SEBAGIAN |

QC tertunda mengunci serah terima. Periksa identitas, waktu serta sisa di layar setelah penerimaan bagian pertama.

### FR-PD-17 · Pemeriksaan dan Pencatatan Hasil QC

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Staf QC | `qc/antrean/{id}` | QcService · pemeriksaan_qc, detail_cacat_qc | Jumlah, penyebab dan kategori → lolos atau tindak lanjut | I4 P1 P3 T2 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PD-17-01 | Antrean menampilkan SPK, tahap, kelompok pekerjaan, waktu pengajuan, standar dan desain acuan. | SEBAGIAN |
| AC-PD-17-02 | Staf QC dapat mencatat jumlah diperiksa, lolos, gagal dan catatan; lolos ditambah gagal harus sama dengan jumlah diperiksa. | SESUAI TERUJI |
| AC-PD-17-03 | Pemeriksaan sebagian dicatat tanpa menghitung ulang jumlah yang telah diperiksa; sisa pengajuan tetap menunggu. | SESUAI TERUJI |
| AC-PD-17-04 | Hasil gagal wajib memiliki kategori cacat dan dugaan penyebab (mesin, bahan, proses atau lainnya) serta bukti jika diperlukan. | SEBAGIAN |
| AC-PD-17-05 | Keputusan, identitas pemeriksa dan waktu disimpan; hasil gagal tidak dapat melanjutkan tahapan sebagai barang lolos. | SESUAI TERUJI |
| AC-PD-17-06 | Hanya Staf QC yang dapat menetapkan hasil QC. | SESUAI TERUJI |

Saldo 350 tetap pada hari berikutnya. Identitas, perhitungan dan penolakan 351 diuji. Uji seluruh opsi penyebab dan foto per kategori.

### FR-PD-18 · Pemeriksaan Ulang Hasil Perbaikan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Staf QC | `qc/antrean/{id}` | QcService, ReworkService · rework, pengajuan_qc, pemeriksaan_qc | Rework → sesi baru → hasil unik | I4 T2 P3 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PD-18-01 | Staf QC dapat melihat hasil gagal awal, tindakan perbaikan dan jumlah siap diperiksa. | SEBAGIAN |
| AC-PD-18-02 | Jumlah QC ulang tidak melebihi hasil perbaikan yang belum diperiksa. | SESUAI TERUJI |
| AC-PD-18-03 | Hasil lolos dan gagal dicatat sebagai pemeriksaan baru dengan referensi rework; hasil awal tidak ditimpa. | SESUAI TERUJI |
| AC-PD-18-04 | Produk gagal ulang tetap memerlukan tindak lanjut; jumlah kelulusan tidak dihitung ganda. | SEBAGIAN |

QC ulang 26 atas 25 tertolak. Periksa detail UI riwayat dan ulangi siklus gagal dua kali.

### FR-PD-19 · Pengajuan Produk Tidak Dapat Diperbaiki

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Staf QC | `qc/rusak-permanen` | QcService · rusak_permanen, detail_cacat_qc | Sisa gagal → pengajuan kepada Kepala Produksi | P3 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PD-19-01 | Staf QC dapat memilih pemeriksaan gagal dan mencatat jumlah usulan, kategori serta alasan. | SEBAGIAN |
| AC-PD-19-02 | Jumlah usulan tidak melebihi sisa gagal yang belum dialokasikan ke rework atau keputusan lain. | SEBAGIAN |
| AC-PD-19-03 | Identitas pengaju, waktu dan status menunggu keputusan dicatat. | SEBAGIAN |
| AC-PD-19-04 | Usulan belum dianggap rusak permanen sebelum disetujui Kepala Produksi. | SESUAI TERUJI |

Periksa percobaan ganda saat ada rework terbuka dan semua atribut sebelum keputusan.

### FR-PD-20 · Pemantauan Informasi Produksi

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Pimpinan | `pimpinan/dashboard` | RoleDashboardController, LaporanController · spk_produksi, pemeriksaan_qc | Periode → indikator dan rincian baca | A3 P1 E2 T2 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-PD-20-01 | Pimpinan dapat melihat SPK aktif, keterlambatan, target dan hasil baik, kegagalan QC serta rusak permanen. | SEBAGIAN |
| AC-PD-20-02 | Informasi dapat disaring berdasarkan periode dan ditelusuri ke dokumen terkait dalam mode baca. | SEBAGIAN |
| AC-PD-20-03 | Layanan tidak memberikan kewenangan mengubah pekerjaan atau keputusan QC. | SESUAI TERUJI |

Telusuri dari seluruh indikator ke SPK jatuh tempo dengan periode yang sama.

## Gudang dan pengadaan

### FR-GD-01 · Pengelolaan Data Bahan Baku

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Kepala Gudang | `master/bahan-baku` | BahanBakuController · bahan_baku, lokasi_penyimpanan | Master bahan → pilihan BOM dan pengadaan | G4 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-GD-01-01 | Kepala Gudang dapat mencatat kode unik, nama, kategori, satuan, spesifikasi, lokasi aktif, batas minimum dan pemasok utama. | SEBAGIAN |
| AC-GD-01-02 | Data dapat dicari, diperbarui atau dinonaktifkan tanpa menghapus riwayat. | SEBAGIAN |
| AC-GD-01-03 | Perubahan master tidak digunakan untuk mengubah saldo stok. | SESUAI TERUJI |

Lokasi tidak aktif ditolak, saldo tetap. Lengkapi uji pencarian, kode ganda dan penonaktifan.

### FR-GD-02 · Pengelolaan Data Pemasok

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Kepala Gudang | `master/supplier` | SupplierController · supplier, supplier_bahan | Kontak dan relasi utama → pilihan pemasok | G4 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-GD-02-01 | Kepala Gudang dapat mencatat kode unik, nama, alamat, telepon, kontak dan status aktif. | SEBAGIAN |
| AC-GD-02-02 | Setiap bahan mempunyai satu pemasok utama sebagai referensi sederhana; pemasok dapat menyediakan beberapa bahan. | SESUAI TERUJI |
| AC-GD-02-03 | Data pemasok yang digunakan transaksi lama tetap dapat ditelusuri. | SEBAGIAN |

Dua referensi menghasilkan satu pemasok utama. Verifikasi tampilan transaksi lama sesudah ganti kontak.

### FR-GD-03 · Pemantauan Persediaan dan Kartu Stok

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Kepala Gudang | `gudang/persediaan` | StockService · item_persediaan, persediaan, mutasi_stok | Item dan lokasi → tersedia serta kartu | G2 G4 E1 T3 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-GD-03-01 | Persediaan dibedakan menjadi bahan baku, produk ready stock dan barang custom; setiap identitas item memiliki satu lokasi aktif. | SEBAGIAN |
| AC-GD-03-02 | Stok fisik, layak, karantina, alokasi aktif dan tersedia ditampilkan terpisah; stok tersedia dihitung dari stok layak dikurangi alokasi. | SESUAI TERUJI |
| AC-GD-03-03 | Kartu stok menampilkan transaksi terkonfirmasi, dokumen sumber, tanggal, jumlah masuk atau keluar serta saldo. | SEBAGIAN |
| AC-GD-03-04 | Barang custom tidak tersedia untuk penjualan lain; stok karantina tidak dapat dialokasikan atau digunakan. | SEBAGIAN |

Periksa semua saldo lintas lokasi historis, kartu setelah koreksi dan percobaan mengalihkan alokasi custom.

### FR-GD-04 · Konfirmasi Pembatalan Penjualan Ready Stock

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Kepala Gudang | `gudang/pembatalan-penjualan` | SalesService · pembatalan_penjualan, alokasi_stok | Permohonan → keputusan dan pelepasan | S7 T3 | SESUAI TERUJI |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-GD-04-01 | Kepala Gudang dapat melihat alokasi dan status pengeluaran penjualan. | SESUAI TERUJI |
| AC-GD-04-02 | Keputusan setuju atau tolak disimpan dengan identitas, waktu dan catatan. | SESUAI TERUJI |
| AC-GD-04-03 | Pembatalan hanya dapat disetujui jika barang belum keluar; persetujuan melepaskan alokasi tanpa menambah stok fisik. | SESUAI TERUJI |
| AC-GD-04-04 | Konfirmasi berulang tidak boleh melepaskan alokasi lebih dari sekali. | SESUAI TERUJI |

Kepala Gudang melihat 50 pcs dan belum keluar. Keputusan berulang gagal. Status, waktu, aktor, alasan dan pelepasan alokasi diperiksa.

### FR-GD-05 · Pemeriksaan Fisik dan Pengajuan Penyesuaian Stok

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Kepala Gudang | `gudang/stock-opname` | WarehouseService · stock_opname, detail_stock_opname | Saldo acuan dan hitung fisik → selisih ke Asisten | G5 I6 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-GD-05-01 | Kepala Gudang dapat memilih item dan mencatat jumlah fisik menurut kondisi layak atau karantina. | SEBAGIAN |
| AC-GD-05-02 | Sistem menampilkan saldo acuan dan menghitung selisih; alasan selisih wajib dicatat. | SEBAGIAN |
| AC-GD-05-03 | Pengajuan memuat identitas, tanggal, rincian item dan status. | SEBAGIAN |
| AC-GD-05-04 | Pengajuan tidak mengubah saldo sebelum persetujuan Asisten Pimpinan. | SESUAI TERUJI |

Saldo sebelum persetujuan tetap. Lengkapi uji alasan wajib serta rincian per kondisi dan identitas.

### FR-GD-06 · Informasi Stok Minimum dan Kebutuhan Pengadaan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Kepala Gudang | `gudang/rekomendasi` | PengadaanController, StockService · permintaan_bahan, detail_po, spk_produksi | Kekurangan bersih → saran PR atau restock | I11 T2 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-GD-06-01 | Sistem menampilkan stok tersedia, batas minimum dan selisih kekurangan. | SEBAGIAN |
| AC-GD-06-02 | Kebutuhan bahan dari SPK yang belum terpenuhi dan PO terbuka ditampilkan sebagai referensi. | SEBAGIAN |
| AC-GD-06-03 | Usulan jumlah kebutuhan dihitung sederhana dari kekurangan terhadap batas minimum dan kebutuhan yang belum terpenuhi tanpa peramalan kompleks; dasar hitung ditampilkan. | SEBAGIAN |
| AC-GD-06-04 | Informasi restock tersedia bagi Kepala Produksi; PR, PO dan SPK tidak terbit otomatis. | SESUAI TERUJI |

Rekomendasi memperhitungkan PO dan pekerjaan aktif. Rekonsiliasi beberapa SPK terbuka untuk bahan yang sama.

### FR-GD-07 · Pembuatan Permintaan Pembelian (PR)

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Kepala Gudang | `gudang/purchase-requisition` | ProcurementService · purchase_requisition, detail_pr | Beberapa bahan → draf atau antrean keputusan | G1 G3 I6 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-GD-07-01 | Kepala Gudang dapat memilih beberapa bahan, melihat stok dan kebutuhan, serta mencatat jumlah, tanggal kebutuhan dan alasan. | SEBAGIAN |
| AC-GD-07-02 | Jumlah tidak valid ditolak; PR dapat disimpan sebagai draf atau diajukan. | SEBAGIAN |
| AC-GD-07-03 | PR yang diajukan memiliki nomor unik dan status menunggu persetujuan. | SESUAI TERUJI |
| AC-GD-07-04 | PR belum disetujui tidak dapat menjadi dasar penerbitan PO. | SESUAI TERUJI |

Draf dikirim satu kali. Uji isian tanggal kebutuhan, alasan dan nilai nol dari formulir.

### FR-GD-08 · Pembuatan dan Penerbitan Pesanan Pembelian (PO)

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Kepala Gudang | `gudang/purchase-order` | ProcurementService · purchase_order, detail_po | Sisa PR per pemasok → PO, ETA dan PDF | G1 G3 I7 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-GD-08-01 | Kepala Gudang dapat memilih PR dan melihat sisa kuantitas disetujui per bahan. | SEBAGIAN |
| AC-GD-08-02 | PO memuat pemasok utama bahan, jumlah, harga satuan, tanggal dan ETA; satu PO ditujukan kepada satu pemasok. | SEBAGIAN |
| AC-GD-08-03 | Sistem menghitung subtotal dan total; akumulasi PO terbit tidak melebihi jumlah PR disetujui. | SESUAI TERUJI |
| AC-GD-08-04 | Nomor PO unik, dokumen dapat dicetak PDF; penerbitan tidak menambah stok. | SEBAGIAN |
| AC-GD-08-05 | Jumlah diterima layak dan sisa pemenuhan dapat dilihat. | SEBAGIAN |

PO berlebih ditolak. Cocokkan isi PDF, tampilan sisa dan pemilihan pemasok setelah penggantian pemasok utama.

### FR-GD-09 · Laporan Persediaan dan Pengadaan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Kepala Gudang | `laporan/gudang` | LaporanController · persediaan, mutasi_stok, purchase_order | Periode, jenis barang → saldo, mutasi dan pengadaan | E2 G3 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-GD-09-01 | Laporan dapat disaring berdasarkan periode dan jenis item. | SESUAI TERUJI |
| AC-GD-09-02 | Laporan menampilkan saldo, barang masuk dan keluar, penyesuaian, alokasi serta karantina. | SEBAGIAN |
| AC-GD-09-03 | Informasi PR, PO, penerimaan, retur dan penggantian dapat ditelusuri. | SEBAGIAN |
| AC-GD-09-04 | Laporan dapat dicetak atau diunduh PDF/Excel. | SESUAI TERUJI |

Filter jenis berlaku pada saldo dan mutasi. Rekonsiliasi retur dan pengganti melalui dokumen asal, periksa nilai seluruh ekspor.

### FR-GD-10 · Penyerahan Bahan Baku kepada Produksi

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Petugas Gudang | `gudang/penyerahan-bahan` | WarehouseService · permintaan_bahan, penyerahan_bahan | Sisa permintaan → pengeluaran sah per SPK | G5 E1 I4 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-GD-10-01 | Petugas dapat melihat permintaan, bahan, satuan, stok tersedia, jumlah telah diserahkan dan sisa kebutuhan. | SEBAGIAN |
| AC-GD-10-02 | Jumlah aktual dapat dicatat sebagian; jumlah melebihi stok layak tersedia atau sisa permintaan ditolak. | SESUAI TERUJI |
| AC-GD-10-03 | Konfirmasi menyimpan dokumen sumber, tanggal, jumlah dan identitas petugas serta mengurangi stok fisik dan layak. | SESUAI TERUJI |
| AC-GD-10-04 | Konfirmasi ganda ditolak; jumlah pemenuhan dapat dilihat Produksi. | SEBAGIAN |

Jumlah berlebih ditolak. Periksa tampilan setiap saldo serta pengiriman ulang parsial identik.

### FR-GD-11 · Penerimaan Pengembalian Sisa Bahan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Petugas Gudang | `gudang/pengembalian-bahan` | WarehouseService · pengembalian_bahan, mutasi_stok | Sisa asal → stok layak dan rusak | I8 P5 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-GD-11-01 | Petugas dapat melihat pengajuan dan rincian penyerahan asal. | SESUAI TERUJI |
| AC-GD-11-02 | Jumlah aktual, jumlah layak, rusak dan kondisi dapat dicatat; total kondisi harus sesuai jumlah diterima. | SEBAGIAN |
| AC-GD-11-03 | Jumlah melebihi sisa yang dapat dikembalikan ditolak. | SESUAI TERUJI |
| AC-GD-11-04 | Konfirmasi menambah stok layak hanya untuk bahan baik dan mencatat bahan rusak terpisah; konfirmasi ganda ditolak. | SESUAI TERUJI |

Dua kondisi dan konfirmasi ulang diuji. Tambah penolakan khusus ketika total dua kondisi tidak sama.

### FR-GD-12 · Penerimaan Hasil Produksi

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Petugas Gudang | `gudang/penerimaan-hasil` | HandoverService, WarehouseService · serah_terima_produksi, alokasi_stok | Hasil akhir diterima → stok umum atau alokasi sumber | E1 T2 I4 P3 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-GD-12-01 | Petugas dapat melihat jenis SPK, produk, jumlah diajukan dan status QC wajib. | SEBAGIAN |
| AC-GD-12-02 | Jumlah aktual dan selisih dapat dicatat; jumlah melebihi pengajuan sah ditolak. | SEBAGIAN |
| AC-GD-12-03 | Barang yang belum memenuhi syarat QC tidak dapat diterima sebagai barang layak. | SESUAI TERUJI |
| AC-GD-12-04 | RESTOCK menambah stok siap jual, CUSTOM menambah persediaan khusus dan alokasi penjualan sumber. | SESUAI TERUJI |
| AC-GD-12-05 | Identitas, waktu dan jumlah penerimaan disimpan; konfirmasi ganda ditolak. | SESUAI TERUJI |

480 + 20 melengkapi 500. Uji selisih aktual serta seluruh indikator mutu dalam antrean.

### FR-GD-13 · Penyiapan dan Pengemasan Barang Penjualan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Petugas Gudang | `gudang/penyiapan` | WarehouseService · penyiapan_barang, detail_penyiapan | Alokasi → ambil dan kemas → siap keluar | I5 T3 T2 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-GD-13-01 | Petugas dapat melihat transaksi sah, rincian produk, jumlah alokasi dan lokasi barang. | SESUAI TERUJI |
| AC-GD-13-02 | Jumlah diambil dan dikemas serta catatan kondisi dapat dicatat per item. | SEBAGIAN |
| AC-GD-13-03 | Jumlah dikemas tidak melebihi jumlah diambil dan alokasi aktif. | SEBAGIAN |
| AC-GD-13-04 | Status siap dikeluarkan hanya berlaku apabila seluruh kebutuhan transaksi siap; penyiapan tidak mengurangi stok fisik. | SESUAI TERUJI |

Uji catatan per baris dan jumlah kemas melebihi ambil. Penyiapan parsial tetap tertahan.

### FR-GD-14 · Pengeluaran Barang dan Surat Jalan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Petugas Gudang | `gudang/penyiapan` | WarehouseService, PaymentTerms · pengeluaran_barang, pengiriman | Seluruh item siap dan lunas → mutasi dan surat jalan | T3 E1 I5 T2 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-GD-14-01 | Petugas dapat melihat dokumen penyiapan, pelanggan, tujuan dan jumlah barang. | SESUAI TERUJI |
| AC-GD-14-02 | Dalam ruang lingkup ini pengeluaran penjualan dilakukan satu kali untuk seluruh barang transaksi; jumlah harus sesuai alokasi dan kesiapan barang. | SESUAI TERUJI |
| AC-GD-14-03 | Konfirmasi mengurangi stok fisik dan layak, menyelesaikan alokasi, serta mencatat identitas dan waktu secara atomik. | SESUAI TERUJI |
| AC-GD-14-04 | Surat jalan bernomor unik dapat dicetak dengan rincian transaksi dan penerima dari Gudang. | SEBAGIAN |
| AC-GD-14-05 | Konfirmasi ganda ditolak; pengeluaran tidak berarti pelanggan telah menerima barang. | SESUAI TERUJI |

Konfirmasi kedua ditolak. Baca ulang identitas dan seluruh rincian PDF surat jalan.

### FR-GD-15 · Penerimaan Bahan Pemasok dan Inbound QC

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Petugas Gudang | `gudang/penerimaan-supplier` | ProcurementService · penerimaan_supplier, detail_penerimaan_supplier | PO → penerimaan bertahap dan karantina | G2 G3 I7 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-GD-15-01 | Petugas dapat melihat PO, pemasok, bahan, jumlah dipesan dan sisa penerimaan. | SEBAGIAN |
| AC-GD-15-02 | Penerimaan sebagian didukung; jumlah aktual tidak melebihi sisa yang sah. | SESUAI TERUJI |
| AC-GD-15-03 | Jumlah layak dan gagal harus berjumlah sama dengan jumlah diterima; alasan gagal dicatat. | SEBAGIAN |
| AC-GD-15-04 | Konfirmasi menambah stok layak untuk bahan baik dan karantina untuk bahan gagal, beserta referensi PO dan identitas petugas. | SESUAI TERUJI |
| AC-GD-15-05 | Penerimaan berulang tidak menghasilkan penambahan stok ganda; jumlah gagal tidak dihitung sebagai pemenuhan layak PO. | SESUAI TERUJI |

Cek alasan gagal dan rincian sisa penerimaan di layar. Sisa layak tidak mencakup gagal.

### FR-GD-16 · Pencatatan Retur dan Penggantian Bahan Pemasok

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Petugas Gudang | `gudang/klaim-supplier` | ProcurementService · klaim_supplier, retur_supplier, penggantian_supplier | Gagal → retur → QC pengganti → sisa PO | G2 G3 I7 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-GD-16-01 | Petugas dapat melihat PO, penerimaan asal, jumlah gagal dan catatan ketidaksesuaian. | SEBAGIAN |
| AC-GD-16-02 | Tanggal, jumlah retur, alasan dan tindak lanjut pemasok dapat dicatat pada transaksi terkait. | SEBAGIAN |
| AC-GD-16-03 | Retur terkonfirmasi mengurangi karantina dan tidak melebihi sisa barang gagal yang belum diretur. | SESUAI TERUJI |
| AC-GD-16-04 | Penerimaan pengganti mengacu pada retur atau penerimaan gagal asal dan wajib menjalani inbound QC; jumlah pengganti tidak melebihi kewajiban yang belum dipenuhi. | SESUAI TERUJI |
| AC-GD-16-05 | Barang pengganti layak dihitung satu kali dalam pemenuhan PO; catatan retur dan penggantian dapat ditelusuri. | SESUAI TERUJI |

Jejak kuantitas penggantian diuji. Periksa tampilan semua tanggal, alasan dan tanggapan pemasok.

### FR-GD-17 · Pemeriksaan dan Persetujuan Penyesuaian Stok

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Asisten Pimpinan | `gudang/stock-opname` | WarehouseService · stock_opname, persediaan | Hitung fisik → koreksi atau penolakan | G5 I6 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-GD-17-01 | Asisten Pimpinan dapat melihat saldo acuan, fisik, selisih, alasan dan rincian pengajuan. | SEBAGIAN |
| AC-GD-17-02 | Keputusan setuju atau tolak disimpan dengan identitas, waktu dan catatan. | SESUAI TERUJI |
| AC-GD-17-03 | Persetujuan memvalidasi saldo belum berubah sejak pemeriksaan, tidak menghasilkan saldo negatif atau stok layak di bawah alokasi aktif. | SESUAI TERUJI |
| AC-GD-17-04 | Koreksi diterapkan satu kali secara atomik; penolakan tidak mengubah stok. | SESUAI TERUJI |

Saldo berubah dan koreksi di bawah alokasi tertolak. Keputusan ulang gagal, penolakan menjaga fisik. Cocokkan setiap rincian pada layar Asisten.

### FR-GD-18 · Pemeriksaan dan Persetujuan PR

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Asisten Pimpinan | `gudang/purchase-requisition/{id}` | ProcurementService · detail_pr, detail_po | Keputusan tiap baris → sisa disetujui | G1 G3 I6 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-GD-18-01 | Asisten Pimpinan dapat melihat bahan, stok, kebutuhan, alasan dan jumlah pengajuan. | SEBAGIAN |
| AC-GD-18-02 | Jumlah yang disetujui dapat penuh atau sebagian per bahan; tidak boleh melebihi jumlah diajukan. | SESUAI TERUJI |
| AC-GD-18-03 | Keputusan setuju atau tolak beserta identitas, waktu dan catatan disimpan. | SEBAGIAN |
| AC-GD-18-04 | Hanya sisa kuantitas disetujui yang dapat digunakan sebagai dasar PO; persetujuan tidak mengubah stok. | SESUAI TERUJI |

Uji seluruh informasi acuan di layar serta alasan keputusan per baris.

### FR-GD-19 · Pemantauan Informasi Persediaan dan Pengadaan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Pimpinan | `pimpinan/dashboard` | RoleDashboardController, LaporanController · persediaan, purchase_order | Minimum dan dokumen terbuka → laporan baca | I11 A3 E2 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-GD-19-01 | Pimpinan dapat melihat stok minimum, karantina, aktivitas barang masuk dan keluar, PR dan PO terbuka. | SEBAGIAN |
| AC-GD-19-02 | Informasi dapat disaring berdasarkan periode dan ditelusuri dalam mode baca. | SEBAGIAN |
| AC-GD-19-03 | Pimpinan tidak mengubah saldo atau dokumen Gudang melalui layanan ini. | SESUAI TERUJI |

Periksa setiap tautan lintas periode, termasuk karantina dan rincian PR.

## Nonfungsional umum

### NFR-UM-01 · Keamanan Login dan Autentikasi

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Semua peran dan pengelola sistem | `login` | AuthenticatedSessionController, EnsureActiveUser · users | Kredensial → sesi aktif atau ditolak | A1 A2 A3 A4 A5 B | SESUAI TERUJI |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-NFR-UM-01-01 | Pengguna harus memasukkan identitas akun dan kata sandi untuk masuk ke sistem. | SESUAI TERUJI |
| AC-NFR-UM-01-02 | Sistem menolak login dengan kredensial yang tidak valid. | SESUAI TERUJI |
| AC-NFR-UM-01-03 | Kata sandi disimpan menggunakan metode hashing yang aman. | SESUAI TERUJI |
| AC-NFR-UM-01-04 | Pengguna yang belum login tidak dapat mengakses halaman internal sistem. | SESUAI TERUJI |
| AC-NFR-UM-01-05 | Sistem menyediakan fungsi logout untuk mengakhiri sesi pengguna. | SESUAI TERUJI |
| AC-NFR-UM-01-06 | Akun yang dinonaktifkan tidak dapat digunakan untuk login. | SESUAI TERUJI |

Sandi salah ditolak, hash akun diperiksa, akun nonaktif dan sesi diuji. Login cepat dibatasi lokal.

### NFR-UM-02 · Pembatasan Hak Akses Pengguna

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Semua peran dan pengelola sistem | `login, dashboard` | AppServiceProvider, policy · users, roles | Identitas → menu, gate dan penolakan URL | A3 A6 P1 P2 S1 G1 T1 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-NFR-UM-02-01 | Sistem mengidentifikasi jabatan pengguna berdasarkan akun yang digunakan. | SESUAI TERUJI |
| AC-NFR-UM-02-02 | Sistem menampilkan menu dan fitur sesuai hak akses pengguna. | SEBAGIAN |
| AC-NFR-UM-02-03 | Pengguna tidak dapat mengubah data di luar kewenangannya. | SESUAI TERUJI |
| AC-NFR-UM-02-04 | Sistem menolak akses tidak sah, termasuk melalui alamat halaman atau permintaan langsung ke layanan sistem. | SESUAI TERUJI |
| AC-NFR-UM-02-05 | Hak akses diterapkan secara konsisten pada Modul Penjualan, Produksi, dan Gudang. | SEBAGIAN |

Cocokkan pasangan hak dan tindakan di seluruh rute termasuk akses objek lintas akun.

### NFR-UM-03 · Kemudahan Penggunaan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Semua peran dan pengelola sistem | `dashboard dan formulir` | Blade, app.js · komponen bersama | Isian → pesan galat dan konfirmasi | B W T3 O2 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-NFR-UM-03-01 | Sistem menggunakan nama menu dan istilah yang sesuai dengan kegiatan perusahaan. | SEBAGIAN |
| AC-NFR-UM-03-02 | Formulir menampilkan label dan petunjuk pengisian yang jelas. | SEBAGIAN |
| AC-NFR-UM-03-03 | Sistem menampilkan pesan kesalahan apabila data yang dimasukkan tidak valid. | SESUAI TERUJI |
| AC-NFR-UM-03-04 | Sistem menampilkan konfirmasi sebelum menjalankan tindakan penting, seperti pengesahan, pembatalan, dan persetujuan. | SEBAGIAN |
| AC-NFR-UM-03-05 | Tampilan sistem dapat digunakan pada komputer atau laptop melalui peramban web. | SESUAI TERUJI |

Lakukan uji tugas dengan staf setiap divisi, navigasi papan ketik, pembaca layar dan dialog berisiko.

### NFR-UM-04 · Kinerja dan Waktu Respons

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Semua peran dan pengelola sistem | `master/produk, produksi/spk` | Vite, Blade, app.js · penjualan, pengeluaran_barang | Navigasi, pencarian, simpan → waktu dan efek tunggal | B W T3 O5 I5 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-NFR-UM-04-01 | Halaman utama dan daftar data ditargetkan dapat ditampilkan dalam waktu maksimal 3 detik pada kondisi jaringan dan beban normal. | SEBAGIAN |
| AC-NFR-UM-04-02 | Proses pencarian data ditargetkan memberikan hasil dalam waktu maksimal 3 detik pada kondisi normal. | SESUAI TERUJI |
| AC-NFR-UM-04-03 | Proses penyimpanan transaksi ditargetkan selesai dalam waktu maksimal 5 detik pada kondisi normal. | SESUAI TERUJI |
| AC-NFR-UM-04-04 | Sistem menampilkan indikator proses ketika operasi membutuhkan waktu lebih lama. | SEBAGIAN |
| AC-NFR-UM-04-05 | Sistem tidak membuat penyimpanan ganda apabila pengguna mengirimkan permintaan yang sama secara berulang. | SEBAGIAN |

Lihat tiga putaran pada panduan, ada lonjakan di dua putaran. Uji beban serentak, indikator tunggu dan pengulangan tiap jenis operasi simpan.

### NFR-UM-05 · Integritas dan Konsistensi Data

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Semua peran dan pengelola sistem | `penjualan/transaksi, gudang/persediaan` | SalesService, StockService · FK, indeks, transaksi | Validasi dan kunci → konsisten atau batal | D O3 T3 G3 E1 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-NFR-UM-05-01 | Setiap data utama mempunyai identitas unik. | SEBAGIAN |
| AC-NFR-UM-05-02 | Sistem menerapkan validasi data wajib dan hubungan antartabel. | SESUAI TERUJI |
| AC-NFR-UM-05-03 | Sistem mencegah penyimpanan data transaksi yang tidak memenuhi aturan integritas. | SESUAI TERUJI |
| AC-NFR-UM-05-04 | Perubahan data pada suatu modul tidak boleh menyebabkan ketidaksesuaian data pada modul lain. | SEBAGIAN |
| AC-NFR-UM-05-05 | Operasi yang melibatkan beberapa perubahan data terkait harus disimpan secara konsisten atau dibatalkan apabila terjadi kegagalan. | SESUAI TERUJI |

SQLite diperiksa dan kegagalan alokasi dibatalkan. Uji serentak dengan driver tujuan operasional.

### NFR-UM-06 · Pencadangan dan Pemulihan Data

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Semua peran dan pengelola sistem | `operasi lokal` | SQLite backup API · semua tabel | Salinan → pemulihan dan pemeriksaan basis | D | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-NFR-UM-06-01 | Database dapat dicadangkan secara berkala. | SEBAGIAN |
| AC-NFR-UM-06-02 | Berkas cadangan disimpan pada lokasi yang dibatasi aksesnya. | SEBAGIAN |
| AC-NFR-UM-06-03 | Sistem mendukung pemulihan database menggunakan berkas cadangan yang valid. | SESUAI TERUJI |
| AC-NFR-UM-06-04 | Prosedur pemulihan dapat diuji menggunakan data cadangan. | SESUAI TERUJI |

Dua cadangan lokal pulih di memori. Jadwal, ACL, retensi, salinan luar mesin dan pemulihan unggahan privat perlu pengelola.

### NFR-UM-07 · Pencatatan Aktivitas Pengguna

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Semua peran dan pengelola sistem | `penjualan/transaksi/{id}` | AuditLogger, StatusHistoryLogger · audit_logs, riwayat_status | Pelaku dan keputusan → jejak | A4 I9 T4 S7 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-NFR-UM-07-01 | Sistem mencatat identitas pengguna dan waktu pelaksanaan tindakan penting. | SEBAGIAN |
| AC-NFR-UM-07-02 | Sistem mencatat perubahan status transaksi, pengesahan, persetujuan, dan pembatalan. | SEBAGIAN |
| AC-NFR-UM-07-03 | Riwayat perubahan yang diwajibkan tidak hilang akibat pembaruan data. | SESUAI TERUJI |
| AC-NFR-UM-07-04 | Informasi aktivitas hanya dapat dilihat oleh pengguna yang mempunyai kewenangan. | SEBAGIAN |

Bandingkan seluruh kejadian kritis dan izin baca per peran. Riwayat versi dipertahankan.

## Nonfungsional Penjualan

### NFR-PJ-01 · Keamanan Akses Data Penjualan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Penjualan dan Manajemen | `penjualan/harga, berkas/{jenis}/{id}` | HargaController, BerkasController · usulan_harga, pembayaran | Peran dan berkas → respons berizin | I1 S1 T4 I2 I3 | KONFLIK/KEPUTUSAN TERBUKA |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-NFR-PJ-01-01 | Admin Penjualan hanya dapat menggunakan fitur yang sesuai dengan kewenangannya. | SESUAI TERUJI |
| AC-NFR-PJ-01-02 | Perubahan harga dasar dan tarif custom dibatasi kepada Asisten Pimpinan atau pengguna lain yang diberi kewenangan. | KONFLIK/KEPUTUSAN TERBUKA |
| AC-NFR-PJ-01-03 | Admin Penjualan tidak dapat mengubah harga yang ditetapkan melalui manipulasi formulir atau permintaan langsung. | SESUAI TERUJI |
| AC-NFR-PJ-01-04 | Data pelanggan dan pembayaran tidak dapat diakses oleh pengguna tanpa izin. | SEBAGIAN |

Harga berlaku diputus Pimpinan. Uji matriks akses setiap jenis berkas dan identitas pelanggan.

### NFR-PJ-02 · Ketepatan Perhitungan Harga Penjualan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Penjualan dan Manajemen | `penjualan/custom/buat` | PricingService · harga_dasar_custom, tarif_custom | Spesifikasi → harga resmi terversi | T4 S4 W I1 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-NFR-PJ-02-01 | Sistem menggunakan harga dasar dan tarif tambahan yang sesuai dengan spesifikasi produk. | SEBAGIAN |
| AC-NFR-PJ-02-02 | Perhitungan harga custom menghasilkan nilai yang sesuai dengan aturan harga yang dikonfigurasi. | SESUAI TERUJI |
| AC-NFR-PJ-02-03 | Perubahan jumlah atau pilihan custom menghasilkan perhitungan ulang yang konsisten. | SESUAI TERUJI |
| AC-NFR-PJ-02-04 | Sistem tidak menggunakan tarif yang belum ditetapkan untuk menghasilkan harga final. | SESUAI TERUJI |
| AC-NFR-PJ-02-05 | Perubahan daftar harga tidak memengaruhi nilai transaksi yang telah disahkan. | SESUAI TERUJI |

Uji tarif khusus tiap kombinasi bahan dan ukuran. Ukuran deskriptif tidak membentuk koefisien harga otomatis.

### NFR-PJ-03 · Keandalan Pencatatan Transaksi dan Pembayaran

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Penjualan dan Manajemen | `penjualan/transaksi/{id}` | SalesService · penjualan, pembayaran, revisi_custom | Nomor dan status → jejak, saldo terverifikasi | T4 T3 I2 I9 D W | SESUAI TERUJI |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-NFR-PJ-03-01 | Setiap transaksi penjualan memiliki nomor yang unik. | SESUAI TERUJI |
| AC-NFR-PJ-03-02 | Transaksi ready stock dan custom dapat dibedakan secara jelas. | SESUAI TERUJI |
| AC-NFR-PJ-03-03 | Riwayat penawaran, perubahan spesifikasi, dan versi desain tetap dapat ditelusuri. | SESUAI TERUJI |
| AC-NFR-PJ-03-04 | Sistem tidak menggandakan catatan pembayaran akibat pengiriman permintaan yang berulang. | SESUAI TERUJI |
| AC-NFR-PJ-03-05 | Data pembayaran dan status transaksi tetap konsisten setelah penyimpanan. | SESUAI TERUJI |

UUID unik untuk formulir pesanan. Dua kiriman pembayaran parsial berurutan dengan saldo awal sama menghasilkan satu catatan. Pembayaran masa depan dan nominal melebihi sisa ditolak. Batas uji serentak tetap berlaku.

### NFR-PJ-04 · Keterbacaan Dokumen dan Laporan Penjualan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Penjualan dan Manajemen | `penjualan/transaksi/{id}, laporan/penjualan` | DomPDF, SpreadsheetExporter · detail_penjualan, pembayaran | Snapshot → dokumen, periode dan nilai | E2 I2 T4 O4 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-NFR-PJ-04-01 | Dokumen PDF dapat dibuka menggunakan aplikasi pembaca PDF yang umum. | SEBAGIAN |
| AC-NFR-PJ-04-02 | Dokumen menampilkan identitas transaksi, pelanggan, tanggal, rincian produk, dan nilai sesuai jenis dokumen. | SEBAGIAN |
| AC-NFR-PJ-04-03 | Jumlah dan total pada dokumen sesuai dengan data transaksi yang tersimpan. | SEBAGIAN |
| AC-NFR-PJ-04-04 | Dokumen yang telah diterbitkan tetap dapat ditelusuri sesuai riwayat penerbitannya. | SEBAGIAN |

Tes header, struktur dan nilai Excel belum membuktikan tata cetak, seluruh sel PDF atau arsip setiap penerbitan.

## Nonfungsional Produksi

### NFR-PD-01 · Keamanan Akses Data Produksi

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Produksi, Operator, QC dan Manajemen | `produksi/spk/{id}, qc/antrean` | ProduksiController, QcController · penugasan_operator | Akun dan penugasan → izin bekerja | P1 P2 T1 T2 E1 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-NFR-PD-01-01 | Kepala Produksi hanya dapat menjalankan fungsi pengelolaan produksi sesuai kewenangannya. | SEBAGIAN |
| AC-NFR-PD-01-02 | Operator Produksi hanya dapat mencatat dan memperbarui data pekerjaan yang menjadi tanggung jawabnya. | SESUAI TERUJI |
| AC-NFR-PD-01-03 | Pencatatan hasil pemeriksaan QC hanya dapat dilakukan oleh Staf QC yang berwenang. | SESUAI TERUJI |
| AC-NFR-PD-01-04 | Pengguna tanpa izin tidak dapat menerbitkan, membatalkan, atau menutup SPK. | SEBAGIAN |

Periksa setiap aksi administratif SPK dengan semua peran nonpemilik.

### NFR-PD-02 · Konsistensi Status dan Progres Produksi

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Produksi, Operator, QC dan Manajemen | `produksi/pekerjaan-saya` | ProduksiController, SpkService · progres_produksi | Penanggung jawab dan tahap → progres kumulatif | P2 I4 T2 E1 | KONFLIK/KEPUTUSAN TERBUKA |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-NFR-PD-02-01 | Sistem hanya menerima perubahan status produksi yang sesuai dengan aturan alur kerja. | SEBAGIAN |
| AC-NFR-PD-02-02 | Progres produksi dikaitkan dengan SPK dan Operator yang bersangkutan. | SESUAI TERUJI |
| AC-NFR-PD-02-03 | Sistem mencegah pencatatan jumlah hasil produksi yang tidak valid. | SESUAI TERUJI |
| AC-NFR-PD-02-04 | Riwayat progres tetap tersedia setelah pekerjaan dilanjutkan atau status berubah. | KONFLIK/KEPUTUSAN TERBUKA |
| AC-NFR-PD-02-05 | SPK yang telah ditutup tidak dapat diubah melalui proses pencatatan biasa. | SEBAGIAN |

AC-PD-12-04 menyimpan progres terkini. Definisikan riwayat yang dimaksud di NFR, lalu uji semua mutasi setelah tutup.

### NFR-PD-03 · Keterlacakan Pemeriksaan QC dan Rework

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Produksi, Operator, QC dan Manajemen | `qc/antrean/{id}` | QcService, ReworkService · pengajuan_qc, pemeriksaan_qc, rework | Ajuan → sesi terkait, kegagalan dan penutupan | I4 P3 T2 E1 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-NFR-PD-03-01 | Setiap hasil QC dikaitkan dengan SPK dan tahap pemeriksaan yang sesuai. | SESUAI TERUJI |
| AC-NFR-PD-03-02 | Sistem menyimpan identitas pemeriksa dan waktu pemeriksaan. | SESUAI TERUJI |
| AC-NFR-PD-03-03 | Hasil pemeriksaan gagal tidak boleh tertimpa oleh hasil QC ulang. | SESUAI TERUJI |
| AC-NFR-PD-03-04 | Setiap rework dapat ditelusuri ke hasil QC gagal yang menjadi penyebabnya. | SESUAI TERUJI |
| AC-NFR-PD-03-05 | Penutupan SPK hanya dapat dilakukan apabila seluruh tahap QC wajib dan tindak lanjutnya telah selesai serta penerimaan barang jadi oleh Gudang telah dikonfirmasi. | SEBAGIAN |

Pelaku dan waktu sesi diperiksa. Perlu jalur penutupan paksa untuk tiap kemungkinan pekerjaan terbuka.

### NFR-PD-04 · Ketepatan Informasi Kebutuhan Produksi

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Produksi, Operator, QC dan Manajemen | `produksi/spk/{id}` | BomService, SpkService · bom_produksi, revisi_custom | Asal SPK → acuan dan bahan | T1 T2 T4 E1 I8 I9 | SESUAI TERUJI |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-NFR-PD-04-01 | Kebutuhan bahan selalu dikaitkan dengan SPK yang sesuai. | SESUAI TERUJI |
| AC-NFR-PD-04-02 | SPK custom menggunakan spesifikasi dan desain yang telah disahkan. | SESUAI TERUJI |
| AC-NFR-PD-04-03 | SPK restock menggunakan data produk standar dan tidak memerlukan pelanggan fiktif. | SESUAI TERUJI |
| AC-NFR-PD-04-04 | Perubahan spesifikasi yang belum disetujui tidak otomatis mengubah instruksi produksi. | SESUAI TERUJI |
| AC-NFR-PD-04-05 | Informasi bahan yang diminta kepada Gudang dapat ditelusuri ke kebutuhan produksi asal. | SESUAI TERUJI |

Kaitan kebutuhan, acuan sah, sumber restock dan penahanan usulan diuji pada skenario terkait.

## Nonfungsional Gudang

### NFR-GD-01 · Keamanan Akses Data Gudang

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Gudang dan Manajemen | `gudang/stock-opname, gudang/purchase-requisition` | GudangController, PengadaanController · stock_opname, detail_pr | Peran → input, pemeriksaan dan keputusan | G1 G3 G5 A6 I6 T3 | SESUAI TERUJI |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-NFR-GD-01-01 | Petugas Gudang dapat menjalankan fungsi pencatatan barang masuk dan keluar sesuai kewenangannya. | SESUAI TERUJI |
| AC-NFR-GD-01-02 | Kepala Gudang dapat menjalankan fungsi pengelolaan persediaan dan pengadaan sesuai hak akses. | SESUAI TERUJI |
| AC-NFR-GD-01-03 | Persetujuan PR hanya dapat dilakukan oleh Asisten Pimpinan atau pengguna yang diberikan kewenangan. | SESUAI TERUJI |
| AC-NFR-GD-01-04 | Pengguna tanpa izin tidak dapat mengubah saldo persediaan atau menyetujui penyesuaian stok. | SESUAI TERUJI |

Petugas mengeluarkan pesanan, tidak dapat menyetujui PR atau stok. Asisten memeriksa PR dan opname.

### NFR-GD-02 · Keakuratan dan Konsistensi Persediaan

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Gudang dan Manajemen | `gudang/persediaan` | StockService, WarehouseService · persediaan, mutasi_stok | Layak dikurangi alokasi → tersedia | T3 S2 S3 I5 G2 I8 | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-NFR-GD-02-01 | Stok tersedia dihitung berdasarkan stok fisik layak dikurangi alokasi aktif. | SESUAI TERUJI |
| AC-NFR-GD-02-02 | Stok karantina tidak termasuk dalam jumlah stok yang tersedia untuk penjualan atau produksi. | SESUAI TERUJI |
| AC-NFR-GD-02-03 | Pengesahan penjualan ready stock mengalokasikan persediaan tanpa langsung mengurangi stok fisik. | SESUAI TERUJI |
| AC-NFR-GD-02-04 | Stok fisik berubah setelah transaksi pengeluaran atau penerimaan yang sah dikonfirmasi. | SESUAI TERUJI |
| AC-NFR-GD-02-05 | Sistem mencegah pengeluaran yang menyebabkan stok layak menjadi negatif. | SESUAI TERUJI |
| AC-NFR-GD-02-06 | Pencatatan transaksi persediaan yang berulang tidak boleh menghasilkan perubahan saldo ganda. | SEBAGIAN |

Efek satu kali diuji berurutan. Simulasikan transaksi yang benar-benar bersamaan pada target operasional.

### NFR-GD-03 · Keterlacakan Transaksi Gudang

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Gudang dan Manajemen | `gudang/persediaan/{id}/kartu-stok` | StockService · mutasi_stok, penyerahan_bahan, pengeluaran_barang | Mutasi → dokumen sumber dan pelaku | D I8 T3 E1 E2 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-NFR-GD-03-01 | Setiap transaksi gudang memiliki identitas yang unik. | SEBAGIAN |
| AC-NFR-GD-03-02 | Sistem mencatat jenis pergerakan, barang, jumlah, tanggal, dan pengguna terkait. | SEBAGIAN |
| AC-NFR-GD-03-03 | Pengeluaran bahan produksi dapat ditelusuri ke SPK asal. | SESUAI TERUJI |
| AC-NFR-GD-03-04 | Pengeluaran barang jadi untuk penjualan dapat ditelusuri ke transaksi penjualan terkait. | SESUAI TERUJI |
| AC-NFR-GD-03-05 | Riwayat penerimaan, pengeluaran, pengembalian, dan penyesuaian persediaan dapat ditampilkan kembali. | SEBAGIAN |
| AC-NFR-GD-03-06 | Transaksi yang telah dikonfirmasi tidak dapat dihapus atau diubah tanpa mekanisme koreksi yang sah. | SEBAGIAN |

Telusuri tiap kelas mutasi ke waktu, pelaku dan koreksi serta uji larangan perubahan langsung.

### NFR-GD-04 · Keandalan Pengadaan dan Penerimaan Bahan Baku

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Gudang dan Manajemen | `gudang/purchase-order` | ProcurementService · detail_pr, detail_po, penerimaan_supplier | Jumlah disetujui → penerimaan dan pengganti | G1 G2 G3 I7 D | SESUAI TERUJI |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-NFR-GD-04-01 | Setiap PR dan PO mempunyai nomor dokumen yang unik. | SESUAI TERUJI |
| AC-NFR-GD-04-02 | PO yang diterbitkan harus mengacu pada PR yang telah disetujui. | SESUAI TERUJI |
| AC-NFR-GD-04-03 | Rincian jumlah bahan dalam PO dapat ditelusuri terhadap jumlah yang disetujui pada PR. | SESUAI TERUJI |
| AC-NFR-GD-04-04 | Penerimaan bahan dari pemasok dikaitkan dengan PO yang sesuai. | SESUAI TERUJI |
| AC-NFR-GD-04-05 | Sistem membedakan jumlah bahan yang diterima secara fisik, jumlah layak pakai, dan jumlah gagal inbound QC. | SESUAI TERUJI |
| AC-NFR-GD-04-06 | Hanya bahan yang dinyatakan layak yang dapat menambah stok tersedia. | SESUAI TERUJI |
| AC-NFR-GD-04-07 | Bahan gagal inbound QC tetap tercatat sebagai stok karantina untuk proses klaim atau retur. | SESUAI TERUJI |
| AC-NFR-GD-04-08 | Penerimaan sebagian dan penerimaan berikutnya tidak menyebabkan pencatatan jumlah yang sama secara berulang. | SESUAI TERUJI |

Pada PO 100, layak 50 + 10 + 40 tepat 100. Percobaan melebihi retur/PR ditolak dan karantina terpisah.

### NFR-GD-05 · Keterbacaan Informasi dan Laporan Gudang

| Peran | Halaman | Implementasi dan data | Masukan → keluaran | Bukti | Status |
|---|---|---|---|---|---|
| Gudang dan Manajemen | `laporan/gudang` | LaporanController, stock-list · persediaan, mutasi_stok | Periode dan jenis → laporan dengan hak akses | E2 I11 G3 B | SEBAGIAN |

| Kode AC | Kriteria penerimaan | Status |
|---|---|---|
| AC-NFR-GD-05-01 | Informasi stok menampilkan identitas barang, satuan, jumlah fisik layak, alokasi, dan jumlah tersedia. | SESUAI TERUJI |
| AC-NFR-GD-05-02 | Sistem membedakan stok layak dan stok karantina secara jelas. | SESUAI TERUJI |
| AC-NFR-GD-05-03 | Daftar transaksi dapat ditelusuri berdasarkan tanggal, jenis transaksi, dan barang. | SEBAGIAN |
| AC-NFR-GD-05-04 | Laporan menampilkan jumlah dan status berdasarkan data yang tercatat dalam sistem. | SEBAGIAN |
| AC-NFR-GD-05-05 | Pengguna yang berwenang dapat melihat laporan sesuai hak aksesnya. | SESUAI TERUJI |

Bandingkan setiap baris laporan dengan mutasi asal, termasuk pencarian transaksi berdasarkan jenis.

## Indeks bukti otomatis

| Kode | Berkas | Metode |
|---|---|---|
| A1 | [AuthAndRbacTest](../tests/Feature/AuthAndRbacTest.php) | `test_login_page_renders_and_public_register_is_disabled` |
| A2 | [AuthAndRbacTest](../tests/Feature/AuthAndRbacTest.php) | `test_unauthenticated_user_cannot_access_any_role_dashboard` |
| A3 | [AuthAndRbacTest](../tests/Feature/AuthAndRbacTest.php) | `test_each_role_redirects_to_own_dashboard_and_is_blocked_from_others` |
| A4 | [AuthAndRbacTest](../tests/Feature/AuthAndRbacTest.php) | `test_login_and_logout_write_audit_logs` |
| A5 | [AuthAndRbacTest](../tests/Feature/AuthAndRbacTest.php) | `test_inactive_user_cannot_login_or_continue_session` |
| A6 | [AuthAndRbacTest](../tests/Feature/AuthAndRbacTest.php) | `test_authorization_gates_enforce_role_boundaries` |
| E1 | [EndToEndIntegrationTest](../tests/Feature/EndToEndIntegrationTest.php) | `test_full_custom_order_from_sales_to_customer_receipt_isolated_from_ready_stock` |
| E2 | [EndToEndIntegrationTest](../tests/Feature/EndToEndIntegrationTest.php) | `test_reports_export_pdf_and_excel_work_for_authorized_roles` |
| E3 | [EndToEndIntegrationTest](../tests/Feature/EndToEndIntegrationTest.php) | `test_all_module_pages_render_cleanly_for_authorized_roles` |
| I1 | [OperationalIntegrityTest](../tests/Feature/OperationalIntegrityTest.php) | `test_price_authority_and_effective_date` |
| I2 | [OperationalIntegrityTest](../tests/Feature/OperationalIntegrityTest.php) | `test_nota_and_payments_respect_roles_and_verification` |
| I3 | [OperationalIntegrityTest](../tests/Feature/OperationalIntegrityTest.php) | `test_missing_evidence_stale_design_and_private_files` |
| I4 | [OperationalIntegrityTest](../tests/Feature/OperationalIntegrityTest.php) | `test_partial_qc_queue_rework_and_no_duplicate_output` |
| I5 | [OperationalIntegrityTest](../tests/Feature/OperationalIntegrityTest.php) | `test_competing_drafts_and_incomplete_packing_do_not_double_spend_stock` |
| I6 | [OperationalIntegrityTest](../tests/Feature/OperationalIntegrityTest.php) | `test_pr_submission_and_stale_opname_are_protected` |
| I7 | [OperationalIntegrityTest](../tests/Feature/OperationalIntegrityTest.php) | `test_partial_inspection_preserves_receipt_and_limits_claims_to_actual_returns` |
| I8 | [OperationalIntegrityTest](../tests/Feature/OperationalIntegrityTest.php) | `test_material_returns_consume_the_original_issue_once` |
| I9 | [OperationalIntegrityTest](../tests/Feature/OperationalIntegrityTest.php) | `test_returned_design_requires_another_revision_and_retains_approval_history` |
| I10 | [OperationalIntegrityTest](../tests/Feature/OperationalIntegrityTest.php) | `test_todays_confirmed_sales_are_included_in_both_dashboard_and_single_day_report` |
| I11 | [OperationalIntegrityTest](../tests/Feature/OperationalIntegrityTest.php) | `test_dashboard_counts_all_low_materials_and_orders_awaiting_claims` |
| O1 | [OrderEntryTest](../tests/Feature/OrderEntryTest.php) | `test_typed_address_is_kept_separately_and_reused_by_custom_orders` |
| O2 | [OrderEntryTest](../tests/Feature/OrderEntryTest.php) | `test_missing_or_foreign_destination_is_rejected_and_pickup_does_not_store_an_address` |
| O3 | [OrderEntryTest](../tests/Feature/OrderEntryTest.php) | `test_failed_allocation_does_not_leave_a_new_customer_address` |
| O4 | [OrderEntryTest](../tests/Feature/OrderEntryTest.php) | `test_catalog_links_filters_pdf_and_repeat_demo_import` |
| O5 | [OrderEntryTest](../tests/Feature/OrderEntryTest.php) | `test_ready_draft_is_editable_once_per_version_before_processing` |
| O6 | [OrderEntryTest](../tests/Feature/OrderEntryTest.php) | `test_customer_search_primary_address_and_deactivation_keep_approved_destination` |
| T1 | [PertElevenTest](../tests/Feature/PertElevenTest.php) | `test_spk_draft_must_be_published_once_and_final_qc_is_mandatory` |
| T2 | [PertElevenTest](../tests/Feature/PertElevenTest.php) | `test_expo_seed_is_repeatable_and_links_four_checkpoints` |
| T3 | [PertElevenTest](../tests/Feature/PertElevenTest.php) | `test_ready_policy_frozen_destination_and_paid_release_only_once` |
| T4 | [PertElevenTest](../tests/Feature/PertElevenTest.php) | `test_custom_tariff_offer_validation_and_postapproval_change` |
| P1 | [ProductionAndQcModuleTest](../tests/Feature/ProductionAndQcModuleTest.php) | `test_role_boundaries_in_production_and_qc` |
| P2 | [ProductionAndQcModuleTest](../tests/Feature/ProductionAndQcModuleTest.php) | `test_operator_cannot_update_unassigned_stage` |
| P3 | [ProductionAndQcModuleTest](../tests/Feature/ProductionAndQcModuleTest.php) | `test_qc_validation_rework_permanent_defect_and_handover_guards` |
| P4 | [ProductionAndQcModuleTest](../tests/Feature/ProductionAndQcModuleTest.php) | `test_kepala_produksi_can_schedule_spk_with_simple_dates` |
| P5 | [ProductionAndQcModuleTest](../tests/Feature/ProductionAndQcModuleTest.php) | `test_spk_show_renders_and_submits_handover_and_material_return_forms` |
| S1 | [SalesModuleTest](../tests/Feature/SalesModuleTest.php) | `test_role_access_boundaries_on_sales_and_pricing_endpoints` |
| S2 | [SalesModuleTest](../tests/Feature/SalesModuleTest.php) | `test_draft_does_not_change_stock_and_approval_allocates_without_reducing_physical` |
| S3 | [SalesModuleTest](../tests/Feature/SalesModuleTest.php) | `test_overselling_beyond_available_stock_is_rejected` |
| S4 | [SalesModuleTest](../tests/Feature/SalesModuleTest.php) | `test_price_change_does_not_mutate_existing_approved_transactions` |
| S5 | [SalesModuleTest](../tests/Feature/SalesModuleTest.php) | `test_custom_order_cannot_be_approved_without_design_and_customer_approval` |
| S6 | [SalesModuleTest](../tests/Feature/SalesModuleTest.php) | `test_admin_can_upload_custom_design_and_record_customer_approval_via_http` |
| S7 | [SalesModuleTest](../tests/Feature/SalesModuleTest.php) | `test_cancellation_releases_allocation_and_dispatched_order_cannot_be_cancelled` |
| G1 | [WarehouseAndProcurementTest](../tests/Feature/WarehouseAndProcurementTest.php) | `test_petugas_gudang_cannot_approve_pr_and_po_cannot_exceed_approved_pr` |
| G2 | [WarehouseAndProcurementTest](../tests/Feature/WarehouseAndProcurementTest.php) | `test_inbound_qc_quarantine_return_and_replacement_flow` |
| G3 | [WarehouseAndProcurementTest](../tests/Feature/WarehouseAndProcurementTest.php) | `test_partial_pr_and_replacement_fulfil_one_hundred_once` |
| G4 | [WarehouseAndProcurementTest](../tests/Feature/WarehouseAndProcurementTest.php) | `test_primary_supplier_and_active_location_do_not_adjust_inventory` |
| G5 | [WarehouseAndProcurementTest](../tests/Feature/WarehouseAndProcurementTest.php) | `test_material_issue_over_request_is_rejected_and_opname_requires_approval` |
