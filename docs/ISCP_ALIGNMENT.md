# ISCP CV Paperbag Abadi · Panduan expo dan kesesuaian rancangan

16 Desember 2026 · Laravel 13.44.1 · PHP 8.3.16 · SQLite · Blade, Alpine, Tailwind 4, Vite 8.4

[Daftar menu dan tabel dalam TXT](DAFTAR_LAYANAN.txt) · [Matriks 57 FR, 20 NFR dan 341 AC](FR_TRACEABILITY.md) · [Catatan implementasi dan hasil tes](ISCP_PROGRESS.md) · [Latihan PERT 11](#latihan-pert-11) · [Skema dan perbedaan rancangan](#erd-f6-dan-penyimpanan)

## Membuka demo lokal

Buka [Masuk Pegawai](http://127.0.0.1:8185/login). Pilih **Pilih akun demo lokal**, pilih peran dan tekan **Masuk ke Sistem**. Gunakan menu akun untuk keluar sebelum beralih peran. Pada komputer ini aplikasi telah disiapkan dengan aset hasil build. Internet tidak dibutuhkan untuk memuat tampilan yang sudah dibangun.

Setelah komputer dinyalakan kembali, buka terminal Laragon di direktori proyek dan jalankan `.\Start-Expo.cmd`. Biarkan terminal terbuka. Gunakan Ctrl+C untuk menghentikan server yang dijalankan lewat terminal itu. Server hanya mendengarkan komputer ini. Launcher membutuhkan PHP di PATH, dependensi, konfigurasi Laravel lokal tanpa cache konfigurasi, dan hasil `npm.cmd run build`. Ia memakai database `storage/framework/testing/iscp-expo.sqlite` dan cookie sesi khusus. Launcher membuat basis awal jika diperlukan. Setiap peluncuran memeriksa migrasi dan menjalankan seeder latihan yang dapat diulang. Jika OPcache tersedia, server baru memakainya khusus proses ini. Server yang sudah aktif tidak dimulai ulang. Perubahan demo tetap tersimpan saat server dimulai ulang. Jangan masukkan bukti milik pelanggan sungguhan saat presentasi. File unggahan aplikasi tetap memakai penyimpanan lokal proyek.

**Alur demo sekitar lima menit**

1. **Pimpinan** membuka Perlu perhatian, memilih bahan di bawah minimum dan menelusuri stok. Kembali ke ringkasan dan jelaskan perbedaan penjualan sah dengan pembayaran terverifikasi.
2. **Admin Penjualan** membuka Katalog paperbag. Coba centang beberapa produk lalu unduh PDF. Gunakan **Pesan** untuk Ready Stock atau **Buat custom** untuk memulai dari spesifikasi contoh. Pilih pelanggan, ketik alamat kirim atau gunakan alamat tersimpan. Tunjukkan juga Ambil sendiri. Pada Custom, tambahkan opsi cetak dan lihat harga berubah sebelum menyimpan penawaran. Buka transaksi Ready Stock yang sudah sah untuk memperlihatkan nota PDF.
3. **Kepala Produksi** membuka SPK restock, tab tahap, jadwal mesin, kebutuhan bahan, lalu serah terima ke Gudang. **Operator** membuka pekerjaan yang ditugaskan dan sisa bahan yang dapat dikembalikan.
4. **Staf QC** membuka pengajuan pertama. Pada contoh awal 250 pcs, isikan 200 lolos untuk melihat 50 gagal. Kategori harus menjelaskan semua unit gagal bila disimpan. Jangan tekan simpan jika ingin mengulang contoh yang sama.
5. **Petugas Gudang** meninjau penyiapan dan penerimaan pemasok. **Kepala Gudang** membuka persediaan, rincian dan kartu stok. **Asisten** memeriksa PR atau mencatat usulan harga. **Pimpinan** melihat usulan tersebut, kemudian membuka laporan dan unduhan.

## Latihan PERT 11

**Gunakan port 8185 untuk presentasi.** Basis EXPO memiliki 12 produk, 12 pesanan, 4 SPK, 3 pengajuan QC, 2 PR, 1 PO dan 3 usulan harga saat diperiksa. Contoh memakai kode dokumen Desember 2026 dari salinan di komputer ini. Nomor berurutan dan tanggal mengikuti keadaan basis masing-masing. Jangan mengandalkan ID pada URL. Cari nomor atau nama. Data setelah latihan tetap tersimpan. Untuk latihan berulang gunakan salinan tertutup dari basis EXPO beserta berkas simulasinya.

**Jika waktu hanya tiga menit**, mulai dari Admin Penjualan di katalog dan buka PJL-202612-0012 untuk menunjukkan dua desain serta nilai terverifikasi. Beralih ke Kepala Produksi, buka SPK-202612-0003 untuk membandingkan acuan dan target 500. Sebagai Staf QC, buka QCR-202612-0003 dan tunjukkan sisa 350. Contoh QC ini milik **SPK restock terpisah**, bukan pesanan 500. Akhiri dengan Pimpinan di laporan produksi. Gunakan PJL-202612-0002 senilai Rp675.000 bila ingin langsung menunjukkan pesanan selesai dan nota.

### Latihan lengkap menurut aktor

| Kasus | Langkah dan dokumen | Hasil yang perlu ditunjukkan |
|---|---|---|
| A · Ready Stock | Admin Penjualan mencari PJL-202612-0010, Biru Laut PB-BLU-L 100 pcs. Buka Ubah draf, periksa alamat atau ketik tujuan satu kali, simpan, sahkan, lalu konfirmasi jadwal penyerahan di ringkasan. Catat pelunasan Rp520.000. Asisten Pimpinan memeriksa dan memvalidasi. | Stok awal 350. Draf tetap 350, pengesahan mengalokasikan 100 sehingga tersedia 250 dan fisik 350. Nota sebelum lunas tetap menunjukkan sisa. |
| A · Gudang | Petugas Gudang membuka Penyiapan, mengisi ambil dan kemas 100 lalu mencatat pihak penerima Gudang. Coba keluarkan sebelum pelunasan diverifikasi untuk melihat penolakan. Setelah lunas, keluarkan sekali, cetak surat jalan. Admin mencatat pengiriman, kurir, tanggal dan konfirmasi nama serta bukti terima. | Kemas tidak mengurangi fisik. Pengeluaran mengubah fisik menjadi 250 dan menghabiskan alokasi. Resi sendiri tidak menyelesaikan penjualan. Alternatif ambil sendiri tidak memerlukan alamat kirim. |
| B · Custom dari awal | Admin membuka PJL-202612-0003 yang menunggu persetujuan atau membuat pesanan baru. Pilih pelanggan simulasi, ukuran, bahan, jumlah 500, target, opsi dan lampirkan desain. Unduh penawaran. Minta persetujuan versi terakhir. Lampirkan bukti desain dan harga tersendiri. Catat DP. Asisten memverifikasi. Admin mengesahkan. | Kepala Produksi mendapat permintaan dan dapat mengembalikan dengan alasan. Validasi, susun rute dan terbitkan satu SPK. Siapkan kebutuhan bahan, ajukan, lalu minta Petugas Gudang menyerahkan. Operator ditugaskan per tahap. |
| B · Lanjut dari bahan siap | PJL-202612-0012, Batik Puspa, Tas Butik, versi desain 2, SPK-202612-0003. Dasar 500 × Rp3.800 ditambah 500 × (Rp600 + Rp450 + Rp500) dan tetap Rp150.000. | Total Rp2.825.000, DP terverifikasi Rp1.412.500, sisa Rp1.412.500. Kebutuhan kertas 250 lembar sudah diserahkan. Operator mulai dari cetak. |
| B · Empat tahap | Operator mencatat 500 dan mengajukan QC. Staf QC mengisi 490 lolos dan 10 gagal di cetak dengan kategori, dugaan penyebab dan instruksi. Operator memperbaiki 10, QC ulang 10 lolos. Ulangi tahap lipat, tali, Pra-Packing dengan 500 lolos. Serahkan 480 lalu 20. | Gudang mengonfirmasi tiap penerimaan. Setelah 480 belum boleh menyiapkan. Setelah 500, alokasi hanya untuk pesanan ini. Ulangi pelunasan dan pengeluaran seperti A, cetak nota serta surat jalan. Laporan untuk SPK ini menunjukkan 500 hasil baik, 2.010 pemeriksaan unit dan 10 gagal pada pemeriksaan awal. |
| C · Periksa sebagian | Staf QC membuka QCR-202612-0003 pada SPK-202612-0004. Sudah diperiksa 500 dari 850, 475 baik dan 25 gagal. Coba masukkan 351, lalu periksa 350 lolos. Operator memperbaiki 25 dan mengajukan ulang. Staf QC meloloskan 25 jika sesuai standar. | Sisa 350 tetap menunggu setelah pergantian hari. Hasil menjadi 825 lalu 850. Jangan menjumlahkan pengajuan ulang ke target. Kepala Produksi memutus usulan rusak permanen untuk unit yang tidak bisa diperbaiki. |
| D · Restock | Kepala Produksi membuka Rekomendasi. PJL-202612-0011 mengalokasikan 240 tas Hitam Doff sehingga 35 tersedia, minimum 75. Tinjau jumlah dalam proses sebelum membuat SPK restock. Pilih produk, kuantitas, alasan dan tenggat. Untuk serah terima langsung gunakan akhir skenario C pada PB-KRF-M. | Penerbitan dan pengajuan serah terima belum menambah stok. Petugas Gudang mengonfirmasi fisik, barulah stok katalog bertambah. Kepala Produksi menutup setelah QC dan penerimaan tuntas. |
| E · Pengadaan | Kepala Gudang meninjau PR-202612-0001 yang menunggu Asisten. PR-202612-0002 sudah disetujui dan PO-202612-0001 terbit. Tunjukkan PDF PO. Untuk mengulang tes kuantitas, buat PR baru beberapa bahan, setujui sebagian, terbitkan PO 100 pada satu pemasok. | Petugas menerima 60, memisahkan 50 baik dan 10 gagal. Retur 10, periksa pengganti 10 baik, terima 40 baik. Pemenuhan 50 → 60 → 100. Stok karantina tidak dapat dipakai. Bahan harus diserahkan lagi terhadap permintaan SPK. |
| F · Manajemen | Asisten mengajukan harga atau tunjukkan satu usulan menunggu. Pimpinan memeriksa periode dan memutus. Bandingkan transaksi lama. Kepala Gudang mengajukan selisih opname dengan alasan. Asisten memeriksa saldo sebelum mengambil keputusan. | Pengusul dan penetap terpisah, perubahan tarif menjaga harga transaksi lama. Opname usang atau lebih kecil dari alokasi ditolak. Unduh laporan penjualan, produksi dan gudang dengan filter yang sama seperti layar. |

Lampiran pengujian dibuat lokal dengan tanda DEMO. Untuk transaksi latihan yang diisi sendiri gunakan dokumen simulasi tanpa data nyata. Jangan mengunggah gambar produk sebagai bukti bayar atau persetujuan.

### Syarat pembayaran dan temuan lama

**Kebijakan demonstrasi** memakai `ISCP_READY_DP=0` dan `ISCP_CUSTOM_DP=50`. Persentase menyatakan minimum terverifikasi sebelum sah. Keduanya harus lunas sebelum keluar dan selesai. Draf belum mengunci persentase. Pengesahan menyimpan `dp_persen`, identitas dan tujuan. Bila kebijakan pada basis kerja belum diisi dan tidak ada snapshot, pengesahan atau pengeluaran terkait ditahan sampai persentase dikonfirmasi Pimpinan dan dikonfigurasi pengelola. Tidak ada asumsi tempo atau COD. Akses cepat dibatasi lingkungan lokal.

| Temuan | Penjelasan dan tindak lanjut |
|---|---|
| Ready Stock lama berstatus selesai dengan nilai Rp2.900 dan pembayaran terverifikasi nol | Alur lama tidak menahan penyelesaian fisik karena tagihan. Pemeriksaan baru berlaku di service, termasuk permintaan langsung. Manajemen perlu mencocokkan dokumen historis secara tersendiri. |
| Custom lama 500 pcs senilai Rp100.000 | Nominal kesepakatan bebas membuat Rp200 per tas. Untuk kombinasi contoh, HDC-STD menghasilkan Rp1.900.000 ditambah opsi Rp925.000. Nilai manual kini ditolak, tarif resmi dihitung di server. Ukuran dicatat sebagai spesifikasi, tanpa rumus area rekaan. Tarif dasar wajib tersedia sebelum menyimpan penawaran. |
| Nota terbit sebelum lunas | Nota transaksi sah boleh menampilkan sisa. Penawaran, nota dan surat jalan punya fungsi berbeda. Cetak ulang merujuk nomor dan snapshot, dengan saldo saat dicetak. Arsip biner per cetakan dan keputusan koreksi dokumen lama masih terbuka. |
| Status produksi terlalu dini | Permintaan, penerbitan, kesiapan bahan, penugasan, QC dan penerimaan dibaca dari dokumen terkait. Teks status mentah SPK berjalan belum membuktikan Operator sudah melaporkan pekerjaan. |

Data kerja lama tetap seperti saat ditemukan. Nomor yang sama dapat berarti transaksi berbeda di basis EXPO dan kerja. Jangan mencocokkan dua basis hanya dengan nomor transaksi.

### Cadangan dan pemulihan lokal

Sebelum setiap migrasi aditif, dua basis dicadangkan di luar direktori publik. Salinan terakhir sebelum penambahan jadwal ada di `storage/framework/testing/pert11-kerja-20261215185443.sqlite` dan `pert11-expo-20261215185443.sqlite`. Akhiran nama berkas memakai UTC. Berkas lokal ini tidak masuk Git. Salinan sebelum perubahan sebelumnya tetap terpisah. Pengujian pemulihan membuka tujuan baru di memori menggunakan SQLite backup API. Hasil pemeriksaan integritas OK, tidak ada pelanggaran FK, jumlah transaksi 11 dan 12.

Untuk latihan pemulihan, gunakan API cadangan SQLite dari sumber baca saja, buka hasilnya sebagai sumber dan pulihkan ke berkas baru di lingkungan terpisah. Periksa `PRAGMA integrity_check`, `PRAGMA foreign_key_check`, jumlah migrasi dan transaksi. Jalankan migrasi aditif pada salinan jika versi aplikasi lebih baru. Uji akses login, sampel nota, bukti privat dan saldo sebelum mempertimbangkan pergantian basis. Jangan menimpa basis aktif. Berkas SQLite tidak memuat isi lampiran privat. Sebelum penggunaan nyata, tentukan jadwal harian, retensi, penanggung jawab, akses terbatas dan penyimpanan terpisah untuk database, kunci aplikasi serta unggahan privat. Pemulihan satu instalasi lengkap belum diuji.

## Ruang lingkup dan riwayat

Basis kode awal `eade02a`, pengembangan lintas modul `5e006d8`, lalu sinkronisasi fast-forward ke `1221ed3`. Commit tersebut menambah formulir serah terima dan pengembalian bahan di SPK, akses dari tugas Operator dan tesnya. Finalisasi PERT 11 berangkat dari main pada 69c729b. Daftar berikut membedakan fitur kumulatif dari penataan expo.

| Peran | Halaman dan perubahan untuk expo |
|---|---|
| Pimpinan | Prioritas dengan tautan ke dokumen, penjualan sah dan pembayaran bulan berjalan, komposisi, stok minimum, rincian mutu yang bisa dibuka. |
| Asisten Pimpinan | Antrean pembayaran, PR dan penyesuaian stok, tautan pemeriksaan bukti serta pencatatan usulan harga. |
| Admin Penjualan | Daftar berpusat pada nama pelanggan, jenis pesanan dan status. Formulir Custom merangkum tahap di ponsel. Tab pembayaran mendahulukan sisa tagihan. |
| Kepala Produksi | SPK menurut tenggat. Tahap, bahan, jadwal mesin, QC dan Gudang dipisah. Target dan hasil akhir dibaca pada satu garis progres. |
| Operator Produksi | Tautan ke pekerjaan, status QC, SPK penugasan, pengembalian dan serah terima pada tab Gudang. |
| Staf QC | Sisa pemeriksaan didahulukan. Standar, data batch dan riwayat tetap terlihat. |
| Kepala Gudang | Rekomendasi, draf, PO dan pembatalan. Jumlah bahan di bawah batas mencakup semua halaman. |
| Petugas Gudang | Antrean fisik dan akses langsung ke tindakan. Saldo tersedia per lokasi didahulukan. Buka rincian untuk melihat fisik, layak, alokasi, karantina dan kartu stok. |

File utama expo berada di `app/Http/Controllers/{Dashboard/RoleDashboardController,Laporan/LaporanController}.php`, `resources/views/{auth,components,dashboards,penjualan,produksi,qc,gudang,laporan}`, `resources/css/app.css`, `resources/js/app.js`, `tests/Feature/OperationalIntegrityTest.php`, `tests/Feature/AuthAndRbacTest.php` dan `Start-Expo.cmd`. Komponen bersama meliputi `work-queue`, `stock-list`, `stock-alerts`, `acuan`, `step-progress` dan daftar pesanan. Tabel lebar tetap bisa digeser. Grafik Chart.js dimuat hanya saat ada komposisi penjualan. Ilustrasi tas di login berupa SVG lokal untuk identitas antarmuka. Plus Jakarta Sans dan Lucide berasal dari build proyek.

## ERD, F.6 dan penyimpanan

Sumber pembanding adalah Prompt Master, arsip desain PERT 11 (DFD level 1, empat halaman level 2, level 3 QC dan empat halaman ERD Chen), kode serta skema hasil migrasi. Pemeriksaan mencakup label entitas dan proses. Berkas gambar dan dokumen perancangan asli tetap utuh.

**Basis kerja dan EXPO** memiliki 14 migrasi terpasang, 83 tabel aplikasi dan infrastruktur, 952 kolom serta nol pelanggaran FK pada SQLite. Pemetaan memuat 196 FK deklaratif. Basis kerja menyimpan 11 transaksi dan tidak diisi data simulasi tambahan pada tahap ini. Migrasi 2026_12_15_161043 untuk usulan harga yang tertunda sudah diterapkan. Tiga migrasi baru di direktori `database/migrations` tidak mengubah nilai transaksi lama.

| Migrasi 16 Desember | Perubahan |
|---|---|
| `011153_add_order_controls_to_penjualan` | Minimum DP, identitas dan tujuan di penjualan. Bukti harga pada penawaran dan lampiran perubahan di revisi. |
| `013345_add_staffing_to_spk_tahap` | Jumlah tenaga kerja dan alasan tahap tanpa QC. |
| `015419_add_delivery_commitment_to_penjualan` | Identitas formulir unik dan dua tanggal penyerahan. Data lama tetap boleh kosong. |

Rujukan angka 15 dan 16 pada tabel berikut memakai urutan F.2.

| Entitas konseptual | Tabel fisik | Alasan pemetaan |
|---|---|---|
| 01 Pegawai | `users`, `roles`, `divisi` | Pegawai terhubung ke peran dan divisi. Nama ada di `users.name`. |
| 02 Pelanggan | `pelanggan`, `alamat_pelanggan` | Satu pelanggan mempunyai beberapa alamat penerima. |
| 03 Produk | `produk`, `satuan` | Satuan dibagi lintas modul. Jenis produk memisahkan katalog siap jual dan template. |
| 04 Daftar Harga | `harga_produk`, `harga_dasar_custom`, `opsi_custom`, `tarif_custom`, `usulan_harga` | Pisahkan usulan dan keputusan dari tarif aktif. Tarif utama, dasar dan tambahan memakai struktur berbeda. |
| 05 Transaksi Penjualan | `penjualan`, `pengiriman`, `pembatalan_penjualan` | Satu jenis per transaksi. Pengiriman dan pembatalan memiliki status sendiri. |
| 06 Detail Penjualan | `detail_penjualan` | Jumlah dan harga disalin saat transaksi agar histori tidak berubah. |
| 07 Riwayat Perubahan Custom | `revisi_custom`, `desain_custom`, `detail_biaya_custom`, `penawaran_harga`, `persetujuan_pelanggan` | Satu detail dapat memiliki beberapa revisi. Persetujuan menunjuk desain dan penawaran yang sama versinya. |
| 08 Pembayaran Penjualan | `pembayaran` | Pembayaran dapat bertahap. Hanya yang terverifikasi mengurangi tagihan. |
| 09 SPK Produksi | `permintaan_produksi`, `spk_produksi` | Permintaan menyimpan sumber Custom. Restock mengacu produk. SPK menyimpan spesifikasi saat diterbitkan. |
| 10 Kebutuhan Bahan | `bom_produksi`, `detail_bom`, `permintaan_bahan`, `detail_permintaan_bahan` | Pisahkan rencana bahan per versi dari kebutuhan yang benar-benar diajukan. |
| 11 Transaksi Produksi | `spk_tahap`, `batch_produksi`, `penugasan_operator`, `progres_produksi`, `alokasi_mesin` | Jadwal ada pada SPK dan tahap. Alokasi, batch dan progres punya waktu serta pelaksana sendiri. |
| 12 Pengajuan QC | `pengajuan_qc` | Satu pengajuan dapat diperiksa beberapa kali dan bisa terkait perbaikan. |
| 13 Pemeriksaan QC | `pemeriksaan_qc`, `detail_cacat_qc`, `rusak_permanen` | Pisahkan hasil, rincian kategori dan keputusan rusak untuk menjaga jumlah unit. |
| 14 Perbaikan Produk | `rework` | Pengajuan ulang menautkan pekerjaan perbaikan dan pemeriksaan asal. |
| 15 Bahan Baku | `bahan_baku`, `satuan` | Satuan dan lokasi bawaan mengacu master. |
| 16 Pemasok | `supplier`, `supplier_bahan` | Relasi pemasok dan bahan menyimpan syarat harga, pesanan minimum serta waktu tunggu. |
| 17 Persediaan | `item_persediaan`, `persediaan`, `lokasi_penyimpanan`, `alokasi_stok` | Identitas item, saldo per lokasi dan komitmen ke pesanan harus dibedakan. |
| 18 Transaksi Gudang | `penyerahan_bahan`, `pengembalian_bahan`, `serah_terima_produksi`, `penyiapan_barang`, `pengeluaran_barang`, `penerimaan_supplier`, `stock_opname`, `retur_supplier`, `klaim_supplier`, `penggantian_supplier` | Jenis dokumen punya pelaksana, waktu, sumber dan status berbeda. |
| 19 Detail Transaksi Gudang | `detail_penyerahan_bahan`, `detail_pengembalian_bahan`, `detail_serah_terima_produksi`, `detail_penyiapan`, `detail_pengeluaran`, `detail_penerimaan_supplier`, `detail_stock_opname`, `mutasi_stok` | Baris rincian mengikat item dan jumlah ke dokumen. Mutasi merekam perubahan saldo. |
| 20 Permintaan Pembelian (PR) | `purchase_requisition` | Kepala Gudang mengajukan kebutuhan dan Asisten memutuskan. |
| 21 Detail PR | `detail_pr` | Persetujuan dapat sebagian per bahan. |
| 22 Pesanan Pembelian (PO) | `purchase_order` | PO mengikat satu pemasok ke PR sumber. Penerbitan tidak mengubah stok. |
| 23 Detail PO | `detail_po` | Jumlah dipesan berbeda dari penerimaan yang sudah lolos pemeriksaan. |

Ke-16 tabel pendukung meliputi `attachments`, `audit_logs`, `cache`, `cache_locks`, `failed_jobs`, `hasil_produksi`, `job_batches`, `jobs`, `kategori_cacat`, `mesin`, `migrations`, `notifications`, `password_reset_tokens`, `riwayat_status`, `sessions`, `tahap_produksi`. Referensi dan hasil produksi mendukung proses bisnis. Tabel notifikasi, jejak aktivitas dan infrastruktur Laravel tetap diperlukan sesuai konfigurasi. Tidak ada tabel lama yang dihapus untuk menyesuaikan jumlah entitas.

### Perbedaan dokumen dan implementasi

| Acuan | Kondisi aktual dan koreksi naskah |
|---|---|
| F.2, F.4.1, F.6 | Pengantar F.2 menyebut 24. Gunakan 23 entitas, terdiri atas 1 pendukung, 7 Penjualan, 6 Produksi, 9 Gudang. Tabel konseptual di atas mengikuti urutan F.2. F.6 mendahulukan pemasok pada 15 dan bahan pada 16. Cocokkan berdasarkan nama. |
| DFD PERT 11 dan ERD Chen | Arsip Draw.io memuat DFD level 1, empat halaman level 2, uraian QC 3.5.1–3.5.6 dan empat halaman ERD. Label proses dan entitas diperiksa. DFD menunjukkan arus bisnis. Hanya pegawai internal yang login. Tambahkan peran internal Admin dan Asisten pada legenda hak akses. Pemeriksaan label tidak membuktikan seluruh konektor diagram. |
| F.3 dan FR-PJ-16 | R48 penetapan resmi oleh Pimpinan, R50 pencatatan atau usulan Asisten. Selaraskan AC-PJ-16-01 dan NFR terkait. Asisten tetap memverifikasi pembayaran serta memutus PR dan opname. |
| R09, R10, R12, R29, R30 | Relasi fisik memungkinkan beberapa referensi historis. Batasi satu SPK aktif per detail, satu versi sah, satu pemasok utama dan satu lokasi aktif untuk operasi biasa. Jangan menjumlahkan pekerjaan pengganti sebagai target baru. Verifikasi data lama yang mempunyai beberapa lokasi. |
| F.6 dan AC-PJ-14-01 | Alamat alternatif tersimpan sebagai tujuan pesanan, pilihan simpan ke master terpisah. Tanggal diminta, disepakati, dikirim dan diterima mempunyai arti berbeda. Target produksi berasal dari revisi. Tambahkan tanggal permintaan dan kesepakatan serta persentase DP dalam kamus. |
| FR-PD-12 dan NFR-PD-02 | Progres berjalan kumulatif per tahap. Pertahankan audit dan sesi QC. Jelaskan apakah riwayat berarti setiap perubahan kuantitas atau posisi terakhir per tahap. |
| FR-PD-09 | Hasil di bawah target memerlukan alasan dan tetap terlihat di Penjualan. Tata cara pekerjaan tambahan, penggantian dan revisi setelah SPK berjalan memerlukan keputusan. |
| F.6, transaksi Gudang dan nota | Header dan baris per jenis dokumen, saldo per lokasi, alokasi dan mutasi terpisah. Nota diturunkan dari pesanan sah. Berkas lama tanpa salinan identitas atau bukti tidak direkonstruksi secara fiktif. |

<details>
<summary>46 relasi konseptual F.3 dan aturan pemetaan</summary>

Nomor mengikuti tabel sumber, termasuk lompatan nomor. Pasangan induk dan anak merujuk matriks entitas di atas. FK bertanda opsional berlaku sesuai jenis transaksi. Satu pesanan Ready Stock memiliki detail dan alokasi tanpa SPK. Custom memakai jalur permintaan, revisi dan SPK menuju persediaan khusus detail tersebut. Restock menunjuk produk standar tanpa pelanggan. R17–R21 membedakan pengajuan, sesi, rework dan pemeriksaan ulang.

| Kode | Induk | Relasi | Anak | F.3 |
|---|---|---|---|---|
| R01 | Pelanggan | melakukan | Transaksi Penjualan | 1 : N |
| R02 | Transaksi Penjualan | mencakup | Detail Penjualan | 1 : N |
| R03 | Produk | memiliki | Daftar Harga | 1 : N |
| R04 | Produk | dipesan dalam | Detail Penjualan | 1 : N |
| R05 | Daftar Harga | menjadi acuan harga | Detail Penjualan | 1 : N |
| R06 | Detail Penjualan | memiliki | Riwayat Perubahan Custom | 1 : N |
| R07 | Transaksi Penjualan | mencatat | Pembayaran Penjualan | 1 : N |
| R09 | Detail Penjualan | menghasilkan | SPK Produksi | 1 : N |
| R10 | Riwayat Perubahan Custom | menjadi acuan | SPK Produksi | 1 : N |
| R11 | Transaksi Penjualan | dipenuhi melalui | Transaksi Gudang | 1 : N |
| R12 | Produk | menyimpan stok | Persediaan | 1 : 1 |
| R13 | Detail Penjualan | memiliki persediaan khusus | Persediaan | 1 : N |
| R14 | SPK Produksi | memerlukan | Kebutuhan Bahan | 1 : N |
| R15 | SPK Produksi | memiliki | Transaksi Produksi | 1 : N |
| R17 | Transaksi Produksi | mengajukan | Pengajuan QC | 1 : N |
| R18 | Pengajuan QC | diperiksa melalui | Pemeriksaan QC | 1 : N |
| R19 | Pemeriksaan QC | memicu | Perbaikan Produk | 1 : N |
| R20 | Transaksi Produksi | menjalankan | Perbaikan Produk | 1 : N |
| R21 | Perbaikan Produk | mengajukan ulang | Pengajuan QC | 1 : N |
| R22 | Bahan Baku | menggunakan | Kebutuhan Bahan | 1 : N |
| R23 | Produk | menjadi acuan restock | SPK Produksi | 1 : N |
| R24 | SPK Produksi | berkaitan dengan | Transaksi Gudang | 1 : N |
| R25 | Kebutuhan Bahan | direalisasi | Detail Transaksi Gudang | 1 : N |
| R29 | Pemasok | memasok | Bahan Baku | 1 : N |
| R30 | Bahan Baku | menyimpan | Persediaan | 1 : 1 |
| R31 | Transaksi Gudang | mencakup | Detail Transaksi Gudang | 1 : N |
| R32 | Persediaan | memutasi | Detail Transaksi Gudang | 1 : N |
| R33 | Transaksi Gudang | merujuk | Transaksi Gudang | 1 : N |
| R35 | Permintaan Pembelian (PR) | mencakup | Detail PR | 1 : N |
| R36 | Bahan Baku | diajukan pada | Detail PR | 1 : N |
| R37 | Permintaan Pembelian (PR) | menghasilkan | Pesanan Pembelian (PO) | 1 : N |
| R38 | Pemasok | menerima | Pesanan Pembelian (PO) | 1 : N |
| R39 | Pesanan Pembelian (PO) | mencakup | Detail PO | 1 : N |
| R40 | Detail PR | memenuhi | Detail PO | 1 : N |
| R41 | Bahan Baku | dipesan melalui | Detail PO | 1 : N |
| R42 | Pesanan Pembelian (PO) | diterima melalui | Transaksi Gudang | 1 : N |
| R43 | Detail PO | merealisasi | Detail Transaksi Gudang | 1 : N |
| R47 | Pegawai | membuat | Transaksi Penjualan | 1 : N |
| R48 | Pegawai | menetapkan | Daftar Harga | 1 : N |
| R49 | Pegawai | memverifikasi | Pembayaran Penjualan | 1 : N |
| R50 | Pegawai | mencatat | Daftar Harga | 1 : N |
| R51 | Pegawai | mengelola | SPK Produksi | 1 : N |
| R54 | Pegawai | mengajukan | Pengajuan QC | 1 : N |
| R55 | Pegawai | memeriksa | Pemeriksaan QC | 1 : N |
| R57 | Pegawai | mengelola | Transaksi Gudang | 1 : N |
| R58 | Pegawai | mengajukan | Permintaan Pembelian (PR) | 1 : N |

</details>

### Kamus F.6 dan kolom fisik

Pada setiap kelompok di bawah, nama tabel setelah panah adalah sumber utama. Kolom tanpa awalan mengacu ke situ. Nama berawalan menunjukkan tabel terkait atau properti JSON snapshot. Tanda tambah menyatakan kombinasi. Rumus dihitung saat dibaca. Kunci, null dan default pada kolom rancangan berasal dari F.6. Bagian SQLite menunjukkan deklarasi aktual. Enum dan rentang aplikasi dapat divalidasi di PHP walaupun SQLite menyimpan varchar. Nomor identitas dan waktu mengikuti Laravel. Beberapa nilai rancangan tersebar di beberapa tabel atau hanya dapat diturunkan.


<details>
<summary>1. pegawai → users (10)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_pegawai` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id` |
| `kode_pegawai` | VARCHAR(20) | UNIQUE · NOT NULL | `kode_pegawai` |
| `nama` | VARCHAR(100) | NOT NULL | `name` |
| `username` | VARCHAR(50) | UNIQUE · NOT NULL | `email` |
| `password_hash` | VARCHAR(255) | NOT NULL | `password` |
| `divisi` | ENUM('PENJUALAN','PRODUKSI','GUDANG','MANAJEMEN') | NOT NULL | `divisi_id` |
| `jabatan` | ENUM('ADMIN_PENJUALAN','KEPALA_PRODUKSI','OPERATOR_PRODUKSI','STAF_QC','KEPALA_GUDANG','PETUGAS_GUDANG','ASISTEN_PIMPINAN','PIMPINAN') | NOT NULL | `role_id` |
| `is_aktif` | TINYINT(1) | NOT NULL · 1 | `is_active` |
| `created_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `created_at` |
| `updated_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `updated_at` |

</details>

<details>
<summary>2. pelanggan → pelanggan (9)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_pelanggan` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id` |
| `kode_pelanggan` | VARCHAR(20) | UNIQUE · NOT NULL | `kode_pelanggan` |
| `nama` | VARCHAR(120) | NOT NULL | `nama` |
| `tipe_pelanggan` | ENUM('UMUM','PERUSAHAAN','RESELLER') | NOT NULL · 'UMUM' | `tipe_pelanggan` |
| `no_telepon` | VARCHAR(25) | NOT NULL | `no_telepon` |
| `alamat_utama` | TEXT | NOT NULL | `alamat_pelanggan.alamat_lengkap [is_default]` |
| `is_aktif` | TINYINT(1) | NOT NULL · 1 | `is_active` |
| `created_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `created_at` |
| `updated_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `updated_at` |

</details>

<details>
<summary>3. produk → produk (12)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_produk` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id` |
| `kode_produk` | VARCHAR(30) | UNIQUE · NOT NULL | `kode_produk` |
| `nama_produk` | VARCHAR(120) | NOT NULL | `nama` |
| `ukuran_teks` | VARCHAR(50) | NOT NULL | `ukuran_teks` |
| `bahan_utama` | VARCHAR(80) | NOT NULL | `bahan_utama` |
| `satuan` | VARCHAR(20) | NOT NULL · 'pcs' | `satuan_id` |
| `spesifikasi` | TEXT | NULL · NULL | `deskripsi + gramatur + warna_default` |
| `foto_path` | VARCHAR(255) | NULL · NULL | `foto_path` |
| `stok_minimum` | INT UNSIGNED | NOT NULL · 0 | `stok_minimum` |
| `is_aktif` | TINYINT(1) | NOT NULL · 1 | `is_active` |
| `created_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `created_at` |
| `updated_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `updated_at` |

</details>

<details>
<summary>4. daftar_harga → harga_produk (13)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_daftar_harga` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id / harga_dasar_custom.id / tarif_custom.id` |
| `id_produk` | INT UNSIGNED | FK · NULL · NULL | `produk_id` |
| `ditetapkan_oleh` | INT UNSIGNED | FK · NOT NULL | `ditetapkan_oleh` |
| `dicatat_oleh` | INT UNSIGNED | FK · NULL · NULL | `usulan_harga.dicatat_oleh` |
| `jenis_harga` | ENUM('READY_STOCK','DASAR_CUSTOM','OPSI_CUSTOM') | NOT NULL | `usulan_harga.jenis` |
| `nama_opsi` | VARCHAR(100) | NULL · NULL | `opsi_custom.nama_opsi` |
| `tipe_tarif` | ENUM('PER_UNIT','TETAP') | NOT NULL · 'PER_UNIT' | `tarif_custom.tipe_tarif` |
| `nominal` | DECIMAL(15,2) | NOT NULL · 0.00 | `harga_satuan / harga_dasar_custom.harga_dasar_per_pcs / tarif_custom.nominal` |
| `min_qty` | INT UNSIGNED | NOT NULL · 1 | `min_qty` |
| `max_qty` | INT UNSIGNED | NULL · NULL | `max_qty` |
| `berlaku_mulai` | DATE | NOT NULL | `berlaku_mulai` |
| `berlaku_sampai` | DATE | NULL · NULL | `berlaku_sampai` |
| `created_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `created_at` |

</details>

<details>
<summary>5. transaksi_penjualan → penjualan (21)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_transaksi_penjualan` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id` |
| `nomor_penjualan` | VARCHAR(30) | UNIQUE · NOT NULL | `nomor_penjualan` |
| `id_pelanggan` | INT UNSIGNED | FK · NOT NULL | `pelanggan_id` |
| `dibuat_oleh` | INT UNSIGNED | FK · NOT NULL | `dibuat_oleh` |
| `diputus_batal_oleh` | INT UNSIGNED | FK · NULL · NULL | `pembatalan_penjualan.dikonfirmasi_oleh` |
| `jenis_penjualan` | ENUM('READY_STOCK','CUSTOM') | NOT NULL | `jenis_penjualan` |
| `tanggal_transaksi` | DATETIME | NOT NULL | `tanggal_transaksi` |
| `tanggal_target_selesai` | DATE | NULL · NULL | `revisi_custom.target_selesai (target produksi)` |
| `metode_penyerahan` | ENUM('KIRIM_KURIR','AMBIL_SENDIRI') | NOT NULL | `metode_penyerahan` |
| `nama_penerima` | VARCHAR(120) | NOT NULL | `tujuan_snapshot.nama_penerima / pengiriman.nama_penerima` |
| `telepon_penerima` | VARCHAR(25) | NOT NULL | `tujuan_snapshot.no_telepon` |
| `alamat_penyerahan` | TEXT | NOT NULL | `tujuan_snapshot.alamat_lengkap` |
| `kurir_resi` | VARCHAR(100) | NULL · NULL | `pengiriman.pihak_pengirim + pengiriman.nomor_resi` |
| `tanggal_diterima` | DATETIME | NULL · NULL | `pengiriman.tanggal_diterima` |
| `bukti_terima_path` | VARCHAR(255) | NULL · NULL | `pengiriman.bukti_penerimaan_path` |
| `total_harga` | DECIMAL(15,2) | NOT NULL · 0.00 | `total_harga` |
| `sisa_tagihan` | DECIMAL(15,2) | NOT NULL · 0.00 | `total_harga − pembayaran tervalidasi` |
| `status` | ENUM('DRAF','SAH','DIPROSES','SIAP_KIRIM','DIKIRIM','DITERIMA','SELESAI','PENGAJUAN_BATAL','BATAL') | NOT NULL · 'DRAF' | `status` |
| `alasan_batal` | TEXT | NULL · NULL | `pembatalan_penjualan.alasan` |
| `created_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `created_at` |
| `updated_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `updated_at` |

</details>

<details>
<summary>6. detail_penjualan → detail_penjualan (9)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_detail_penjualan` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id` |
| `id_transaksi_penjualan` | INT UNSIGNED | FK · NOT NULL | `penjualan_id` |
| `id_produk` | INT UNSIGNED | FK · NULL · NULL | `produk_id` |
| `id_daftar_harga` | INT UNSIGNED | FK · NULL · NULL | `harga_produk_id / harga_dasar_custom_id` |
| `jumlah_pcs` | INT UNSIGNED | NOT NULL | `jumlah_pcs` |
| `harga_satuan` | DECIMAL(15,2) | NOT NULL | `harga_satuan_snapshot` |
| `subtotal` | DECIMAL(15,2) | NOT NULL | `subtotal` |
| `spesifikasi_custom` | JSON | NULL · NULL | `revisi_custom via detail_penjualan_id` |
| `created_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `created_at` |

</details>

<details>
<summary>7. riwayat_perubahan_custom → revisi_custom (11)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_riwayat_custom` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id` |
| `id_detail_penjualan` | INT UNSIGNED | FK · NOT NULL | `detail_penjualan_id` |
| `disetujui_produksi_oleh` | INT UNSIGNED | FK · NULL · NULL | `permintaan_produksi.divalidasi_oleh` |
| `versi` | INT UNSIGNED | NOT NULL · 1 | `versi` |
| `dimensi_p_l_t` | VARCHAR(50) | NOT NULL | `panjang_cm + lebar_cm + tinggi_cm` |
| `rincian_biaya_opsi` | JSON | NULL · NULL | `detail_biaya_custom.*` |
| `file_desain` | VARCHAR(255) | NULL · NULL | `desain_custom.file_path` |
| `status_desain` | ENUM('DRAF','MENUNGGU_PELANGGAN','DISETUJUI_PELANGGAN','REVISI_PRODUKSI','AKTIF','DITOLAK') | NOT NULL · 'DRAF' | `desain_custom.status_desain` |
| `bukti_persetujuan_path` | VARCHAR(255) | NULL · NULL | `persetujuan_pelanggan.bukti_path + penawaran_harga.bukti_harga_path` |
| `alasan_revisi` | TEXT | NULL · NULL | `catatan_khusus + bukti_perubahan_path` |
| `created_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `created_at` |

</details>

<details>
<summary>8. pembayaran_penjualan → pembayaran (13)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_pembayaran` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id` |
| `id_transaksi_penjualan` | INT UNSIGNED | FK · NOT NULL | `penjualan_id` |
| `dicatat_oleh` | INT UNSIGNED | FK · NOT NULL | `dicatat_oleh` |
| `diverifikasi_oleh` | INT UNSIGNED | FK · NULL · NULL | `diverifikasi_oleh` |
| `tanggal_bayar` | DATETIME | NOT NULL | `tanggal_bayar` |
| `nominal` | DECIMAL(15,2) | NOT NULL | `nominal` |
| `jenis_pembayaran` | ENUM('DP','SEBAGIAN','PELUNASAN') | NOT NULL | `jenis_pembayaran` |
| `metode_bayar` | VARCHAR(50) | NOT NULL | `metode_pembayaran` |
| `bukti_bayar_path` | VARCHAR(255) | NOT NULL | `bukti_path` |
| `status_verifikasi` | ENUM('MENUNGGU','DITERIMA','DITOLAK') | NOT NULL · 'MENUNGGU' | `status_verifikasi` |
| `catatan_verifikasi` | TEXT | NULL · NULL | `catatan` |
| `waktu_verifikasi` | DATETIME | NULL · NULL | `diverifikasi_at` |
| `created_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `created_at` |

</details>

<details>
<summary>9. spk_produksi → spk_produksi (18)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_spk` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id` |
| `nomor_spk` | VARCHAR(30) | UNIQUE · NOT NULL | `nomor_spk` |
| `jenis_spk` | ENUM('CUSTOM','RESTOCK') | NOT NULL | `jenis_spk` |
| `id_detail_penjualan` | INT UNSIGNED | FK · NULL · NULL | `permintaan_produksi.detail_penjualan_id` |
| `id_riwayat_custom` | INT UNSIGNED | FK · NULL · NULL | `permintaan_produksi.revisi_custom_id` |
| `id_produk` | INT UNSIGNED | FK · NULL · NULL | `produk_id` |
| `dikelola_oleh` | INT UNSIGNED | FK · NOT NULL | `diterbitkan_oleh / dijadwalkan_oleh` |
| `jumlah_target` | INT UNSIGNED | NOT NULL | `jumlah_target` |
| `prioritas` | ENUM('RENDAH','NORMAL','TINGGI','MENDESAK') | NOT NULL · 'NORMAL' | `prioritas` |
| `rencana_mulai` | DATE | NOT NULL | `rencana_mulai` |
| `rencana_selesai` | DATE | NOT NULL | `rencana_selesai` |
| `alasan_perubahan_jadwal` | TEXT | NULL · NULL | `catatan_jadwal` |
| `instruksi_kerja` | TEXT | NULL · NULL | `instruksi_kerja` |
| `status` | ENUM('DRAF','TERBIT','BERJALAN','MENUNGGU_SERAH_TERIMA','DITUTUP','BATAL') | NOT NULL · 'DRAF' | `status` |
| `catatan_penutupan` | TEXT | NULL · NULL | `catatan_penutupan` |
| `waktu_penutupan` | DATETIME | NULL · NULL | `ditutup_at` |
| `created_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `created_at` |
| `updated_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `updated_at` |

</details>

<details>
<summary>10. kebutuhan_bahan → detail_bom (10)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_kebutuhan_bahan` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id` |
| `id_spk` | INT UNSIGNED | FK · NOT NULL | `bom_produksi.spk_produksi_id` |
| `id_bahan_baku` | INT UNSIGNED | FK · NOT NULL | `bahan_baku_id` |
| `kebutuhan_per_unit` | DECIMAL(12,4) | NOT NULL | `kebutuhan_per_unit` |
| `toleransi_persen` | DECIMAL(5,2) | NOT NULL · 0.00 | `toleransi_persen` |
| `qty_kebutuhan_total` | DECIMAL(12,2) | NOT NULL | `kebutuhan_total` |
| `qty_diminta` | DECIMAL(12,2) | NOT NULL · 0.00 | `detail_permintaan_bahan.qty_diminta` |
| `qty_diserahkan` | DECIMAL(12,2) | NOT NULL · 0.00 | `detail_permintaan_bahan.qty_diserahkan` |
| `created_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `created_at` |
| `updated_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `updated_at` |

</details>

<details>
<summary>11. transaksi_produksi → spk_tahap (17)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_transaksi_produksi` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id` |
| `id_spk` | INT UNSIGNED | FK · NOT NULL | `spk_produksi_id` |
| `operator_id` | INT UNSIGNED | FK · NOT NULL | `penugasan_operator.operator_id` |
| `urutan_tahap` | TINYINT UNSIGNED | NOT NULL | `urutan` |
| `nama_tahap` | ENUM('CETAK','PELIPATAN','PENALIAN','FINISHING','PACKING') | NOT NULL | `nama_tahap_snapshot` |
| `kode_batch` | VARCHAR(30) | NOT NULL · 'BATCH-1' | `batch_produksi.kode_batch` |
| `metode_kerja` | ENUM('MANUAL','MESIN') | NOT NULL · 'MANUAL' | `alokasi_mesin atau manual` |
| `nama_mesin` | VARCHAR(80) | NULL · NULL | `mesin.nama` |
| `jumlah_tenaga_kerja` | TINYINT UNSIGNED | NOT NULL · 1 | `jumlah_tenaga_kerja` |
| `wajib_qc` | TINYINT(1) | NOT NULL · 1 | `wajib_qc` |
| `standar_qc` | TEXT | NULL · NULL | `standar_qc_snapshot` |
| `qty_target` | INT UNSIGNED | NOT NULL | `target_qty` |
| `qty_selesai` | INT UNSIGNED | NOT NULL · 0 | `progres_produksi.qty_selesai` |
| `hambatan` | TEXT | NULL · NULL | `progres_produksi.hambatan` |
| `waktu_mulai` | DATETIME | NULL · NULL | `progres_produksi.waktu_mulai` |
| `waktu_selesai` | DATETIME | NULL · NULL | `progres_produksi.waktu_selesai` |
| `updated_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `progres_produksi.updated_at` |

</details>

<details>
<summary>12. pengajuan_qc → pengajuan_qc (11)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_pengajuan_qc` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id` |
| `id_transaksi_produksi` | INT UNSIGNED | FK · NOT NULL | `spk_tahap_id` |
| `id_perbaikan_asal` | INT UNSIGNED | FK · NULL · NULL | `rework_id` |
| `diajukan_oleh` | INT UNSIGNED | FK · NOT NULL | `diajukan_oleh` |
| `tahap_qc` | ENUM('HASIL_CETAK','SETELAH_PELIPATAN','SETELAH_PENALIAN','PRA_PACKING') | NOT NULL | `spk_tahap.titik_qc_kode` |
| `jenis_qc` | ENUM('QC_AWAL','QC_ULANG') | NOT NULL · 'QC_AWAL' | `jenis_pengajuan` |
| `qty_diajukan` | INT UNSIGNED | NOT NULL | `qty_diajukan` |
| `sisa_belum_diperiksa` | INT UNSIGNED | NOT NULL | `qty_diajukan − Σ pemeriksaan_qc.qty_diperiksa` |
| `waktu_pengajuan` | DATETIME | NOT NULL | `waktu_pengajuan` |
| `status` | ENUM('MENUNGGU_QC','SEBAGIAN_DIPERIKSA','SELESAI_QC') | NOT NULL · 'MENUNGGU_QC' | `status` |
| `catatan_pengaju` | TEXT | NULL · NULL | `catatan` |

</details>

<details>
<summary>13. pemeriksaan_qc → pemeriksaan_qc (15)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_pemeriksaan_qc` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id` |
| `id_pengajuan_qc` | INT UNSIGNED | FK · NOT NULL | `pengajuan_qc_id` |
| `id_staf_qc` | INT UNSIGNED | FK · NOT NULL | `staf_qc_id` |
| `diputus_rusak_oleh` | INT UNSIGNED | FK · NULL · NULL | `rusak_permanen.diputuskan_oleh` |
| `urutan_periksa` | INT UNSIGNED | NOT NULL · 1 | `urutan id per pengajuan_qc_id` |
| `qty_diperiksa` | INT UNSIGNED | NOT NULL | `qty_diperiksa` |
| `qty_lolos` | INT UNSIGNED | NOT NULL · 0 | `qty_lolos` |
| `qty_gagal` | INT UNSIGNED | NOT NULL · 0 | `qty_gagal` |
| `rincian_cacat` | JSON | NULL · NULL | `detail_cacat_qc.*` |
| `qty_rusak_permanen` | INT UNSIGNED | NOT NULL · 0 | `rusak_permanen.qty_rusak` |
| `keputusan_rusak` | ENUM('TIDAK_ADA','USULAN','DISETUJUI','DITOLAK') | NOT NULL · 'TIDAK_ADA' | `rusak_permanen.status` |
| `alasan_rusak_permanen` | TEXT | NULL · NULL | `rusak_permanen.alasan` |
| `bukti_qc_path` | VARCHAR(255) | NULL · NULL | `lampiran_foto_path` |
| `catatan_pemeriksaan` | TEXT | NULL · NULL | `catatan` |
| `waktu_pemeriksaan` | DATETIME | NOT NULL | `waktu_mulai + waktu_selesai` |

</details>

<details>
<summary>14. perbaikan_produk → rework (10)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_perbaikan_produk` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id` |
| `id_pemeriksaan_qc` | INT UNSIGNED | FK · NOT NULL | `pemeriksaan_qc_id` |
| `id_transaksi_produksi` | INT UNSIGNED | FK · NOT NULL | `spk_tahap_id` |
| `dikerjakan_oleh` | INT UNSIGNED | FK · NOT NULL | `ditugaskan_ke` |
| `qty_gagal_awal` | INT UNSIGNED | NOT NULL | `qty_gagal_awal` |
| `qty_diperbaiki` | INT UNSIGNED | NOT NULL · 0 | `qty_diperbaiki` |
| `tindakan_perbaikan` | TEXT | NOT NULL | `tindakan_perbaikan` |
| `status` | ENUM('DALAM_PERBAIKAN','SELESAI_REWORK','DIAJUKAN_QC_ULANG') | NOT NULL · 'DALAM_PERBAIKAN' | `status` |
| `waktu_selesai_rework` | DATETIME | NULL · NULL | `waktu_selesai` |
| `created_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `created_at` |

</details>

<details>
<summary>15. pemasok → supplier (9)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_pemasok` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id` |
| `kode_pemasok` | VARCHAR(20) | UNIQUE · NOT NULL | `kode_supplier` |
| `nama_pemasok` | VARCHAR(120) | NOT NULL | `nama` |
| `kontak_person` | VARCHAR(100) | NULL · NULL | `kontak_person` |
| `no_telepon` | VARCHAR(25) | NOT NULL | `no_telepon` |
| `alamat` | TEXT | NOT NULL | `alamat` |
| `is_aktif` | TINYINT(1) | NOT NULL · 1 | `is_active` |
| `created_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `created_at` |
| `updated_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `updated_at` |

</details>

<details>
<summary>16. bahan_baku → bahan_baku (12)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_bahan_baku` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id` |
| `kode_bahan` | VARCHAR(30) | UNIQUE · NOT NULL | `kode_bahan` |
| `id_pemasok_utama` | INT UNSIGNED | FK · NOT NULL | `supplier_bahan.supplier_id [is_utama]` |
| `nama_bahan` | VARCHAR(120) | NOT NULL | `nama` |
| `kategori` | VARCHAR(60) | NOT NULL | `kategori` |
| `satuan` | VARCHAR(20) | NOT NULL | `satuan_id` |
| `spesifikasi` | TEXT | NULL · NULL | `spesifikasi` |
| `stok_minimum` | DECIMAL(12,2) | NOT NULL · 0.00 | `stok_minimum` |
| `lead_time_hari` | SMALLINT UNSIGNED | NOT NULL · 1 | `lead_time_hari` |
| `is_aktif` | TINYINT(1) | NOT NULL · 1 | `is_active` |
| `created_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `created_at` |
| `updated_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `updated_at` |

</details>

<details>
<summary>17. persediaan → persediaan (11)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_persediaan` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id` |
| `jenis_item` | ENUM('BAHAN_BAKU','PRODUK_READY','BARANG_CUSTOM') | NOT NULL | `item_persediaan.jenis_item` |
| `id_bahan_baku` | INT UNSIGNED | FK, UNIQUE · NULL · NULL | `item_persediaan.bahan_baku_id` |
| `id_produk` | INT UNSIGNED | FK, UNIQUE · NULL · NULL | `item_persediaan.produk_id` |
| `id_detail_penjualan` | INT UNSIGNED | FK · NULL · NULL | `item_persediaan.detail_penjualan_id` |
| `lokasi_rak` | VARCHAR(50) | NOT NULL | `lokasi_penyimpanan_id` |
| `stok_layak` | DECIMAL(12,2) | NOT NULL · 0.00 | `stok_layak` |
| `stok_teralokasi` | DECIMAL(12,2) | NOT NULL · 0.00 | `stok_teralokasi` |
| `stok_karantina` | DECIMAL(12,2) | NOT NULL · 0.00 | `stok_karantina` |
| `stok_tersedia` | DECIMAL(12,2) | NOT NULL · 0.00 | `stok_layak − stok_teralokasi` |
| `updated_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `updated_at` |

</details>

<details>
<summary>18. transaksi_gudang → dokumen Gudang (14)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_transaksi_gudang` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id per jenis` |
| `nomor_transaksi` | VARCHAR(30) | UNIQUE · NOT NULL | `nomor_* per dokumen` |
| `jenis_transaksi` | ENUM('PENYERAHAN_BAHAN','PENGEMBALIAN_BAHAN','TERIMA_PRODUKSI','PENYIAPAN_JUAL','KELUAR_JUAL','TERIMA_PO','RETUR_PEMASOK','PENGGANTIAN_PEMASOK','STOCK_OPNAME') | NOT NULL | `mutasi_stok.jenis_mutasi` |
| `id_transaksi_asal` | INT UNSIGNED | FK · NULL · NULL | `mutasi_stok.dokumen_sumber_type + dokumen_sumber_id` |
| `id_spk` | INT UNSIGNED | FK · NULL · NULL | `serah_terima_produksi.spk_produksi_id` |
| `id_transaksi_penjualan` | INT UNSIGNED | FK · NULL · NULL | `pengeluaran_barang.penjualan_id` |
| `id_po` | INT UNSIGNED | FK · NULL · NULL | `penerimaan_supplier.purchase_order_id` |
| `dikelola_oleh` | INT UNSIGNED | FK · NOT NULL | `mutasi_stok.dilakukan_oleh` |
| `disetujui_oleh` | INT UNSIGNED | FK · NULL · NULL | `stock_opname.disetujui_oleh` |
| `tanggal_transaksi` | DATETIME | NOT NULL | `tanggal_* / created_at` |
| `status` | ENUM('DRAF','MENUNGGU_PERSETUJUAN','TERKONFIRMASI','DITOLAK') | NOT NULL · 'DRAF' | `status` |
| `catatan` | TEXT | NULL · NULL | `catatan / keterangan` |
| `created_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `created_at` |
| `updated_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `updated_at` |

</details>

<details>
<summary>19. detail_transaksi_gudang → baris Gudang (12)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_detail_gudang` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id per jenis` |
| `id_transaksi_gudang` | INT UNSIGNED | FK · NOT NULL | `FK header per jenis` |
| `id_persediaan` | INT UNSIGNED | FK · NOT NULL | `detail_penyerahan_bahan.persediaan_id` |
| `id_kebutuhan_bahan` | INT UNSIGNED | FK · NULL · NULL | `detail_permintaan_bahan.detail_bom_id` |
| `id_detail_po` | INT UNSIGNED | FK · NULL · NULL | `detail_penerimaan_supplier.detail_po_id` |
| `qty_rencana` | DECIMAL(12,2) | NOT NULL · 0.00 | `detail_penyiapan.qty_diperlukan` |
| `qty_aktual` | DECIMAL(12,2) | NOT NULL · 0.00 | `detail_pengembalian_bahan.qty_diterima_aktual` |
| `qty_layak` | DECIMAL(12,2) | NOT NULL · 0.00 | `qty_layak / qty_lolos` |
| `qty_gagal` | DECIMAL(12,2) | NOT NULL · 0.00 | `qty_rusak / qty_gagal` |
| `selisih` | DECIMAL(12,2) | NOT NULL · 0.00 | `detail_stock_opname.selisih` |
| `saldo_sesudah` | DECIMAL(12,2) | NOT NULL · 0.00 | `mutasi_stok.saldo_fisik_sesudah` |
| `catatan_item` | TEXT | NULL · NULL | `catatan_qc / kondisi / alasan` |

</details>

<details>
<summary>20. permintaan_pembelian → purchase_requisition (12)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_pr` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id` |
| `nomor_pr` | VARCHAR(30) | UNIQUE · NOT NULL | `nomor_pr` |
| `diajukan_oleh` | INT UNSIGNED | FK · NOT NULL | `dibuat_oleh` |
| `disetujui_oleh` | INT UNSIGNED | FK · NULL · NULL | `disetujui_oleh` |
| `tanggal_pr` | DATE | NOT NULL | `tanggal_pr` |
| `tanggal_dibutuhkan` | DATE | NOT NULL | `tanggal_dibutuhkan` |
| `alasan_pengajuan` | TEXT | NOT NULL | `alasan` |
| `status` | ENUM('DRAF','DIAJUKAN','DISETUJUI_PENUH','DISETUJUI_SEBAGIAN','DITOLAK','SELESAI_PO') | NOT NULL · 'DRAF' | `status` |
| `catatan_persetujuan` | TEXT | NULL · NULL | `catatan_keputusan` |
| `waktu_persetujuan` | DATETIME | NULL · NULL | `disetujui_at` |
| `created_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `created_at` |
| `updated_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `updated_at` |

</details>

<details>
<summary>21. detail_permintaan_pembelian → detail_pr (7)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_detail_pr` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id` |
| `id_pr` | INT UNSIGNED | FK · NOT NULL | `purchase_requisition_id` |
| `id_bahan_baku` | INT UNSIGNED | FK · NOT NULL | `bahan_baku_id` |
| `stok_saat_pengajuan` | DECIMAL(12,2) | NOT NULL | `stok_saat_pengajuan` |
| `qty_diminta` | DECIMAL(12,2) | NOT NULL | `qty_diminta` |
| `qty_disetujui` | DECIMAL(12,2) | NOT NULL · 0.00 | `qty_disetujui` |
| `created_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `created_at` |

</details>

<details>
<summary>22. pesanan_pembelian → purchase_order (12)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_po` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id` |
| `nomor_po` | VARCHAR(30) | UNIQUE · NOT NULL | `nomor_po` |
| `id_pr` | INT UNSIGNED | FK · NOT NULL | `purchase_requisition_id` |
| `id_pemasok` | INT UNSIGNED | FK · NOT NULL | `supplier_id` |
| `diterbitkan_oleh` | INT UNSIGNED | FK · NOT NULL | `dibuat_oleh` |
| `tanggal_po` | DATE | NOT NULL | `tanggal_po` |
| `eta` | DATE | NOT NULL | `eta` |
| `total_nilai` | DECIMAL(15,2) | NOT NULL · 0.00 | `total_nilai` |
| `status` | ENUM('TERBIT','DITERIMA_SEBAGIAN','SELESAI','BATAL') | NOT NULL · 'TERBIT' | `status` |
| `catatan` | TEXT | NULL · NULL | `catatan` |
| `created_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `created_at` |
| `updated_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `updated_at` |

</details>

<details>
<summary>23. detail_pesanan_pembelian → detail_po (9)</summary>

| Atribut F.6 | Tipe rancangan | Kunci, null dan nilai awal | Implementasi |
|---|---|---|---|
| `id_detail_po` | INT UNSIGNED | PK · NOT NULL · AUTO_INCREMENT | `id` |
| `id_po` | INT UNSIGNED | FK · NOT NULL | `purchase_order_id` |
| `id_detail_pr` | INT UNSIGNED | FK · NOT NULL | `detail_pr_id` |
| `id_bahan_baku` | INT UNSIGNED | FK · NOT NULL | `bahan_baku_id` |
| `qty_dipesan` | DECIMAL(12,2) | NOT NULL | `qty_dipesan` |
| `qty_diterima_lolos` | DECIMAL(12,2) | NOT NULL · 0.00 | `qty_diterima_lolos` |
| `harga_satuan` | DECIMAL(15,2) | NOT NULL | `harga_satuan` |
| `subtotal` | DECIMAL(15,2) | NOT NULL | `subtotal` |
| `created_at` | TIMESTAMP | NOT NULL · CURRENT_TIMESTAMP | `created_at` |

</details>

<details>
<summary>Skema fisik SQLite · 83 tabel dan 952 kolom</summary>

`?` berarti kolom boleh null, `=` nilai awal, PK kunci utama, panah menunjuk tujuan FK. Secara fisik satu induk boleh memiliki banyak baris anak, kecuali FK tunggal dengan indeks unik. Kolom satu baris indeks unik gabungan dibaca bersama. Relasi polimorfik menggunakan tipe dan ID sumber. Indeks SQLite internal dan tabel sqlite_sequence tidak dihitung.

| Tabel | Kolom SQLite | Unik selain PK |
|---|---|---|
| `alamat_pelanggan` | `id` INTEGER PK<br>`pelanggan_id` INTEGER → pelanggan.id<br>`label_alamat` varchar<br>`nama_penerima` varchar<br>`no_telepon` varchar<br>`alamat_lengkap` TEXT<br>`kota` varchar?<br>`kode_pos` varchar?<br>`is_default` tinyint(1) = '0'<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `alokasi_mesin` | `id` INTEGER PK<br>`mesin_id` INTEGER → mesin.id<br>`mulai` datetime<br>`selesai` datetime<br>`status` varchar = 'dialokasikan'<br>`catatan` TEXT?<br>`created_at` datetime?<br>`updated_at` datetime?<br>`spk_tahap_id` INTEGER? → spk_tahap.id | — |
| `alokasi_stok` | `id` INTEGER PK<br>`penjualan_id` INTEGER → penjualan.id<br>`detail_penjualan_id` INTEGER → detail_penjualan.id<br>`persediaan_id` INTEGER → persediaan.id<br>`qty_dialokasikan` numeric<br>`qty_dikeluarkan` numeric = '0'<br>`status` varchar = 'aktif'<br>`dialokasikan_oleh` INTEGER → users.id<br>`dialokasikan_at` datetime<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `attachments` | `id` INTEGER PK<br>`attachable_type` varchar<br>`attachable_id` INTEGER<br>`kategori` varchar?<br>`file_path` varchar<br>`nama_asli` varchar<br>`mime_type` varchar?<br>`ukuran_bytes` INTEGER = '0'<br>`uploaded_by` INTEGER → users.id<br>`created_at` datetime = CURRENT_TIMESTAMP | — |
| `audit_logs` | `id` INTEGER PK<br>`user_id` INTEGER? → users.id<br>`role_kode` varchar?<br>`action` varchar<br>`auditable_type` varchar?<br>`auditable_id` INTEGER?<br>`nomor_dokumen` varchar?<br>`old_values` TEXT?<br>`new_values` TEXT?<br>`ip_address` varchar?<br>`user_agent` varchar?<br>`created_at` datetime = CURRENT_TIMESTAMP | — |
| `bahan_baku` | `id` INTEGER PK<br>`kode_bahan` varchar<br>`nama` varchar<br>`kategori` varchar<br>`satuan_id` INTEGER → satuan.id<br>`lokasi_default_id` INTEGER? → lokasi_penyimpanan.id<br>`stok_minimum` numeric = '0'<br>`lead_time_hari` INTEGER = '3'<br>`spesifikasi` TEXT?<br>`is_active` tinyint(1) = '1'<br>`created_at` datetime?<br>`updated_at` datetime? | kode_bahan |
| `batch_produksi` | `id` INTEGER PK<br>`kode_batch` varchar<br>`spk_produksi_id` INTEGER → spk_produksi.id<br>`spk_tahap_id` INTEGER → spk_tahap.id<br>`operator_id` INTEGER? → users.id<br>`qty_batch` INTEGER<br>`status` varchar = 'aktif'<br>`keterangan` TEXT?<br>`created_at` datetime?<br>`updated_at` datetime? | kode_batch |
| `bom_produksi` | `id` INTEGER PK<br>`spk_produksi_id` INTEGER → spk_produksi.id<br>`versi` INTEGER = '1'<br>`is_aktif` tinyint(1) = '1'<br>`catatan` TEXT?<br>`ditetapkan_oleh` INTEGER → users.id<br>`ditetapkan_at` datetime<br>`created_at` datetime?<br>`updated_at` datetime? | spk_produksi_id,versi |
| `cache` | `key` varchar PK<br>`value` TEXT<br>`expiration` INTEGER | — |
| `cache_locks` | `key` varchar PK<br>`owner` varchar<br>`expiration` INTEGER | — |
| `desain_custom` | `id` INTEGER PK<br>`revisi_custom_id` INTEGER → revisi_custom.id<br>`versi_desain` INTEGER = '1'<br>`file_path` varchar<br>`nama_file_asli` varchar<br>`catatan_desain` TEXT?<br>`status_desain` varchar = 'menunggu_persetujuan'<br>`diunggah_oleh` INTEGER → users.id<br>`created_at` datetime?<br>`updated_at` datetime? | revisi_custom_id,versi_desain |
| `detail_biaya_custom` | `id` INTEGER PK<br>`revisi_custom_id` INTEGER → revisi_custom.id<br>`opsi_custom_id` INTEGER? → opsi_custom.id<br>`tarif_custom_id` INTEGER? → tarif_custom.id<br>`kategori_snapshot` varchar<br>`nama_opsi_snapshot` varchar<br>`tipe_tarif_snapshot` varchar<br>`nominal_snapshot` numeric<br>`jumlah_pengali` INTEGER = '1'<br>`subtotal` numeric<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `detail_bom` | `id` INTEGER PK<br>`bom_produksi_id` INTEGER → bom_produksi.id<br>`bahan_baku_id` INTEGER → bahan_baku.id<br>`satuan_id` INTEGER → satuan.id<br>`kebutuhan_per_unit` numeric<br>`jumlah_target_unit` INTEGER<br>`toleransi_persen` numeric = '0'<br>`kebutuhan_total` numeric<br>`catatan` TEXT?<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `detail_cacat_qc` | `id` INTEGER PK<br>`pemeriksaan_qc_id` INTEGER → pemeriksaan_qc.id<br>`kategori_cacat_id` INTEGER → kategori_cacat.id<br>`qty_cacat` INTEGER<br>`dugaan_penyebab` TEXT?<br>`tindakan_disarankan` varchar = 'rework'<br>`catatan` TEXT?<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `detail_penerimaan_supplier` | `id` INTEGER PK<br>`penerimaan_supplier_id` INTEGER → penerimaan_supplier.id<br>`detail_po_id` INTEGER → detail_po.id<br>`bahan_baku_id` INTEGER → bahan_baku.id<br>`lokasi_penyimpanan_id` INTEGER → lokasi_penyimpanan.id<br>`qty_datang` numeric<br>`qty_diperiksa` numeric<br>`qty_lolos` numeric = '0'<br>`qty_gagal` numeric = '0'<br>`kondisi` varchar?<br>`catatan_qc` TEXT?<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `detail_pengeluaran` | `id` INTEGER PK<br>`pengeluaran_barang_id` INTEGER → pengeluaran_barang.id<br>`detail_penyiapan_id` INTEGER → detail_penyiapan.id<br>`alokasi_stok_id` INTEGER → alokasi_stok.id<br>`persediaan_id` INTEGER → persediaan.id<br>`qty_keluar` INTEGER<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `detail_pengembalian_bahan` | `id` INTEGER PK<br>`pengembalian_bahan_id` INTEGER → pengembalian_bahan.id<br>`detail_penyerahan_bahan_id` INTEGER → detail_penyerahan_bahan.id<br>`bahan_baku_id` INTEGER → bahan_baku.id<br>`lokasi_penyimpanan_id` INTEGER? → lokasi_penyimpanan.id<br>`qty_diajukan` numeric<br>`qty_diterima_aktual` numeric = '0'<br>`qty_layak` numeric = '0'<br>`qty_rusak` numeric = '0'<br>`kondisi` varchar?<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `detail_penjualan` | `id` INTEGER PK<br>`penjualan_id` INTEGER → penjualan.id<br>`produk_id` INTEGER? → produk.id<br>`harga_produk_id` INTEGER? → harga_produk.id<br>`harga_dasar_custom_id` INTEGER? → harga_dasar_custom.id<br>`nama_item_snapshot` varchar<br>`ukuran_snapshot` varchar?<br>`bahan_snapshot` varchar?<br>`jumlah_pcs` INTEGER<br>`harga_satuan_snapshot` numeric<br>`subtotal` numeric<br>`status_pemenuhan` varchar = 'menunggu'<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `detail_penyerahan_bahan` | `id` INTEGER PK<br>`penyerahan_bahan_id` INTEGER → penyerahan_bahan.id<br>`detail_permintaan_bahan_id` INTEGER → detail_permintaan_bahan.id<br>`persediaan_id` INTEGER → persediaan.id<br>`qty_diserahkan` numeric<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `detail_penyiapan` | `id` INTEGER PK<br>`penyiapan_barang_id` INTEGER → penyiapan_barang.id<br>`detail_penjualan_id` INTEGER → detail_penjualan.id<br>`alokasi_stok_id` INTEGER → alokasi_stok.id<br>`persediaan_id` INTEGER → persediaan.id<br>`qty_diperlukan` INTEGER<br>`qty_diambil` INTEGER = '0'<br>`qty_dikemas` INTEGER = '0'<br>`checklist_picking` tinyint(1) = '0'<br>`checklist_packing` tinyint(1) = '0'<br>`kondisi_kemasan` varchar?<br>`catatan` TEXT?<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `detail_permintaan_bahan` | `id` INTEGER PK<br>`permintaan_bahan_id` INTEGER → permintaan_bahan.id<br>`detail_bom_id` INTEGER? → detail_bom.id<br>`bahan_baku_id` INTEGER → bahan_baku.id<br>`satuan_id` INTEGER → satuan.id<br>`qty_diminta` numeric<br>`qty_diserahkan` numeric = '0'<br>`status` varchar = 'menunggu'<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `detail_po` | `id` INTEGER PK<br>`purchase_order_id` INTEGER → purchase_order.id<br>`detail_pr_id` INTEGER → detail_pr.id<br>`bahan_baku_id` INTEGER → bahan_baku.id<br>`satuan_id` INTEGER → satuan.id<br>`qty_dipesan` numeric<br>`qty_diterima_lolos` numeric = '0'<br>`harga_satuan` numeric<br>`subtotal` numeric<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `detail_pr` | `id` INTEGER PK<br>`purchase_requisition_id` INTEGER → purchase_requisition.id<br>`bahan_baku_id` INTEGER → bahan_baku.id<br>`satuan_id` INTEGER → satuan.id<br>`stok_saat_pengajuan` numeric = '0'<br>`kebutuhan_produksi` numeric = '0'<br>`qty_diminta` numeric<br>`qty_disetujui` numeric = '0'<br>`catatan` TEXT?<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `detail_serah_terima_produksi` | `id` INTEGER PK<br>`serah_terima_produksi_id` INTEGER → serah_terima_produksi.id<br>`hasil_produksi_id` INTEGER → hasil_produksi.id<br>`lokasi_penyimpanan_id` INTEGER? → lokasi_penyimpanan.id<br>`qty_diajukan` INTEGER<br>`qty_diterima` INTEGER = '0'<br>`qty_selisih` INTEGER = '0'<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `detail_stock_opname` | `id` INTEGER PK<br>`stock_opname_id` INTEGER → stock_opname.id<br>`persediaan_id` INTEGER → persediaan.id<br>`stok_sistem` numeric<br>`stok_fisik` numeric<br>`selisih` numeric<br>`alasan` TEXT?<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `divisi` | `id` INTEGER PK<br>`kode` varchar<br>`nama` varchar<br>`deskripsi` varchar?<br>`is_active` tinyint(1) = '1'<br>`created_at` datetime?<br>`updated_at` datetime? | kode |
| `failed_jobs` | `id` INTEGER PK<br>`uuid` varchar<br>`connection` varchar<br>`queue` varchar<br>`payload` TEXT<br>`exception` TEXT<br>`failed_at` datetime = CURRENT_TIMESTAMP | uuid |
| `harga_dasar_custom` | `id` INTEGER PK<br>`kode_aturan` varchar<br>`nama_aturan` varchar<br>`produk_id` INTEGER? → produk.id<br>`bahan_baku_id` INTEGER? → bahan_baku.id<br>`min_qty` INTEGER = '1'<br>`max_qty` INTEGER?<br>`harga_dasar_per_pcs` numeric<br>`berlaku_mulai` date<br>`berlaku_sampai` date?<br>`is_active` tinyint(1) = '1'<br>`catatan` TEXT?<br>`ditetapkan_oleh` INTEGER → users.id<br>`created_at` datetime?<br>`updated_at` datetime? | kode_aturan |
| `harga_produk` | `id` INTEGER PK<br>`produk_id` INTEGER → produk.id<br>`min_qty` INTEGER = '1'<br>`max_qty` INTEGER?<br>`harga_satuan` numeric<br>`berlaku_mulai` date<br>`berlaku_sampai` date?<br>`is_active` tinyint(1) = '1'<br>`catatan` TEXT?<br>`ditetapkan_oleh` INTEGER → users.id<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `hasil_produksi` | `id` INTEGER PK<br>`spk_produksi_id` INTEGER → spk_produksi.id<br>`batch_produksi_id` INTEGER? → batch_produksi.id<br>`pemeriksaan_qc_id` INTEGER → pemeriksaan_qc.id<br>`qty_hasil_baik` INTEGER<br>`qty_sudah_diserahkan` INTEGER = '0'<br>`status` varchar = 'siap_serah'<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `item_persediaan` | `id` INTEGER PK<br>`kode_item` varchar<br>`jenis_item` varchar<br>`bahan_baku_id` INTEGER? → bahan_baku.id<br>`produk_id` INTEGER? → produk.id<br>`detail_penjualan_id` INTEGER? → detail_penjualan.id<br>`satuan_id` INTEGER → satuan.id<br>`created_at` datetime?<br>`updated_at` datetime? | kode_item |
| `job_batches` | `id` varchar PK<br>`name` varchar<br>`total_jobs` INTEGER<br>`pending_jobs` INTEGER<br>`failed_jobs` INTEGER<br>`failed_job_ids` TEXT<br>`options` TEXT?<br>`cancelled_at` INTEGER?<br>`created_at` INTEGER<br>`finished_at` INTEGER? | — |
| `jobs` | `id` INTEGER PK<br>`queue` varchar<br>`payload` TEXT<br>`attempts` INTEGER<br>`reserved_at` INTEGER?<br>`available_at` INTEGER<br>`created_at` INTEGER | — |
| `kategori_cacat` | `id` INTEGER PK<br>`kode_cacat` varchar<br>`nama` varchar<br>`tingkat_keparahan` varchar = 'minor'<br>`deskripsi` TEXT?<br>`is_active` tinyint(1) = '1'<br>`created_at` datetime?<br>`updated_at` datetime? | kode_cacat |
| `klaim_supplier` | `id` INTEGER PK<br>`nomor_klaim` varchar<br>`penerimaan_supplier_id` INTEGER → penerimaan_supplier.id<br>`detail_penerimaan_supplier_id` INTEGER → detail_penerimaan_supplier.id<br>`purchase_order_id` INTEGER → purchase_order.id<br>`supplier_id` INTEGER → supplier.id<br>`bahan_baku_id` INTEGER → bahan_baku.id<br>`qty_gagal` numeric<br>`alasan_klaim` TEXT<br>`bukti_path` varchar?<br>`tindak_lanjut` varchar = 'retur_ganti_barang'<br>`status` varchar = 'terbuka'<br>`dibuat_oleh` INTEGER → users.id<br>`created_at` datetime?<br>`updated_at` datetime? | nomor_klaim |
| `lokasi_penyimpanan` | `id` INTEGER PK<br>`kode_lokasi` varchar<br>`nama` varchar<br>`zona` varchar<br>`keterangan` varchar?<br>`is_active` tinyint(1) = '1'<br>`created_at` datetime?<br>`updated_at` datetime? | kode_lokasi |
| `mesin` | `id` INTEGER PK<br>`kode_mesin` varchar<br>`nama` varchar<br>`jenis` varchar<br>`tahap_produksi_id` INTEGER? → tahap_produksi.id<br>`kapasitas_per_jam` INTEGER?<br>`status` varchar = 'aktif'<br>`catatan` TEXT?<br>`created_at` datetime?<br>`updated_at` datetime? | kode_mesin |
| `migrations` | `id` INTEGER PK<br>`migration` varchar<br>`batch` INTEGER | — |
| `mutasi_stok` | `id` INTEGER PK<br>`persediaan_id` INTEGER → persediaan.id<br>`item_persediaan_id` INTEGER → item_persediaan.id<br>`lokasi_penyimpanan_id` INTEGER → lokasi_penyimpanan.id<br>`jenis_mutasi` varchar<br>`kuantitas` numeric<br>`saldo_fisik_sebelum` numeric<br>`saldo_fisik_sesudah` numeric<br>`saldo_layak_sebelum` numeric<br>`saldo_layak_sesudah` numeric<br>`saldo_karantina_sebelum` numeric<br>`saldo_karantina_sesudah` numeric<br>`dokumen_sumber_type` varchar<br>`dokumen_sumber_id` INTEGER<br>`nomor_dokumen_sumber` varchar<br>`keterangan` TEXT?<br>`dilakukan_oleh` INTEGER → users.id<br>`created_at` datetime = CURRENT_TIMESTAMP | — |
| `notifications` | `id` varchar PK<br>`type` varchar<br>`notifiable_type` varchar<br>`notifiable_id` INTEGER<br>`data` TEXT<br>`read_at` datetime?<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `opsi_custom` | `id` INTEGER PK<br>`kategori` varchar<br>`kode_opsi` varchar<br>`nama_opsi` varchar<br>`deskripsi` TEXT?<br>`is_active` tinyint(1) = '1'<br>`created_at` datetime?<br>`updated_at` datetime? | kode_opsi |
| `password_reset_tokens` | `email` varchar PK<br>`token` varchar<br>`created_at` datetime? | — |
| `pelanggan` | `id` INTEGER PK<br>`kode_pelanggan` varchar<br>`nama` varchar<br>`tipe_pelanggan` varchar = 'individu'<br>`no_telepon` varchar<br>`whatsapp` varchar?<br>`email` varchar?<br>`catatan` TEXT?<br>`is_active` tinyint(1) = '1'<br>`created_by` INTEGER? → users.id<br>`created_at` datetime?<br>`updated_at` datetime? | kode_pelanggan |
| `pembatalan_penjualan` | `id` INTEGER PK<br>`nomor_pembatalan` varchar<br>`penjualan_id` INTEGER → penjualan.id<br>`alasan` TEXT<br>`perlu_konfirmasi_gudang` tinyint(1) = '0'<br>`status` varchar = 'menunggu_konfirmasi'<br>`diajukan_oleh` INTEGER → users.id<br>`dikonfirmasi_oleh` INTEGER? → users.id<br>`dikonfirmasi_at` datetime?<br>`catatan_konfirmasi` TEXT?<br>`created_at` datetime?<br>`updated_at` datetime? | nomor_pembatalan |
| `pembayaran` | `id` INTEGER PK<br>`nomor_pembayaran` varchar<br>`penjualan_id` INTEGER → penjualan.id<br>`tanggal_bayar` date<br>`nominal` numeric<br>`metode_pembayaran` varchar<br>`jenis_pembayaran` varchar = 'dp'<br>`bukti_path` varchar?<br>`status_verifikasi` varchar = 'menunggu_verifikasi'<br>`catatan` TEXT?<br>`dicatat_oleh` INTEGER → users.id<br>`diverifikasi_oleh` INTEGER? → users.id<br>`diverifikasi_at` datetime?<br>`created_at` datetime?<br>`updated_at` datetime? | nomor_pembayaran |
| `pemeriksaan_qc` | `id` INTEGER PK<br>`nomor_pemeriksaan_qc` varchar<br>`pengajuan_qc_id` INTEGER → pengajuan_qc.id<br>`staf_qc_id` INTEGER → users.id<br>`waktu_mulai` datetime<br>`waktu_selesai` datetime?<br>`qty_diperiksa` INTEGER<br>`qty_lolos` INTEGER = '0'<br>`qty_gagal` INTEGER = '0'<br>`hasil` varchar<br>`catatan` TEXT?<br>`lampiran_foto_path` varchar?<br>`created_at` datetime?<br>`updated_at` datetime? | nomor_pemeriksaan_qc |
| `penawaran_harga` | `id` INTEGER PK<br>`nomor_penawaran` varchar<br>`penjualan_id` INTEGER → penjualan.id<br>`revisi_custom_id` INTEGER? → revisi_custom.id<br>`tanggal_penawaran` date<br>`berlaku_sampai` date?<br>`total_penawaran` numeric<br>`status` varchar = 'draf'<br>`catatan` TEXT?<br>`dibuat_oleh` INTEGER → users.id<br>`created_at` datetime?<br>`updated_at` datetime?<br>`bukti_harga_path` varchar? | nomor_penawaran |
| `penerimaan_supplier` | `id` INTEGER PK<br>`nomor_penerimaan` varchar<br>`purchase_order_id` INTEGER → purchase_order.id<br>`klaim_supplier_id` INTEGER? → klaim_supplier.id<br>`jenis_penerimaan` varchar = 'reguler'<br>`tanggal_terima` date<br>`nomor_surat_jalan_supplier` varchar?<br>`status` varchar = 'selesai_qc'<br>`catatan` TEXT?<br>`diterima_oleh` INTEGER → users.id<br>`created_at` datetime?<br>`updated_at` datetime? | nomor_penerimaan |
| `pengajuan_qc` | `id` INTEGER PK<br>`nomor_pengajuan_qc` varchar<br>`spk_produksi_id` INTEGER → spk_produksi.id<br>`spk_tahap_id` INTEGER → spk_tahap.id<br>`batch_produksi_id` INTEGER? → batch_produksi.id<br>`rework_id` INTEGER? → rework.id<br>`jenis_pengajuan` varchar = 'awal'<br>`qty_diajukan` INTEGER<br>`waktu_pengajuan` datetime<br>`catatan` TEXT?<br>`status` varchar = 'menunggu_qc'<br>`diajukan_oleh` INTEGER → users.id<br>`created_at` datetime?<br>`updated_at` datetime? | nomor_pengajuan_qc |
| `pengeluaran_barang` | `id` INTEGER PK<br>`nomor_pengeluaran` varchar<br>`nomor_surat_jalan` varchar<br>`penyiapan_barang_id` INTEGER → penyiapan_barang.id<br>`penjualan_id` INTEGER → penjualan.id<br>`tanggal_keluar` date<br>`pihak_penerima_gudang` varchar<br>`supir_atau_kurir` varchar?<br>`status` varchar = 'dikonfirmasi'<br>`catatan` TEXT?<br>`dikonfirmasi_oleh` INTEGER → users.id<br>`dikonfirmasi_at` datetime<br>`created_at` datetime?<br>`updated_at` datetime? | nomor_pengeluaran<br>nomor_surat_jalan |
| `pengembalian_bahan` | `id` INTEGER PK<br>`nomor_pengembalian` varchar<br>`spk_produksi_id` INTEGER → spk_produksi.id<br>`penyerahan_bahan_id` INTEGER? → penyerahan_bahan.id<br>`status` varchar = 'menunggu_konfirmasi'<br>`catatan_pengajuan` TEXT?<br>`catatan_gudang` TEXT?<br>`diajukan_oleh` INTEGER → users.id<br>`dikonfirmasi_oleh` INTEGER? → users.id<br>`dikonfirmasi_at` datetime?<br>`created_at` datetime?<br>`updated_at` datetime? | nomor_pengembalian |
| `penggantian_supplier` | `id` INTEGER PK<br>`klaim_supplier_id` INTEGER → klaim_supplier.id<br>`penerimaan_supplier_id` INTEGER → penerimaan_supplier.id<br>`qty_pengganti_lolos` numeric = '0'<br>`qty_pengganti_gagal` numeric = '0'<br>`catatan` TEXT?<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `pengiriman` | `id` INTEGER PK<br>`nomor_pengiriman` varchar<br>`penjualan_id` INTEGER → penjualan.id<br>`pengeluaran_barang_id` INTEGER? → pengeluaran_barang.id<br>`metode_penyerahan` varchar<br>`pihak_pengirim` varchar?<br>`nomor_resi` varchar?<br>`tanggal_kirim` date?<br>`status` varchar = 'menunggu_pengeluaran'<br>`tanggal_diterima` datetime?<br>`nama_penerima` varchar?<br>`bukti_penerimaan_path` varchar?<br>`catatan` TEXT?<br>`dicatat_oleh` INTEGER → users.id<br>`created_at` datetime?<br>`updated_at` datetime? | nomor_pengiriman |
| `penjualan` | `id` INTEGER PK<br>`nomor_penjualan` varchar<br>`pelanggan_id` INTEGER → pelanggan.id<br>`alamat_pelanggan_id` INTEGER? → alamat_pelanggan.id<br>`jenis_penjualan` varchar<br>`sumber_pelayanan` varchar = 'whatsapp'<br>`metode_penyerahan` varchar = 'ambil_sendiri'<br>`tanggal_transaksi` date<br>`jadwal_pengiriman` date?<br>`status` varchar = 'draf'<br>`subtotal` numeric = '0'<br>`biaya_tambahan` numeric = '0'<br>`diskon` numeric = '0'<br>`total_harga` numeric = '0'<br>`catatan` TEXT?<br>`dibuat_oleh` INTEGER → users.id<br>`disahkan_oleh` INTEGER? → users.id<br>`disahkan_at` datetime?<br>`created_at` datetime?<br>`updated_at` datetime?<br>`dp_persen` INTEGER?<br>`kontak_snapshot` TEXT?<br>`tujuan_snapshot` TEXT?<br>`form_id` varchar?<br>`tanggal_diminta` date?<br>`tanggal_disepakati` date? | nomor_penjualan<br>form_id |
| `penugasan_operator` | `id` INTEGER PK<br>`spk_tahap_id` INTEGER → spk_tahap.id<br>`operator_id` INTEGER → users.id<br>`catatan_tugas` TEXT?<br>`status` varchar = 'ditugaskan'<br>`ditugaskan_oleh` INTEGER → users.id<br>`ditugaskan_at` datetime<br>`created_at` datetime?<br>`updated_at` datetime? | spk_tahap_id,operator_id |
| `penyerahan_bahan` | `id` INTEGER PK<br>`nomor_penyerahan` varchar<br>`permintaan_bahan_id` INTEGER → permintaan_bahan.id<br>`tanggal_penyerahan` date<br>`status` varchar = 'dikonfirmasi'<br>`diterima_oleh_nama` varchar?<br>`catatan` TEXT?<br>`diserahkan_oleh` INTEGER → users.id<br>`dikonfirmasi_at` datetime<br>`created_at` datetime?<br>`updated_at` datetime? | nomor_penyerahan |
| `penyiapan_barang` | `id` INTEGER PK<br>`nomor_penyiapan` varchar<br>`penjualan_id` INTEGER → penjualan.id<br>`status` varchar = 'menunggu_picking'<br>`petugas_id` INTEGER? → users.id<br>`picking_selesai_at` datetime?<br>`packing_selesai_at` datetime?<br>`catatan_kemasan` TEXT?<br>`created_at` datetime?<br>`updated_at` datetime? | nomor_penyiapan |
| `permintaan_bahan` | `id` INTEGER PK<br>`nomor_permintaan` varchar<br>`spk_produksi_id` INTEGER → spk_produksi.id<br>`bom_produksi_id` INTEGER? → bom_produksi.id<br>`tanggal_dibutuhkan` date<br>`status` varchar = 'menunggu_gudang'<br>`catatan` TEXT?<br>`diajukan_oleh` INTEGER → users.id<br>`diajukan_at` datetime<br>`created_at` datetime?<br>`updated_at` datetime? | nomor_permintaan |
| `permintaan_produksi` | `id` INTEGER PK<br>`nomor_permintaan` varchar<br>`detail_penjualan_id` INTEGER → detail_penjualan.id<br>`revisi_custom_id` INTEGER → revisi_custom.id<br>`jumlah_target` INTEGER<br>`target_selesai` date?<br>`status` varchar = 'menunggu_validasi'<br>`catatan_penjualan` TEXT?<br>`catatan_validasi` TEXT?<br>`diajukan_oleh` INTEGER → users.id<br>`divalidasi_oleh` INTEGER? → users.id<br>`divalidasi_at` datetime?<br>`created_at` datetime?<br>`updated_at` datetime? | nomor_permintaan |
| `persediaan` | `id` INTEGER PK<br>`item_persediaan_id` INTEGER → item_persediaan.id<br>`lokasi_penyimpanan_id` INTEGER → lokasi_penyimpanan.id<br>`stok_fisik` numeric = '0'<br>`stok_layak` numeric = '0'<br>`stok_teralokasi` numeric = '0'<br>`stok_karantina` numeric = '0'<br>`created_at` datetime?<br>`updated_at` datetime? | item_persediaan_id,lokasi_penyimpanan_id |
| `persetujuan_pelanggan` | `id` INTEGER PK<br>`penjualan_id` INTEGER → penjualan.id<br>`revisi_custom_id` INTEGER → revisi_custom.id<br>`desain_custom_id` INTEGER? → desain_custom.id<br>`penawaran_harga_id` INTEGER? → penawaran_harga.id<br>`kanal_persetujuan` varchar = 'whatsapp'<br>`disetujui_pada` datetime<br>`bukti_path` varchar?<br>`catatan` TEXT?<br>`dicatat_oleh` INTEGER → users.id<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `produk` | `id` INTEGER PK<br>`kode_produk` varchar<br>`nama` varchar<br>`jenis_produk` varchar = 'ready_stock'<br>`satuan_id` INTEGER → satuan.id<br>`ukuran_teks` varchar<br>`panjang_cm` numeric?<br>`lebar_cm` numeric?<br>`tinggi_cm` numeric?<br>`bahan_utama` varchar<br>`gramatur` varchar?<br>`warna_default` varchar?<br>`jenis_tali_default` varchar?<br>`finishing_default` varchar?<br>`foto_path` varchar?<br>`stok_minimum` INTEGER = '0'<br>`deskripsi` TEXT?<br>`is_active` tinyint(1) = '1'<br>`created_by` INTEGER? → users.id<br>`created_at` datetime?<br>`updated_at` datetime? | kode_produk |
| `progres_produksi` | `id` INTEGER PK<br>`spk_tahap_id` INTEGER → spk_tahap.id<br>`batch_produksi_id` INTEGER? → batch_produksi.id<br>`operator_id` INTEGER → users.id<br>`waktu_mulai` datetime<br>`waktu_selesai` datetime?<br>`qty_dikerjakan` INTEGER<br>`qty_selesai` INTEGER = '0'<br>`hambatan` TEXT?<br>`catatan` TEXT?<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `purchase_order` | `id` INTEGER PK<br>`nomor_po` varchar<br>`purchase_requisition_id` INTEGER → purchase_requisition.id<br>`supplier_id` INTEGER → supplier.id<br>`tanggal_po` date<br>`eta` date?<br>`status` varchar = 'diterbitkan'<br>`total_nilai` numeric = '0'<br>`catatan` TEXT?<br>`dibuat_oleh` INTEGER → users.id<br>`created_at` datetime?<br>`updated_at` datetime? | nomor_po |
| `purchase_requisition` | `id` INTEGER PK<br>`nomor_pr` varchar<br>`tanggal_pr` date<br>`tanggal_dibutuhkan` date<br>`alasan` TEXT?<br>`status` varchar = 'draf'<br>`dibuat_oleh` INTEGER → users.id<br>`disetujui_oleh` INTEGER? → users.id<br>`disetujui_at` datetime?<br>`catatan_keputusan` TEXT?<br>`created_at` datetime?<br>`updated_at` datetime? | nomor_pr |
| `retur_supplier` | `id` INTEGER PK<br>`nomor_retur` varchar<br>`klaim_supplier_id` INTEGER → klaim_supplier.id<br>`persediaan_id` INTEGER → persediaan.id<br>`qty_retur` numeric<br>`tanggal_retur` date<br>`status` varchar = 'dikonfirmasi'<br>`catatan` TEXT?<br>`dikonfirmasi_oleh` INTEGER → users.id<br>`dikonfirmasi_at` datetime<br>`created_at` datetime?<br>`updated_at` datetime? | nomor_retur |
| `revisi_custom` | `id` INTEGER PK<br>`detail_penjualan_id` INTEGER → detail_penjualan.id<br>`versi` INTEGER = '1'<br>`jenis_produk` varchar<br>`panjang_cm` numeric<br>`lebar_cm` numeric<br>`tinggi_cm` numeric<br>`satuan_id` INTEGER → satuan.id<br>`bahan_baku_id` INTEGER? → bahan_baku.id<br>`spesifikasi_bahan` varchar<br>`warna` varchar?<br>`cetakan` varchar?<br>`tali` varchar?<br>`finishing` varchar?<br>`jumlah_pcs` INTEGER<br>`target_selesai` date?<br>`catatan_khusus` TEXT?<br>`harga_dasar_per_pcs` numeric = '0'<br>`total_biaya_opsi` numeric = '0'<br>`harga_kalkulasi_total` numeric = '0'<br>`harga_kesepakatan_total` numeric = '0'<br>`memengaruhi_produksi` tinyint(1) = '0'<br>`status` varchar = 'draf'<br>`is_aktif` tinyint(1) = '1'<br>`dibuat_oleh` INTEGER → users.id<br>`created_at` datetime?<br>`updated_at` datetime?<br>`bukti_perubahan_path` varchar? | detail_penjualan_id,versi |
| `rework` | `id` INTEGER PK<br>`nomor_rework` varchar<br>`pemeriksaan_qc_id` INTEGER → pemeriksaan_qc.id<br>`spk_tahap_id` INTEGER → spk_tahap.id<br>`batch_produksi_id` INTEGER? → batch_produksi.id<br>`qty_gagal_awal` INTEGER<br>`qty_diperbaiki` INTEGER = '0'<br>`instruksi_perbaikan` TEXT?<br>`tindakan_perbaikan` TEXT?<br>`ditugaskan_ke` INTEGER? → users.id<br>`waktu_mulai` datetime?<br>`waktu_selesai` datetime?<br>`status` varchar = 'menunggu_perbaikan'<br>`catatan` TEXT?<br>`created_at` datetime?<br>`updated_at` datetime? | nomor_rework |
| `riwayat_status` | `id` INTEGER PK<br>`document_type` varchar<br>`document_id` INTEGER<br>`nomor_dokumen` varchar<br>`status_dari` varchar?<br>`status_ke` varchar<br>`keterangan` TEXT?<br>`user_id` INTEGER? → users.id<br>`created_at` datetime = CURRENT_TIMESTAMP | — |
| `roles` | `id` INTEGER PK<br>`kode` varchar<br>`nama` varchar<br>`dashboard_route` varchar<br>`deskripsi` varchar?<br>`urutan` INTEGER = '0'<br>`is_active` tinyint(1) = '1'<br>`created_at` datetime?<br>`updated_at` datetime? | kode |
| `rusak_permanen` | `id` INTEGER PK<br>`nomor_rusak` varchar<br>`pemeriksaan_qc_id` INTEGER → pemeriksaan_qc.id<br>`rework_id` INTEGER? → rework.id<br>`kategori_cacat_id` INTEGER → kategori_cacat.id<br>`qty_rusak` INTEGER<br>`alasan` TEXT<br>`bukti_foto_path` varchar?<br>`status` varchar = 'menunggu_keputusan'<br>`diajukan_oleh` INTEGER → users.id<br>`diputuskan_oleh` INTEGER? → users.id<br>`diputuskan_at` datetime?<br>`catatan_keputusan` TEXT?<br>`created_at` datetime?<br>`updated_at` datetime? | nomor_rusak |
| `satuan` | `id` INTEGER PK<br>`kode` varchar<br>`nama` varchar<br>`is_desimal` tinyint(1) = '0'<br>`is_active` tinyint(1) = '1'<br>`created_at` datetime?<br>`updated_at` datetime? | kode |
| `serah_terima_produksi` | `id` INTEGER PK<br>`nomor_serah_terima` varchar<br>`spk_produksi_id` INTEGER → spk_produksi.id<br>`tanggal_pengajuan` datetime<br>`status` varchar = 'menunggu_gudang'<br>`catatan_produksi` TEXT?<br>`catatan_gudang` TEXT?<br>`diajukan_oleh` INTEGER → users.id<br>`diterima_oleh` INTEGER? → users.id<br>`diterima_at` datetime?<br>`created_at` datetime?<br>`updated_at` datetime? | nomor_serah_terima |
| `sessions` | `id` varchar PK<br>`user_id` INTEGER?<br>`ip_address` varchar?<br>`user_agent` TEXT?<br>`payload` TEXT<br>`last_activity` INTEGER | — |
| `spk_produksi` | `id` INTEGER PK<br>`nomor_spk` varchar<br>`jenis_spk` varchar<br>`permintaan_produksi_id` INTEGER? → permintaan_produksi.id<br>`produk_id` INTEGER? → produk.id<br>`nama_produk_snapshot` varchar<br>`spesifikasi_snapshot` TEXT<br>`jumlah_target` INTEGER<br>`jumlah_selesai_baik` INTEGER = '0'<br>`jumlah_rusak_permanen` INTEGER = '0'<br>`prioritas` varchar = 'normal'<br>`tanggal_target_selesai` date<br>`instruksi_kerja` TEXT?<br>`status` varchar = 'draf'<br>`diterbitkan_oleh` INTEGER → users.id<br>`diterbitkan_at` datetime?<br>`ditutup_oleh` INTEGER? → users.id<br>`ditutup_at` datetime?<br>`catatan_penutupan` TEXT?<br>`created_at` datetime?<br>`updated_at` datetime?<br>`rencana_mulai` datetime?<br>`rencana_selesai` datetime?<br>`aktual_mulai` datetime?<br>`aktual_selesai` datetime?<br>`jadwal_status` varchar?<br>`catatan_jadwal` TEXT?<br>`dijadwalkan_oleh` INTEGER? → users.id | nomor_spk |
| `spk_tahap` | `id` INTEGER PK<br>`spk_produksi_id` INTEGER → spk_produksi.id<br>`tahap_produksi_id` INTEGER → tahap_produksi.id<br>`urutan` INTEGER<br>`nama_tahap_snapshot` varchar<br>`titik_qc_kode` varchar?<br>`standar_qc_snapshot` TEXT?<br>`wajib_qc` tinyint(1) = '1'<br>`target_qty` INTEGER<br>`qty_lolos_qc` INTEGER = '0'<br>`status` varchar = 'menunggu'<br>`created_at` datetime?<br>`updated_at` datetime?<br>`jadwal_mulai` datetime?<br>`jadwal_selesai` datetime?<br>`urutan_antrean` INTEGER?<br>`jadwal_status` varchar?<br>`jumlah_tenaga_kerja` INTEGER?<br>`alasan_tanpa_qc` varchar? | spk_produksi_id,urutan |
| `stock_opname` | `id` INTEGER PK<br>`nomor_opname` varchar<br>`tanggal_opname` date<br>`lokasi_penyimpanan_id` INTEGER? → lokasi_penyimpanan.id<br>`status` varchar = 'draf'<br>`catatan` TEXT?<br>`dibuat_oleh` INTEGER → users.id<br>`disetujui_oleh` INTEGER? → users.id<br>`disetujui_at` datetime?<br>`catatan_persetujuan` TEXT?<br>`created_at` datetime?<br>`updated_at` datetime? | nomor_opname |
| `supplier` | `id` INTEGER PK<br>`kode_supplier` varchar<br>`nama` varchar<br>`alamat` TEXT<br>`kota` varchar?<br>`kontak_person` varchar?<br>`no_telepon` varchar<br>`email` varchar?<br>`catatan` TEXT?<br>`is_active` tinyint(1) = '1'<br>`created_at` datetime?<br>`updated_at` datetime? | kode_supplier |
| `supplier_bahan` | `id` INTEGER PK<br>`supplier_id` INTEGER → supplier.id<br>`bahan_baku_id` INTEGER → bahan_baku.id<br>`harga_estimasi` numeric = '0'<br>`lead_time_hari` INTEGER = '3'<br>`min_order_qty` numeric = '1'<br>`is_utama` tinyint(1) = '0'<br>`created_at` datetime?<br>`updated_at` datetime? | supplier_id,bahan_baku_id |
| `tahap_produksi` | `id` INTEGER PK<br>`kode_tahap` varchar<br>`nama` varchar<br>`urutan_default` INTEGER = '1'<br>`titik_qc_kode` varchar?<br>`standar_qc_default` TEXT?<br>`wajib_default` tinyint(1) = '1'<br>`membutuhkan_cetak` tinyint(1) = '0'<br>`is_active` tinyint(1) = '1'<br>`created_at` datetime?<br>`updated_at` datetime? | kode_tahap |
| `tarif_custom` | `id` INTEGER PK<br>`opsi_custom_id` INTEGER → opsi_custom.id<br>`tipe_tarif` varchar = 'per_pcs'<br>`min_qty` INTEGER = '1'<br>`max_qty` INTEGER?<br>`nominal` numeric<br>`berlaku_mulai` date<br>`berlaku_sampai` date?<br>`is_active` tinyint(1) = '1'<br>`catatan` TEXT?<br>`ditetapkan_oleh` INTEGER → users.id<br>`created_at` datetime?<br>`updated_at` datetime? | — |
| `users` | `id` INTEGER PK<br>`divisi_id` INTEGER → divisi.id<br>`role_id` INTEGER → roles.id<br>`kode_pegawai` varchar<br>`name` varchar<br>`email` varchar<br>`phone` varchar?<br>`email_verified_at` datetime?<br>`password` varchar<br>`is_active` tinyint(1) = '1'<br>`last_login_at` datetime?<br>`remember_token` varchar?<br>`created_at` datetime?<br>`updated_at` datetime? | email<br>kode_pegawai |
| `usulan_harga` | `id` INTEGER PK<br>`jenis` varchar<br>`rincian` TEXT<br>`dicatat_oleh` INTEGER → users.id<br>`status` varchar = 'menunggu'<br>`diputuskan_oleh` INTEGER? → users.id<br>`diputuskan_at` datetime?<br>`harga_produk_id` INTEGER? → harga_produk.id<br>`harga_dasar_custom_id` INTEGER? → harga_dasar_custom.id<br>`tarif_custom_id` INTEGER? → tarif_custom.id<br>`created_at` datetime?<br>`updated_at` datetime? | — |

</details>

**Catatan audit.** Nama seperti `id_pegawai`, `nama_produk` dan `id_transaksi_produksi` dipetakan ke identitas sebenarnya menurut konteks. Riwayat harga, revisi, pengajuan, hasil pemeriksaan dan mutasi menyimpan keadaan pada waktu berbeda. Menggabungkannya menghilangkan jejak. Tidak ada tabel nota. `jadwal_produksi` dan `jadwal_tahap` tidak dipakai. Penyederhanaan jadwal mengikuti migrasi 000009. Rute pengembalian di tugas operator dan tab SPK menuju layanan yang sama. Lampiran domain tetap memakai kolom path historis. Kebutuhan konsolidasi `attachments` dan kolom sejenis memerlukan audit pemakaian dan retensi sebelum penghapusan. Duplikasi kueri bahan minimum pada dua dashboard sudah disatukan.

## DFD dan kriteria penerimaan

Delapan entitas luar diagram adalah Pelanggan, Supplier, Kepala Produksi, Operator Produksi, Staf QC, Kepala Gudang, Petugas Gudang, Pimpinan. Aplikasi mencatat interaksi Pelanggan dan Supplier melalui pegawai. Admin Penjualan dan Asisten Pimpinan memiliki akun internal sendiri. Tidak ada portal pelanggan atau pemasok. Pemetaan merujuk nomor proses PERT 11. Nama tes disingkat sesuai berkas pada `tests/Feature`. Nomor pada kolom tabel menunjuk matriks di atas.

| Proses dan syarat | Route atau UI | Controller atau service | Tabel | Pengujian |
|---|---|---|---|---|
| Akses pegawai aktif sesuai peran | login, dashboard.*, master.users.index | AuthenticatedSessionController, EnsureActiveUser, AppServiceProvider, UserManagementController | 01 | AuthAndRbacTest |
| 1.1 Data pelanggan dan katalog | master.pelanggan.index, master.produk.index | PelangganController, ProdukController | 02–03 | EndToEndIntegrationTest, render |
| 1.2 Usulan tidak langsung mengubah tarif | penjualan.harga.index, penjualan.harga.decide | HargaController, PricingService | 04 | OperationalIntegrityTest, SalesModuleTest |
| 1.3 Draf tanpa alokasi dan pengesahan satu kali | penjualan.ready-stock.create, penjualan.sahkan | SalesService, StockService | 05–06, 17 | SalesModuleTest, OperationalIntegrityTest |
| 1.4 Desain, penawaran dan bukti satu versi | penjualan.custom.create, penjualan.revisi, penjualan.persetujuan.store | SalesService, RevisiCustom, BerkasController | 05–07, 09 | OperationalIntegrityTest, EndToEndIntegrationTest |
| 1.5–1.6 Bayar, periksa, cetak nota dan terima barang | penjualan.show, penjualan.nota, penjualan.pembayaran.verify | PenjualanController, SalesService, pdf/nota.blade.php | 02, 05–08 | OperationalIntegrityTest, EndToEndIntegrationTest |
| 2.1 Master bahan dan pemasok | master.bahan.index, master.supplier.index | BahanBakuController, SupplierController | 15–16 | EndToEndIntegrationTest, render |
| 2.2 Saldo per lokasi dan persetujuan selisih | gudang.persediaan.index, gudang.opname.approve | StockService, WarehouseService | 17–19 | WarehouseAndProcurementTest, OperationalIntegrityTest |
| 2.3–2.4 PR parsial, PO sesuai persetujuan | gudang.pr.show, gudang.pr.decide, gudang.po.index | PengadaanController, ProcurementService | 15–16, 20–23 | WarehouseAndProcurementTest |
| 2.5 Hanya hasil lolos memenuhi PO, retur dan pengganti dibatasi | gudang.penerimaan-supplier.index, gudang.klaim.index | ProcurementService, StockService | 17–19, 22–23 | WarehouseAndProcurementTest, OperationalIntegrityTest |
| 2.6–2.7 Penyerahan, pengembalian, picking, pengeluaran dan pembatalan | gudang.penyerahan-bahan.index, gudang.penyiapan.index, gudang.pembatalan.index | WarehouseService, HandoverService, SalesService | 05–06, 10, 17–19 | EndToEndIntegrationTest, SalesModuleTest, OperationalIntegrityTest |
| 3.1–3.2 Satu SPK per sumber, jadwal berurutan tanpa benturan | produksi.permintaan.index, produksi.spk.show, produksi.spk.schedule | SpkService, SchedulingService | 07, 09, 11 | ProductionAndQcModuleTest, EndToEndIntegrationTest |
| 3.3–3.4 BOM, bahan, tugas dan progres | produksi.spk.bom.store, produksi.operator.tasks | BomService, ProduksiController, HandoverService | 09–11, 18–19 | ProductionAndQcModuleTest, WarehouseAndProcurementTest |
| 3.5.1 Pengajuan dan 3.5.2 antrean dengan sisa | produksi.operator.ajukan-qc, qc.index | QcService, QcController | 11–12 | OperationalIntegrityTest |
| 3.5.3 Acuan, 3.5.4 validasi, 3.5.5 pencatatan, 3.5.6 hasil | qc.show, qc.inspect.store, tab Mutu dan perbaikan | QcController, QcService, BerkasController | 07, 11–14 | OperationalIntegrityTest, EndToEndIntegrationTest |
| 3.6–3.8 Perbaikan, QC ulang, rusak permanen, serah terima dan tutup | produksi.operator.rework, qc.rusak-permanen.index, produksi.spk.serah-terima | ReworkService, QcService, HandoverService, SpkService | 09, 11–14, 18–19 | ProductionAndQcModuleTest, EndToEndIntegrationTest |
| 1.7, 2.8, 3.9, 4.1–4.3 Ringkasan dan ekspor | laporan.penjualan, laporan.produksi, laporan.gudang | RoleDashboardController, LaporanController, SpreadsheetExporter, pdf/laporan.blade.php | 05–06, 08–09, 12–14, 17–23 | EndToEndIntegrationTest, OperationalIntegrityTest |



## Kamus formulir utama

Kolom kedua menunjukkan sumber pilihan, tempat penyimpanan atau nilai turunan. Nama bidang berulang merujuk satu baris `items.*` kecuali jika ditulis lain. Untuk jumlah produk jadi, masukkan bilangan bulat dalam pcs. Untuk bahan, ikuti satuan master. Nomor, pelaksana, saldo, harga hasil perhitungan dan status akhir berasal dari server.

| Label dan nama input | Sumber atau tujuan | Kewajiban dan validasi | Peran dan kondisi |
|---|---|---|---|
| Pegawai `kode_pegawai`, `name`, `email`, `divisi_id`, `role_id` | `users`, `divisi` dan `roles` | Wajib ketika membuat akun. Kode dan email unik, peran dan divisi dari master. | Asisten Pimpinan, manajemen akun |
| Produk `kode_produk`, `nama`, `jenis_produk`, `satuan_id`, `ukuran_teks`, `bahan_utama`, `stok_minimum` dan `foto` | `produk`, `satuan` dan `produk.foto_path` | Wajib kecuali foto. Kode unik, jenis `ready_stock` atau `custom_template`, minimum ≥ 0. JPEG, PNG atau WebP hingga 2 MB. | Admin Penjualan atau Asisten saat membuat atau mengubah produk |
| Pemasok `kode_supplier`, `nama`, `alamat`, `no_telepon`, `bahan_ids`, `pasokan` | `supplier` dan `supplier_bahan` | Empat pertama wajib. Kode unik. Bahan, estimasi harga, minimum pesan dan waktu tunggu opsional, nilai tidak negatif. | Kepala Gudang, data pemasok |
| Nama `nama`, jenis `tipe_pelanggan`, telepon `no_telepon` | `pelanggan` | Wajib, individu atau perusahaan. Nama maks. 150, telepon 30 karakter. | Admin Penjualan saat membuat atau memperbarui pelanggan |
| Alamat `label_alamat`, `alamat_lengkap`, `nama_penerima` | `alamat_pelanggan` | Label dan alamat wajib. Penerima wajib saat menambah alamat. | Admin Penjualan, pelanggan terpilih |
| Tarif `min_qty`, `max_qty`, `berlaku_mulai`, `berlaku_sampai` | `usulan_harga` lalu `harga_produk`, `harga_dasar_custom` atau `tarif_custom` | Minimum ≥ 1 dan tanggal awal wajib. Batas akhir opsional dan tidak boleh lebih kecil. | Asisten mengusulkan, Pimpinan menetapkan atau memutus usulan menunggu |
| Nilai `harga_satuan`, `harga_dasar_per_pcs`, `nominal` dan `keputusan` | Produk aktif, aturan dasar atau opsi aktif. Riwayat harga dan penetap | Sesuai jenis, harga ≥ 1 atau tambahan ≥ 0, maks. dua desimal. Keputusan `setuju` atau `tolak`. | Pimpinan untuk keputusan. Penjualan memakai tarif yang berlaku |
| Pemesan `pelanggan_id`, kanal `sumber_pelayanan`, penyerahan `metode_penyerahan` | `penjualan` dan `pelanggan` | Ketiganya wajib, pilih pelanggan aktif. | Admin Penjualan, Ready Stock dan Custom |
| Pengiriman `alamat_pengiriman`, `nama_penerima`, `telepon_penerima`, `alamat_pelanggan_id` | `penjualan.tujuan_snapshot`, opsional `alamat_pelanggan_id` dan `simpan_alamat` | Wajib alamat untuk kirim. Pilihan tersimpan dibatasi pelanggan. Perubahan disimpan terpisah dari riwayat. Pada Ambil sendiri data pengiriman diabaikan. | Admin Penjualan, pesanan baru |
| Produk `produk_id`, jumlah `jumlah_pcs`, tanggal `tanggal_transaksi`, tindakan `aksi` | `produk`, `penjualan`, `detail_penjualan`, `alokasi_stok` | Wajib, produk Ready Stock aktif dan unik per pesanan, jumlah ≥ 1. Harga disalin server. | Admin Penjualan, `draf` tanpa alokasi atau `sahkan` bila stok cukup |
| Jenis `jenis_produk`, ukuran `panjang_cm`, `lebar_cm`, `tinggi_cm`, bahan `spesifikasi_bahan`, jumlah `jumlah_pcs`, opsi `opsi_ids` | `revisi_custom` dan `detail_biaya_custom` | Wajib kecuali opsi. Dimensi ≥ 1 cm, jumlah ≥ 1. Kesepakatan `harga_kesepakatan_total` opsional. | Admin Penjualan, Custom sebelum pengesahan. Revisi menyimpan versi baru |
| Desain `desain_file`, tenggat `target_selesai` | `desain_custom` pada revisi dan `revisi_custom.target_selesai` | Desain boleh menyusul draf, wajib sebelum pengesahan. PDF, PNG, JPEG atau WebP hingga 10 MB. Tanggal revisi wajib mulai hari ini. | Admin Penjualan, versi aktif |
| Tanggal `jadwal_pengiriman`, `tanggal_disepakati` | `penjualan.tanggal_diminta`, `penjualan.tanggal_disepakati` | Permintaan boleh kosong. Konfirmasi satu kali sesudah sah dan sebelum keluar. | Admin mengisi, Gudang melihat |
| Bukti `bukti_file`, `bukti_harga`, `kanal_persetujuan`, `disetujui_pada`, `desain_custom_id`, `penawaran_harga_id` | `persetujuan_pelanggan`, `desain_custom`, `penawaran_harga` | Wajib. PDF atau gambar hingga 4 MB, waktu tidak di masa depan, desain dan penawaran satu versi. Kanal WhatsApp, tatap muka, dokumen, email atau lainnya. | Admin Penjualan setelah persetujuan pelanggan. Versi yang diganti perlu bukti baru |
| Pembayaran `tanggal_bayar`, `nominal`, `jenis_pembayaran`, `metode_pembayaran`, `bukti_file` dan `status_verifikasi` | `pembayaran` → penjualan terkait | Tanggal hari ini atau sebelumnya, nominal ≥ 1 maks. dua desimal, jenis dan metode wajib. Pembayaran parsial perlu saldo awal formulir yang masih sesuai. Bukti opsional hingga 4 MB. Verifikasi `tervalidasi` atau `ditolak`. | Admin Penjualan mencatat DP, termin atau pelunasan. Asisten memeriksa pembayaran menunggu |
| Pembatalan `alasan`, pengiriman `tanggal_kirim`, penerima `nama_penerima`, `tanggal_diterima` | `pembatalan_penjualan` dan `pengiriman` | Alasan minimal 5 karakter bila membatalkan. Tanggal kirim wajib saat mengirim, nama, tanggal terima dan bukti wajib saat konfirmasi. | Admin Penjualan sesuai status, pembatalan setelah keluar diblokir |
| SPK `prioritas`, `tanggal_target_selesai`, `tahap_ids`, `produk_id`, `jumlah_target` | `permintaan_produksi`, `spk_produksi`, `spk_tahap` | Prioritas, tanggal dan minimal satu tahap wajib. Restock wajib produk dan jumlah positif. | Kepala Produksi, permintaan Custom disetujui atau restock mandiri |
| Jadwal `rencana_mulai`, `rencana_selesai`, `mesin_per_tahap` dan `operator_ids` | SPK, `spk_tahap`, `alokasi_mesin`, `penugasan_operator` | Tanggal berurutan, mesin bila dipilih aktif. Minimal satu operator pada penugasan. Cek benturan dan urutan. | Kepala Produksi saat mengatur SPK dan tahap |
| Bahan `bahan_baku_id`, `kebutuhan_per_unit`, `toleransi_persen`, `qty_diminta` | `bahan_baku`, `detail_bom`, `detail_permintaan_bahan` | Bahan dan kebutuhan positif wajib, toleransi opsional 0–50%. Jumlah permintaan positif. | Kepala Produksi, perencanaan dan permintaan |
| Penyerahan `qty_diserahkan` dan sisa `qty_diajukan`, `qty_layak`, `qty_rusak` | Rincian permintaan, penyerahan dan pengembalian bahan | Wajib per baris, tidak negatif dan dibatasi dokumen sumber. Barang yang sudah dikembalikan mengurangi sisa. | Petugas Gudang menyerahkan. Produksi mengajukan sisa, Gudang memeriksa |
| Progres `qty_dikerjakan`, `qty_selesai` dan pengajuan `qty_diajukan` | `progres_produksi`, `pengajuan_qc` | Wajib, dikerjakan dan diajukan ≥ 1, selesai 0 hingga jumlah dikerjakan. | Operator pada tahap yang ditugaskan dan masih memiliki sisa |
| Pemeriksaan `sisa_sebelum`, `qty_diperiksa`, `qty_lolos`, `qty_gagal` | `pengajuan_qc` dan `pemeriksaan_qc` | Wajib. Sisa harus masih sama. Diperiksa ≥ 1, tidak melebihi sisa dan sama dengan lolos + gagal. | Staf QC pada antrean terbuka atau parsial |
| Cacat `cacat.*.kategori_cacat_id`, `qty_cacat`, `dugaan_penyebab`, `tindakan_disarankan` dan `lampiran_foto` | `kategori_cacat`, `detail_cacat_qc` dan pemeriksaan | Bila gagal, wajib kategori aktif berbeda, jumlah positif, penyebab dan rekomendasi. Jumlah rincian = gagal. Foto opsional hingga 4 MB. | Staf QC saat inspeksi |
| Perbaikan `qty_diperbaiki`, `tindakan_perbaikan` atau kerusakan `qty_rusak`, `alasan` | `rework`, `pengajuan_qc` dan `rusak_permanen` | Wajib sesuai tindakan. Jumlah positif tidak melebihi unit terkait. Perbaikan harus diperiksa lagi. | Operator memperbaiki. QC mengajukan kerusakan untuk keputusan Kepala Produksi |
| Serah terima `catatan`, `qty_diterima` dan `lokasi_penyimpanan_id` | `serah_terima_produksi`, `detail_serah_terima_produksi` dan persediaan | Catatan dan pilihan lokasi opsional, jumlah kirim dihitung sistem. Jumlah diterima wajib ≥ 0 per detail. | Produksi setelah tahap akhir, Petugas Gudang menerima |
| Penyiapan `qty_diambil`, `qty_dikemas`, `checklist_picking`, `checklist_packing` | `detail_penyiapan` dan `pengeluaran_barang` | Jumlah dan cek wajib. Pengeluaran menunggu kelengkapan dan hanya satu kali. | Petugas Gudang sebelum barang keluar |
| Bahan `nama`, `kategori`, `satuan_id`, `stok_minimum`, `lead_time_hari` | `bahan_baku`, `satuan` | Wajib. Stok minimum dan waktu tunggu tidak negatif. | Kepala Gudang saat mengatur master |
| Permintaan `tanggal_dibutuhkan`, `alasan`, `qty_diminta`, `ajukan` dan keputusan `qty_disetujui` | `purchase_requisition` dan `detail_pr` | Wajib saat mencatat PR, jumlah > 0. Persetujuan per baris opsional, dibatasi permintaan. | Kepala Gudang mengajukan PR, Asisten memutus PR menunggu |
| Pesanan `supplier_id`, `detail_pr_id`, `qty_dipesan`, `harga_satuan` | `supplier`, `purchase_order`, `detail_po` | Wajib, nilai tidak negatif dan total pesanan dibatasi sisa persetujuan. | Kepala Gudang setelah PR disetujui |
| Masuk `detail_po_id`, `qty_datang`, `qty_diperiksa`, `qty_lolos`, `qty_gagal`, `lanjutan_id` dan retur `qty_retur` | `penerimaan_supplier`, `detail_penerimaan_supplier`, `retur_supplier` | ID dan jumlah per baris wajib. Referensi lanjutan untuk sisa pemeriksaan. Hanya hasil lolos memenuhi PO. Retur positif dibatasi karantina. | Gudang menerima dan memeriksa, termasuk penggantian |
| Opname `persediaan_id`, `stok_fisik` dan `alasan` | `persediaan`, `detail_stock_opname` dan `mutasi_stok` | Saldo dan hasil hitung ≥ 0 wajib, alasan opsional. Perubahan saldo sejak hitung harus diperiksa kembali. | Gudang menghitung, Asisten memutus penyesuaian |
| Periode `dari` dan `sampai`, `jenis`, `pelanggan_id`, `export` | Kueri laporan sesuai modul | Opsional, tanggal inklusif, akhir ≥ awal. Jenis dan pelanggan untuk penjualan. PDF atau Excel. | Pimpinan, Asisten atau bagian yang diizinkan, hanya baca |

**Cara membaca nilai.** Penjualan dihitung dari transaksi sah di luar pembatalan dan permintaan pembatalan. Pembayaran menunjukkan nilai terverifikasi untuk transaksi yang dipilih. Periode penjualan mengikuti tanggal transaksi. Angka pembayaran ini tidak mengukur arus kas per tanggal bayar. Laporan produksi menyaring waktu pembuatan SPK. Frekuensi gagal QC mencakup pemeriksaan ulang. Hasil akhir SPK menghitung unit yang lolos tanpa menggandakan unit yang diperbaiki.

## Fitur pendukung dan dampaknya

| ID dan acuan | Kegunaan | Data, UI dan wewenang | Bukti di matriks |
|---|---|---|---|
| SUP-01 · AC-PJ-01-03/04 | Tujuan sekali pakai dan identitas pemesan tetap | Snapshot JSON pada penjualan. Admin mengisi, Gudang membaca alamat relevan. | O1–O3, O6, T3, W |
| SUP-02 · AC-PJ-04-04, AC-PJ-09-02 | Jelaskan pembayaran yang masih kurang | Persentase dibekukan di penjualan. Admin mencatat, Asisten memeriksa, Gudang mendapat alasan penahanan. | I2, T2–T4 |
| SUP-03 · AC-PJ-07-04, AC-PJ-08-03 | PDF dan bukti sesuai versi | Bukti harga dan revisi tersimpan privat. Admin mencatat, pengguna berizin membuka. Produksi mendapat acuan desain. | I3, I9, T4 |
| SUP-04 · AC-PJ-10-04/05 | Tahan penggantian acuan saat revisi ditinjau | Usulan nonaktif di revisi dan keputusan Kepala Produksi pada permintaan. | T4 |
| SUP-05 · AC-PD-03-03/04, AC-PD-06-02 | Draf SPK, tenaga kerja dan alasan pengecualian QC | Dua atribut tambahan di tahap. Kepala Produksi menerbitkan, Operator melihat tugas. | T1, T2 |
| SUP-06 · AC-PD-17-03, AC-PD-10-03 | Pisahkan sesi ulang dari hasil akhir | Rekap dari pemeriksaan per tahap dan hasil SPK. Staf QC menetapkan hasil, laporan untuk pengelola. | I4, P3, T2 |
| SUP-07 · AC-GD-06-02/04 | Kurangi pemesanan dan restock ganda | Tautan kebutuhan memakai dokumen terbuka. Keputusan tetap pada Kepala Gudang dan Kepala Produksi. | I11, T2 |
| SUP-08 · AC-NFR-UM-04-05 | Tolak kirim ulang dan penyuntingan usang | UUID unik formulir baru, versi isi draf diperiksa, tombol simpan dijaga. Hanya Admin boleh mengubah draf yang masih bebas pembayaran aktif. | O5, T3, W |
| SUP-09 · AC-PJ-14-01 | Jadwal pelanggan terpisah dari produksi | Tanggal diminta dan disepakati pada penjualan. Admin mengonfirmasi, Gudang melihat jadwal. | O2, T3 |
| SUP-10 · AC-PJ-05-04, AC-GD-04-01 | Pembatalan dan keputusan mudah ditelusuri | Alokasi serta pengeluaran terlihat bagi Kepala Gudang. Penjualan melihat keputusan terakhir dan riwayat. | S7, T3 |
| SUP-11 · AC-NFR-UM-03-05 | Latihan tanpa mengubah transaksi kerja | Launcher lokal, berkas DEMO dan seeder pada basis terpisah, peran sama seperti aplikasi. | B, W, T2, D |

## Temuan, perbaikan dan batas penerapan

| Area | Temuan dan status | Tindakan atau keputusan yang diperlukan |
|---|---|---|
| Harga | Perbedaan peran ditangani melalui `PricingService`. Usulan Asisten tidak mengaktifkan tarif. | Pimpinan memutus sendiri. Migrasi sudah terpasang. Selaraskan naskah kewenangan. |
| Custom dan nota | Bukti wajib per versi, berkas privat, riwayat dipertahankan, nota PDF memakai nomor penjualan, pembayaran terverifikasi dan sisa tagihan. | Tinjau dokumen historis yang belum memiliki bukti. Belum ada kebijakan nomor nota tersendiri atau angka minimum DP yang disahkan. |
| Produksi | Tes lama masih membaca tabel jadwal yang sudah dihapus. Tes sekarang memeriksa tanggal di SPK dan tahap, alokasi mesin dan benturan. | Jam bawaan 08.00–17.00 pada penjadwalan sederhana belum mewakili kalender shift dan hari libur. |
| Mutu | Pengujian mencakup 850 diajukan, 500 diperiksa dengan 475 lolos dan 25 gagal. Sisa 350 lolos sehingga 825 lolos. Setelah 25 diperbaiki dan lolos QC ulang, hasil akhir 850. | Kategori utama dihitung satu kali per unit gagal. Perlu aturan tambahan jika satu unit ingin dicatat dalam beberapa kategori sekaligus. |
| Gudang | Saldo fisik, alokasi, tersedia dan karantina dibedakan. Pengembalian mengacu penyerahan asal. Penerimaan 100 dapat diperiksa 60 lalu 40 tanpa menggandakan penerimaan. | Usulan perubahan pejabat yang memverifikasi pembayaran, menyetujui PR dan menyetujui penyesuaian stok masih terbuka. Ketiganya tetap pada Asisten Pimpinan. |
| Manajemen | Filter tanggal sebelumnya dapat melewatkan transaksi hari terakhir di SQLite. Penghitungan stok rendah juga perlu mencakup halaman berikutnya dan PO terbuka perlu memasukkan klaim. | Filter per tanggal dan penghitungan sudah diperbaiki serta diuji. Nilai mengikuti transaksi sah dan periode yang dipilih. |
| Aset katalog | `ProductImage` mengutamakan foto produk. Jika foto tidak ada, `components/ui/paperbag.blade.php` membuat ilustrasi sesuai warna dan proporsi. PDF memuat hingga enam produk per halaman. | Foto resmi masih perlu diunggah melalui master produk. Tautan ikon perisai pada PB-KRF-M dilepas setelah pencadangan lokal, berkas lama tetap ada. Ilustrasi tidak digunakan sebagai bukti desain atau inspeksi. |
| Dokumen rancangan | Matriks menghubungkan 23 entitas ke 83 tabel termasuk pendukung. Istilah dan proses dipetakan terhadap materi yang tersedia. | Minta persetujuan untuk ERD logis, F.6, bukti versi, pemisahan usulan harga, jadwal pada tahap, nota sebagai keluaran dan aktor internal di DFD. Acuan iterasi ini adalah dokumen PERT 11. Belum ada pengesahan normalisasi maupun revisi gambar sumber. |

## Arsip katalog dan pemesanan sebelum PERT 11

Pembaruan setelah `a92a05c` memakai struktur tabel yang ada. `OrderDemoSeeder` menambah 6 Ready Stock, 3 contoh Custom, 6 pelanggan dan 6 pesanan contoh. Basis lokal dan expo masing-masing mencapai 12 produk, 9 pelanggan dan 9 transaksi. Tiga pesanan baru berupa draf, tiga lainnya menunggu persetujuan. Tidak ada transaksi contoh yang otomatis menyetujui desain. Launcher menjalankan seeder ini saat membuat basis expo baru.

## Hasil verifikasi PERT 11

| Pemeriksaan | Hasil 16 Desember 2026 |
|---|---|
| PHPUnit | 52 tes lulus, 0 gagal, 725 pemeriksaan. SQLite di memori. Tidak menyimpan perubahan uji pada basis kerja. |
| Build dan gaya kode | Vite 8.4 berhasil. Peringatan opsional fontaine untuk fallback font. Pint dijalankan untuk perubahan PHP dan berkas baru. |
| Chrome headless | 8 login, 69 kombinasi peran dan halaman × 3 ukuran menghasilkan 207 pemeriksaan pada putaran akhir. HTTP 200, judul, lebar halaman, ID, tautan kosong dan galat JavaScript diperiksa. Lebar 1366, 820 serta 390 piksel pada Chromium desktop. Contoh visual yang ditinjau mencakup ringkasan alamat, QC dan formulir SPK. Pemeriksaan susulan di tiga halaman Penjualan pada tiga ukuran memeriksa batas tanggal dan saldo awal pembayaran. |
| Waktu navigasi lokal | Pada 68 halaman awal, 8 melampaui 3 detik tanpa OPcache, maksimum 6,812 detik. Dengan OPcache, 2 melampaui 3 detik, maksimum 7,597 detik. Uji khusus 11 navigasi SPK mendapat 0,446–0,719 detik. Pada dua putaran selanjutnya, maksimum 1,936 detik lalu 1,650 detik untuk 69 navigasi, tanpa halaman di atas 3 detik. Waktu diambil dari loadEventEnd, satu navigasi per halaman lalu layar diubah ukurannya. |
| Pencarian dan penyimpanan | Dua pencarian katalog pada putaran akhir memerlukan 290 dan 276 ms hingga respons HTML. Pada salinan terpisah, browser menyimpan Ready Stock dua item Rp324.500 dan Custom Rp2.200.000, lalu membuka ringkasan alamat. Pengukuran awal 2.484 dan 3.092 ms. Pemeriksaan terakhir dengan OPcache 1.114 dan 904 ms. Draf Ready Stock dibuka ulang berisi dua produk dan alamat, perubahan catatan tetap pada nomor yang sama. |
| Batas | Pengukuran berasal dari server demo sementara dan satu pengguna pada salinan data. Waktu dapat berubah pada port utama. Tidak mengukur beban bersamaan, koneksi jaringan nyata atau perangkat fisik. PDF diuji dengan respons dan struktur, tanpa perbandingan visual setiap halaman. Pengujian manusia, pembaca layar, retensi cadangan dan kesimpulan kinerja produksi masih terbuka. |

## Arsip hasil verifikasi lokal sebelum PERT 11

| Tahap dan perintah | Hasil aktual |
|---|---|
| `php -v`, `composer show --direct`, `php artisan route:list --except-vendor --no-interaction` | PHP 8.3.16, Laravel 13.44.1, Dompdf 3.1.2, PhpSpreadsheet 5.12.0. Ada 111 rute aplikasi pada versi akhir. |
| Tes pertama sebelum pengembangan lintas modul | 27 dari 28 lulus. Satu gagal karena mengakses `jadwal_produksi`. Acuan diperbarui sesuai skema aktif. |
| `git fetch origin main`, `git merge --ff-only origin/main` dan `php vendor/bin/phpunit --colors=never` | Versi `1221ed3` sebelum penataan expo lulus 38 tes dan 442 pemeriksaan. |
| `php artisan migrate:status --no-interaction` pada basis kerja | Satu migrasi usulan harga tertunda. Tidak menjalankan migrasi atau mengisi ulang data kerja pada tahap expo. |
| `php artisan migrate --seed --no-interaction` dengan DB SQLite expo baru yang terpisah | 11 migrasi dan data contoh berhasil. Pemeriksaan relasi tidak menemukan pelanggaran FK. |
| `vendor\bin\pint.bat --dirty --format agent`, `php -l` pada empat berkas PHP yang diubah dan `git diff --check` | Format diterapkan. Pemeriksaan sintaks dan perbedaan baris lulus. Kesalahan kompilasi Blade saat penataan telah diperbaiki dan halaman diuji ulang. |
| `npm.cmd run build` | Sukses. CSS 80,61 kB, JavaScript aplikasi 77,86 kB, modul grafik terpisah 206,42 kB. Peringatan opsional terkait optimasi font pengganti. Tidak menambah dependensi. |
| `php vendor/bin/phpunit --colors=never` setelah pembaruan pemesanan | **44 tes lulus, 504 pemeriksaan, 0 gagal** pada SQLite testing. Termasuk tes bahwa akun demo tidak ditawarkan saat lingkungan testing, stok di beberapa halaman, PO menunggu klaim, penjualan hari ini dan periode kosong. |
| `php vendor/bin/phpunit --colors=never tests/Feature/OrderEntryTest.php` | 4 tes, 42 pemeriksaan. Alamat baru, alamat yang diedit, kepemilikan, ambil sendiri, pembatalan simpan saat stok kurang, ekspor dan data contoh berulang. |
| Chrome pada port 8000 | 6 halaman × 3 ukuran. Semua 12 gambar muncul. Produk terpilih diteruskan dari katalog ke formulir yang tepat. Kedua halaman PDF contoh ditinjau. |
| Chrome lokal saat penataan expo awal melalui DevTools, layar 1366 × 768, 1440 × 900 dan 390 × 844 | Delapan akun demo berhasil masuk. 63 kombinasi peran dan halaman × 3 ukuran = 189 pemeriksaan. Tidak terdeteksi halaman gagal, judul utama hilang, halaman melebar, ID ganda, tautan kosong atau galat JavaScript dalam sampel. Interaksi terpilih meliputi rincian stok, grafik, tab Gudang, perhitungan penjualan, pratinjau Custom dan QC. |
| Nota, ekspor dan berkas privat | Tes memeriksa respons, awalan PDF dan hak akses. Excel dibaca ulang untuk 1 lembar penjualan, 3 produksi dan 3 gudang. Nomor transaksi, nilai penjualan dan pembayaran dibandingkan dengan hasil filter penjualan. |
| `.\Start-Expo.cmd` dan permintaan HTTP ke login | Saat server aktif, launcher mendeteksi port terpakai. Login mengembalikan HTTP 200. Pembuatan basis baru dan peluncuran PHP sudah dijalankan langsung dengan konfigurasi demo. |

**Lingkup uji.** Sampel Chrome mencakup halaman utama dan beberapa tindakan. Pengujian visual manual mencakup tampilan terpilih. Belum ada pemeriksaan visual setiap sel PDF, setiap skenario klik, uji beban koneksi serentak, uji MySQL atau penerapan server publik. Dua draf yang berebut stok diuji berurutan dalam tes transaksi. Untuk presentasi ulang, gunakan data contoh dan cek kembali periode laporan ketika bulan berganti.
