# Migrasi Natural Primary Key - Klinik Pratama Sehati

Dokumen ini merangkum perubahan struktur database dari Primary Key ID otomatis ke Natural Primary Key pada lima tabel,
beserta penyesuaian kode aplikasi dan hasil pengujian.

## 1. Primary Key sebelum dan sesudah

| Tabel | PK lama | PK baru | Keterangan |
|---|---|---|---|
| pasien | `id_pasien` | `no_rm` | UNIQUE `uq_pasien_no_rm` dihapus (sudah dijamin PK) |
| karyawan | `id_karyawan` | `kode_karyawan` | UNIQUE `uq_karyawan_kode` dihapus; `uq_karyawan_username` tetap |
| dokter | `id_dokter` | `kode_karyawan` | PK sekaligus FK ke `karyawan.kode_karyawan`; kolom `id_dokter` dan `id_karyawan` dihapus |
| obat | `id_obat` | `kode_obat` | UNIQUE `uq_obat_kode` dihapus |
| kamar | `id_kamar` | `nomor_kamar` | UNIQUE `uq_kamar_nomor` dihapus; nomor kamar tidak dapat diubah lagi di form Edit Kamar |

Tabel lain (pendaftaran, rekam_medis, pengkajian, pelayanan, dokter_pelayanan, resep, detail_resep, mutasi_obat, rawat_inap,
observasi_rawat_inap, tagihan, detil_tagihan, pembayaran, layanan_tambahan, login_logs, audit_log, notifikasi) tetap memakai ID otomatis.
Jumlah tabel tetap 22; tidak ada tabel baru.

## 2. Foreign Key yang berubah (kolom lama -> kolom baru)

| Tabel anak | Kolom lama | Kolom baru | Mengacu ke | ON DELETE |
|---|---|---|---|---|
| dokter | id_karyawan | kode_karyawan (PK) | karyawan.kode_karyawan | - |
| dokter_pelayanan | id_dokter | kode_dokter | dokter.kode_karyawan | CASCADE (tetap seperti semula) |
| pendaftaran | id_pasien | no_rm | pasien.no_rm | - |
| pendaftaran | id_admin | kode_admin | karyawan.kode_karyawan | - |
| rekam_medis | id_dokter | kode_dokter | dokter.kode_karyawan | - |
| pengkajian | id_karyawan | kode_karyawan | karyawan.kode_karyawan | - |
| rawat_inap | id_kamar | nomor_kamar | kamar.nomor_kamar | - |
| rawat_inap | id_karyawan | kode_karyawan | karyawan.kode_karyawan | - |
| observasi_rawat_inap | id_karyawan | kode_karyawan | karyawan.kode_karyawan | - |
| observasi_rawat_inap | id_obat | kode_obat (NULL) | obat.kode_obat | - |
| observasi_rawat_inap | id_karyawan_tindak | kode_karyawan_tindak (NULL) | karyawan.kode_karyawan | - |
| resep | id_dokter | kode_dokter | dokter.kode_karyawan | - |
| detail_resep | id_obat | kode_obat | obat.kode_obat | - |
| mutasi_obat | id_obat | kode_obat | obat.kode_obat | - |
| mutasi_obat | id_apoteker | kode_apoteker | karyawan.kode_karyawan | - |
| tagihan | id_karyawan | kode_karyawan | karyawan.kode_karyawan | - |
| detil_tagihan | id_obat | kode_obat (NULL) | obat.kode_obat | - |
| pembayaran | id_admin | kode_admin | karyawan.kode_karyawan | - |
| login_logs | id_karyawan | kode_karyawan (NULL) | karyawan.kode_karyawan | SET NULL (tetap) |
| audit_log | id_karyawan | kode_karyawan (NULL) | karyawan.kode_karyawan | SET NULL (tetap) |
| notifikasi | id_karyawan | kode_karyawan | karyawan.kode_karyawan | CASCADE (tetap) |

Perilaku ON DELETE disalin dari FK lama; tidak ada CASCADE baru.

## 3. Kolom ID yang dihapus

`pasien.id_pasien`, `karyawan.id_karyawan`, `dokter.id_dokter`, `dokter.id_karyawan`, `obat.id_obat`, `kamar.id_kamar`,
serta seluruh kolom FK lama pada tabel anak (lihat tabel 2, kolom "Kolom lama").

## 4. Temuan analisis dan keputusan

1. **`audit_log.entitas_id` berfungsi ganda** (menyimpan ID entitas apa pun). Tipe diubah dari INT ke VARCHAR(30) dan nilai lama
   untuk entitas `pasien`, `karyawan`, `obat`, `kamar` dipetakan ke kodenya. ID dari entitas yang sudah dihapus (tidak punya pasangan)
   dibiarkan sebagai catatan historis. Fungsi `auditLog()` disesuaikan agar menyimpan kode, bukan membuangnya.
2. **`rawat_inap` tidak memiliki kolom dokter**; yang ada hanya `id_karyawan` (petugas admin yang menempatkan pasien). Kolom itu
   menjadi `kode_karyawan`. Dokter penanggung jawab diturunkan dari `rekam_medis.kode_dokter`. Tidak ada kolom dokter yang ditambahkan.
3. **Nama tabel sebenarnya `detil_tagihan`** (bukan `detail_tagihan`). Nama tabel tidak diubah.
4. **Penamaan FK menuju dokter**: karena PK dokter bernama `kode_karyawan`, FK di tabel anak diberi nama `kode_dokter`
   (agar tidak tertukar dengan FK ke karyawan). FK peran lain: `kode_admin`, `kode_apoteker`, `kode_karyawan_tindak`.
5. **Kode wajib berpola** huruf/angka/titik/minus/garis bawah, maksimal 20 karakter (kode dipakai di URL). Pola ini divalidasi aplikasi
   (`bersihKode()`), form tambah kamar, dan pemeriksaan awal migrasi.
6. Urutan "terbaru dulu" yang sebelumnya memakai ID otomatis kini memakai urutan kode (`LENGTH(kode), kode`) agar tetap benar
   setelah lewat 999 (mis. RM1000 setelah RM999).

## 5. Cara menjalankan

**Instalasi baru:** impor `database/klinik_pratama_sehati.sql` (struktur akhir + data awal).

**Database lama yang sudah berisi data:**
```bash
mysqldump -uroot --routines --default-character-set=utf8mb4 klinik_pratama_sehati > backup_sebelum_migrasi.sql   # WAJIB
mysql -uroot klinik_pratama_sehati < database/migrasi_natural_pk.sql
```
Skrip bekerja dalam 6 fase (pemeriksaan awal, kolom kode pengganti, FK baru, lepas FK lama + hapus ID lama pada tabel anak,
PK baru pada tabel induk, validasi akhir). Pemeriksaan awal menghentikan migrasi sebelum ada perubahan bila ada kode NULL/kosong/
duplikat/berspasi, relasi yatim, atau migrasi sudah pernah dijalankan. Validasi akhir memastikan jumlah baris 22 tabel sama
dengan sebelum migrasi dan tidak ada kolom ID lama tersisa.

Catatan: perintah ALTER TABLE MySQL/MariaDB otomatis commit, sehingga seluruh skrip tidak bisa dibungkus satu transaksi.
Jalan kembali bila terjadi masalah adalah memulihkan `backup_sebelum_migrasi.sql`.

## 6. Berkas PHP yang diubah (100 berkas)

- `backend/controllers/admin/dashboard/index.php`
- `backend/controllers/admin/kamar/edit.php`
- `backend/controllers/admin/kamar/tambah.php`
- `backend/controllers/admin/karyawan/edit.php`
- `backend/controllers/admin/karyawan/index.php`
- `backend/controllers/admin/karyawan/tambah.php`
- `backend/controllers/admin/karyawan/toggle_status.php`
- `backend/controllers/admin/laporan/pembayaran.php`
- `backend/controllers/admin/obat/detail.php`
- `backend/controllers/admin/obat/edit.php`
- `backend/controllers/admin/obat/hapus.php`
- `backend/controllers/admin/obat/index.php`
- `backend/controllers/admin/obat/tambah.php`
- `backend/controllers/admin/pasien/detail.php`
- `backend/controllers/admin/pasien/edit.php`
- `backend/controllers/admin/pasien/index.php`
- `backend/controllers/admin/pasien/tambah.php`
- `backend/controllers/admin/pembayaran/detail.php`
- `backend/controllers/admin/pembayaran/edit.php`
- `backend/controllers/admin/pembayaran/index.php`
- `backend/controllers/admin/pembayaran/struk.php`
- `backend/controllers/admin/pemeriksaan/detail.php`
- `backend/controllers/admin/pemeriksaan/index.php`
- `backend/controllers/admin/pendaftaran/antrean_cetak.php`
- `backend/controllers/admin/pendaftaran/index.php`
- `backend/controllers/admin/pendaftaran/tambah.php`
- `backend/controllers/admin/pengguna/edit.php`
- `backend/controllers/admin/pengguna/index.php`
- `backend/controllers/admin/pengguna/tambah.php`
- `backend/controllers/admin/pengguna/toggle_status.php`
- `backend/controllers/admin/rawat_inap/index.php`
- `backend/controllers/admin/rawat_inap/keluar.php`
- `backend/controllers/admin/rawat_inap/tambah.php`
- `backend/controllers/admin/resep/detail.php`
- `backend/controllers/admin/resep/index.php`
- `backend/controllers/apoteker/dashboard/index.php`
- `backend/controllers/apoteker/obat/index.php`
- `backend/controllers/apoteker/resep/aksi.php`
- `backend/controllers/apoteker/resep/detail.php`
- `backend/controllers/apoteker/resep/index.php`
- `backend/controllers/auth/proses_login.php`
- `backend/controllers/dokter/antrean/index.php`
- `backend/controllers/dokter/dashboard/index.php`
- `backend/controllers/dokter/pasien/index.php`
- `backend/controllers/dokter/pemeriksaan/form.php`
- `backend/controllers/dokter/pemeriksaan/mulai.php`
- `backend/controllers/dokter/pemeriksaan/resep_pengganti.php`
- `backend/controllers/dokter/rawat_inap/detail.php`
- `backend/controllers/dokter/rawat_inap/index.php`
- `backend/controllers/laporan/pasien.php`
- `backend/controllers/laporan/pemeriksaan.php`
- `backend/controllers/laporan/rawat_inap.php`
- `backend/controllers/laporan/resep.php`
- `backend/controllers/laporan_pelayanan.php`
- `backend/controllers/laporan_penggunaan_obat.php`
- `backend/controllers/login_logs/index.php`
- `backend/controllers/notifikasi.php`
- `backend/controllers/pasien_detail.php`
- `backend/controllers/pemilik/dashboard/index.php`
- `backend/controllers/pemilik/laporan/pembayaran.php`
- `backend/controllers/pemilik/monitoring/obat.php`
- `backend/controllers/pemilik/monitoring/pasien.php`
- `backend/controllers/pemilik/monitoring/pembayaran.php`
- `backend/controllers/pemilik/monitoring/pemeriksaan.php`
- `backend/controllers/pemilik/monitoring/rawat_inap.php`
- `backend/controllers/perawat/dashboard/index.php`
- `backend/controllers/perawat/pengkajian/form.php`
- `backend/controllers/perawat/pengkajian/index.php`
- `backend/controllers/perawat/rawat_inap/pantau.php`
- `backend/controllers/profile.php`
- `backend/controllers/stok_log.php`
- `backend/helpers/laporan.php`
- `backend/helpers/security.php`
- `backend/helpers/validasi.php`
- `backend/middleware/auth.php`
- `backend/models/audit_log.php`
- `backend/models/dokter.php`
- `backend/models/kamar.php`
- `backend/models/karyawan.php`
- `backend/models/mutasi_obat.php`
- `backend/models/notifikasi.php`
- `backend/models/observasi_rawat_inap.php`
- `backend/models/pasien.php`
- `backend/models/rekam_medis.php`
- `backend/models/resep.php`
- `backend/models/tagihan.php`
- `backend/services/farmasi.php`
- `backend/services/notifikasi.php`
- `backend/services/rawat_inap_klinis.php`
- `backend/services/tagihan.php`
- `frontend/components/laporan_filter.php`
- `frontend/views/admin/kamar/edit.php`
- `frontend/views/admin/kamar/index.php`
- `frontend/views/admin/pendaftaran/index.php`
- `frontend/views/admin/pendaftaran/tambah.php`
- `frontend/views/admin/rawat_inap/tambah.php`
- `frontend/views/apoteker/obat/index.php`
- `frontend/views/dokter/pasien/index.php`
- `frontend/views/dokter/pemeriksaan/form.php`
- `frontend/views/stok_log.php`

Berkas non-PHP: `database/klinik_pratama_sehati.sql` (struktur baru), `database/migrasi_natural_pk.sql` (baru),
`tests/e2e_test.py`, `tests/cek_erd.py`, `docs/MIGRASI_NATURAL_PK.md` (baru).

## 7. Hasil pengujian

| Pengujian | Hasil |
|---|---|
| Sintaks PHP seluruh berkas | OK |
| Kesesuaian struktur dengan ERD + natural PK (`tests/cek_erd.py`, 22 tabel; tidak ada kolom ID lama; tidak ada UNIQUE ganda pada PK) | 0 ketidaksesuaian |
| Alur lengkap `tests/e2e_test.py` (login 5 role, pasien, pendaftaran, pengkajian, pemeriksaan + RME, resep, farmasi/stok/mutasi, rawat inap + observasi, tagihan + pembayaran, laporan, audit, notifikasi) | 80 lulus, 0 gagal (sebelum perubahan juga 80/0) |
| Crawl seluruh halaman semua role (`tests/crawl_test.py`) pada database baru | 170 halaman, 0 masalah |
| Crawl pada database HASIL MIGRASI dari data lama | 171 halaman, 0 masalah |
| Galat/peringatan PHP di log server | 0 |
| Migrasi data lama (snapshot berisi data uji) | Berhasil; sidik jari 16 relasi (pendaftaran-pasien, rekam medis-dokter, resep, detail resep-obat, mutasi, rawat inap, observasi, tagihan, detil tagihan, pembayaran, pengkajian, dokter_pelayanan, notifikasi, login_logs, audit aktor, audit entitas) identik sebelum dan sesudah |
| Struktur hasil migrasi vs instalasi baru (kolom, urutan, tipe, indeks, FK, aturan hapus; 313 baris metadata) | Identik |
| Skrip migrasi dijalankan dua kali | Ditolak dengan pesan jelas |
| Migrasi pada data bermasalah (nomor kamar berspasi) | Ditolak sebelum ada perubahan |

## 8. Masalah / catatan yang masih ada

- Pengujian dilakukan pada MariaDB 10.11 + PHP 8.3 (lingkungan uji). Belum dijalankan pada XAMPP Anda; jalankan `tests/run_all.sh`
  atau uji manual setelah migrasi.
- Dua baris audit_log berentitas `obat` bernilai ID angka `7` pada snapshot uji berasal dari obat yang sudah dihapus; dibiarkan.
- Parameter URL/form tetap bernama lama (`pasien_id`, `obat_id`, `kamar_id`, `dokter_id`, `karyawan_id`) tetapi kini berisi kode.
  Nama tidak diubah agar perubahan tetap minimal.
- Dokumen di luar repositori (SRS, ARSITEKTUR, API, Database, PENGUJIAN & DEPLOYMENT dalam Word) belum diperbarui; isi ERD/kamus
  data di dalamnya perlu disesuaikan dengan tabel 1-3 di atas.
- `login_logs`, `audit_log`, dan `notifikasi` masih memakai FK ke karyawan dengan aturan hapus lama (SET NULL / CASCADE); dipertahankan
  karena bukan bagian perubahan ini, tetapi sebaiknya ditinjau (karyawan sebaiknya dinonaktifkan, bukan dihapus).
