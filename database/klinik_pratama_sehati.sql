-- =====================================================================
-- SISTEM INFORMASI KLINIK PRATAMA SEHATI
-- Database : klinik_pratama_sehati
-- Struktur : mengikuti ERD (erd.jpeg) + tabel pendukung login_logs,
--            audit_log, notifikasi.
-- Primary Key alami (natural key) pada 5 tabel master:
--   pasien.no_rm | karyawan.kode_karyawan | dokter.kode_karyawan (PK + FK ke karyawan)
--   obat.kode_obat | kamar.nomor_kamar
-- Tabel lain tetap memakai ID otomatis. Untuk database lama yang sudah berisi data
-- gunakan database/migrasi_natural_pk.sql (bukan file ini).
--
-- File ini SATU-SATUNYA file SQL yang perlu diimpor (phpMyAdmin > Import).
-- Tidak perlu migrasi apa pun. Kompatibel MariaDB 10.4+ (XAMPP) dan MySQL 8.
--
-- PERHATIAN: file ini membuat ulang seluruh tabel (DROP TABLE IF EXISTS).
-- Jangan mengimpornya ke database yang sudah berisi data yang ingin disimpan.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS klinik_pratama_sehati
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE klinik_pratama_sehati;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS notifikasi;
DROP TABLE IF EXISTS audit_log;
DROP TABLE IF EXISTS login_logs;
DROP TABLE IF EXISTS pembayaran;
DROP TABLE IF EXISTS detil_tagihan;
DROP TABLE IF EXISTS tagihan;
DROP TABLE IF EXISTS mutasi_obat;
DROP TABLE IF EXISTS detail_resep;
DROP TABLE IF EXISTS resep;
DROP TABLE IF EXISTS observasi_rawat_inap;
DROP TABLE IF EXISTS rawat_inap;
DROP TABLE IF EXISTS pengkajian;
DROP TABLE IF EXISTS rekam_medis;
DROP TABLE IF EXISTS pendaftaran;
DROP TABLE IF EXISTS layanan_tambahan;
DROP TABLE IF EXISTS obat;
DROP TABLE IF EXISTS kamar;
DROP TABLE IF EXISTS dokter_pelayanan;
DROP TABLE IF EXISTS pelayanan;
DROP TABLE IF EXISTS pasien;
DROP TABLE IF EXISTS dokter;
DROP TABLE IF EXISTS karyawan;

-- =====================================================================
-- 1. KARYAWAN
--    Menggantikan tabel users: akun login (username + password_hash)
--    menyatu di karyawan. Hak akses ditentukan oleh jabatan.
--    username / password_hash NULL = karyawan belum punya akun login.
-- =====================================================================
CREATE TABLE karyawan (
  kode_karyawan  VARCHAR(20)  NOT NULL,
  kategori       ENUM('Medis','Penunjang Medis','Non Medis') NOT NULL,
  nama           VARCHAR(100) NOT NULL,
  jabatan        ENUM('Dokter','Perawat','Admin','Apoteker','Pemilik') NOT NULL,
  no_hp          VARCHAR(20)  NULL,
  username       VARCHAR(50)  NULL,
  password_hash  VARCHAR(255) NULL,
  status_aktif   ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
  PRIMARY KEY (kode_karyawan),
  UNIQUE KEY uq_karyawan_username (username),
  KEY idx_karyawan_jabatan (jabatan)
) ENGINE=InnoDB;

-- =====================================================================
-- 2. DOKTER  (1 karyawan berjabatan Dokter = 1 baris dokter; PK = kode_karyawan)
-- =====================================================================
CREATE TABLE dokter (
  kode_karyawan    VARCHAR(20) NOT NULL,   -- PK sekaligus FK ke karyawan.kode_karyawan
  kategori_dokter  VARCHAR(60) NULL,
  keterangan       TEXT NULL,
  PRIMARY KEY (kode_karyawan),
  CONSTRAINT fk_dokter_kode_karyawan FOREIGN KEY (kode_karyawan) REFERENCES karyawan (kode_karyawan)
) ENGINE=InnoDB;

-- =====================================================================
-- 3. PASIEN
-- =====================================================================
CREATE TABLE pasien (
  no_rm          VARCHAR(20)  NOT NULL,
  nik            VARCHAR(20)  NULL,
  nama_pasien    VARCHAR(100) NOT NULL,
  tanggal_lahir  DATE NULL,
  jenis_kelamin  ENUM('L','P') NOT NULL,
  alamat         TEXT NULL,
  no_hp          VARCHAR(20)  NULL,
  PRIMARY KEY (no_rm),
  UNIQUE KEY uq_pasien_nik (nik),
  KEY idx_pasien_nama (nama_pasien)
) ENGINE=InnoDB;

-- =====================================================================
-- 4. PELAYANAN (+ relasi dokter_pelayanan)
-- =====================================================================
CREATE TABLE pelayanan (
  id_pelayanan  INT NOT NULL AUTO_INCREMENT,
  nama_terapi   VARCHAR(100) NOT NULL,
  kategori      VARCHAR(50)  NULL,
  tarif         DECIMAL(12,2) NOT NULL DEFAULT 0,
  keterangan    TEXT NULL,
  PRIMARY KEY (id_pelayanan),
  UNIQUE KEY uq_pelayanan_nama (nama_terapi)
) ENGINE=InnoDB;

CREATE TABLE dokter_pelayanan (
  id_dokter_pelayanan  INT NOT NULL AUTO_INCREMENT,
  kode_dokter          VARCHAR(20) NOT NULL,   -- FK ke dokter.kode_karyawan
  id_terapi            INT NOT NULL,   -- FK ke pelayanan.id_pelayanan
  PRIMARY KEY (id_dokter_pelayanan),
  UNIQUE KEY uq_dp_dokter_terapi (kode_dokter, id_terapi),
  KEY idx_dp_terapi (id_terapi),
  CONSTRAINT fk_dp_kode_dokter FOREIGN KEY (kode_dokter) REFERENCES dokter (kode_karyawan) ON DELETE CASCADE,
  CONSTRAINT fk_dp_terapi  FOREIGN KEY (id_terapi) REFERENCES pelayanan (id_pelayanan) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 5. KAMAR
-- =====================================================================
CREATE TABLE kamar (
  nomor_kamar  VARCHAR(20) NOT NULL,   -- tetap & tidak diubah setelah dibuat
  nama_ruangan VARCHAR(100) NOT NULL,
  kapasitas    SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  harga_per_hari DECIMAL(12,2) NOT NULL DEFAULT 0,   -- tarif kamar per hari (biaya rawat inap dihitung otomatis)
  PRIMARY KEY (nomor_kamar)
) ENGINE=InnoDB;

-- =====================================================================
-- 6. OBAT
-- =====================================================================
CREATE TABLE obat (
  kode_obat           VARCHAR(20)  NOT NULL,
  nama_obat           VARCHAR(100) NOT NULL,
  jenis               VARCHAR(50)  NULL,
  bentuk              VARCHAR(50)  NULL,
  satuan              VARCHAR(30)  NULL,
  harga_satuan        DECIMAL(12,2) NOT NULL DEFAULT 0,   -- harga jual per satuan stok
  stok                INT NOT NULL DEFAULT 0,
  tanggal_kedaluwarsa DATE NULL,
  stok_minimum        INT NOT NULL DEFAULT 10,
  keterangan          TEXT NULL,
  PRIMARY KEY (kode_obat),
  KEY idx_obat_nama (nama_obat)
) ENGINE=InnoDB;

-- =====================================================================
-- 7. LAYANAN TAMBAHAN (tindakan tambahan di luar tarif pelayanan)
-- =====================================================================
CREATE TABLE layanan_tambahan (
  id_layanan_tambahan INT NOT NULL AUTO_INCREMENT,
  nama_layanan        VARCHAR(100) NOT NULL,
  tarif               DECIMAL(12,2) NOT NULL DEFAULT 0,
  keterangan          TEXT NULL,
  PRIMARY KEY (id_layanan_tambahan),
  UNIQUE KEY uq_layanan_tambahan_nama (nama_layanan)
) ENGINE=InnoDB;

-- =====================================================================
-- 8. PENDAFTARAN
--    id_rme dilengkapi saat dokter membuat rekam medis (FK ditambahkan
--    di bawah karena rekam_medis juga mengacu ke pendaftaran).
-- =====================================================================
CREATE TABLE pendaftaran (
  id_pendaftaran     INT NOT NULL AUTO_INCREMENT,
  no_rm              VARCHAR(20) NOT NULL,
  kode_admin         VARCHAR(20) NOT NULL,
  id_pelayanan       INT NOT NULL,
  kode_dokter        VARCHAR(20) NULL,   -- dokter yang dipilih menangani pelayanan (NULL = data lama)
  id_rme             INT NULL,
  tanggal_daftar     DATE NOT NULL,
  no_antrean         VARCHAR(10) NOT NULL,
  jenis_penjamin     ENUM('Umum','BPJS','Asuransi') NOT NULL DEFAULT 'Umum',
  jenis_pelayanan    ENUM('Rawat Jalan','Rawat Inap') NOT NULL DEFAULT 'Rawat Jalan',
  status_pendaftaran ENUM('Menunggu Pengkajian','Sedang Dikaji','Menunggu Dokter','Sedang Diperiksa',
                          'Selesai Pemeriksaan','Menunggu Obat','Obat Diproses','Menunggu Pembayaran',
                          'Rawat Inap','Selesai','Dibatalkan') NOT NULL DEFAULT 'Menunggu Pengkajian',
  PRIMARY KEY (id_pendaftaran),
  UNIQUE KEY uq_pendaftaran_antrean (tanggal_daftar, no_antrean),
  UNIQUE KEY uq_pendaftaran_rme (id_rme),
  KEY idx_pendaftaran_no_rm (no_rm),
  KEY idx_pendaftaran_kode_admin (kode_admin),
  KEY idx_pendaftaran_kode_dokter (kode_dokter),
  KEY idx_pendaftaran_pelayanan (id_pelayanan),
  KEY idx_pendaftaran_status (status_pendaftaran),
  CONSTRAINT fk_pendaftaran_no_rm      FOREIGN KEY (no_rm)        REFERENCES pasien (no_rm),
  CONSTRAINT fk_pendaftaran_kode_admin FOREIGN KEY (kode_admin)   REFERENCES karyawan (kode_karyawan),
  CONSTRAINT fk_pendaftaran_pelayanan  FOREIGN KEY (id_pelayanan) REFERENCES pelayanan (id_pelayanan),
  CONSTRAINT fk_pendaftaran_kode_dokter FOREIGN KEY (kode_dokter) REFERENCES dokter (kode_karyawan)
) ENGINE=InnoDB;

-- =====================================================================
-- 9. REKAM MEDIS (satu RME per pendaftaran)
-- =====================================================================
CREATE TABLE rekam_medis (
  id_rme           INT NOT NULL AUTO_INCREMENT,
  id_pendaftaran   INT NOT NULL,
  kode_dokter      VARCHAR(20) NOT NULL,
  tanggal_rme      DATETIME NOT NULL,
  keluhan_utama    TEXT NULL,
  diagnosis        TEXT NULL,
  diagnosis_banding TEXT NULL,
  riwayat_alergi   TEXT NULL,
  rencana_terapi   TEXT NULL,
  tindakan         TEXT NULL,
  catatan          TEXT NULL,
  PRIMARY KEY (id_rme),
  UNIQUE KEY uq_rme_pendaftaran (id_pendaftaran),
  KEY idx_rme_kode_dokter (kode_dokter),
  CONSTRAINT fk_rme_pendaftaran FOREIGN KEY (id_pendaftaran) REFERENCES pendaftaran (id_pendaftaran),
  CONSTRAINT fk_rme_kode_dokter FOREIGN KEY (kode_dokter)    REFERENCES dokter (kode_karyawan)
) ENGINE=InnoDB;

ALTER TABLE pendaftaran
  ADD CONSTRAINT fk_pendaftaran_rme FOREIGN KEY (id_rme) REFERENCES rekam_medis (id_rme) ON DELETE SET NULL;

-- =====================================================================
-- 10. PENGKAJIAN (satu pengkajian per pendaftaran)
-- =====================================================================
CREATE TABLE pengkajian (
  id_pengkajian             INT NOT NULL AUTO_INCREMENT,
  id_pendaftaran            INT NOT NULL,
  kode_karyawan             VARCHAR(20) NOT NULL,
  id_rme                    INT NULL,
  tanggal_pengkajian        DATETIME NOT NULL,
  anamnesis                 TEXT NULL,
  jenis_anamnesis           ENUM('Autoanamnesis','Alloanamnesis') NULL,
  keluhan_utama             TEXT NOT NULL,
  telaah                    TEXT NULL,
  obat_yang_sedang_dikonsumsi TEXT NULL,
  tekanan_darah             VARCHAR(10) NULL,
  nadi                      SMALLINT UNSIGNED NULL,
  frekuensi_napas           SMALLINT UNSIGNED NULL,
  suhu                      DECIMAL(4,1) NULL,
  gcs_e                     TINYINT UNSIGNED NULL,
  gcs_v                     TINYINT UNSIGNED NULL,
  gcs_m                     TINYINT UNSIGNED NULL,
  spo2                      TINYINT UNSIGNED NULL,
  skala_nyeri               TINYINT UNSIGNED NULL,
  pemeriksaan_fisik         TEXT NULL,
  pemeriksaan_penunjang     TEXT NULL,
  catatan                   TEXT NULL,
  PRIMARY KEY (id_pengkajian),
  UNIQUE KEY uq_pengkajian_pendaftaran (id_pendaftaran),
  KEY idx_pengkajian_kode_karyawan (kode_karyawan),
  KEY idx_pengkajian_rme (id_rme),
  CONSTRAINT fk_pengkajian_pendaftaran FOREIGN KEY (id_pendaftaran) REFERENCES pendaftaran (id_pendaftaran),
  CONSTRAINT fk_pengkajian_kode_karyawan FOREIGN KEY (kode_karyawan) REFERENCES karyawan (kode_karyawan),
  CONSTRAINT fk_pengkajian_rme         FOREIGN KEY (id_rme)         REFERENCES rekam_medis (id_rme) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
-- 11. RAWAT INAP
--     status_rawat_inap: Dirawat -> Selesai (tanggal_keluar terisi).
--     Kapasitas kamar dijaga aplikasi (jumlah pasien Dirawat <= kapasitas).
-- =====================================================================
CREATE TABLE rawat_inap (
  id_rawat_inap      INT NOT NULL AUTO_INCREMENT,
  id_pendaftaran     INT NOT NULL,
  nomor_kamar        VARCHAR(20) NOT NULL,
  kode_karyawan      VARCHAR(20) NOT NULL,
  tanggal_masuk      DATE NOT NULL,
  tanggal_keluar     DATE NULL,
  alasan_rawat_inap  TEXT NULL,
  status_rawat_inap  ENUM('Dirawat','Selesai') NOT NULL DEFAULT 'Dirawat',
  kondisi_keluar     VARCHAR(255) NULL,
  PRIMARY KEY (id_rawat_inap),
  UNIQUE KEY uq_ri_pendaftaran (id_pendaftaran),
  KEY idx_ri_nomor_kamar (nomor_kamar, status_rawat_inap),
  KEY idx_ri_kode_karyawan (kode_karyawan),
  CONSTRAINT fk_ri_pendaftaran   FOREIGN KEY (id_pendaftaran) REFERENCES pendaftaran (id_pendaftaran),
  CONSTRAINT fk_ri_nomor_kamar   FOREIGN KEY (nomor_kamar)    REFERENCES kamar (nomor_kamar),
  CONSTRAINT fk_ri_kode_karyawan FOREIGN KEY (kode_karyawan)  REFERENCES karyawan (kode_karyawan)
) ENGINE=InnoDB;

-- =====================================================================
-- 12. OBSERVASI RAWAT INAP  (HASIL PENGGABUNGAN 7 TABEL)
--     Menggantikan: tindakan_rme, rawat_inap_asupan, rawat_inap_perkembangan,
--     rawat_inap_evaluasi, rawat_inap_instruksi, rawat_inap_jadwal_obat,
--     rawat_inap_laporan  (pada versi lama bernama ri_tanda_vital, ri_asupan,
--     ri_perkembangan, ri_evaluasi, ri_instruksi, ri_jadwal_obat, ri_laporan).
--
--     Satu baris = satu catatan observasi. Jenis catatan dibedakan oleh
--     jenis_observasi; kolom yang tidak relevan untuk jenis tersebut NULL.
--     Kolom inti sesuai ERD: id_observasi, id_rawat_inap, kode_karyawan,
--     tanggal_waktu_observasi, tekanan_darah, suhu, nadi, frekuensi_napas,
--     berat_badan, tinggi_badan, pemberian_obat, catatan.
--     Catatan bersifat hanya-tambah; koreksi dibuat sebagai catatan baru.
-- =====================================================================
CREATE TABLE observasi_rawat_inap (
  id_observasi            INT NOT NULL AUTO_INCREMENT,
  id_rawat_inap           INT NOT NULL,
  kode_karyawan           VARCHAR(20) NOT NULL,        -- perawat / dokter pencatat
  jenis_observasi         ENUM('Tanda Vital','Asupan','Perkembangan','Evaluasi',
                               'Instruksi Medis','Instruksi Obat','Jadwal Obat','Laporan') NOT NULL,
  tanggal_waktu_observasi DATETIME NOT NULL,
  -- kolom inti ERD
  tekanan_darah           VARCHAR(10) NULL,            -- contoh 120/80
  suhu                    DECIMAL(4,1) NULL,
  nadi                    SMALLINT UNSIGNED NULL,
  frekuensi_napas         SMALLINT UNSIGNED NULL,
  berat_badan             DECIMAL(5,1) NULL,
  tinggi_badan            DECIMAL(5,1) NULL,
  pemberian_obat          VARCHAR(255) NULL,           -- ringkasan obat (instruksi / jadwal)
  catatan                 TEXT NULL,                   -- catatan umum / isi instruksi medis / isi laporan
  -- tanda vital tambahan (dari ri_tanda_vital)
  saturasi_oksigen        TINYINT UNSIGNED NULL,
  -- asupan (dari ri_asupan)
  jenis_asupan            ENUM('Makanan','Minuman') NULL,
  nama_asupan             VARCHAR(150) NULL,
  jumlah_asupan           VARCHAR(100) NULL,
  -- perkembangan (dari ri_perkembangan)
  keluhan                 VARCHAR(1000) NULL,
  perkembangan            VARCHAR(1000) NULL,
  tindakan_keperawatan    VARCHAR(1000) NULL,
  respons_pasien          VARCHAR(1000) NULL,
  -- evaluasi dokter (dari ri_evaluasi)
  hasil_evaluasi          VARCHAR(2000) NULL,
  diagnosis               VARCHAR(500) NULL,
  rencana                 VARCHAR(2000) NULL,
  keputusan               ENUM('Lanjut Rawat Inap','Ubah Rencana Perawatan','Boleh Pulang') NULL,
  -- instruksi dokter (dari ri_instruksi)
  kode_obat               VARCHAR(20) NULL,
  nama_obat               VARCHAR(100) NULL,
  dosis                   VARCHAR(60) NULL,
  rute                    VARCHAR(40) NULL,
  frekuensi               VARCHAR(60) NULL,
  jam_jadwal              VARCHAR(100) NULL,           -- jam HH:MM dipisah koma
  durasi_hari             SMALLINT UNSIGNED NULL,
  alasan_perubahan        VARCHAR(255) NULL,           -- alasan instruksi ini menggantikan instruksi lama
  -- jadwal pemberian obat (dari ri_jadwal_obat)
  jadwal                  DATETIME NULL,
  waktu_diberikan         DATETIME NULL,
  -- status, relasi induk, dan tindak lanjut (instruksi / jadwal / laporan)
  status_catatan          ENUM('Aktif','Diganti','Dihentikan',
                               'Menunggu','Sudah Diberikan','Ditunda','Tidak Diberikan','Dibatalkan',
                               'Baru','Ditanggapi') NULL,
  id_observasi_induk      INT NULL,                    -- instruksi yang diganti / induk jadwal / instruksi terkait laporan
  kode_karyawan_tindak    VARCHAR(20) NULL,            -- yang menghentikan / menanggapi / memberi obat
  waktu_tindak            DATETIME NULL,
  keterangan_tindak       VARCHAR(255) NULL,           -- alasan henti / keterangan jadwal
  PRIMARY KEY (id_observasi),
  UNIQUE KEY uq_observasi_jadwal (id_observasi_induk, jadwal),
  KEY idx_obs_ri (id_rawat_inap, jenis_observasi, tanggal_waktu_observasi),
  KEY idx_obs_kode_karyawan (kode_karyawan),
  KEY idx_obs_status (id_rawat_inap, status_catatan),
  KEY idx_obs_jadwal (id_rawat_inap, jadwal),
  KEY idx_obs_kode_obat (kode_obat),
  KEY idx_obs_kode_tindak (kode_karyawan_tindak),
  CONSTRAINT fk_obs_ri           FOREIGN KEY (id_rawat_inap)        REFERENCES rawat_inap (id_rawat_inap),
  CONSTRAINT fk_obs_kode_karyawan FOREIGN KEY (kode_karyawan)       REFERENCES karyawan (kode_karyawan),
  CONSTRAINT fk_obs_kode_obat    FOREIGN KEY (kode_obat)            REFERENCES obat (kode_obat),
  CONSTRAINT fk_obs_induk        FOREIGN KEY (id_observasi_induk)   REFERENCES observasi_rawat_inap (id_observasi),
  CONSTRAINT fk_obs_kode_tindak  FOREIGN KEY (kode_karyawan_tindak) REFERENCES karyawan (kode_karyawan)
) ENGINE=InnoDB;

-- =====================================================================
-- 13. RESEP & DETAIL RESEP
--     status_resep: Draft (RME belum final, tak terlihat apoteker) ->
--     Menunggu -> Diproses (stok dikurangi) -> Selesai | Dibatalkan
-- =====================================================================
CREATE TABLE resep (
  id_resep      INT NOT NULL AUTO_INCREMENT,
  id_rme        INT NOT NULL,
  kode_dokter   VARCHAR(20) NOT NULL,
  tanggal_resep DATE NOT NULL,
  catatan       TEXT NULL,
  status_resep  ENUM('Draft','Menunggu','Diproses','Selesai','Dibatalkan') NOT NULL DEFAULT 'Menunggu',
  PRIMARY KEY (id_resep),
  KEY idx_resep_rme (id_rme),
  KEY idx_resep_kode_dokter (kode_dokter),
  KEY idx_resep_status (status_resep, tanggal_resep),
  CONSTRAINT fk_resep_rme        FOREIGN KEY (id_rme)      REFERENCES rekam_medis (id_rme),
  CONSTRAINT fk_resep_kode_dokter FOREIGN KEY (kode_dokter) REFERENCES dokter (kode_karyawan)
) ENGINE=InnoDB;

CREATE TABLE detail_resep (
  id_detail_resep INT NOT NULL AUTO_INCREMENT,
  id_resep        INT NOT NULL,
  kode_obat       VARCHAR(20) NOT NULL,
  dosis           VARCHAR(60)  NULL,
  aturan_pakai    VARCHAR(100) NULL,
  jumlah          INT NOT NULL,
  durasi          VARCHAR(40)  NULL,
  PRIMARY KEY (id_detail_resep),
  KEY idx_dr_resep (id_resep),
  KEY idx_dr_kode_obat (kode_obat),
  CONSTRAINT fk_dr_resep     FOREIGN KEY (id_resep)  REFERENCES resep (id_resep) ON DELETE CASCADE,
  CONSTRAINT fk_dr_kode_obat FOREIGN KEY (kode_obat) REFERENCES obat (kode_obat)
) ENGINE=InnoDB;

-- =====================================================================
-- 14. MUTASI OBAT (riwayat stok)
--     jumlah selalu positif; arah ditentukan jenis_mutasi.
--     Koreksi: jumlah = selisih bertanda (boleh negatif).
-- =====================================================================
CREATE TABLE mutasi_obat (
  id_mutasi      BIGINT NOT NULL AUTO_INCREMENT,
  kode_obat      VARCHAR(20) NOT NULL,
  kode_apoteker  VARCHAR(20) NOT NULL,
  tanggal_mutasi DATETIME NOT NULL,
  jenis_mutasi   ENUM('Keluar','Masuk','Koreksi') NOT NULL,
  jumlah         INT NOT NULL,
  keterangan     VARCHAR(255) NULL,
  PRIMARY KEY (id_mutasi),
  KEY idx_mutasi_kode_obat (kode_obat, tanggal_mutasi),
  KEY idx_mutasi_kode_apoteker (kode_apoteker),
  CONSTRAINT fk_mutasi_kode_obat     FOREIGN KEY (kode_obat)     REFERENCES obat (kode_obat),
  CONSTRAINT fk_mutasi_kode_apoteker FOREIGN KEY (kode_apoteker) REFERENCES karyawan (kode_karyawan)
) ENGINE=InnoDB;

-- =====================================================================
-- 15. TAGIHAN, DETIL TAGIHAN, PEMBAYARAN
--     status_tagihan: Draft (tindakan sudah dicatat dokter, belum masuk
--     kasir) -> Belum Lunas -> Lunas.
--     detil_tagihan: satu baris per komponen (pelayanan, obat, layanan
--     tambahan, kamar rawat inap, biaya lain).
-- =====================================================================
CREATE TABLE tagihan (
  id_tagihan      INT NOT NULL AUTO_INCREMENT,
  id_pendaftaran  INT NOT NULL,
  kode_karyawan   VARCHAR(20) NOT NULL,
  tanggal_tagihan DATETIME NOT NULL,
  total_tagihan   DECIMAL(14,2) NOT NULL DEFAULT 0,
  status_tagihan  ENUM('Draft','Belum Lunas','Lunas') NOT NULL DEFAULT 'Belum Lunas',
  PRIMARY KEY (id_tagihan),
  UNIQUE KEY uq_tagihan_pendaftaran (id_pendaftaran),
  KEY idx_tagihan_kode_karyawan (kode_karyawan),
  KEY idx_tagihan_status (status_tagihan),
  CONSTRAINT fk_tagihan_pendaftaran    FOREIGN KEY (id_pendaftaran) REFERENCES pendaftaran (id_pendaftaran),
  CONSTRAINT fk_tagihan_kode_karyawan  FOREIGN KEY (kode_karyawan)  REFERENCES karyawan (kode_karyawan)
) ENGINE=InnoDB;

CREATE TABLE detil_tagihan (
  id_detail_tagihan   INT NOT NULL AUTO_INCREMENT,
  id_tagihan          INT NOT NULL,
  kode_obat           VARCHAR(20) NULL,
  id_pelayanan        INT NULL,
  id_layanan_tambahan INT NULL,
  deskripsi           VARCHAR(255) NOT NULL,
  jumlah              INT NOT NULL DEFAULT 1,
  harga_satuan        DECIMAL(12,2) NOT NULL DEFAULT 0,
  subtotal            DECIMAL(14,2) NOT NULL DEFAULT 0,
  keterangan          VARCHAR(255) NULL,
  PRIMARY KEY (id_detail_tagihan),
  KEY idx_dt_tagihan (id_tagihan),
  KEY idx_dt_kode_obat (kode_obat),
  KEY idx_dt_pelayanan (id_pelayanan),
  KEY idx_dt_layanan (id_layanan_tambahan),
  CONSTRAINT fk_dt_tagihan   FOREIGN KEY (id_tagihan)          REFERENCES tagihan (id_tagihan) ON DELETE CASCADE,
  CONSTRAINT fk_dt_kode_obat FOREIGN KEY (kode_obat)           REFERENCES obat (kode_obat),
  CONSTRAINT fk_dt_pelayanan FOREIGN KEY (id_pelayanan)        REFERENCES pelayanan (id_pelayanan),
  CONSTRAINT fk_dt_layanan   FOREIGN KEY (id_layanan_tambahan) REFERENCES layanan_tambahan (id_layanan_tambahan)
) ENGINE=InnoDB;

CREATE TABLE pembayaran (
  id_pembayaran     INT NOT NULL AUTO_INCREMENT,
  id_tagihan        INT NOT NULL,
  kode_admin        VARCHAR(20) NOT NULL,
  tanggal_bayar     DATETIME NOT NULL,
  jumlah_bayar      DECIMAL(14,2) NOT NULL,
  metode_pembayaran VARCHAR(30) NOT NULL DEFAULT 'Tunai',
  keterangan        VARCHAR(255) NULL,
  PRIMARY KEY (id_pembayaran),
  UNIQUE KEY uq_pembayaran_tagihan (id_tagihan),
  KEY idx_pembayaran_kode_admin (kode_admin),
  KEY idx_pembayaran_tanggal (tanggal_bayar),
  CONSTRAINT fk_pembayaran_tagihan FOREIGN KEY (id_tagihan) REFERENCES tagihan (id_tagihan),
  CONSTRAINT fk_pembayaran_kode_admin FOREIGN KEY (kode_admin) REFERENCES karyawan (kode_karyawan)
) ENGINE=InnoDB;

-- =====================================================================
-- 16. TABEL PENDUKUNG (dipertahankan): login_logs, audit_log, notifikasi
--     Kolom kode_karyawan mengacu ke karyawan (akun login kini ada di karyawan).
-- =====================================================================
CREATE TABLE login_logs (
  id_login        INT NOT NULL AUTO_INCREMENT,
  kode_karyawan   VARCHAR(20) NULL,
  username_input  VARCHAR(50) NULL,
  tanggal         DATE NOT NULL,
  waktu           TIME NOT NULL,
  status          ENUM('berhasil','gagal') NOT NULL,
  ip_address      VARCHAR(45) NULL,
  PRIMARY KEY (id_login),
  KEY idx_login_tanggal (tanggal),
  KEY idx_login_kode_karyawan (kode_karyawan),
  KEY idx_login_username (username_input, status),
  CONSTRAINT fk_login_kode_karyawan FOREIGN KEY (kode_karyawan) REFERENCES karyawan (kode_karyawan) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE audit_log (
  id_audit     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode_karyawan VARCHAR(20) NULL,
  username     VARCHAR(50) NULL,
  role         VARCHAR(20) NULL,
  aktivitas    VARCHAR(100) NOT NULL,
  entitas      VARCHAR(50) NULL,
  entitas_id   VARCHAR(30) NULL,   -- ID/kode entitas (no_rm, kode_karyawan, kode_obat, nomor_kamar, atau ID angka)
  detail       TEXT NULL,
  ip_address   VARCHAR(45) NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_audit),
  KEY idx_audit_waktu (created_at),
  KEY idx_audit_kode_karyawan (kode_karyawan),
  KEY idx_audit_entitas (entitas, entitas_id),
  CONSTRAINT fk_audit_kode_karyawan FOREIGN KEY (kode_karyawan) REFERENCES karyawan (kode_karyawan) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE notifikasi (
  id_notifikasi INT NOT NULL AUTO_INCREMENT,
  kode_karyawan VARCHAR(20) NOT NULL,
  judul         VARCHAR(150) NOT NULL,
  pesan         TEXT NOT NULL,
  status_baca   ENUM('Belum Dibaca','Sudah Dibaca') NOT NULL DEFAULT 'Belum Dibaca',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_notifikasi),
  KEY idx_notif_kode_karyawan (kode_karyawan, status_baca),
  CONSTRAINT fk_notif_kode_karyawan FOREIGN KEY (kode_karyawan) REFERENCES karyawan (kode_karyawan) ON DELETE CASCADE
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- DATA AWAL (seed)
-- Password semua akun awal: sehati123 (wajib diganti saat login pertama;
-- aplikasi mendeteksi password bawaan, tidak perlu kolom khusus).
-- =====================================================================
SET @hash = '$2y$10$E/CdkxTmAhfS.5XuPDr2FurZdsIsb.RWIMUntiPgY8J5rt9IVsiV2';

INSERT INTO karyawan (kode_karyawan, kategori, nama, jabatan, no_hp, username, password_hash, status_aktif) VALUES
('K001', 'Medis',           'Dr. Andi',       'Dokter',   '081200000001', 'dokter.andi',   @hash, 'Aktif'),
('K002', 'Medis',           'Dr. Sinta',      'Dokter',   '081200000002', 'dokter.sinta',  @hash, 'Aktif'),
('K003', 'Medis',           'Rina',           'Perawat',  '081200000003', 'perawat.rina',  @hash, 'Aktif'),
('K004', 'Medis',           'Deni',           'Perawat',  '081200000004', 'perawat.deni',  @hash, 'Aktif'),
('K005', 'Non Medis',       'Budi',           'Admin',    '081200000005', NULL,            NULL,  'Aktif'),
('K006', 'Penunjang Medis', 'Ani',            'Apoteker', '081200000006', 'apoteker.ani',  @hash, 'Aktif'),
('K007', 'Non Medis',       'Admin Klinik',   'Admin',    '08123454345',           'admin',         @hash, 'Aktif'),
('K008', 'Non Medis',       'Pemilik Klinik', 'Pemilik',  '081234567865',           'pemilik',       @hash, 'Aktif');

INSERT INTO dokter (kode_karyawan, kategori_dokter, keterangan)
SELECT kode_karyawan, CASE kode_karyawan WHEN 'K001' THEN 'Dokter Umum' ELSE 'Dokter Gigi' END, NULL
FROM karyawan WHERE jabatan = 'Dokter';

INSERT INTO pelayanan (nama_terapi, kategori, tarif, keterangan) VALUES
('KTGD',                        'Gawat Darurat', 0, 'Lantai 1'),
('Poli KIA',                    'Rawat Jalan',   0, 'Lantai 1'),
('Poli Gigi',                   'Rawat Jalan',   0, 'Lantai 1'),
('Persalinan',                  'Persalinan',    0, 'Lantai 1'),
('Imunisasi',                   'Rawat Jalan',   0, 'Lantai 1'),
('KB',                          'Rawat Jalan',   0, 'Lantai 1'),
('ANC (Pemeriksaan Kehamilan)', 'Rawat Jalan',   0, 'Lantai 1'),
('Pemeriksaan Lab Sederhana',   'Penunjang',     0, 'Lantai 1');

-- Contoh kewenangan dokter (dapat diubah di Data Karyawan > Edit):
-- Dr. Andi (Dokter Umum): KTGD, Poli KIA, Imunisasi, KB, ANC, Lab
-- Dr. Sinta (Dokter Gigi): Poli KIA, Poli Gigi, Persalinan, Imunisasi, KB, ANC
INSERT INTO dokter_pelayanan (kode_dokter, id_terapi)
SELECT d.kode_karyawan, p.id_pelayanan FROM dokter d
JOIN karyawan k ON k.kode_karyawan = d.kode_karyawan JOIN pelayanan p
WHERE (k.kode_karyawan = 'K001' AND p.nama_terapi IN ('KTGD','Poli KIA','Imunisasi','KB','ANC (Pemeriksaan Kehamilan)','Pemeriksaan Lab Sederhana'))
   OR (k.kode_karyawan = 'K002' AND p.nama_terapi IN ('Poli KIA','Poli Gigi','Persalinan','Imunisasi','KB','ANC (Pemeriksaan Kehamilan)'));

INSERT INTO layanan_tambahan (nama_layanan, tarif, keterangan) VALUES
('Pemeriksaan Gigi', 0, 'Tindakan tambahan Poli Gigi'),
('Tambal Gigi',      0, 'Tindakan tambahan Poli Gigi'),
('Cabut Gigi',       0, 'Tindakan tambahan Poli Gigi');

-- Harga per hari = contoh awal, ubah di Data Kamar sesuai tarif klinik.
INSERT INTO kamar (nomor_kamar, nama_ruangan, kapasitas, harga_per_hari) VALUES
('K-01', 'Kamar 1',        1, 250000),
('K-02', 'Kamar 2',        1, 250000),
('K-03', 'Kamar Bangsal',  4, 120000);

-- Harga satuan = contoh awal (per satuan stok), ubah di Data Obat sesuai harga jual klinik.
INSERT INTO obat (kode_obat, nama_obat, jenis, bentuk, satuan, harga_satuan, stok, tanggal_kedaluwarsa, stok_minimum, keterangan) VALUES
('OB001', 'Paracetamol',      'Analgesik / Antipiretik', 'Tablet', 'Strip',  5000, 100, '2027-06-30', 20, NULL),
('OB002', 'Amoxicillin',      'Antibiotik',              'Tablet', 'Strip', 12000,  80, '2027-05-31', 20, NULL),
('OB003', 'Vitamin C',        'Vitamin',                 'Tablet', 'Botol', 25000,  50, '2027-08-31', 15, NULL),
('OB004', 'Antasida',         'Antasida',                'Tablet', 'Strip',  4000,  40, '2027-04-30', 10, NULL),
('OB005', 'Obat Batuk Sirup', 'Ekspektoran',             'Sirup',  'Botol', 18000,  25, '2027-03-31', 10, NULL);

-- Stok awal dicatat sebagai mutasi masuk (oleh apoteker Ani) agar riwayat stok konsisten.
INSERT INTO mutasi_obat (kode_obat, kode_apoteker, tanggal_mutasi, jenis_mutasi, jumlah, keterangan)
SELECT o.kode_obat, 'K006', NOW(), 'Masuk', o.stok, 'Stok awal'
FROM obat o;
