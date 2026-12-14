-- =====================================================================
-- MIGRASI NATURAL PRIMARY KEY - Klinik Pratama Sehati
-- Database : klinik_pratama_sehati (struktur 22 tabel versi lama, PK berupa ID otomatis)
--
-- Primary Key baru:
--   pasien   : id_pasien    -> no_rm
--   karyawan : id_karyawan  -> kode_karyawan
--   dokter   : id_dokter    -> kode_karyawan (sekaligus FK ke karyawan.kode_karyawan)
--   obat     : id_obat      -> kode_obat
--   kamar    : id_kamar     -> nomor_kamar
--
-- SEBELUM MENJALANKAN (WAJIB) - cadangkan database:
--   mysqldump -uroot --routines --default-character-set=utf8mb4 klinik_pratama_sehati > backup_sebelum_migrasi.sql
--
-- Cara menjalankan (tutup aplikasi / pastikan tidak ada pengguna yang sedang login):
--   mysql -uroot klinik_pratama_sehati < database/migrasi_natural_pk.sql
--   (phpMyAdmin: pilih database klinik_pratama_sehati > Import. Jangan centang "abaikan galat".)
--
-- Urutan kerja (data lama TIDAK dihapus; kolom ID lama dihapus paling akhir):
--   FASE 0  pemeriksaan awal (berhenti dengan pesan galat bila ada data bermasalah; belum ada yang diubah)
--   FASE 1  tambah kolom kode pengganti pada tabel anak, isi dari ID lama, validasi tidak ada yang kosong
--   FASE 2  buat Foreign Key baru (menguji seluruh relasi baru terhadap data nyata)
--   FASE 3  lepas Foreign Key lama + hapus kolom ID lama pada tabel anak
--   FASE 4  ganti Primary Key tabel induk ke kode alami, hapus kolom ID lama + UNIQUE yang kini berlebihan
--   FASE 5  validasi akhir (jumlah baris tiap tabel sama dengan sebelum migrasi, relasi utuh)
--
-- Catatan teknis: perintah DDL MySQL/MariaDB (ALTER TABLE) otomatis commit, sehingga seluruh skrip
-- tidak dapat dibungkus satu transaksi. Pengamannya: FASE 0 mencegah migrasi pada data bermasalah,
-- FASE 1-2 hanya menambah (tidak ada yang hilang), dan cadangan di atas adalah jalan kembali.
-- Skrip ini hanya boleh dijalankan SEKALI (FASE 0 menolak bila struktur sudah berubah).
-- Tidak ada ON DELETE CASCADE baru; perilaku hapus FK lama dipertahankan apa adanya.
-- Kompatibel MariaDB 10.4+ (XAMPP) dan MySQL 8.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- FASE 0 - PEMERIKSAAN AWAL
-- =====================================================================
DROP PROCEDURE IF EXISTS _mig_cek_awal;
DELIMITER $$
CREATE PROCEDURE _mig_cek_awal()
BEGIN
  DECLARE n INT DEFAULT 0;

  -- 0.1 struktur lama harus ada (skrip belum pernah dijalankan)
  SELECT COUNT(*) INTO n FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'pasien' AND column_name = 'id_pasien';
  IF n = 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Struktur lama (pasien.id_pasien) tidak ditemukan: migrasi sudah dijalankan atau database salah. Tidak ada yang diubah.'; END IF;

  -- 0.2 kode alami tidak boleh NULL / kosong / berspasi di tepi
  SELECT COUNT(*) INTO n FROM pasien   WHERE no_rm IS NULL OR TRIM(no_rm) = '' OR TRIM(no_rm) <> no_rm;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'pasien.no_rm ada yang NULL/kosong/berspasi. Perbaiki dulu. Tidak ada yang diubah.'; END IF;
  SELECT COUNT(*) INTO n FROM karyawan WHERE kode_karyawan IS NULL OR TRIM(kode_karyawan) = '' OR TRIM(kode_karyawan) <> kode_karyawan;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'karyawan.kode_karyawan ada yang NULL/kosong/berspasi. Perbaiki dulu. Tidak ada yang diubah.'; END IF;
  SELECT COUNT(*) INTO n FROM obat     WHERE kode_obat IS NULL OR TRIM(kode_obat) = '' OR TRIM(kode_obat) <> kode_obat;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'obat.kode_obat ada yang NULL/kosong/berspasi. Perbaiki dulu. Tidak ada yang diubah.'; END IF;
  SELECT COUNT(*) INTO n FROM kamar    WHERE nomor_kamar IS NULL OR TRIM(nomor_kamar) = '' OR TRIM(nomor_kamar) <> nomor_kamar;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'kamar.nomor_kamar ada yang NULL/kosong/berspasi. Perbaiki dulu. Tidak ada yang diubah.'; END IF;

  -- 0.3 kode alami tidak boleh duplikat (pembandingan mengikuti collation kolom, sama dengan yang dipakai Primary Key)
  SELECT COUNT(*) INTO n FROM (SELECT no_rm        FROM pasien   GROUP BY no_rm        HAVING COUNT(*) > 1) x;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'pasien.no_rm duplikat. Tidak ada yang diubah.'; END IF;
  SELECT COUNT(*) INTO n FROM (SELECT kode_karyawan FROM karyawan GROUP BY kode_karyawan HAVING COUNT(*) > 1) x;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'karyawan.kode_karyawan duplikat. Tidak ada yang diubah.'; END IF;
  SELECT COUNT(*) INTO n FROM (SELECT kode_obat    FROM obat     GROUP BY kode_obat    HAVING COUNT(*) > 1) x;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'obat.kode_obat duplikat. Tidak ada yang diubah.'; END IF;
  SELECT COUNT(*) INTO n FROM (SELECT nomor_kamar  FROM kamar    GROUP BY nomor_kamar  HAVING COUNT(*) > 1) x;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'kamar.nomor_kamar duplikat. Tidak ada yang diubah.'; END IF;

  -- 0.3b kode harus berpola yang diterima aplikasi (huruf, angka, titik, minus, garis bawah; maks 20 karakter, tanpa spasi),
  --       karena kode dipakai di URL dan divalidasi dengan pola yang sama oleh aplikasi
  SELECT COUNT(*) INTO n FROM pasien   WHERE no_rm         NOT REGEXP '^[A-Za-z0-9._-]{1,20}$';
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'pasien.no_rm memuat karakter di luar huruf/angka/titik/minus/garis bawah. Perbaiki dulu. Tidak ada yang diubah.'; END IF;
  SELECT COUNT(*) INTO n FROM karyawan WHERE kode_karyawan NOT REGEXP '^[A-Za-z0-9._-]{1,20}$';
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'karyawan.kode_karyawan memuat karakter tak diizinkan. Perbaiki dulu. Tidak ada yang diubah.'; END IF;
  SELECT COUNT(*) INTO n FROM obat     WHERE kode_obat     NOT REGEXP '^[A-Za-z0-9._-]{1,20}$';
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'obat.kode_obat memuat karakter tak diizinkan. Perbaiki dulu. Tidak ada yang diubah.'; END IF;
  SELECT COUNT(*) INTO n FROM kamar    WHERE nomor_kamar   NOT REGEXP '^[A-Za-z0-9._-]{1,20}$';
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'kamar.nomor_kamar memuat karakter tak diizinkan (mis. spasi). Perbaiki dulu. Tidak ada yang diubah.'; END IF;

  -- 0.4 dokter: satu karyawan satu baris dokter, dan karyawannya harus ada
  SELECT COUNT(*) INTO n FROM dokter d LEFT JOIN karyawan k ON k.id_karyawan = d.id_karyawan WHERE k.id_karyawan IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ada baris dokter tanpa karyawan induk. Tidak ada yang diubah.'; END IF;
  SELECT COUNT(*) INTO n FROM (SELECT id_karyawan FROM dokter GROUP BY id_karyawan HAVING COUNT(*) > 1) x;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ada karyawan yang punya lebih dari satu baris dokter. Tidak ada yang diubah.'; END IF;

  -- 0.5 tidak boleh ada baris anak yatim (relasi lama harus utuh sebelum dipindahkan)
  SELECT COUNT(*) INTO n FROM pendaftaran x LEFT JOIN pasien p ON p.id_pasien = x.id_pasien WHERE p.id_pasien IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'pendaftaran.id_pasien yatim. Tidak ada yang diubah.'; END IF;
  SELECT COUNT(*) INTO n FROM rawat_inap x LEFT JOIN kamar m ON m.id_kamar = x.id_kamar WHERE m.id_kamar IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'rawat_inap.id_kamar yatim. Tidak ada yang diubah.'; END IF;
  SELECT COUNT(*) INTO n FROM detail_resep x LEFT JOIN obat o ON o.id_obat = x.id_obat WHERE o.id_obat IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'detail_resep.id_obat yatim. Tidak ada yang diubah.'; END IF;
  SELECT COUNT(*) INTO n FROM mutasi_obat x LEFT JOIN obat o ON o.id_obat = x.id_obat WHERE o.id_obat IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'mutasi_obat.id_obat yatim. Tidak ada yang diubah.'; END IF;
  SELECT COUNT(*) INTO n FROM rekam_medis x LEFT JOIN dokter d ON d.id_dokter = x.id_dokter WHERE d.id_dokter IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'rekam_medis.id_dokter yatim. Tidak ada yang diubah.'; END IF;
  SELECT COUNT(*) INTO n FROM resep x LEFT JOIN dokter d ON d.id_dokter = x.id_dokter WHERE d.id_dokter IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'resep.id_dokter yatim. Tidak ada yang diubah.'; END IF;
END$$
DELIMITER ;

CALL _mig_cek_awal();
DROP PROCEDURE _mig_cek_awal;

-- Catat jumlah baris setiap tabel (dibandingkan lagi di FASE 5)
DROP TABLE IF EXISTS _mig_jumlah;
CREATE TABLE _mig_jumlah (tabel VARCHAR(40) NOT NULL PRIMARY KEY, jumlah BIGINT NOT NULL) ENGINE=InnoDB;
INSERT INTO _mig_jumlah (tabel, jumlah)
SELECT 'karyawan', COUNT(*) FROM karyawan UNION ALL SELECT 'dokter', COUNT(*) FROM dokter
UNION ALL SELECT 'pasien', COUNT(*) FROM pasien UNION ALL SELECT 'pelayanan', COUNT(*) FROM pelayanan
UNION ALL SELECT 'dokter_pelayanan', COUNT(*) FROM dokter_pelayanan UNION ALL SELECT 'kamar', COUNT(*) FROM kamar
UNION ALL SELECT 'obat', COUNT(*) FROM obat UNION ALL SELECT 'layanan_tambahan', COUNT(*) FROM layanan_tambahan
UNION ALL SELECT 'pendaftaran', COUNT(*) FROM pendaftaran UNION ALL SELECT 'rekam_medis', COUNT(*) FROM rekam_medis
UNION ALL SELECT 'pengkajian', COUNT(*) FROM pengkajian UNION ALL SELECT 'rawat_inap', COUNT(*) FROM rawat_inap
UNION ALL SELECT 'observasi_rawat_inap', COUNT(*) FROM observasi_rawat_inap UNION ALL SELECT 'resep', COUNT(*) FROM resep
UNION ALL SELECT 'detail_resep', COUNT(*) FROM detail_resep UNION ALL SELECT 'mutasi_obat', COUNT(*) FROM mutasi_obat
UNION ALL SELECT 'tagihan', COUNT(*) FROM tagihan UNION ALL SELECT 'detil_tagihan', COUNT(*) FROM detil_tagihan
UNION ALL SELECT 'pembayaran', COUNT(*) FROM pembayaran UNION ALL SELECT 'login_logs', COUNT(*) FROM login_logs
UNION ALL SELECT 'audit_log', COUNT(*) FROM audit_log UNION ALL SELECT 'notifikasi', COUNT(*) FROM notifikasi;

-- =====================================================================
-- FASE 1 - KOLOM KODE PENGGANTI (tambah + isi dari ID lama). Belum ada yang dihapus.
-- Kolom baru diletakkan tepat setelah kolom lama agar urutan kolom akhir tetap sama.
-- =====================================================================

-- 1.1 dokter: kode_karyawan (Primary Key baru) diisi dari karyawan lewat id_karyawan lama
ALTER TABLE dokter ADD COLUMN kode_karyawan VARCHAR(20) NULL FIRST;
UPDATE dokter d JOIN karyawan k ON k.id_karyawan = d.id_karyawan SET d.kode_karyawan = k.kode_karyawan;
-- UNIQUE sementara: syarat agar tabel anak dapat membuat FK ke dokter.kode_karyawan sebelum PK diganti
ALTER TABLE dokter ADD UNIQUE KEY uq_dokter_kode_tmp (kode_karyawan);

-- 1.2 tabel anak: tambah kolom kode
ALTER TABLE dokter_pelayanan    ADD COLUMN kode_dokter           VARCHAR(20) NULL AFTER id_dokter;
ALTER TABLE pendaftaran         ADD COLUMN no_rm                 VARCHAR(20) NULL AFTER id_pasien,
                                ADD COLUMN kode_admin            VARCHAR(20) NULL AFTER id_admin;
ALTER TABLE rekam_medis         ADD COLUMN kode_dokter           VARCHAR(20) NULL AFTER id_dokter;
ALTER TABLE pengkajian          ADD COLUMN kode_karyawan         VARCHAR(20) NULL AFTER id_karyawan;
ALTER TABLE rawat_inap          ADD COLUMN nomor_kamar           VARCHAR(20) NULL AFTER id_kamar,
                                ADD COLUMN kode_karyawan         VARCHAR(20) NULL AFTER id_karyawan;
ALTER TABLE observasi_rawat_inap ADD COLUMN kode_karyawan        VARCHAR(20) NULL AFTER id_karyawan,
                                ADD COLUMN kode_obat             VARCHAR(20) NULL AFTER id_obat,
                                ADD COLUMN kode_karyawan_tindak  VARCHAR(20) NULL AFTER id_karyawan_tindak;
ALTER TABLE resep               ADD COLUMN kode_dokter           VARCHAR(20) NULL AFTER id_dokter;
ALTER TABLE detail_resep        ADD COLUMN kode_obat             VARCHAR(20) NULL AFTER id_obat;
ALTER TABLE mutasi_obat         ADD COLUMN kode_obat             VARCHAR(20) NULL AFTER id_obat,
                                ADD COLUMN kode_apoteker         VARCHAR(20) NULL AFTER id_apoteker;
ALTER TABLE tagihan             ADD COLUMN kode_karyawan         VARCHAR(20) NULL AFTER id_karyawan;
ALTER TABLE detil_tagihan       ADD COLUMN kode_obat             VARCHAR(20) NULL AFTER id_obat;
ALTER TABLE pembayaran          ADD COLUMN kode_admin            VARCHAR(20) NULL AFTER id_admin;
ALTER TABLE login_logs          ADD COLUMN kode_karyawan         VARCHAR(20) NULL AFTER id_karyawan;
ALTER TABLE audit_log           ADD COLUMN kode_karyawan         VARCHAR(20) NULL AFTER id_karyawan;
ALTER TABLE notifikasi          ADD COLUMN kode_karyawan         VARCHAR(20) NULL AFTER id_karyawan;

-- 1.3 isi kolom kode dari ID lama (pencocokan memakai ID yang masih tersedia)
UPDATE dokter_pelayanan x JOIN dokter   d ON d.id_dokter   = x.id_dokter   SET x.kode_dokter   = d.kode_karyawan;
UPDATE pendaftaran      x JOIN pasien   p ON p.id_pasien   = x.id_pasien   SET x.no_rm          = p.no_rm;
UPDATE pendaftaran      x JOIN karyawan k ON k.id_karyawan = x.id_admin    SET x.kode_admin     = k.kode_karyawan;
UPDATE rekam_medis      x JOIN dokter   d ON d.id_dokter   = x.id_dokter   SET x.kode_dokter    = d.kode_karyawan;
UPDATE pengkajian       x JOIN karyawan k ON k.id_karyawan = x.id_karyawan SET x.kode_karyawan  = k.kode_karyawan;
UPDATE rawat_inap       x JOIN kamar    m ON m.id_kamar    = x.id_kamar    SET x.nomor_kamar    = m.nomor_kamar;
UPDATE rawat_inap       x JOIN karyawan k ON k.id_karyawan = x.id_karyawan SET x.kode_karyawan  = k.kode_karyawan;
UPDATE observasi_rawat_inap x JOIN karyawan k ON k.id_karyawan = x.id_karyawan        SET x.kode_karyawan        = k.kode_karyawan;
UPDATE observasi_rawat_inap x JOIN obat     o ON o.id_obat     = x.id_obat            SET x.kode_obat            = o.kode_obat;
UPDATE observasi_rawat_inap x JOIN karyawan k ON k.id_karyawan = x.id_karyawan_tindak SET x.kode_karyawan_tindak = k.kode_karyawan;
UPDATE resep            x JOIN dokter   d ON d.id_dokter   = x.id_dokter   SET x.kode_dokter    = d.kode_karyawan;
UPDATE detail_resep     x JOIN obat     o ON o.id_obat     = x.id_obat     SET x.kode_obat      = o.kode_obat;
UPDATE mutasi_obat      x JOIN obat     o ON o.id_obat     = x.id_obat     SET x.kode_obat      = o.kode_obat;
UPDATE mutasi_obat      x JOIN karyawan k ON k.id_karyawan = x.id_apoteker SET x.kode_apoteker  = k.kode_karyawan;
UPDATE tagihan          x JOIN karyawan k ON k.id_karyawan = x.id_karyawan SET x.kode_karyawan  = k.kode_karyawan;
UPDATE detil_tagihan    x JOIN obat     o ON o.id_obat     = x.id_obat     SET x.kode_obat      = o.kode_obat;
UPDATE pembayaran       x JOIN karyawan k ON k.id_karyawan = x.id_admin    SET x.kode_admin     = k.kode_karyawan;
UPDATE login_logs       x JOIN karyawan k ON k.id_karyawan = x.id_karyawan SET x.kode_karyawan  = k.kode_karyawan;
UPDATE audit_log        x JOIN karyawan k ON k.id_karyawan = x.id_karyawan SET x.kode_karyawan  = k.kode_karyawan;
UPDATE notifikasi       x JOIN karyawan k ON k.id_karyawan = x.id_karyawan SET x.kode_karyawan  = k.kode_karyawan;

-- 1.4 audit_log.entitas_id berfungsi ganda (menyimpan ID entitas apa pun). Agar dapat menyimpan kode
--     alami, kolomnya diubah menjadi teks, lalu ID lama pasien/karyawan/obat/kamar diganti kodenya.
--     ID dari entitas yang sudah dihapus (tidak ada pasangannya) dibiarkan apa adanya sebagai catatan historis.
ALTER TABLE audit_log MODIFY entitas_id VARCHAR(30) NULL;
UPDATE audit_log a JOIN pasien   p ON a.entitas = 'pasien'   AND a.entitas_id = CAST(p.id_pasien   AS CHAR) SET a.entitas_id = p.no_rm;
UPDATE audit_log a JOIN karyawan k ON a.entitas = 'karyawan' AND a.entitas_id = CAST(k.id_karyawan AS CHAR) SET a.entitas_id = k.kode_karyawan;
UPDATE audit_log a JOIN obat     o ON a.entitas = 'obat'     AND a.entitas_id = CAST(o.id_obat     AS CHAR) SET a.entitas_id = o.kode_obat;
UPDATE audit_log a JOIN kamar    m ON a.entitas = 'kamar'    AND a.entitas_id = CAST(m.id_kamar    AS CHAR) SET a.entitas_id = m.nomor_kamar;

-- 1.5 validasi: setiap ID lama yang terisi harus sudah punya kode pengganti
DROP PROCEDURE IF EXISTS _mig_cek_isi;
DELIMITER $$
CREATE PROCEDURE _mig_cek_isi()
BEGIN
  DECLARE n INT DEFAULT 0;
  SELECT COUNT(*) INTO n FROM dokter              WHERE kode_karyawan IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi gagal: dokter.kode_karyawan ada yang kosong. Pulihkan dari cadangan.'; END IF;
  SELECT COUNT(*) INTO n FROM dokter_pelayanan     WHERE id_dokter IS NOT NULL AND kode_dokter IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi gagal: dokter_pelayanan.kode_dokter kosong. Pulihkan dari cadangan.'; END IF;
  SELECT COUNT(*) INTO n FROM pendaftaran          WHERE no_rm IS NULL OR kode_admin IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi gagal: pendaftaran no_rm/kode_admin kosong. Pulihkan dari cadangan.'; END IF;
  SELECT COUNT(*) INTO n FROM rekam_medis          WHERE kode_dokter IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi gagal: rekam_medis.kode_dokter kosong. Pulihkan dari cadangan.'; END IF;
  SELECT COUNT(*) INTO n FROM pengkajian           WHERE kode_karyawan IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi gagal: pengkajian.kode_karyawan kosong. Pulihkan dari cadangan.'; END IF;
  SELECT COUNT(*) INTO n FROM rawat_inap           WHERE nomor_kamar IS NULL OR kode_karyawan IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi gagal: rawat_inap nomor_kamar/kode_karyawan kosong. Pulihkan dari cadangan.'; END IF;
  SELECT COUNT(*) INTO n FROM observasi_rawat_inap WHERE kode_karyawan IS NULL
      OR (id_obat IS NOT NULL AND kode_obat IS NULL) OR (id_karyawan_tindak IS NOT NULL AND kode_karyawan_tindak IS NULL);
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi gagal: observasi_rawat_inap kode kosong. Pulihkan dari cadangan.'; END IF;
  SELECT COUNT(*) INTO n FROM resep                WHERE kode_dokter IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi gagal: resep.kode_dokter kosong. Pulihkan dari cadangan.'; END IF;
  SELECT COUNT(*) INTO n FROM detail_resep         WHERE kode_obat IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi gagal: detail_resep.kode_obat kosong. Pulihkan dari cadangan.'; END IF;
  SELECT COUNT(*) INTO n FROM mutasi_obat          WHERE kode_obat IS NULL OR kode_apoteker IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi gagal: mutasi_obat kode_obat/kode_apoteker kosong. Pulihkan dari cadangan.'; END IF;
  SELECT COUNT(*) INTO n FROM tagihan              WHERE kode_karyawan IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi gagal: tagihan.kode_karyawan kosong. Pulihkan dari cadangan.'; END IF;
  SELECT COUNT(*) INTO n FROM detil_tagihan        WHERE id_obat IS NOT NULL AND kode_obat IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi gagal: detil_tagihan.kode_obat kosong. Pulihkan dari cadangan.'; END IF;
  SELECT COUNT(*) INTO n FROM pembayaran           WHERE kode_admin IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi gagal: pembayaran.kode_admin kosong. Pulihkan dari cadangan.'; END IF;
  SELECT COUNT(*) INTO n FROM login_logs           WHERE id_karyawan IS NOT NULL AND kode_karyawan IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi gagal: login_logs.kode_karyawan kosong. Pulihkan dari cadangan.'; END IF;
  SELECT COUNT(*) INTO n FROM audit_log            WHERE id_karyawan IS NOT NULL AND kode_karyawan IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi gagal: audit_log.kode_karyawan kosong. Pulihkan dari cadangan.'; END IF;
  SELECT COUNT(*) INTO n FROM notifikasi           WHERE kode_karyawan IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi gagal: notifikasi.kode_karyawan kosong. Pulihkan dari cadangan.'; END IF;
END$$
DELIMITER ;
CALL _mig_cek_isi();
DROP PROCEDURE _mig_cek_isi;

-- =====================================================================
-- FASE 2 - FOREIGN KEY BARU (+ indeks). FK lama masih ada; pembuatan FK baru gagal bila ada relasi yang tidak cocok.
-- Perilaku ON DELETE disamakan dengan FK lama (tidak ada CASCADE baru).
-- =====================================================================
ALTER TABLE dokter
  ADD CONSTRAINT fk_dokter_kode_karyawan FOREIGN KEY (kode_karyawan) REFERENCES karyawan (kode_karyawan);

ALTER TABLE dokter_pelayanan
  ADD UNIQUE KEY uq_dp_dokter_terapi (kode_dokter, id_terapi),
  ADD CONSTRAINT fk_dp_kode_dokter FOREIGN KEY (kode_dokter) REFERENCES dokter (kode_karyawan) ON DELETE CASCADE;

ALTER TABLE pendaftaran
  ADD KEY idx_pendaftaran_no_rm (no_rm),
  ADD KEY idx_pendaftaran_kode_admin (kode_admin),
  ADD CONSTRAINT fk_pendaftaran_no_rm      FOREIGN KEY (no_rm)      REFERENCES pasien (no_rm),
  ADD CONSTRAINT fk_pendaftaran_kode_admin FOREIGN KEY (kode_admin) REFERENCES karyawan (kode_karyawan);

ALTER TABLE rekam_medis
  ADD KEY idx_rme_kode_dokter (kode_dokter),
  ADD CONSTRAINT fk_rme_kode_dokter FOREIGN KEY (kode_dokter) REFERENCES dokter (kode_karyawan);

ALTER TABLE pengkajian
  ADD KEY idx_pengkajian_kode_karyawan (kode_karyawan),
  ADD CONSTRAINT fk_pengkajian_kode_karyawan FOREIGN KEY (kode_karyawan) REFERENCES karyawan (kode_karyawan);

ALTER TABLE rawat_inap
  ADD KEY idx_ri_nomor_kamar (nomor_kamar, status_rawat_inap),
  ADD KEY idx_ri_kode_karyawan (kode_karyawan),
  ADD CONSTRAINT fk_ri_nomor_kamar    FOREIGN KEY (nomor_kamar)   REFERENCES kamar (nomor_kamar),
  ADD CONSTRAINT fk_ri_kode_karyawan  FOREIGN KEY (kode_karyawan) REFERENCES karyawan (kode_karyawan);

ALTER TABLE observasi_rawat_inap
  ADD KEY idx_obs_kode_karyawan (kode_karyawan),
  ADD KEY idx_obs_kode_obat (kode_obat),
  ADD KEY idx_obs_kode_tindak (kode_karyawan_tindak),
  ADD CONSTRAINT fk_obs_kode_karyawan FOREIGN KEY (kode_karyawan)        REFERENCES karyawan (kode_karyawan),
  ADD CONSTRAINT fk_obs_kode_obat     FOREIGN KEY (kode_obat)            REFERENCES obat (kode_obat),
  ADD CONSTRAINT fk_obs_kode_tindak   FOREIGN KEY (kode_karyawan_tindak) REFERENCES karyawan (kode_karyawan);

ALTER TABLE resep
  ADD KEY idx_resep_kode_dokter (kode_dokter),
  ADD CONSTRAINT fk_resep_kode_dokter FOREIGN KEY (kode_dokter) REFERENCES dokter (kode_karyawan);

ALTER TABLE detail_resep
  ADD KEY idx_dr_kode_obat (kode_obat),
  ADD CONSTRAINT fk_dr_kode_obat FOREIGN KEY (kode_obat) REFERENCES obat (kode_obat);

ALTER TABLE mutasi_obat
  ADD KEY idx_mutasi_kode_obat (kode_obat, tanggal_mutasi),
  ADD KEY idx_mutasi_kode_apoteker (kode_apoteker),
  ADD CONSTRAINT fk_mutasi_kode_obat     FOREIGN KEY (kode_obat)     REFERENCES obat (kode_obat),
  ADD CONSTRAINT fk_mutasi_kode_apoteker FOREIGN KEY (kode_apoteker) REFERENCES karyawan (kode_karyawan);

ALTER TABLE tagihan
  ADD KEY idx_tagihan_kode_karyawan (kode_karyawan),
  ADD CONSTRAINT fk_tagihan_kode_karyawan FOREIGN KEY (kode_karyawan) REFERENCES karyawan (kode_karyawan);

ALTER TABLE detil_tagihan
  ADD KEY idx_dt_kode_obat (kode_obat),
  ADD CONSTRAINT fk_dt_kode_obat FOREIGN KEY (kode_obat) REFERENCES obat (kode_obat);

ALTER TABLE pembayaran
  ADD KEY idx_pembayaran_kode_admin (kode_admin),
  ADD CONSTRAINT fk_pembayaran_kode_admin FOREIGN KEY (kode_admin) REFERENCES karyawan (kode_karyawan);

ALTER TABLE login_logs
  ADD KEY idx_login_kode_karyawan (kode_karyawan),
  ADD CONSTRAINT fk_login_kode_karyawan FOREIGN KEY (kode_karyawan) REFERENCES karyawan (kode_karyawan) ON DELETE SET NULL;

ALTER TABLE audit_log
  ADD KEY idx_audit_kode_karyawan (kode_karyawan),
  ADD CONSTRAINT fk_audit_kode_karyawan FOREIGN KEY (kode_karyawan) REFERENCES karyawan (kode_karyawan) ON DELETE SET NULL;

ALTER TABLE notifikasi
  ADD KEY idx_notif_kode_karyawan (kode_karyawan, status_baca),
  ADD CONSTRAINT fk_notif_kode_karyawan FOREIGN KEY (kode_karyawan) REFERENCES karyawan (kode_karyawan) ON DELETE CASCADE;

-- =====================================================================
-- FASE 3 - LEPAS FK LAMA + HAPUS KOLOM ID LAMA PADA TABEL ANAK
-- (relasi sudah berpindah ke FK baru pada FASE 2; kolom kode dijadikan NOT NULL sesuai kolom lamanya)
-- =====================================================================
ALTER TABLE dokter
  DROP FOREIGN KEY fk_dokter_karyawan,
  DROP INDEX uq_dokter_karyawan;

ALTER TABLE dokter_pelayanan
  DROP FOREIGN KEY fk_dp_dokter,
  DROP INDEX uq_dokter_pelayanan,
  DROP COLUMN id_dokter,
  MODIFY kode_dokter VARCHAR(20) NOT NULL;

ALTER TABLE pendaftaran
  DROP FOREIGN KEY fk_pendaftaran_pasien,
  DROP FOREIGN KEY fk_pendaftaran_admin,
  DROP INDEX idx_pendaftaran_pasien,
  DROP INDEX idx_pendaftaran_admin,
  DROP COLUMN id_pasien,
  DROP COLUMN id_admin,
  MODIFY no_rm VARCHAR(20) NOT NULL,
  MODIFY kode_admin VARCHAR(20) NOT NULL;

ALTER TABLE rekam_medis
  DROP FOREIGN KEY fk_rme_dokter,
  DROP INDEX idx_rme_dokter,
  DROP COLUMN id_dokter,
  MODIFY kode_dokter VARCHAR(20) NOT NULL;

ALTER TABLE pengkajian
  DROP FOREIGN KEY fk_pengkajian_karyawan,
  DROP INDEX idx_pengkajian_karyawan,
  DROP COLUMN id_karyawan,
  MODIFY kode_karyawan VARCHAR(20) NOT NULL;

ALTER TABLE rawat_inap
  DROP FOREIGN KEY fk_ri_kamar,
  DROP FOREIGN KEY fk_ri_karyawan,
  DROP INDEX idx_ri_kamar,
  DROP INDEX idx_ri_karyawan,
  DROP COLUMN id_kamar,
  DROP COLUMN id_karyawan,
  MODIFY nomor_kamar VARCHAR(20) NOT NULL,
  MODIFY kode_karyawan VARCHAR(20) NOT NULL;

ALTER TABLE observasi_rawat_inap
  DROP FOREIGN KEY fk_obs_karyawan,
  DROP FOREIGN KEY fk_obs_obat,
  DROP FOREIGN KEY fk_obs_tindak,
  DROP INDEX idx_obs_karyawan,
  DROP INDEX idx_obs_obat,
  DROP INDEX idx_obs_tindak,
  DROP COLUMN id_karyawan,
  DROP COLUMN id_obat,
  DROP COLUMN id_karyawan_tindak,
  MODIFY kode_karyawan VARCHAR(20) NOT NULL;

ALTER TABLE resep
  DROP FOREIGN KEY fk_resep_dokter,
  DROP INDEX idx_resep_dokter,
  DROP COLUMN id_dokter,
  MODIFY kode_dokter VARCHAR(20) NOT NULL;

ALTER TABLE detail_resep
  DROP FOREIGN KEY fk_dr_obat,
  DROP INDEX idx_dr_obat,
  DROP COLUMN id_obat,
  MODIFY kode_obat VARCHAR(20) NOT NULL;

ALTER TABLE mutasi_obat
  DROP FOREIGN KEY fk_mutasi_obat,
  DROP FOREIGN KEY fk_mutasi_apoteker,
  DROP INDEX idx_mutasi_obat,
  DROP INDEX idx_mutasi_apoteker,
  DROP COLUMN id_obat,
  DROP COLUMN id_apoteker,
  MODIFY kode_obat VARCHAR(20) NOT NULL,
  MODIFY kode_apoteker VARCHAR(20) NOT NULL;

ALTER TABLE tagihan
  DROP FOREIGN KEY fk_tagihan_karyawan,
  DROP INDEX idx_tagihan_karyawan,
  DROP COLUMN id_karyawan,
  MODIFY kode_karyawan VARCHAR(20) NOT NULL;

ALTER TABLE detil_tagihan
  DROP FOREIGN KEY fk_dt_obat,
  DROP INDEX idx_dt_obat,
  DROP COLUMN id_obat;

ALTER TABLE pembayaran
  DROP FOREIGN KEY fk_pembayaran_admin,
  DROP INDEX idx_pembayaran_admin,
  DROP COLUMN id_admin,
  MODIFY kode_admin VARCHAR(20) NOT NULL;

ALTER TABLE login_logs
  DROP FOREIGN KEY fk_login_karyawan,
  DROP INDEX idx_login_karyawan,
  DROP COLUMN id_karyawan;

ALTER TABLE audit_log
  DROP FOREIGN KEY fk_audit_karyawan,
  DROP INDEX idx_audit_karyawan,
  DROP COLUMN id_karyawan;

ALTER TABLE notifikasi
  DROP FOREIGN KEY fk_notif_karyawan,
  DROP INDEX idx_notif_karyawan,
  DROP COLUMN id_karyawan,
  MODIFY kode_karyawan VARCHAR(20) NOT NULL;

-- =====================================================================
-- FASE 4 - PRIMARY KEY BARU PADA TABEL INDUK (semua FK lama sudah lepas)
-- Kolom ID lama + UNIQUE kode yang kini berlebihan dihapus (PK sudah menjamin keunikan).
-- =====================================================================
ALTER TABLE dokter
  DROP PRIMARY KEY,
  DROP COLUMN id_dokter,
  DROP COLUMN id_karyawan,
  MODIFY kode_karyawan VARCHAR(20) NOT NULL,
  ADD PRIMARY KEY (kode_karyawan);
ALTER TABLE dokter DROP INDEX uq_dokter_kode_tmp;

ALTER TABLE karyawan
  DROP PRIMARY KEY,
  DROP COLUMN id_karyawan,
  ADD PRIMARY KEY (kode_karyawan);
ALTER TABLE karyawan DROP INDEX uq_karyawan_kode;

ALTER TABLE pasien
  DROP PRIMARY KEY,
  DROP COLUMN id_pasien,
  ADD PRIMARY KEY (no_rm);
ALTER TABLE pasien DROP INDEX uq_pasien_no_rm;

ALTER TABLE obat
  DROP PRIMARY KEY,
  DROP COLUMN id_obat,
  ADD PRIMARY KEY (kode_obat);
ALTER TABLE obat DROP INDEX uq_obat_kode;

ALTER TABLE kamar
  DROP PRIMARY KEY,
  DROP COLUMN id_kamar,
  ADD PRIMARY KEY (nomor_kamar);
ALTER TABLE kamar DROP INDEX uq_kamar_nomor;

-- =====================================================================
-- FASE 5 - VALIDASI AKHIR
-- =====================================================================
DROP PROCEDURE IF EXISTS _mig_cek_akhir;
DELIMITER $$
CREATE PROCEDURE _mig_cek_akhir()
BEGIN
  DECLARE n INT DEFAULT 0;

  -- 5.1 jumlah baris setiap tabel harus sama dengan sebelum migrasi (tidak ada data hilang / bertambah)
  SELECT COUNT(*) INTO n FROM _mig_jumlah j WHERE j.jumlah <> CASE j.tabel
      WHEN 'karyawan' THEN (SELECT COUNT(*) FROM karyawan) WHEN 'dokter' THEN (SELECT COUNT(*) FROM dokter)
      WHEN 'pasien' THEN (SELECT COUNT(*) FROM pasien) WHEN 'pelayanan' THEN (SELECT COUNT(*) FROM pelayanan)
      WHEN 'dokter_pelayanan' THEN (SELECT COUNT(*) FROM dokter_pelayanan) WHEN 'kamar' THEN (SELECT COUNT(*) FROM kamar)
      WHEN 'obat' THEN (SELECT COUNT(*) FROM obat) WHEN 'layanan_tambahan' THEN (SELECT COUNT(*) FROM layanan_tambahan)
      WHEN 'pendaftaran' THEN (SELECT COUNT(*) FROM pendaftaran) WHEN 'rekam_medis' THEN (SELECT COUNT(*) FROM rekam_medis)
      WHEN 'pengkajian' THEN (SELECT COUNT(*) FROM pengkajian) WHEN 'rawat_inap' THEN (SELECT COUNT(*) FROM rawat_inap)
      WHEN 'observasi_rawat_inap' THEN (SELECT COUNT(*) FROM observasi_rawat_inap) WHEN 'resep' THEN (SELECT COUNT(*) FROM resep)
      WHEN 'detail_resep' THEN (SELECT COUNT(*) FROM detail_resep) WHEN 'mutasi_obat' THEN (SELECT COUNT(*) FROM mutasi_obat)
      WHEN 'tagihan' THEN (SELECT COUNT(*) FROM tagihan) WHEN 'detil_tagihan' THEN (SELECT COUNT(*) FROM detil_tagihan)
      WHEN 'pembayaran' THEN (SELECT COUNT(*) FROM pembayaran) WHEN 'login_logs' THEN (SELECT COUNT(*) FROM login_logs)
      WHEN 'audit_log' THEN (SELECT COUNT(*) FROM audit_log) WHEN 'notifikasi' THEN (SELECT COUNT(*) FROM notifikasi)
    END;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi akhir GAGAL: jumlah baris ada yang berbeda dari sebelum migrasi. Pulihkan dari cadangan.'; END IF;

  -- 5.2 tidak ada lagi kolom ID lama yang tersisa
  SELECT COUNT(*) INTO n FROM information_schema.columns WHERE table_schema = DATABASE()
     AND column_name IN ('id_pasien','id_karyawan','id_dokter','id_obat','id_kamar','id_admin','id_apoteker','id_karyawan_tindak');
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi akhir GAGAL: masih ada kolom ID lama. Periksa information_schema.columns.'; END IF;

  -- 5.3 kelima tabel induk memakai kode alami sebagai PRIMARY KEY (satu kolom)
  SELECT COUNT(*) INTO n FROM information_schema.key_column_usage
   WHERE table_schema = DATABASE() AND constraint_name = 'PRIMARY'
     AND ((table_name = 'pasien'   AND column_name = 'no_rm')
       OR (table_name = 'karyawan' AND column_name = 'kode_karyawan')
       OR (table_name = 'dokter'   AND column_name = 'kode_karyawan')
       OR (table_name = 'obat'     AND column_name = 'kode_obat')
       OR (table_name = 'kamar'    AND column_name = 'nomor_kamar'));
  IF n <> 5 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi akhir GAGAL: Primary Key baru belum lengkap (harus 5 tabel).'; END IF;

  -- 5.4 tidak ada baris anak yatim pada relasi baru
  SELECT COUNT(*) INTO n FROM pendaftaran x LEFT JOIN pasien p ON p.no_rm = x.no_rm WHERE p.no_rm IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi akhir GAGAL: pendaftaran.no_rm yatim.'; END IF;
  SELECT COUNT(*) INTO n FROM rekam_medis x LEFT JOIN dokter d ON d.kode_karyawan = x.kode_dokter WHERE d.kode_karyawan IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi akhir GAGAL: rekam_medis.kode_dokter yatim.'; END IF;
  SELECT COUNT(*) INTO n FROM dokter d LEFT JOIN karyawan k ON k.kode_karyawan = d.kode_karyawan WHERE k.kode_karyawan IS NULL;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validasi akhir GAGAL: dokter.kode_karyawan tidak ada di karyawan.'; END IF;
END$$
DELIMITER ;
CALL _mig_cek_akhir();
DROP PROCEDURE _mig_cek_akhir;
DROP TABLE _mig_jumlah;

SELECT 'MIGRASI NATURAL PRIMARY KEY SELESAI - validasi akhir lulus' AS hasil;
