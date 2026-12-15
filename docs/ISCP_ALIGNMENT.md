# ISCP CV Paperbag Abadi · Panduan expo dan kesesuaian rancangan

15 Desember 2026 · Laravel 13.44.1 · PHP 8.3.16 · SQLite · Blade, Alpine, Tailwind 4, Vite 8.4

## Membuka demo lokal

Buka [Masuk Pegawai](http://127.0.0.1:8185/login). Pilih **Pilih akun demo lokal**, pilih peran dan tekan **Masuk ke Sistem**. Gunakan menu akun untuk keluar sebelum beralih peran. Pada komputer ini aplikasi telah disiapkan dengan aset hasil build. Internet tidak dibutuhkan untuk memuat tampilan yang sudah dibangun.

Setelah komputer dinyalakan kembali, buka terminal Laragon di direktori proyek dan jalankan `.\Start-Expo.cmd`. Biarkan terminal terbuka. Gunakan Ctrl+C untuk menghentikan server yang dijalankan lewat terminal itu. Server hanya mendengarkan komputer ini. Launcher membutuhkan PHP di PATH, dependensi, konfigurasi Laravel lokal tanpa cache konfigurasi, dan hasil `npm.cmd run build`. Ia memakai database `storage/framework/testing/iscp-expo.sqlite` dan cookie sesi khusus. Jika berkas demo belum ada, launcher membuatnya dan menjalankan migrasi serta seeder satu kali. Perubahan demo tetap tersimpan saat server dimulai ulang. Jangan masukkan bukti milik pelanggan sungguhan saat presentasi. File unggahan aplikasi tetap memakai penyimpanan lokal proyek.

**Alur demo sekitar lima menit**

1. **Pimpinan** membuka Perlu perhatian, memilih bahan di bawah minimum dan menelusuri stok. Kembali ke ringkasan dan jelaskan perbedaan penjualan sah dengan pembayaran terverifikasi.
2. **Admin Penjualan** membuka Katalog paperbag. Coba centang beberapa produk lalu unduh PDF. Gunakan **Pesan** untuk Ready Stock atau **Buat custom** untuk memulai dari spesifikasi contoh. Pilih pelanggan, ketik alamat kirim atau gunakan alamat tersimpan. Tunjukkan juga Ambil sendiri. Pada Custom, tambahkan opsi cetak dan lihat harga berubah sebelum menyimpan penawaran. Buka transaksi Ready Stock yang sudah sah untuk memperlihatkan nota PDF.
3. **Kepala Produksi** membuka SPK restock, tab tahap, jadwal mesin, kebutuhan bahan, lalu serah terima ke Gudang. **Operator** membuka pekerjaan yang ditugaskan dan sisa bahan yang dapat dikembalikan.
4. **Staf QC** membuka pengajuan pertama. Pada contoh awal 250 pcs, isikan 200 lolos untuk melihat 50 gagal. Kategori harus menjelaskan semua unit gagal bila disimpan. Jangan tekan simpan jika ingin mengulang contoh yang sama.
5. **Petugas Gudang** meninjau penyiapan dan penerimaan pemasok. **Kepala Gudang** membuka persediaan, rincian dan kartu stok. **Asisten** memeriksa PR atau mencatat usulan harga. **Pimpinan** melihat usulan tersebut, kemudian membuka laporan dan unduhan.

## Ruang lingkup dan riwayat

Basis kode awal `eade02a`, pengembangan lintas modul `5e006d8`, lalu sinkronisasi fast-forward ke `1221ed3`. Commit terakhir menambah formulir serah terima dan pengembalian bahan di SPK, akses dari tugas Operator dan tesnya. Perbaikan expo dilakukan di atas versi tersebut. Daftar berikut membedakan fitur kumulatif dari penataan expo.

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

**Basis kerja** berisi 82 tabel dengan migrasi harga tertunda. **Basis expo** memiliki 83 tabel, 196 relasi FK yang dideklarasikan dan 0 pelanggaran pada pemeriksaan SQLite. Migrasi aditif `database/migrations/2026_12_15_161043_create_usulan_harga_table.php` menyimpan rincian, pencatat, pemutus, waktu, status dan referensi tarif. Tarif historis tidak dialihkan ke pejabat lain. Tabel ini diperlukan agar pencatatan dan keputusan bisa terjadi pada waktu berbeda. Pembaruan UI expo tidak menambah migrasi lagi. Di basis kerja tanpa tabel tersebut, halaman harga bisa dibaca dan belum menerima pencatatan baru. Terapkan `php artisan migrate --no-interaction` pada basis kerja hanya dalam jadwal penerapan yang disetujui setelah meninjau migrasi tertunda dan cadangan.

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

<details>
<summary>Kolom aktual per tabel bisnis dan tujuan foreign key</summary>

Daftar berasal dari skema SQLite demo. Panah menunjukkan tabel tujuan FK yang dideklarasikan. Relasi polimorfik memakai pasangan jenis dan ID dokumen. Kolom waktu umum dan autentikasi sensitif dikecualikan.

| Tabel | Kolom dan relasi |
|---|---|
| `users` | `id`, `divisi_id` → divisi, `role_id` → roles, `kode_pegawai`, `name`, `email`, `phone`, `is_active`, `last_login_at` |
| `roles` | `id`, `kode`, `nama`, `dashboard_route`, `deskripsi`, `urutan`, `is_active` |
| `divisi` | `id`, `kode`, `nama`, `deskripsi`, `is_active` |
| `pelanggan` | `id`, `kode_pelanggan`, `nama`, `tipe_pelanggan`, `no_telepon`, `whatsapp`, `email`, `catatan`, `is_active`, `created_by` → users |
| `alamat_pelanggan` | `id`, `pelanggan_id` → pelanggan, `label_alamat`, `nama_penerima`, `no_telepon`, `alamat_lengkap`, `kota`, `kode_pos`, `is_default` |
| `produk` | `id`, `kode_produk`, `nama`, `jenis_produk`, `satuan_id` → satuan, `ukuran_teks`, `panjang_cm`, `lebar_cm`, `tinggi_cm`, `bahan_utama`, `gramatur`, `warna_default`, `jenis_tali_default`, `finishing_default`, `foto_path`, `stok_minimum`, `deskripsi`, `is_active`, `created_by` → users |
| `satuan` | `id`, `kode`, `nama`, `is_desimal`, `is_active` |
| `harga_produk` | `id`, `produk_id` → produk, `min_qty`, `max_qty`, `harga_satuan`, `berlaku_mulai`, `berlaku_sampai`, `is_active`, `catatan`, `ditetapkan_oleh` → users |
| `harga_dasar_custom` | `id`, `kode_aturan`, `nama_aturan`, `produk_id` → produk, `bahan_baku_id` → bahan_baku, `min_qty`, `max_qty`, `harga_dasar_per_pcs`, `berlaku_mulai`, `berlaku_sampai`, `is_active`, `catatan`, `ditetapkan_oleh` → users |
| `opsi_custom` | `id`, `kategori`, `kode_opsi`, `nama_opsi`, `deskripsi`, `is_active` |
| `tarif_custom` | `id`, `opsi_custom_id` → opsi_custom, `tipe_tarif`, `min_qty`, `max_qty`, `nominal`, `berlaku_mulai`, `berlaku_sampai`, `is_active`, `catatan`, `ditetapkan_oleh` → users |
| `usulan_harga` | `id`, `jenis`, `rincian`, `dicatat_oleh` → users, `status`, `diputuskan_oleh` → users, `diputuskan_at`, `harga_produk_id` → harga_produk, `harga_dasar_custom_id` → harga_dasar_custom, `tarif_custom_id` → tarif_custom |
| `penjualan` | `id`, `nomor_penjualan`, `pelanggan_id` → pelanggan, `alamat_pelanggan_id` → alamat_pelanggan, `jenis_penjualan`, `sumber_pelayanan`, `metode_penyerahan`, `tanggal_transaksi`, `jadwal_pengiriman`, `status`, `subtotal`, `biaya_tambahan`, `diskon`, `total_harga`, `catatan`, `dibuat_oleh` → users, `disahkan_oleh` → users, `disahkan_at` |
| `pengiriman` | `id`, `nomor_pengiriman`, `penjualan_id` → penjualan, `pengeluaran_barang_id` → pengeluaran_barang, `metode_penyerahan`, `pihak_pengirim`, `nomor_resi`, `tanggal_kirim`, `status`, `tanggal_diterima`, `nama_penerima`, `bukti_penerimaan_path`, `catatan`, `dicatat_oleh` → users |
| `pembatalan_penjualan` | `id`, `nomor_pembatalan`, `penjualan_id` → penjualan, `alasan`, `perlu_konfirmasi_gudang`, `status`, `diajukan_oleh` → users, `dikonfirmasi_oleh` → users, `dikonfirmasi_at`, `catatan_konfirmasi` |
| `detail_penjualan` | `id`, `penjualan_id` → penjualan, `produk_id` → produk, `harga_produk_id` → harga_produk, `harga_dasar_custom_id` → harga_dasar_custom, `nama_item_snapshot`, `ukuran_snapshot`, `bahan_snapshot`, `jumlah_pcs`, `harga_satuan_snapshot`, `subtotal`, `status_pemenuhan` |
| `revisi_custom` | `id`, `detail_penjualan_id` → detail_penjualan, `versi`, `jenis_produk`, `panjang_cm`, `lebar_cm`, `tinggi_cm`, `satuan_id` → satuan, `bahan_baku_id` → bahan_baku, `spesifikasi_bahan`, `warna`, `cetakan`, `tali`, `finishing`, `jumlah_pcs`, `target_selesai`, `catatan_khusus`, `harga_dasar_per_pcs`, `total_biaya_opsi`, `harga_kalkulasi_total`, `harga_kesepakatan_total`, `memengaruhi_produksi`, `status`, `is_aktif`, `dibuat_oleh` → users |
| `desain_custom` | `id`, `revisi_custom_id` → revisi_custom, `versi_desain`, `file_path`, `nama_file_asli`, `catatan_desain`, `status_desain`, `diunggah_oleh` → users |
| `detail_biaya_custom` | `id`, `revisi_custom_id` → revisi_custom, `opsi_custom_id` → opsi_custom, `tarif_custom_id` → tarif_custom, `kategori_snapshot`, `nama_opsi_snapshot`, `tipe_tarif_snapshot`, `nominal_snapshot`, `jumlah_pengali`, `subtotal` |
| `penawaran_harga` | `id`, `nomor_penawaran`, `penjualan_id` → penjualan, `revisi_custom_id` → revisi_custom, `tanggal_penawaran`, `berlaku_sampai`, `total_penawaran`, `status`, `catatan`, `dibuat_oleh` → users |
| `persetujuan_pelanggan` | `id`, `penjualan_id` → penjualan, `revisi_custom_id` → revisi_custom, `desain_custom_id` → desain_custom, `penawaran_harga_id` → penawaran_harga, `kanal_persetujuan`, `disetujui_pada`, `bukti_path`, `catatan`, `dicatat_oleh` → users |
| `pembayaran` | `id`, `nomor_pembayaran`, `penjualan_id` → penjualan, `tanggal_bayar`, `nominal`, `metode_pembayaran`, `jenis_pembayaran`, `bukti_path`, `status_verifikasi`, `catatan`, `dicatat_oleh` → users, `diverifikasi_oleh` → users, `diverifikasi_at` |
| `permintaan_produksi` | `id`, `nomor_permintaan`, `detail_penjualan_id` → detail_penjualan, `revisi_custom_id` → revisi_custom, `jumlah_target`, `target_selesai`, `status`, `catatan_penjualan`, `catatan_validasi`, `diajukan_oleh` → users, `divalidasi_oleh` → users, `divalidasi_at` |
| `spk_produksi` | `id`, `nomor_spk`, `jenis_spk`, `permintaan_produksi_id` → permintaan_produksi, `produk_id` → produk, `nama_produk_snapshot`, `spesifikasi_snapshot`, `jumlah_target`, `jumlah_selesai_baik`, `jumlah_rusak_permanen`, `prioritas`, `tanggal_target_selesai`, `instruksi_kerja`, `status`, `diterbitkan_oleh` → users, `diterbitkan_at`, `ditutup_oleh` → users, `ditutup_at`, `catatan_penutupan`, `rencana_mulai`, `rencana_selesai`, `aktual_mulai`, `aktual_selesai`, `jadwal_status`, `catatan_jadwal`, `dijadwalkan_oleh` → users |
| `bom_produksi` | `id`, `spk_produksi_id` → spk_produksi, `versi`, `is_aktif`, `catatan`, `ditetapkan_oleh` → users, `ditetapkan_at` |
| `detail_bom` | `id`, `bom_produksi_id` → bom_produksi, `bahan_baku_id` → bahan_baku, `satuan_id` → satuan, `kebutuhan_per_unit`, `jumlah_target_unit`, `toleransi_persen`, `kebutuhan_total`, `catatan` |
| `permintaan_bahan` | `id`, `nomor_permintaan`, `spk_produksi_id` → spk_produksi, `bom_produksi_id` → bom_produksi, `tanggal_dibutuhkan`, `status`, `catatan`, `diajukan_oleh` → users, `diajukan_at` |
| `detail_permintaan_bahan` | `id`, `permintaan_bahan_id` → permintaan_bahan, `detail_bom_id` → detail_bom, `bahan_baku_id` → bahan_baku, `satuan_id` → satuan, `qty_diminta`, `qty_diserahkan`, `status` |
| `spk_tahap` | `id`, `spk_produksi_id` → spk_produksi, `tahap_produksi_id` → tahap_produksi, `urutan`, `nama_tahap_snapshot`, `titik_qc_kode`, `standar_qc_snapshot`, `wajib_qc`, `target_qty`, `qty_lolos_qc`, `status`, `jadwal_mulai`, `jadwal_selesai`, `urutan_antrean`, `jadwal_status` |
| `batch_produksi` | `id`, `kode_batch`, `spk_produksi_id` → spk_produksi, `spk_tahap_id` → spk_tahap, `operator_id` → users, `qty_batch`, `status`, `keterangan` |
| `penugasan_operator` | `id`, `spk_tahap_id` → spk_tahap, `operator_id` → users, `catatan_tugas`, `status`, `ditugaskan_oleh` → users, `ditugaskan_at` |
| `progres_produksi` | `id`, `spk_tahap_id` → spk_tahap, `batch_produksi_id` → batch_produksi, `operator_id` → users, `waktu_mulai`, `waktu_selesai`, `qty_dikerjakan`, `qty_selesai`, `hambatan`, `catatan` |
| `alokasi_mesin` | `id`, `mesin_id` → mesin, `mulai`, `selesai`, `status`, `catatan`, `spk_tahap_id` → spk_tahap |
| `pengajuan_qc` | `id`, `nomor_pengajuan_qc`, `spk_produksi_id` → spk_produksi, `spk_tahap_id` → spk_tahap, `batch_produksi_id` → batch_produksi, `rework_id` → rework, `jenis_pengajuan`, `qty_diajukan`, `waktu_pengajuan`, `catatan`, `status`, `diajukan_oleh` → users |
| `pemeriksaan_qc` | `id`, `nomor_pemeriksaan_qc`, `pengajuan_qc_id` → pengajuan_qc, `staf_qc_id` → users, `waktu_mulai`, `waktu_selesai`, `qty_diperiksa`, `qty_lolos`, `qty_gagal`, `hasil`, `catatan`, `lampiran_foto_path` |
| `detail_cacat_qc` | `id`, `pemeriksaan_qc_id` → pemeriksaan_qc, `kategori_cacat_id` → kategori_cacat, `qty_cacat`, `dugaan_penyebab`, `tindakan_disarankan`, `catatan` |
| `rusak_permanen` | `id`, `nomor_rusak`, `pemeriksaan_qc_id` → pemeriksaan_qc, `rework_id` → rework, `kategori_cacat_id` → kategori_cacat, `qty_rusak`, `alasan`, `bukti_foto_path`, `status`, `diajukan_oleh` → users, `diputuskan_oleh` → users, `diputuskan_at`, `catatan_keputusan` |
| `rework` | `id`, `nomor_rework`, `pemeriksaan_qc_id` → pemeriksaan_qc, `spk_tahap_id` → spk_tahap, `batch_produksi_id` → batch_produksi, `qty_gagal_awal`, `qty_diperbaiki`, `instruksi_perbaikan`, `tindakan_perbaikan`, `ditugaskan_ke` → users, `waktu_mulai`, `waktu_selesai`, `status`, `catatan` |
| `bahan_baku` | `id`, `kode_bahan`, `nama`, `kategori`, `satuan_id` → satuan, `lokasi_default_id` → lokasi_penyimpanan, `stok_minimum`, `lead_time_hari`, `spesifikasi`, `is_active` |
| `supplier` | `id`, `kode_supplier`, `nama`, `alamat`, `kota`, `kontak_person`, `no_telepon`, `email`, `catatan`, `is_active` |
| `supplier_bahan` | `id`, `supplier_id` → supplier, `bahan_baku_id` → bahan_baku, `harga_estimasi`, `lead_time_hari`, `min_order_qty`, `is_utama` |
| `item_persediaan` | `id`, `kode_item`, `jenis_item`, `bahan_baku_id` → bahan_baku, `produk_id` → produk, `detail_penjualan_id` → detail_penjualan, `satuan_id` → satuan |
| `persediaan` | `id`, `item_persediaan_id` → item_persediaan, `lokasi_penyimpanan_id` → lokasi_penyimpanan, `stok_fisik`, `stok_layak`, `stok_teralokasi`, `stok_karantina` |
| `lokasi_penyimpanan` | `id`, `kode_lokasi`, `nama`, `zona`, `keterangan`, `is_active` |
| `alokasi_stok` | `id`, `penjualan_id` → penjualan, `detail_penjualan_id` → detail_penjualan, `persediaan_id` → persediaan, `qty_dialokasikan`, `qty_dikeluarkan`, `status`, `dialokasikan_oleh` → users, `dialokasikan_at` |
| `penyerahan_bahan` | `id`, `nomor_penyerahan`, `permintaan_bahan_id` → permintaan_bahan, `tanggal_penyerahan`, `status`, `diterima_oleh_nama`, `catatan`, `diserahkan_oleh` → users, `dikonfirmasi_at` |
| `pengembalian_bahan` | `id`, `nomor_pengembalian`, `spk_produksi_id` → spk_produksi, `penyerahan_bahan_id` → penyerahan_bahan, `status`, `catatan_pengajuan`, `catatan_gudang`, `diajukan_oleh` → users, `dikonfirmasi_oleh` → users, `dikonfirmasi_at` |
| `serah_terima_produksi` | `id`, `nomor_serah_terima`, `spk_produksi_id` → spk_produksi, `tanggal_pengajuan`, `status`, `catatan_produksi`, `catatan_gudang`, `diajukan_oleh` → users, `diterima_oleh` → users, `diterima_at` |
| `penyiapan_barang` | `id`, `nomor_penyiapan`, `penjualan_id` → penjualan, `status`, `petugas_id` → users, `picking_selesai_at`, `packing_selesai_at`, `catatan_kemasan` |
| `pengeluaran_barang` | `id`, `nomor_pengeluaran`, `nomor_surat_jalan`, `penyiapan_barang_id` → penyiapan_barang, `penjualan_id` → penjualan, `tanggal_keluar`, `pihak_penerima_gudang`, `supir_atau_kurir`, `status`, `catatan`, `dikonfirmasi_oleh` → users, `dikonfirmasi_at` |
| `penerimaan_supplier` | `id`, `nomor_penerimaan`, `purchase_order_id` → purchase_order, `klaim_supplier_id` → klaim_supplier, `jenis_penerimaan`, `tanggal_terima`, `nomor_surat_jalan_supplier`, `status`, `catatan`, `diterima_oleh` → users |
| `stock_opname` | `id`, `nomor_opname`, `tanggal_opname`, `lokasi_penyimpanan_id` → lokasi_penyimpanan, `status`, `catatan`, `dibuat_oleh` → users, `disetujui_oleh` → users, `disetujui_at`, `catatan_persetujuan` |
| `retur_supplier` | `id`, `nomor_retur`, `klaim_supplier_id` → klaim_supplier, `persediaan_id` → persediaan, `qty_retur`, `tanggal_retur`, `status`, `catatan`, `dikonfirmasi_oleh` → users, `dikonfirmasi_at` |
| `klaim_supplier` | `id`, `nomor_klaim`, `penerimaan_supplier_id` → penerimaan_supplier, `detail_penerimaan_supplier_id` → detail_penerimaan_supplier, `purchase_order_id` → purchase_order, `supplier_id` → supplier, `bahan_baku_id` → bahan_baku, `qty_gagal`, `alasan_klaim`, `bukti_path`, `tindak_lanjut`, `status`, `dibuat_oleh` → users |
| `penggantian_supplier` | `id`, `klaim_supplier_id` → klaim_supplier, `penerimaan_supplier_id` → penerimaan_supplier, `qty_pengganti_lolos`, `qty_pengganti_gagal`, `catatan` |
| `detail_penyerahan_bahan` | `id`, `penyerahan_bahan_id` → penyerahan_bahan, `detail_permintaan_bahan_id` → detail_permintaan_bahan, `persediaan_id` → persediaan, `qty_diserahkan` |
| `detail_pengembalian_bahan` | `id`, `pengembalian_bahan_id` → pengembalian_bahan, `detail_penyerahan_bahan_id` → detail_penyerahan_bahan, `bahan_baku_id` → bahan_baku, `lokasi_penyimpanan_id` → lokasi_penyimpanan, `qty_diajukan`, `qty_diterima_aktual`, `qty_layak`, `qty_rusak`, `kondisi` |
| `detail_serah_terima_produksi` | `id`, `serah_terima_produksi_id` → serah_terima_produksi, `hasil_produksi_id` → hasil_produksi, `lokasi_penyimpanan_id` → lokasi_penyimpanan, `qty_diajukan`, `qty_diterima`, `qty_selisih` |
| `detail_penyiapan` | `id`, `penyiapan_barang_id` → penyiapan_barang, `detail_penjualan_id` → detail_penjualan, `alokasi_stok_id` → alokasi_stok, `persediaan_id` → persediaan, `qty_diperlukan`, `qty_diambil`, `qty_dikemas`, `checklist_picking`, `checklist_packing`, `kondisi_kemasan`, `catatan` |
| `detail_pengeluaran` | `id`, `pengeluaran_barang_id` → pengeluaran_barang, `detail_penyiapan_id` → detail_penyiapan, `alokasi_stok_id` → alokasi_stok, `persediaan_id` → persediaan, `qty_keluar` |
| `detail_penerimaan_supplier` | `id`, `penerimaan_supplier_id` → penerimaan_supplier, `detail_po_id` → detail_po, `bahan_baku_id` → bahan_baku, `lokasi_penyimpanan_id` → lokasi_penyimpanan, `qty_datang`, `qty_diperiksa`, `qty_lolos`, `qty_gagal`, `kondisi`, `catatan_qc` |
| `detail_stock_opname` | `id`, `stock_opname_id` → stock_opname, `persediaan_id` → persediaan, `stok_sistem`, `stok_fisik`, `selisih`, `alasan` |
| `mutasi_stok` | `id`, `persediaan_id` → persediaan, `item_persediaan_id` → item_persediaan, `lokasi_penyimpanan_id` → lokasi_penyimpanan, `jenis_mutasi`, `kuantitas`, `saldo_fisik_sebelum`, `saldo_fisik_sesudah`, `saldo_layak_sebelum`, `saldo_layak_sesudah`, `saldo_karantina_sebelum`, `saldo_karantina_sesudah`, `dokumen_sumber_type`, `dokumen_sumber_id`, `nomor_dokumen_sumber`, `keterangan`, `dilakukan_oleh` → users |
| `purchase_requisition` | `id`, `nomor_pr`, `tanggal_pr`, `tanggal_dibutuhkan`, `alasan`, `status`, `dibuat_oleh` → users, `disetujui_oleh` → users, `disetujui_at`, `catatan_keputusan` |
| `detail_pr` | `id`, `purchase_requisition_id` → purchase_requisition, `bahan_baku_id` → bahan_baku, `satuan_id` → satuan, `stok_saat_pengajuan`, `kebutuhan_produksi`, `qty_diminta`, `qty_disetujui`, `catatan` |
| `purchase_order` | `id`, `nomor_po`, `purchase_requisition_id` → purchase_requisition, `supplier_id` → supplier, `tanggal_po`, `eta`, `status`, `total_nilai`, `catatan`, `dibuat_oleh` → users |
| `detail_po` | `id`, `purchase_order_id` → purchase_order, `detail_pr_id` → detail_pr, `bahan_baku_id` → bahan_baku, `satuan_id` → satuan, `qty_dipesan`, `qty_diterima_lolos`, `harga_satuan`, `subtotal` |
| `hasil_produksi` | `id`, `spk_produksi_id` → spk_produksi, `batch_produksi_id` → batch_produksi, `pemeriksaan_qc_id` → pemeriksaan_qc, `qty_hasil_baik`, `qty_sudah_diserahkan`, `status` |
| `tahap_produksi` | `id`, `kode_tahap`, `nama`, `urutan_default`, `titik_qc_kode`, `standar_qc_default`, `wajib_default`, `membutuhkan_cetak`, `is_active` |
| `mesin` | `id`, `kode_mesin`, `nama`, `jenis`, `tahap_produksi_id` → tahap_produksi, `kapasitas_per_jam`, `status`, `catatan` |
| `kategori_cacat` | `id`, `kode_cacat`, `nama`, `tingkat_keparahan`, `deskripsi`, `is_active` |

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
| Pengiriman `alamat_pengiriman`, `nama_penerima`, `telepon_penerima`, `alamat_pelanggan_id` | `alamat_pelanggan` dan `penjualan.alamat_pelanggan_id` | Wajib alamat untuk kirim. Pilihan tersimpan dibatasi pelanggan. Perubahan disimpan terpisah dari riwayat. Pada Ambil sendiri data pengiriman diabaikan. | Admin Penjualan, pesanan baru |
| Produk `produk_id`, jumlah `jumlah_pcs`, tanggal `tanggal_transaksi`, tindakan `aksi` | `produk`, `penjualan`, `detail_penjualan`, `alokasi_stok` | Wajib, produk Ready Stock aktif dan unik per pesanan, jumlah ≥ 1. Harga disalin server. | Admin Penjualan, `draf` tanpa alokasi atau `sahkan` bila stok cukup |
| Jenis `jenis_produk`, ukuran `panjang_cm`, `lebar_cm`, `tinggi_cm`, bahan `spesifikasi_bahan`, jumlah `jumlah_pcs`, opsi `opsi_ids` | `revisi_custom` dan `detail_biaya_custom` | Wajib kecuali opsi. Dimensi ≥ 1 cm, jumlah ≥ 1. Kesepakatan `harga_kesepakatan_total` opsional. | Admin Penjualan, Custom sebelum pengesahan. Revisi menyimpan versi baru |
| Desain `desain_file`, tenggat `target_selesai` | `desain_custom` pada revisi dan `revisi_custom.target_selesai` | Desain boleh menyusul draf, wajib sebelum pengesahan. PDF, PNG, JPEG atau WebP hingga 10 MB. Tanggal revisi wajib mulai hari ini. | Admin Penjualan, versi aktif |
| Bukti `bukti_file`, `kanal_persetujuan`, `disetujui_pada`, `desain_custom_id`, `penawaran_harga_id` | `persetujuan_pelanggan`, `desain_custom`, `penawaran_harga` | Wajib. PDF atau gambar hingga 4 MB, waktu tidak di masa depan, desain dan penawaran satu versi. Kanal WhatsApp, tatap muka, dokumen, email atau lainnya. | Admin Penjualan setelah persetujuan pelanggan. Versi yang diganti perlu bukti baru |
| Pembayaran `tanggal_bayar`, `nominal`, `jenis_pembayaran`, `metode_pembayaran`, `bukti_file` dan `status_verifikasi` | `pembayaran` → penjualan terkait | Tanggal, nominal ≥ 1 maks. dua desimal, jenis dan metode wajib. Bukti opsional hingga 4 MB. Verifikasi `tervalidasi` atau `ditolak`. | Admin Penjualan mencatat DP, termin atau pelunasan. Asisten memeriksa pembayaran menunggu |
| Pembatalan `alasan`, pengiriman `tanggal_kirim`, penerima `nama_penerima`, `tanggal_diterima` | `pembatalan_penjualan` dan `pengiriman` | Alasan minimal 5 karakter bila membatalkan. Tanggal kirim wajib saat mengirim, nama dan tanggal terima saat konfirmasi. | Admin Penjualan sesuai status, pembatalan setelah keluar diblokir |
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

## Temuan, perbaikan dan batas penerapan

| Area | Temuan dan status | Tindakan atau keputusan yang diperlukan |
|---|---|---|
| Harga | Perbedaan peran ditangani melalui `PricingService`. Usulan Asisten tidak mengaktifkan tarif. | Pimpinan memutus sendiri. Tinjau migrasi sebelum menerapkan ke basis kerja. |
| Custom dan nota | Bukti wajib per versi, berkas privat, riwayat dipertahankan, nota PDF memakai nomor penjualan, pembayaran terverifikasi dan sisa tagihan. | Tinjau dokumen historis yang belum memiliki bukti. Belum ada kebijakan nomor nota tersendiri atau angka minimum DP yang disahkan. |
| Produksi | Tes lama masih membaca tabel jadwal yang sudah dihapus. Tes sekarang memeriksa tanggal di SPK dan tahap, alokasi mesin dan benturan. | Jam bawaan 08.00–17.00 pada penjadwalan sederhana belum mewakili kalender shift dan hari libur. |
| Mutu | Pengujian mencakup 850 diajukan, 500 diperiksa dengan 475 lolos dan 25 gagal. Sisa 350 lolos sehingga 825 lolos. Setelah 25 diperbaiki dan lolos QC ulang, hasil akhir 850. | Kategori utama dihitung satu kali per unit gagal. Perlu aturan tambahan jika satu unit ingin dicatat dalam beberapa kategori sekaligus. |
| Gudang | Saldo fisik, alokasi, tersedia dan karantina dibedakan. Pengembalian mengacu penyerahan asal. Penerimaan 100 dapat diperiksa 60 lalu 40 tanpa menggandakan penerimaan. | Usulan perubahan pejabat yang memverifikasi pembayaran, menyetujui PR dan menyetujui penyesuaian stok masih terbuka. Ketiganya tetap pada Asisten Pimpinan. |
| Manajemen | Filter tanggal sebelumnya dapat melewatkan transaksi hari terakhir di SQLite. Penghitungan stok rendah juga perlu mencakup halaman berikutnya dan PO terbuka perlu memasukkan klaim. | Filter per tanggal dan penghitungan sudah diperbaiki serta diuji. Pada data awal demo Desember, penjualan sah Rp1.175.000 dan pembayaran terverifikasi Rp675.000. Nilai akan berubah mengikuti transaksi dan periode. |
| Aset katalog | `ProductImage` mengutamakan foto produk. Jika foto tidak ada, `components/ui/paperbag.blade.php` membuat ilustrasi sesuai warna dan proporsi. PDF memuat hingga enam produk per halaman. | Foto resmi masih perlu diunggah melalui master produk. Tautan ikon perisai pada PB-KRF-M dilepas setelah pencadangan lokal, berkas lama tetap ada. Ilustrasi tidak digunakan sebagai bukti desain atau inspeksi. |
| Dokumen rancangan | Matriks menghubungkan 23 entitas ke 83 tabel termasuk pendukung. Istilah dan proses dipetakan terhadap materi yang tersedia. | Minta persetujuan untuk ERD logis, F.6, bukti versi, pemisahan usulan harga, jadwal pada tahap, nota sebagai keluaran dan aktor internal di DFD. Naskah `iscp paperbag abadi pert-10 new.docx` belum bisa dibandingkan per pasal. Belum ada pengesahan normalisasi maupun revisi gambar sumber. |

## Katalog dan pemesanan

Pembaruan setelah `a92a05c` memakai struktur tabel yang ada. `OrderDemoSeeder` menambah 6 Ready Stock, 3 contoh Custom, 6 pelanggan dan 6 pesanan contoh. Basis lokal dan expo masing-masing mencapai 12 produk, 9 pelanggan dan 9 transaksi. Tiga pesanan baru berupa draf, tiga lainnya menunggu persetujuan. Tidak ada transaksi contoh yang otomatis menyetujui desain. Launcher menjalankan seeder ini saat membuat basis expo baru.

## Hasil verifikasi lokal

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
