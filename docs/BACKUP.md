# Prosedur Backup & Restore - Klinik Pratama Sehati

Sistem ini menyimpan data medis. Backup **tidak** disediakan sebagai tombol di browser (berisiko bocor/diunduh pihak
yang tidak berwenang). Lakukan lewat server/phpMyAdmin oleh petugas yang berwenang.

## Siapa yang boleh
| Peran | Boleh backup/restore database |
|-------|-------------------------------|
| Pemilik klinik | Ya (penanggung jawab data) |
| Administrator senior yang ditunjuk pemilik | Ya |
| Admin pendaftaran, dokter, perawat, apoteker | Tidak |

Simpan hasil backup di tempat terpisah dari server (flashdisk terenkripsi / penyimpanan cloud privat). File backup
berisi data pasien: **jangan dikirim lewat chat/email biasa** dan jangan disimpan di folder web (`htdocs`).

## Jadwal yang disarankan
- Harian: backup otomatis/manual setiap akhir jam kerja, simpan 7 hari terakhir.
- Mingguan: simpan 4 minggu terakhir. Bulanan: simpan 12 bulan.
- Selalu backup **sebelum** mengimpor ulang `database/klinik_pratama_sehati.sql` (file itu menghapus & membuat ulang semua tabel) atau memperbarui kode.

## Backup lewat phpMyAdmin (XAMPP)
1. Buka `http://localhost/phpmyadmin`, pilih database `klinik_pratama_sehati`.
2. Tab **Export** -> metode **Custom** -> format **SQL**.
3. Centang *Add DROP TABLE / VIEW* dan *Add CREATE PROCEDURE*, pastikan semua tabel terpilih.
4. Klik **Export**, simpan sebagai `klinik_AAAA-BB-HH.sql`.

## Backup lewat command line
Windows (XAMPP):
```
C:\xampp\mysql\bin\mysqldump -u root -p --single-transaction --routines klinik_pratama_sehati > klinik_2026-10-11.sql
```
Linux:
```
mysqldump -u USER -p --single-transaction --routines klinik_pratama_sehati | gzip > klinik_$(date +%F).sql.gz
```
`--single-transaction` membuat backup konsisten tanpa mengunci tabel.

## Restore
1. Buat backup data saat ini terlebih dahulu (jangan menimpa tanpa cadangan).
2. phpMyAdmin: pilih database -> tab **Import** -> pilih file `.sql`.
   Command line: `mysql -u root -p klinik_pratama_sehati < klinik_2026-10-11.sql`
3. Login dan periksa: jumlah pasien, kunjungan terakhir, stok obat, dan tagihan Belum Lunas.

## Uji restore
Minimal sebulan sekali, pulihkan backup ke database percobaan (mis. `klinik_uji`) dan pastikan aplikasi dapat dibuka.
Backup yang belum pernah diuji pulih belum dapat dianggap aman.

## Catatan keamanan data
- Ganti password database (`config/database.php`) dari default; jangan memakai `root` tanpa password di server publik.
- Log aktivitas (`audit_log`) dan riwayat stok (`stok_log`) ikut tercakup dalam backup; jangan dihapus.
- Data medis (RME, pengkajian, resep, rawat inap) tidak dihapus permanen oleh aplikasi; hanya backup yang menjaga dari
  kerusakan disk atau kesalahan operasional.
