-- =====================================================================
-- MIGRASI PERBAIKAN PEMBAYARAN - Klinik Pratama Sehati
-- Prasyarat: struktur Natural Primary Key sudah diterapkan (database/migrasi_natural_pk.sql).
--
-- Perubahan (hanya 3 kolom, tidak ada tabel baru):
--   obat.harga_satuan          harga jual per satuan stok obat (master obat)
--   kamar.harga_per_hari       harga kamar per hari (master kamar)
--   pendaftaran.kode_dokter    dokter yang dipilih menangani pelayanan saat pendaftaran (FK ke dokter.kode_karyawan);
--                              NULL untuk data lama yang belum memilih dokter
--
-- Data lama dijaga:
--   * obat.harga_satuan diisi dari harga terakhir (>0) yang pernah ditagihkan pada detil_tagihan; bila belum ada = 0
--   * kamar.harga_per_hari diisi dari harga kamar terakhir (>0) pada detil_tagihan; bila belum ada = 0
--   * pendaftaran.kode_dokter diisi dari dokter pemeriksa (rekam_medis.kode_dokter) bila pemeriksaan sudah dimulai
--   * tagihan berstatus Lunas tidak disentuh (rincian & total tetap seperti saat dibayar)
--
-- SEBELUM MENJALANKAN (WAJIB):
--   mysqldump -uroot --routines --default-character-set=utf8mb4 klinik_pratama_sehati > backup_sebelum_pembayaran.sql
-- Jalankan:  mysql -uroot klinik_pratama_sehati < database/migrasi_pembayaran.sql
-- Skrip hanya boleh dijalankan SEKALI (pemeriksaan awal menolak bila sudah diterapkan). Kompatibel MariaDB 10.4+ dan MySQL 8.
-- =====================================================================
SET NAMES utf8mb4;

DROP PROCEDURE IF EXISTS _mig_bayar_cek_awal;
DELIMITER $$
CREATE PROCEDURE _mig_bayar_cek_awal()
BEGIN
  DECLARE n INT DEFAULT 0;
  SELECT COUNT(*) INTO n FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'pasien' AND column_name = 'no_rm';
  IF n = 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Struktur Natural PK belum diterapkan: jalankan database/migrasi_natural_pk.sql lebih dulu. Tidak ada yang diubah.'; END IF;
  SELECT COUNT(*) INTO n FROM information_schema.columns
   WHERE table_schema = DATABASE() AND ((table_name = 'obat' AND column_name = 'harga_satuan')
      OR (table_name = 'kamar' AND column_name = 'harga_per_hari') OR (table_name = 'pendaftaran' AND column_name = 'kode_dokter'));
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Migrasi pembayaran sudah pernah dijalankan. Tidak ada yang diubah.'; END IF;
END$$
DELIMITER ;
CALL _mig_bayar_cek_awal();
DROP PROCEDURE _mig_bayar_cek_awal;

DROP TABLE IF EXISTS _mig_bayar_jumlah;
CREATE TABLE _mig_bayar_jumlah (tabel VARCHAR(30) NOT NULL PRIMARY KEY, jumlah BIGINT NOT NULL, total DECIMAL(16,2) NOT NULL DEFAULT 0) ENGINE=InnoDB;
INSERT INTO _mig_bayar_jumlah (tabel, jumlah, total)
SELECT 'obat', COUNT(*), 0 FROM obat UNION ALL SELECT 'kamar', COUNT(*), 0 FROM kamar
UNION ALL SELECT 'pendaftaran', COUNT(*), 0 FROM pendaftaran
UNION ALL SELECT 'tagihan_lunas', COUNT(*), COALESCE(SUM(total_tagihan), 0) FROM tagihan WHERE status_tagihan = 'Lunas'
UNION ALL SELECT 'detil_tagihan', COUNT(*), COALESCE(SUM(subtotal), 0) FROM detil_tagihan;

-- 1) kolom baru (posisi sama dengan struktur instalasi baru)
ALTER TABLE obat  ADD COLUMN harga_satuan   DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER satuan;
ALTER TABLE kamar ADD COLUMN harga_per_hari DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER kapasitas;
ALTER TABLE pendaftaran
  ADD COLUMN kode_dokter VARCHAR(20) NULL AFTER id_pelayanan,
  ADD KEY idx_pendaftaran_kode_dokter (kode_dokter),
  ADD CONSTRAINT fk_pendaftaran_kode_dokter FOREIGN KEY (kode_dokter) REFERENCES dokter (kode_karyawan);

-- 2) isi dari data yang sudah ada
UPDATE obat o
   SET o.harga_satuan = COALESCE((SELECT d.harga_satuan FROM detil_tagihan d
                                   WHERE d.kode_obat = o.kode_obat AND d.harga_satuan > 0
                                   ORDER BY d.id_detail_tagihan DESC LIMIT 1), 0);
UPDATE kamar k
   SET k.harga_per_hari = COALESCE((SELECT d.harga_satuan FROM detil_tagihan d
                                     WHERE d.keterangan = 'Rawat inap' AND d.deskripsi LIKE CONCAT('Kamar ', k.nomor_kamar, ' %') AND d.harga_satuan > 0
                                     ORDER BY d.id_detail_tagihan DESC LIMIT 1), 0);
UPDATE pendaftaran pd JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran
   SET pd.kode_dokter = rm.kode_dokter;

-- 3) validasi akhir: jumlah baris & nominal tagihan lama tidak berubah
DROP PROCEDURE IF EXISTS _mig_bayar_cek_akhir;
DELIMITER $$
CREATE PROCEDURE _mig_bayar_cek_akhir()
BEGIN
  DECLARE n INT DEFAULT 0;
  SELECT COUNT(*) INTO n FROM _mig_bayar_jumlah j WHERE
       (j.tabel = 'obat'          AND j.jumlah <> (SELECT COUNT(*) FROM obat))
    OR (j.tabel = 'kamar'         AND j.jumlah <> (SELECT COUNT(*) FROM kamar))
    OR (j.tabel = 'pendaftaran'   AND j.jumlah <> (SELECT COUNT(*) FROM pendaftaran))
    OR (j.tabel = 'tagihan_lunas' AND (j.jumlah <> (SELECT COUNT(*) FROM tagihan WHERE status_tagihan = 'Lunas')
                                    OR j.total  <> (SELECT COALESCE(SUM(total_tagihan), 0) FROM tagihan WHERE status_tagihan = 'Lunas')))
    OR (j.tabel = 'detil_tagihan' AND (j.jumlah <> (SELECT COUNT(*) FROM detil_tagihan) OR j.total <> (SELECT COALESCE(SUM(subtotal), 0) FROM detil_tagihan)));
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi akhir GAGAL: jumlah baris/nominal berubah. Pulihkan dari cadangan.'; END IF;
  SELECT COUNT(*) INTO n FROM pendaftaran pd JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran WHERE pd.kode_dokter IS NULL OR pd.kode_dokter <> rm.kode_dokter;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi akhir GAGAL: dokter pada pendaftaran tidak sama dengan dokter pemeriksa.'; END IF;
END$$
DELIMITER ;
CALL _mig_bayar_cek_akhir();
DROP PROCEDURE _mig_bayar_cek_akhir;
DROP TABLE _mig_bayar_jumlah;

SELECT 'MIGRASI PEMBAYARAN SELESAI - validasi akhir lulus' AS hasil;
