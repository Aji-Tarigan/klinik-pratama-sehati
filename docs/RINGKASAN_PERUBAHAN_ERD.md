# Ringkasan Perubahan (tahap penyesuaian ERD)

> Dokumen ini menjelaskan perubahan database/ERD. Perubahan struktur folder (refactoring) ada di `REFACTORING_REPORT.md`; beberapa nama lokasi di bawah (mis. `backend/core`, `services/`) sudah berubah mengikuti laporan itu.

## Database
- Struktur kini **identik dengan ERD** (diverifikasi otomatis oleh `tests/cek_erd.py`): nama tabel, atribut, PK, UQ, FK. 22 tabel (19 dari ERD + `login_logs`, `audit_log`, `notifikasi`).
- **`users` digabung ke `karyawan`** (username, password_hash, status_aktif). `dokter` dipisah dari karyawan (`kategori_dokter`), `dokter_pelayanan` memakai `id_terapi`.
- **`observasi_rawat_inap`** menggabungkan tujuh tabel rawat inap (tanda vital, asupan, perkembangan, evaluasi, instruksi, jadwal obat, laporan) dengan kolom pembeda `jenis_observasi`. Kolom inti sesuai ERD; kolom tambahan hanya yang masih dipakai fitur (saturasi, asupan, perkembangan, evaluasi/keputusan, instruksi obat, jadwal, status, relasi induk, tindak lanjut). Data tidak hilang: setiap jenis catatan lama kini satu baris dengan jenis yang sesuai.
- `tindakan_rm` (tindakan dokter) tidak dimasukkan ke observasi rawat inap karena itu tindakan rawat jalan/tagihan; dalam ERD tempatnya `rekam_medis.tindakan` + `detil_tagihan` (`id_layanan_tambahan`). Fungsinya tetap berjalan.
- `sequence_counter` dihapus (No RM & antrean = MAX+1 + UNIQUE + retry). `login_logs`, `audit_log`, `notifikasi` dipertahankan (FK ke `karyawan`).
- Tabel lain yang tergantikan ERD: `stok_log`→`mutasi_obat`, `resep_detail`→`detail_resep`, `pembayaran` lama→`tagihan`+`detil_tagihan`+`pembayaran`, `sublayanan`→`layanan_tambahan`, `rawat_inap.kamar` teks→`kamar`.
- Satu file SQL (`database/klinik_pratama_sehati.sql`) menggantikan SQL dasar + 8 migrasi. Berisi CREATE DATABASE, semua tabel, constraint, index, seed.

## Backend / frontend
- 103 halaman dipecah mekanis: logika → `backend/controllers/...`, HTML → `frontend/views/...`; URL tidak berubah (rute tipis di lokasi lama). Library → `backend/core` & `backend/services`; layout/komponen → `frontend/layouts|components`; aset → `frontend/assets`.
- Query SQL yang sebelumnya tertanam di view dipindah ke controller; `frontend/` bebas SQL.
- Layanan baru: `services/tagihan.php` (billing & pembayaran), `services/obat_helper.php`; `farmasi.php` dan `rawat_inap_klinis.php` ditulis ulang untuk tabel baru.

## Perubahan perilaku/tampilan yang dipaksa ERD (desain, warna, layout, aset tidak diubah)
| Area | Perubahan | Alasan |
|------|-----------|--------|
| Pendaftaran | Pilihan dokter & sublayanan diganti info "Dokter Tersedia" dan pilihan **Jenis Penjamin**; "keluhan awal" dihapus | `pendaftaran` tak punya id_dokter/keluhan; punya `jenis_penjamin` |
| Pengkajian | Berat/tinggi/kondisi umum diganti jenis anamnesis, GCS E/V/M, skala nyeri + isian anamnesis, telaah, obat dikonsumsi, pemeriksaan fisik/penunjang | atribut `pengkajian` ERD |
| Pemeriksaan dokter | Tambah riwayat alergi, diagnosis banding, rencana terapi; resep + dosis & durasi | atribut `rekam_medis`, `detail_resep` |
| Pasien/Karyawan | Hilang: tempat lahir, kontak darurat, NIK/alamat/JK karyawan | tidak ada di ERD |
| Obat | Hilang: harga, status, konversi satuan dasar; tambah bentuk | ERD `obat` |
| Pelayanan | Hilang: kode, lokasi, status (toggle diganti hapus-bila-belum-dipakai); tambah kategori, keterangan | ERD `pelayanan` |
| Kamar | Nomor/nama ruangan/kapasitas menggantikan kelas, tarif, status | ERD `kamar` |
| Pembayaran | Harga satuan obat & kamar diisi admin di Kelola Pembayaran | ERD tak menyimpan harga di master |
| Pengguna | Memilih karyawan yang sudah ada | akun menyatu di `karyawan` |

## Pengujian
`cek_erd.py` (0 ketidaksesuaian), `e2e_test.py` (75/75 lulus: rawat jalan, farmasi, kasir, rawat inap, kapasitas kamar, akun, log), `crawl_test.py` (164 halaman dibuka tiap role, 0 error).
