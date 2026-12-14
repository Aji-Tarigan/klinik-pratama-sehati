# Perbaikan Sistem Pembayaran - Klinik Pratama Sehati

Prasyarat: struktur Natural Primary Key (`docs/MIGRASI_NATURAL_PK.md`) sudah diterapkan.

## 1. Aturan pembayaran yang berlaku

| # | Ketentuan | Implementasi |
|---|---|---|
| 1 | Penjamin BPJS = Rp0 | Pada tagihan pendaftaran berpenjamin BPJS, harga & subtotal **semua** baris (pelayanan, tindakan, obat, kamar, biaya lainnya) dijadikan Rp0, jumlah/qty tetap tercatat; total otomatis Rp0. Biaya lainnya ditolak. Konfirmasi pembayaran otomatis mencatat metode `BPJS`, jumlah Rp0 (input kasir diabaikan). Penjamin Umum dan Asuransi tetap membayar. |
| 2 | Dokter yang menangani | Form Pendaftaran: dropdown **Dokter yang Menangani** (menggantikan kotak info "Dokter Tersedia"). Daftar dokter mengikuti pelayanan yang dipilih; wajib dipilih bila ada lebih dari satu dokter, otomatis terpilih bila hanya satu; dokter di luar pelayanan ditolak server. Disimpan di `pendaftaran.kode_dokter`. Antrean dokter, notifikasi, dan pemeriksaan hanya untuk dokter terpilih. Invoice, struk, halaman kelola pembayaran, slip antrean, dan daftar pendaftaran menampilkan **hanya dokter terpilih** (baris layanan pada invoice diberi nama dokter itu). Data lama tanpa pilihan dokter tetap memakai aturan lama. |
| 3 | Harga obat | Kolom `obat.harga_satuan` (per satuan stok). Tampil di Data Obat (daftar, detail, form tambah/edit) dan daftar obat apoteker. Wajib diisi (boleh 0). |
| 4 | Biaya kamar | Kolom `kamar.harga_per_hari` di Data Kamar. Biaya rawat inap = harga per hari x lama menginap (tanggal masuk s.d. tanggal keluar; masih dirawat memakai hari ini; minimal 1 hari). Tidak ada input biaya kamar manual. |
| 5 | Biaya lainnya | Tetap diinput manual (satu-satunya input biaya di halaman Kelola Pembayaran). |
| 6 | Total | Dihitung otomatis di server = jumlah seluruh baris `detil_tagihan` (tarif pelayanan + tindakan + obat + kamar + biaya lainnya). |

Catatan perilaku:
- Harga obat **tidak lagi diinput manual** di halaman pembayaran (sebelumnya master obat tidak punya harga); sumber harga kini hanya master, sehingga tidak ada dua sumber harga.
- Tagihan **Belum Lunas** mengikuti master terbaru: dibuka di halaman Kelola, setelah resep diserahkan/dibatalkan, dan setelah harga obat/kamar diubah di master. Tagihan **Lunas** terkunci dan tidak berubah.
- Tagihan lama yang sudah Lunas (termasuk yang berpenjamin BPJS sebelum aturan ini) tidak diubah.

## 2. Perubahan database (3 kolom, tanpa tabel baru)

| Tabel | Kolom | Keterangan |
|---|---|---|
| obat | `harga_satuan DECIMAL(12,2) NOT NULL DEFAULT 0` | setelah `satuan` |
| kamar | `harga_per_hari DECIMAL(12,2) NOT NULL DEFAULT 0` | setelah `kapasitas` |
| pendaftaran | `kode_dokter VARCHAR(20) NULL` + FK `fk_pendaftaran_kode_dokter` -> `dokter.kode_karyawan` + indeks | NULL untuk data lama |

Tidak ada kolom duplikat: `pendaftaran.kode_dokter` = dokter yang dipilih saat daftar; `rekam_medis.kode_dokter` = dokter pemeriksa (nilainya sama karena pemeriksaan hanya boleh oleh dokter terpilih). Harga tagihan tetap disimpan di `detil_tagihan` sebagai catatan transaksi.

**Instalasi baru:** impor `database/klinik_pratama_sehati.sql` (berisi kolom baru dan harga contoh: obat Rp4.000-25.000, kamar Rp120.000-250.000; ubah sesuai tarif klinik).

**Database lama:**
```bash
mysqldump -uroot --routines --default-character-set=utf8mb4 klinik_pratama_sehati > backup_sebelum_pembayaran.sql   # WAJIB
mysql -uroot klinik_pratama_sehati < database/migrasi_pembayaran.sql
```
Skrip mengisi harga obat/kamar dari harga terakhir (>0) yang pernah ditagihkan, mengisi `pendaftaran.kode_dokter` dari dokter pemeriksa, menjaga jumlah baris dan nominal tagihan lama, menolak jalan dua kali, dan menolak bila migrasi Natural PK belum diterapkan. Setelah migrasi, periksa Data Obat dan Data Kamar yang harganya masih Rp0.

## 3. Berkas yang diubah
- `backend/controllers/admin/kamar/edit.php`
- `backend/controllers/admin/kamar/tambah.php`
- `backend/controllers/admin/obat/edit.php`
- `backend/controllers/admin/obat/tambah.php`
- `backend/controllers/admin/pembayaran/detail.php`
- `backend/controllers/admin/pembayaran/edit.php`
- `backend/controllers/admin/pembayaran/struk.php`
- `backend/controllers/admin/pendaftaran/antrean_cetak.php`
- `backend/controllers/admin/pendaftaran/index.php`
- `backend/controllers/admin/pendaftaran/tambah.php`
- `backend/controllers/dokter/antrean/index.php`
- `backend/controllers/dokter/dashboard/index.php`
- `backend/controllers/dokter/pemeriksaan/mulai.php`
- `backend/controllers/perawat/dashboard/index.php`
- `backend/controllers/perawat/pengkajian/form.php`
- `backend/controllers/perawat/pengkajian/index.php`
- `backend/models/kamar.php`
- `backend/models/tagihan.php`
- `backend/services/tagihan.php`
- `frontend/components/form_obat.php`
- `frontend/views/admin/kamar/edit.php`
- `frontend/views/admin/kamar/index.php`
- `frontend/views/admin/kamar/tambah.php`
- `frontend/views/admin/obat/detail.php`
- `frontend/views/admin/obat/index.php`
- `frontend/views/admin/pembayaran/detail.php`
- `frontend/views/admin/pembayaran/edit.php`
- `frontend/views/admin/pembayaran/struk.php`
- `frontend/views/admin/pendaftaran/tambah.php`
- `frontend/views/apoteker/obat/index.php`

Berkas lain: `database/klinik_pratama_sehati.sql`, `database/migrasi_pembayaran.sql` (baru), `tests/e2e_test.py`, `tests/cek_erd.py`, `docs/PERBAIKAN_PEMBAYARAN.md` (baru).

## 4. Pengujian

| Pengujian | Hasil |
|---|---|
| Sintaks PHP, kesesuaian ERD (22 tabel, termasuk 3 kolom baru) | OK, 0 ketidaksesuaian |
| `tests/e2e_test.py` (alur lengkap; 26 pemeriksaan baru) | 106 lulus, 0 gagal (sebelumnya 80) |
| Crawl semua halaman semua role, database baru | 171 halaman, 0 masalah |
| Crawl pada database lama hasil kedua migrasi | 171 halaman, 0 masalah |
| Galat/peringatan PHP di log | 0 |
| Struktur hasil migrasi vs instalasi baru (318 baris metadata) | Identik |

Pemeriksaan baru mencakup: harga obat tersimpan & tampil di master, harga wajib; harga kamar di master; dokter di luar pelayanan ditolak, dokter wajib dipilih bila lebih dari satu; hanya dokter terpilih tampil di invoice; harga obat otomatis dari master (tanpa input manual); biaya lainnya manual masuk total; kamar 3 hari x Rp200.000 = Rp600.000; perubahan harga kamar di master memperbarui tagihan Belum Lunas; total pasien umum = pelayanan + obat + kamar + biaya lainnya; BPJS: semua baris Rp0, qty tetap, biaya lainnya ditolak, konfirmasi Lunas dengan Rp0/metode BPJS, struk dan invoice menyatakan BPJS.

## 5. Catatan / keterbatasan
- Diuji di MariaDB 10.11 + PHP 8.3, belum di XAMPP Anda.
- Pelayanan di klinik ini satu per pendaftaran; "dokter per layanan" diterapkan pada pelayanan yang dipilih saat pendaftaran dan ditampilkan juga pada baris tindakan (dokter yang sama).
- Laporan pembayaran lama tetap membaca `total_tagihan`; tagihan BPJS baru akan tampil Rp0 di laporan.
- Dokumen Word di luar repositori (kamus data, ERD) perlu menambahkan 3 kolom di atas.
