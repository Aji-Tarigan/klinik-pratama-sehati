# Laporan Refactoring — Klinik Pratama Sehati

Tanggal: 09 November 2026 · Backup sebelum perubahan: `backup_sebelum_refactor.zip` (salinan utuh proyek tahap ERD).

## 1. Struktur folder SEBELUM refactoring

```
├── admin/   (55 berkas)
├── apoteker/   (5 berkas)
├── auth/   (3 berkas)
├── backend/
│   ├── config/
│   │   └── database.php
│   ├── controllers/   (103 berkas)
│   ├── core/
│   │   ├── auth_check.php
│   │   ├── functions.php
│   │   ├── role_check.php
│   │   ├── session.php
│   │   └── validasi.php
│   ├── services/
│   │   ├── farmasi.php
│   │   ├── laporan_util.php
│   │   ├── layanan_tambahan.php
│   │   ├── obat_helper.php
│   │   ├── pelayanan.php
│   │   ├── rawat_inap_klinis.php
│   │   ├── rme.php
│   │   └── tagihan.php
│   └── .htaccess
├── database/
│   ├── .htaccess
│   └── klinik_pratama_sehati.sql
├── docs/
│   ├── .htaccess
│   └── BACKUP.md
├── dokter/   (9 berkas)
├── frontend/
│   ├── assets/   (3 berkas)
│   ├── components/
│   │   ├── .htaccess
│   │   ├── form_karyawan.php
│   │   ├── form_obat.php
│   │   └── form_pasien.php
│   ├── layouts/
│   │   ├── .htaccess
│   │   ├── akses_ditolak.php
│   │   ├── footer.php
│   │   ├── header.php
│   │   ├── laporan_header.php
│   │   └── sidebar.php
│   └── views/   (76 berkas)
├── pemilik/   (16 berkas)
├── perawat/   (7 berkas)
├── tests/
│   ├── .htaccess
│   ├── cek_erd.py
│   ├── crawl_test.py
│   └── e2e_test.py
├── .htaccess
├── audit_log.php
├── index.php
├── laporan_pelayanan.php
├── laporan_penggunaan_obat.php
├── notifikasi.php
├── pasien_detail.php
├── profile.php
├── README.md
├── RINGKASAN_PERUBAHAN.md
└── stok_log.php
```

Di root juga terdapat 8 berkas rute tipis (`index.php`, `audit_log.php`, `laporan_pelayanan.php`, `laporan_penggunaan_obat.php`, `notifikasi.php`, `pasien_detail.php`, `profile.php`, `stok_log.php`) dan 6 folder role/auth yang berisi 95 berkas rute tipis lagi (masing-masing 3 baris yang memanggil controller + view):
```
  admin/ ... (rute tipis 3 baris)
  apoteker/ ... (rute tipis 3 baris)
  auth/ ... (rute tipis 3 baris)
  dokter/ ... (rute tipis 3 baris)
  perawat/ ... (rute tipis 3 baris)
  pemilik/ ... (rute tipis 3 baris)
```
Masalah struktur: berkas PHP & folder role menumpuk di root; library dicampur di `backend/core` dan `backend/services` (query, aturan bisnis, dan pembangun HTML dalam satu berkas); tidak ada front controller, model, middleware, maupun `.env`.

## 2. Struktur folder SESUDAH refactoring

```
├── backend/
│   ├── config/
│   │   ├── app.php
│   │   ├── database.php
│   │   └── env.php
│   ├── controllers/   (89 berkas)
│   ├── helpers/
│   │   ├── database.php
│   │   ├── format.php
│   │   ├── laporan.php
│   │   ├── obat.php
│   │   ├── rme.php
│   │   ├── security.php
│   │   └── validasi.php
│   ├── middleware/
│   │   ├── auth.php
│   │   ├── role.php
│   │   └── session.php
│   ├── models/
│   │   ├── audit_log.php
│   │   ├── dokter.php
│   │   ├── kamar.php
│   │   ├── karyawan.php
│   │   ├── layanan_tambahan.php
│   │   ├── mutasi_obat.php
│   │   ├── notifikasi.php
│   │   ├── observasi_rawat_inap.php
│   │   ├── pasien.php
│   │   ├── pendaftaran.php
│   │   ├── rekam_medis.php
│   │   ├── resep.php
│   │   └── tagihan.php
│   ├── routes/
│   │   ├── router.php
│   │   └── web.php
│   ├── services/
│   │   ├── farmasi.php
│   │   ├── layanan_tambahan.php
│   │   ├── notifikasi.php
│   │   ├── pendaftaran.php
│   │   ├── rawat_inap_klinis.php
│   │   └── tagihan.php
│   ├── .htaccess
│   └── bootstrap.php
├── database/
│   ├── .htaccess
│   └── klinik_pratama_sehati.sql
├── docs/
│   ├── .htaccess
│   ├── BACKUP.md
│   ├── REFACTORING_REPORT.md
│   └── RINGKASAN_PERUBAHAN_ERD.md
├── frontend/
│   ├── components/
│   │   ├── .htaccess
│   │   ├── form_karyawan.php
│   │   ├── form_obat.php
│   │   ├── form_pasien.php
│   │   ├── laporan_filter.php
│   │   ├── rme_timeline.php
│   │   └── ui.php
│   ├── layouts/
│   │   ├── .htaccess
│   │   ├── 404.php
│   │   ├── akses_ditolak.php
│   │   ├── footer.php
│   │   ├── header.php
│   │   ├── laporan_header.php
│   │   └── sidebar.php
│   └── views/   (71 berkas)
├── public/
│   ├── assets/   (3 berkas)
│   ├── .htaccess
│   └── index.php
├── storage/
│   ├── logs/
│   │   ├── .gitignore
│   │   ├── .gitkeep
│   │   └── app.log
│   └── .htaccess
├── tests/
│   ├── .htaccess
│   ├── cek_erd.py
│   ├── crawl_test.py
│   ├── e2e_test.py
│   ├── lint.sh
│   └── run_all.sh
├── .env
├── .env.example
├── .gitignore
├── .htaccess
├── composer.json
└── README.md
```

Folder dari target yang **sengaja tidak dibuat** karena tidak dibutuhkan (tidak ada isinya): `database/migrations`, `database/seeds` (skema + seed satu berkas SQL utuh sesuai permintaan sebelumnya), `storage/uploads`, `storage/exports` (aplikasi tidak memiliki fitur unggah berkas; ekspor CSV dikirim langsung ke browser), `public/assets/fonts` (tidak ada font lokal). Folder tersebut cukup dibuat bila fitur terkait ditambahkan; `.gitignore` sudah menyiapkan aturannya.

Pembagian tanggung jawab:

| Lapisan | Isi |
|---|---|
| `public/` | satu-satunya document root: `index.php` (front controller), `.htaccess`, `assets/` (css, js, images) |
| `backend/config` | `env.php` (pemuat .env), `app.php` (konstanta, galat, zona waktu), `database.php` (satu-satunya tempat kredensial DB) |
| `backend/routes` | `web.php` (tabel 103 rute: controller, view, auth, roles, redirect), `router.php` (resolusi URL) |
| `backend/middleware` | `session.php`, `auth.php` (login, akun aktif, wajib ganti password), `role.php` (otorisasi per rute) |
| `backend/controllers` | logika halaman, validasi input, pemanggilan model/service, penyiapan data untuk view |
| `backend/models` | akses data (query SQL) per entitas |
| `backend/services` | proses bisnis & transaksi: farmasi, tagihan/pembayaran, rawat inap, notifikasi otomatis |
| `backend/helpers` | fungsi murni/bantu: format, keamanan (CSRF, flash, redirect), validasi, laporan, obat |
| `frontend/views` | HTML (PHP view) per role: auth, admin, dokter, perawat, apoteker, pemilik, plus `laporan/` dan `login_logs/` yang dipakai bersama |
| `frontend/layouts`, `frontend/components` | header/sidebar/footer/404/akses ditolak; form + pembangun HTML (`ui.php`, `rme_timeline.php`, `laporan_filter.php`) |
| `storage/logs` | `app.log` (galat PHP/DB dicatat di sini, tidak ditampilkan ke pengguna) |

Alur permintaan: `public/index.php` → `bootstrap` (env, config, helpers, models, services, session, komponen tampilan) → `resolveRoute()` → middleware `auth` + `role` (bila rute meminta) → controller → view.

## 3. Daftar file yang dipindahkan / dipecah

| Dari | Ke | Catatan |
|---|---|---|
| config/database.php (versi tahap ERD: backend/config/database.php) | backend/config/{env,app,database}.php | dipecah: .env loader, konfigurasi aplikasi, koneksi |
| backend/core/session.php | backend/middleware/session.php | dipindah |
| backend/core/auth_check.php | backend/middleware/auth.php | dipindah; dijalankan front controller untuk rute auth=true |
| backend/core/role_check.php | backend/middleware/role.php | dipindah; roles dibaca dari routes/web.php |
| backend/core/functions.php | backend/helpers/{format,security,database}.php + backend/models/{audit_log,notifikasi,pasien,pendaftaran,karyawan}.php + backend/services/{notifikasi,pendaftaran}.php + frontend/components/ui.php | dipecah per tanggung jawab (lihat tabel fungsi) |
| backend/core/validasi.php | backend/helpers/validasi.php (+ pembangun HTML galat ke frontend/components/ui.php) | dipindah |
| backend/services/pelayanan.php | backend/models/dokter.php | dipindah (isinya murni akses data) |
| backend/services/obat_helper.php | backend/helpers/obat.php | dipindah |
| backend/services/rme.php | backend/models/rekam_medis.php + backend/helpers/rme.php + frontend/components/rme_timeline.php | dipecah (query / helper / HTML) |
| backend/services/laporan_util.php | backend/helpers/laporan.php + frontend/components/laporan_filter.php | dipecah (logika / HTML) |
| backend/services/farmasi.php | backend/services/farmasi.php + backend/models/{resep,mutasi_obat}.php | query dipisah ke model; transaksi tetap di service |
| backend/services/tagihan.php | backend/services/tagihan.php + backend/models/tagihan.php | query/konstanta dipisah ke model |
| backend/services/layanan_tambahan.php | backend/services/layanan_tambahan.php + backend/models/layanan_tambahan.php | query dipisah ke model |
| backend/services/rawat_inap_klinis.php | backend/services/rawat_inap_klinis.php + backend/models/{observasi_rawat_inap,kamar}.php + frontend/components/ui.php (badge/banner) | query dipisah ke model; aturan & transaksi tetap di service |
| frontend/assets/css, js | public/assets/css, js | dipindah ke document root |
| frontend/assets/img/logo.png | public/assets/images/logo.png | dipindah + folder img -> images; semua referensi diperbarui |
| index.php, audit_log.php, laporan_pelayanan.php, laporan_penggunaan_obat.php, notifikasi.php, pasien_detail.php, profile.php, stok_log.php, auth/*, admin/*, dokter/*, perawat/*, apoteker/*, pemilik/* (103 berkas rute tipis di root) | backend/routes/web.php (tabel rute) + public/index.php (front controller) | semua berkas rute tipis dihapus dari root; URL tetap sama |

### Pemetaan fungsi (tiap fungsi/konstanta tepat satu lokasi)
Jumlah entri: 178.

| Fungsi / konstanta | Dari | Ke |
|---|---|---|
| `PASSWORD_BAWAAN()` | core/functions.php | `backend/helpers/security.php` |
| `STATUS_PELAYANAN()` | core/functions.php | `backend/helpers/format.php` |
| `STATUS_SUDAH_PERIKSA()` | core/functions.php | `backend/helpers/format.php` |
| `auditLog()` | core/functions.php | `backend/models/audit_log.php` |
| `badgeStatusPelayanan()` | core/functions.php | `frontend/components/ui.php` |
| `badgeStatusResep()` | core/functions.php | `frontend/components/ui.php` |
| `broadcastNotifikasi()` | core/functions.php | `backend/models/notifikasi.php` |
| `buatNotifikasi()` | core/functions.php | `backend/models/notifikasi.php` |
| `buatPembayaranOtomatis()` | core/functions.php | `backend/services/pendaftaran.php` |
| `clientIp()` | core/functions.php | `backend/helpers/security.php` |
| `csrfField()` | core/functions.php | `frontend/components/ui.php` |
| `csrfToken()` | core/functions.php | `backend/helpers/security.php` |
| `dashboardPath()` | core/functions.php | `backend/helpers/security.php` |
| `e()` | core/functions.php | `backend/helpers/format.php` |
| `flash()` | core/functions.php | `backend/helpers/security.php` |
| `formTokenBaru()` | core/functions.php | `backend/helpers/security.php` |
| `formTokenField()` | core/functions.php | `frontend/components/ui.php` |
| `formTokenPakai()` | core/functions.php | `backend/helpers/security.php` |
| `formatRupiah()` | core/functions.php | `backend/helpers/format.php` |
| `formatTanggal()` | core/functions.php | `backend/helpers/format.php` |
| `generateKode()` | core/functions.php | `backend/models/karyawan.php` |
| `generateNoRM()` | core/functions.php | `backend/models/pasien.php` |
| `getFlash()` | core/functions.php | `backend/helpers/security.php` |
| `idDokterDariKaryawan()` | core/functions.php | `backend/models/karyawan.php` |
| `idDokterLogin()` | core/functions.php | `backend/helpers/security.php` |
| `inList()` | core/functions.php | `backend/helpers/format.php` |
| `jabatanUntukRole()` | core/functions.php | `backend/helpers/security.php` |
| `jalankanPengecekanNotifikasi()` | core/functions.php | `backend/services/notifikasi.php` |
| `jumlahNotifikasiBelumDibaca()` | core/functions.php | `backend/models/notifikasi.php` |
| `karyawanUntukAkun()` | core/functions.php | `backend/models/karyawan.php` |
| `kategoriUntukJabatan()` | core/functions.php | `backend/helpers/security.php` |
| `masihPasswordBawaan()` | core/functions.php | `backend/helpers/security.php` |
| `nomorAntreanBaru()` | core/functions.php | `backend/models/pendaftaran.php` |
| `notifikasiTerbaru()` | core/functions.php | `backend/models/notifikasi.php` |
| `postButton()` | core/functions.php | `frontend/components/ui.php` |
| `redirect()` | core/functions.php | `backend/helpers/security.php` |
| `requirePost()` | core/functions.php | `backend/helpers/security.php` |
| `roleDariJabatan()` | core/functions.php | `backend/helpers/security.php` |
| `roleLabel()` | core/functions.php | `backend/helpers/format.php` |
| `selesaikanPendaftaran()` | core/functions.php | `backend/services/pendaftaran.php` |
| `selesaikanResepPendaftaran()` | core/functions.php | `backend/models/resep.php` |
| `simpanDenganRetry()` | core/functions.php | `backend/helpers/database.php` |
| `statCard()` | core/functions.php | `frontend/components/ui.php` |
| `statusStok()` | core/functions.php | `backend/helpers/format.php` |
| `umurLabel()` | core/functions.php | `backend/helpers/format.php` |
| `umurTahun()` | core/functions.php | `backend/helpers/format.php` |
| `verifyCsrf()` | core/functions.php | `backend/helpers/security.php` |
| `NIK_PANJANG()` | core/validasi.php | `backend/helpers/validasi.php` |
| `bintang()` | core/validasi.php | `frontend/components/ui.php` |
| `fc()` | core/validasi.php | `frontend/components/ui.php` |
| `fe()` | core/validasi.php | `frontend/components/ui.php` |
| `formField()` | core/validasi.php | `frontend/components/ui.php` |
| `parseNominal()` | core/validasi.php | `backend/helpers/validasi.php` |
| `pasienDenganNik()` | core/validasi.php | `backend/models/pasien.php` |
| `ringkasanGalat()` | core/validasi.php | `frontend/components/ui.php` |
| `tambahGalat()` | core/validasi.php | `backend/helpers/validasi.php` |
| `v_angka_bulat()` | core/validasi.php | `backend/helpers/validasi.php` |
| `v_kosong()` | core/validasi.php | `backend/helpers/validasi.php` |
| `v_nama()` | core/validasi.php | `backend/helpers/validasi.php` |
| `v_nik()` | core/validasi.php | `backend/helpers/validasi.php` |
| `v_nominal()` | core/validasi.php | `backend/helpers/validasi.php` |
| `v_pilihan()` | core/validasi.php | `backend/helpers/validasi.php` |
| `v_tanggal()` | core/validasi.php | `backend/helpers/validasi.php` |
| `v_tanggal_lahir()` | core/validasi.php | `backend/helpers/validasi.php` |
| `v_teks()` | core/validasi.php | `backend/helpers/validasi.php` |
| `v_telepon()` | core/validasi.php | `backend/helpers/validasi.php` |
| `v_username()` | core/validasi.php | `backend/helpers/validasi.php` |
| `validasiKaryawan()` | core/validasi.php | `backend/helpers/validasi.php` |
| `validasiPasien()` | core/validasi.php | `backend/helpers/validasi.php` |
| `ambilItemResep()` | services/farmasi.php | `backend/models/resep.php` |
| `bacaBarisResep()` | services/farmasi.php | `backend/services/farmasi.php` |
| `batalkanResep()` | services/farmasi.php | `backend/services/farmasi.php` |
| `catatStok()` | services/farmasi.php | `backend/models/mutasi_obat.php` |
| `pendaftaranDariResep()` | services/farmasi.php | `backend/models/resep.php` |
| `prosesResep()` | services/farmasi.php | `backend/services/farmasi.php` |
| `serahkanResep()` | services/farmasi.php | `backend/services/farmasi.php` |
| `simpanResepDokter()` | services/farmasi.php | `backend/services/farmasi.php` |
| `kirimCsv()` | services/laporan_util.php | `backend/helpers/laporan.php` |
| `laporanDokterId()` | services/laporan_util.php | `backend/helpers/laporan.php` |
| `laporanExportDiminta()` | services/laporan_util.php | `backend/helpers/laporan.php` |
| `laporanFilterExtraHtml()` | services/laporan_util.php | `frontend/components/laporan_filter.php` |
| `laporanPelayananId()` | services/laporan_util.php | `backend/helpers/laporan.php` |
| `laporanSyaratExtra()` | services/laporan_util.php | `backend/helpers/laporan.php` |
| `laporanTanggal()` | services/laporan_util.php | `backend/helpers/laporan.php` |
| `laporanTombolHtml()` | services/laporan_util.php | `frontend/components/laporan_filter.php` |
| `daftarLayananTambahan()` | services/layanan_tambahan.php | `backend/models/layanan_tambahan.php` |
| `simpanTindakanDokter()` | services/layanan_tambahan.php | `backend/services/layanan_tambahan.php` |
| `tindakanTerkonfirmasi()` | services/layanan_tambahan.php | `backend/models/layanan_tambahan.php` |
| `tindakanTerpilihIds()` | services/layanan_tambahan.php | `backend/models/layanan_tambahan.php` |
| `BENTUK_OBAT()` | services/obat_helper.php | `backend/helpers/obat.php` |
| `labelJumlah()` | services/obat_helper.php | `backend/helpers/obat.php` |
| `labelStok()` | services/obat_helper.php | `backend/helpers/obat.php` |
| `satuanResep()` | services/obat_helper.php | `backend/helpers/obat.php` |
| `validasiAtributObat()` | services/obat_helper.php | `backend/helpers/obat.php` |
| `PESAN_DOKTER_BELUM_ADA()` | services/pelayanan.php | `backend/models/dokter.php` |
| `daftarPelayananAktif()` | services/pelayanan.php | `backend/models/dokter.php` |
| `dokterMelayani()` | services/pelayanan.php | `backend/models/dokter.php` |
| `dokterUntukPelayanan()` | services/pelayanan.php | `backend/models/dokter.php` |
| `pastikanDokter()` | services/pelayanan.php | `backend/models/dokter.php` |
| `pelayananIdDokter()` | services/pelayanan.php | `backend/models/dokter.php` |
| `pelayananIdKaryawan()` | services/pelayanan.php | `backend/models/dokter.php` |
| `petaDokterPerPelayanan()` | services/pelayanan.php | `backend/models/dokter.php` |
| `ringkasPelayananDokter()` | services/pelayanan.php | `backend/models/dokter.php` |
| `simpanPelayananDokter()` | services/pelayanan.php | `backend/models/dokter.php` |
| `validasiPelayananDokter()` | services/pelayanan.php | `backend/models/dokter.php` |
| `DuplikatCatatanException()` | services/rawat_inap_klinis.php | `backend/services/rawat_inap_klinis.php` |
| `KEPUTUSAN_RI()` | services/rawat_inap_klinis.php | `backend/services/rawat_inap_klinis.php` |
| `MAKS_JADWAL_PER_INSTRUKSI()` | services/rawat_inap_klinis.php | `backend/services/rawat_inap_klinis.php` |
| `OBS_INSTRUKSI_DARI()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `OBS_INSTRUKSI_KOLOM()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `OBS_JADWAL_DARI()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `OBS_JADWAL_KOLOM()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `STATUS_JADWAL_AKHIR()` | services/rawat_inap_klinis.php | `backend/services/rawat_inap_klinis.php` |
| `ambilAsupan()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `ambilEpisode()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `ambilEvaluasi()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `ambilInstruksi()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `ambilInstruksiAktif()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `ambilInstruksiRiwayat()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `ambilJadwal()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `ambilJadwalBerjalan()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `ambilJadwalRiwayat()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `ambilJadwalSemua()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `ambilLaporan()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `ambilPerkembangan()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `ambilTandaVital()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `badgeEpisode()` | services/rawat_inap_klinis.php | `frontend/components/ui.php` |
| `bangunJadwal()` | services/rawat_inap_klinis.php | `backend/services/rawat_inap_klinis.php` |
| `bannerPembaruan()` | services/rawat_inap_klinis.php | `frontend/components/ui.php` |
| `batalkanJadwalMendatang()` | services/rawat_inap_klinis.php | `backend/services/rawat_inap_klinis.php` |
| `bolehPulang()` | services/rawat_inap_klinis.php | `backend/services/rawat_inap_klinis.php` |
| `daftarEpisode()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `daftarKamar()` | services/rawat_inap_klinis.php | `backend/models/kamar.php` |
| `daftarNamaObat()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `dalamEpisodeAktif()` | services/rawat_inap_klinis.php | `backend/services/rawat_inap_klinis.php` |
| `dokterBerwenang()` | services/rawat_inap_klinis.php | `backend/services/rawat_inap_klinis.php` |
| `hentikanInstruksi()` | services/rawat_inap_klinis.php | `backend/services/rawat_inap_klinis.php` |
| `keputusanTerakhir()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `kunciEpisodeAktif()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `notifDokterEpisode()` | services/rawat_inap_klinis.php | `backend/services/rawat_inap_klinis.php` |
| `notifPerawatEpisode()` | services/rawat_inap_klinis.php | `backend/services/rawat_inap_klinis.php` |
| `obsAmbil()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `parseJamJadwal()` | services/rawat_inap_klinis.php | `backend/services/rawat_inap_klinis.php` |
| `pesanGagalCatatan()` | services/rawat_inap_klinis.php | `backend/services/rawat_inap_klinis.php` |
| `petugasLogin()` | services/rawat_inap_klinis.php | `backend/helpers/security.php` |
| `simpanInstruksiBaru()` | services/rawat_inap_klinis.php | `backend/services/rawat_inap_klinis.php` |
| `statusKamar()` | services/rawat_inap_klinis.php | `backend/models/kamar.php` |
| `statusPerawatan()` | services/rawat_inap_klinis.php | `frontend/components/ui.php` |
| `tokenPembaruan()` | services/rawat_inap_klinis.php | `backend/models/observasi_rawat_inap.php` |
| `vAngka()` | services/rawat_inap_klinis.php | `backend/services/rawat_inap_klinis.php` |
| `validasiInstruksi()` | services/rawat_inap_klinis.php | `backend/services/rawat_inap_klinis.php` |
| `validasiVitalRI()` | services/rawat_inap_klinis.php | `backend/services/rawat_inap_klinis.php` |
| `validasiWaktu()` | services/rawat_inap_klinis.php | `backend/services/rawat_inap_klinis.php` |
| `waktuDb()` | services/rawat_inap_klinis.php | `backend/helpers/database.php` |
| `ambilRiwayatRme()` | services/rme.php | `backend/models/rekam_medis.php` |
| `gabungRencanaTerapi()` | services/rme.php | `backend/helpers/rme.php` |
| `pecahRencanaTerapi()` | services/rme.php | `backend/helpers/rme.php` |
| `renderRmeTimeline()` | services/rme.php | `frontend/components/rme_timeline.php` |
| `rmeBaris()` | services/rme.php | `frontend/components/rme_timeline.php` |
| `KET_BIAYA_LAIN()` | services/tagihan.php | `backend/models/tagihan.php` |
| `KET_RAWAT_INAP()` | services/tagihan.php | `backend/models/tagihan.php` |
| `METODE_BAYAR()` | services/tagihan.php | `backend/models/tagihan.php` |
| `SQL_TAGIHAN_FROM()` | services/tagihan.php | `backend/models/tagihan.php` |
| `SQL_TAGIHAN_KOLOM()` | services/tagihan.php | `backend/models/tagihan.php` |
| `buatTagihan()` | services/tagihan.php | `backend/services/tagihan.php` |
| `detilHargaEditable()` | services/tagihan.php | `backend/models/tagihan.php` |
| `hargaTerakhirKamar()` | services/tagihan.php | `backend/models/tagihan.php` |
| `hargaTerakhirObat()` | services/tagihan.php | `backend/models/tagihan.php` |
| `hitungUlangTotalTagihan()` | services/tagihan.php | `backend/models/tagihan.php` |
| `idAdminCadangan()` | services/tagihan.php | `backend/models/karyawan.php` |
| `lanjutKePembayaran()` | services/tagihan.php | `backend/services/tagihan.php` |
| `nomorInvoice()` | services/tagihan.php | `backend/models/tagihan.php` |
| `pastikanTagihan()` | services/tagihan.php | `backend/models/tagihan.php` |
| `perbaruiRincianTagihan()` | services/tagihan.php | `backend/services/tagihan.php` |
| `segarkanBiayaObat()` | services/tagihan.php | `backend/services/tagihan.php` |
| `sinkronkanDetilTagihan()` | services/tagihan.php | `backend/services/tagihan.php` |
| `terimaPembayaran()` | services/tagihan.php | `backend/services/tagihan.php` |
| `totalTagihan()` | services/tagihan.php | `backend/models/tagihan.php` |

## 4. File yang dihapus beserta alasannya

| Berkas | Alasan |
|---|---|
| admin/laporan/obat.php | Stub pengalihan (tidak ada tautan yang memakainya). Dijadikan entri "redirect" di routes/web.php agar bookmark lama tetap berfungsi. |
| backend/controllers/admin/laporan/obat.php | Isi hanya redirect -> pindah ke tabel rute. |
| admin/laporan/pendapatan.php | Stub pengalihan (tidak ada tautan yang memakainya). Dijadikan entri "redirect" di routes/web.php agar bookmark lama tetap berfungsi. |
| backend/controllers/admin/laporan/pendapatan.php | Isi hanya redirect -> pindah ke tabel rute. |
| admin/laporan/rekam_medis.php | Stub pengalihan (tidak ada tautan yang memakainya). Dijadikan entri "redirect" di routes/web.php agar bookmark lama tetap berfungsi. |
| backend/controllers/admin/laporan/rekam_medis.php | Isi hanya redirect -> pindah ke tabel rute. |
| admin/notifikasi/index.php | Stub pengalihan (tidak ada tautan yang memakainya). Dijadikan entri "redirect" di routes/web.php agar bookmark lama tetap berfungsi. |
| backend/controllers/admin/notifikasi/index.php | Isi hanya redirect -> pindah ke tabel rute. |
| admin/resep/batalkan.php | Stub pengalihan (tidak ada tautan yang memakainya). Dijadikan entri "redirect" di routes/web.php agar bookmark lama tetap berfungsi. |
| backend/controllers/admin/resep/batalkan.php | Isi hanya redirect -> pindah ke tabel rute. |
| pemilik/laporan/obat.php | Stub pengalihan (tidak ada tautan yang memakainya). Dijadikan entri "redirect" di routes/web.php agar bookmark lama tetap berfungsi. |
| backend/controllers/pemilik/laporan/obat.php | Isi hanya redirect -> pindah ke tabel rute. |
| pemilik/laporan/pendapatan.php | Stub pengalihan (tidak ada tautan yang memakainya). Dijadikan entri "redirect" di routes/web.php agar bookmark lama tetap berfungsi. |
| backend/controllers/pemilik/laporan/pendapatan.php | Isi hanya redirect -> pindah ke tabel rute. |
| pemilik/laporan/rekam_medis.php | Stub pengalihan (tidak ada tautan yang memakainya). Dijadikan entri "redirect" di routes/web.php agar bookmark lama tetap berfungsi. |
| backend/controllers/pemilik/laporan/rekam_medis.php | Isi hanya redirect -> pindah ke tabel rute. |
| pemilik/notifikasi/index.php | Stub pengalihan (tidak ada tautan yang memakainya). Dijadikan entri "redirect" di routes/web.php agar bookmark lama tetap berfungsi. |
| backend/controllers/pemilik/notifikasi/index.php | Isi hanya redirect -> pindah ke tabel rute. |
| 103 berkas rute tipis di root proyek (admin/, dokter/, perawat/, apoteker/, pemilik/, auth/, dan 8 berkas .php di root) | Digantikan front controller + tabel rute; tidak ada lagi folder role / berkas PHP di root. |
| CHANGELOG_V2.md, LAPORAN_PERBAIKAN_V3.md, REVISI_RAWAT_INAP.md, REVISI_SUBLAYANAN.md, database/migration_*.sql (tahap ERD sebelumnya) | Dokumen & migrasi skema lama; sudah tidak relevan setelah satu file SQL utuh. |
| backend/core/ (folder) | Isinya dipindah ke helpers/, middleware/, models/; folder dihapus. |
| backend/services/{pelayanan,obat_helper,rme,laporan_util}.php | Isinya dipecah ke models/helpers/frontend components (lihat tabel). |
| fungsi dokterUntukPelayanan() (di backend/models/dokter.php) | Tidak dipanggil dari mana pun (kode mati); dihapus setelah pencarian referensi. |
| fungsi pelayananIdDokter() (di backend/models/dokter.php) | Tidak dipanggil dari mana pun (kode mati); dihapus setelah pencarian referensi. |
| fungsi idDokterDariKaryawan() (di backend/models/karyawan.php) | Tidak dipanggil dari mana pun (kode mati); dihapus setelah pencarian referensi. |
| fungsi jabatanUntukRole() (di backend/helpers/security.php) | Tidak dipanggil dari mana pun (kode mati); dihapus setelah pencarian referensi. |
| fungsi v_kosong() (di backend/helpers/validasi.php) | Tidak dipanggil dari mana pun (kode mati); dihapus setelah pencarian referensi. |
| fungsi validasiAtributObat() (di backend/helpers/obat.php) | Tidak dipanggil dari mana pun (kode mati); dihapus setelah pencarian referensi. |

## 5. File yang digabung (duplikat identik)

Pada perbandingan isi (setelah menormalkan nama role), pasangan berikut **identik** dan kini memakai satu controller + satu view. Pembeda satu-satunya (role yang boleh mengakses) dipindah ke tabel rute, sehingga URL lama admin & pemilik tetap berlaku dengan hak akses yang sama seperti sebelumnya.

| URL yang dilayani | Berkas bersama |
|---|---|
| admin/laporan/pasien.php + pemilik/laporan/pasien.php | backend/controllers/laporan/pasien.php & frontend/views/laporan/pasien.php |
| admin/laporan/pemeriksaan.php + pemilik/laporan/pemeriksaan.php | backend/controllers/laporan/pemeriksaan.php & frontend/views/laporan/pemeriksaan.php |
| admin/laporan/rawat_inap.php + pemilik/laporan/rawat_inap.php | backend/controllers/laporan/rawat_inap.php & frontend/views/laporan/rawat_inap.php |
| admin/laporan/resep.php + pemilik/laporan/resep.php | backend/controllers/laporan/resep.php & frontend/views/laporan/resep.php |
| admin/login_logs/index.php + pemilik/login_logs/index.php | backend/controllers/login_logs/index.php & frontend/views/login_logs/index.php |

Tidak digabung: `*/laporan/pembayaran.php` (admin vs pemilik berbeda isi: filter dan kolom berbeda) dan `*/monitoring/*` (hanya pemilik).

## 6. File yang dipertahankan (ditinjau, tidak diubah fungsinya)

- `frontend/assets/css/style.css`, `js/script.js`, `logo.png`: tampilan tidak diubah (byte identik; hanya lokasi/nama folder). Audit CSS: 6 kelas terdefinisi tidak ditemukan di PHP/JS (`brand-tagline`, `btn-outline-info`, `kpi-icon-orange`, `kpi-icon-teal`, `sidebar-toggle-btn`, `stat-red`). **Dipertahankan** karena menghapusnya berisiko mengubah tampilan dan bisa dipakai lewat kelas dinamis — mohon ditinjau manual.
- Seluruh view (HTML) dan layout/sidebar/footer: isi tidak diubah kecuali path aset (`img/` → `images/`).
- `docs/BACKUP.md`, `database/klinik_pratama_sehati.sql` (tidak diubah), tes `cek_erd.py`, `e2e_test.py`, `crawl_test.py`.
- Semua tabel dan skema database: tidak diubah.

## 7. Perubahan konfigurasi dan routing

- **Konfigurasi** pindah ke `.env` (`.env.example` sebagai templat; `.env` di-`.gitignore`): `APP_URL`, `APP_DEBUG`, `APP_TIMEZONE`, `DB_HOST/NAME/USER/PASS`. Variabel lingkungan server yang sudah ada tidak ditimpa. Nama variabel lama (`KLINIK_DB_*`, `KLINIK_BASE_URL`, `KLINIK_DEBUG`) diganti `DB_*`, `APP_URL`, `APP_DEBUG`. Konfigurasi DB hanya dibaca di `backend/config/database.php`.
- **Galat** kini dicatat ke `storage/logs/app.log` (bukan ditampilkan) kecuali `APP_DEBUG=true`.
- **Routing**: URL tetap sama (`admin/pasien/index.php`, dst.) sehingga semua tautan, form, dan tes tetap berlaku. Tambahan: bentuk tanpa ekstensi (`admin/pasien`, `admin/pasien/index`) juga dikenali; URL yang tidak terdaftar → halaman 404; 6 URL lama yang hanya mengalihkan menjadi entri `redirect` di tabel rute.
- **Document root**: `public/`. Pada XAMPP (folder di bawah `htdocs`) `.htaccess` di akar proyek mengarahkan semua permintaan ke `public/`, sehingga alamat tetap `http://localhost/klinik-pratama-sehati/`.
- **Middleware**: pemeriksaan login/role yang dulu ditulis di setiap controller (2–3 baris × 103 berkas) kini ditentukan di tabel rute dan dijalankan satu kali oleh front controller. Controller tidak lagi memuat library satu per satu (`require_once` dihapus; `bootstrap` memuat semuanya).
- **Keamanan**: `.env`, `backend/`, `database/`, `storage/`, `docs/`, `tests/`, `composer.json`, `*.md`, `*.sql`, `*.log`, dan `frontend/{views,layouts,components}` tidak dapat diakses lewat URL (document root = `public/`; pada hosting subfolder dijaga `.htaccess` akar + `.htaccess` per folder). CSRF, hashing password, prepared statements, dan otorisasi role tidak diubah.

## 8. Hasil pengujian

Dijalankan pada struktur baru dengan **dua server**: server bawaan PHP (`php -S ... -t public public/index.php`) dan **Apache 2.4 + mod_php + mod_rewrite pada sub-folder** (menyerupai XAMPP, kredensial DB dari `.env`). Database: MariaDB 10.11, PHP 8.3.

| Pemeriksaan | Hasil |
|---|---|
| Sintaks PHP seluruh berkas (`tests/lint.sh`) | OK, tanpa galat |
| Struktur DB vs ERD (`tests/cek_erd.py`) | 22 tabel, 0 ketidaksesuaian |
| Alur lengkap (`tests/e2e_test.py`) rawat jalan, farmasi (stok/mutasi), kasir, rawat inap, kapasitas kamar, akun, log, CSRF palsu, 403/404/redirect login | **80 lulus, 0 gagal** (PHP built-in) · **80 lulus, 0 gagal** (Apache) |
| Buka semua halaman tiap role (`tests/crawl_test.py`: admin, dokter ×2, perawat, apoteker, pemilik) | **170 halaman, 0 masalah** (kedua server) |
| Galat PHP/SQL di log (`app.log` / log server) | 0 |
| Akses publik ke berkas sensitif di Apache (`.env`, `backend/`, `database/*.sql`, `storage/logs/app.log`, `composer.json`, `README.md`, `docs/`, `tests/`, `frontend/views/*`) | 403/404 (tidak terbaca) |
| Aset (`/assets/css|js|images`) | 200 |

Catatan pengujian: pada Apache, user database harus berupa akun biasa (bukan `root` socket-auth milik MariaDB Linux); di XAMPP `root` tanpa password berfungsi normal. Seluruh suite dijalankan ulang dari salinan paket final di kedua server. Tes JavaScript di browser tidak dijalankan (tidak ada browser di lingkungan uji); `script.js` tidak diubah, dan pemanggilan asetnya terverifikasi 200.

Bug yang ditemukan **oleh pengujian selama refactoring** dan sudah diperbaiki: (a) nama controller pada tabel rute memuat `.php` ganda, (b) lima view bersama memuat layout dari folder lama, (c) `layouts/akses_ditolak.php` masih memuat library lama sehingga halaman 403 fatal. Ketiganya tertangkap oleh crawler/log, lalu uji 403 ditambahkan ke e2e.

## 9. Masalah / catatan yang masih ada

1. **Folder `models` berisi fungsi prosedural**, bukan kelas, mengikuti gaya kode yang ada. Banyak controller masih memuat query SQL langsung (daftar/laporan/dashboard) — belum dipindah ke model karena risiko regresi tinggi; model baru mencakup query yang dipakai ulang. Disarankan dipindah bertahap.
2. **View masih berisi PHP untuk menampilkan data** (loop/echo) dan beberapa komponen form memanggil helper; ini wajar pada PHP View (sesuai permintaan), tetapi bukan template engine.
3. **Folder `storage/uploads` dan `exports` tidak dibuat** (tidak ada fitur unggah/ekspor berkas). Bila fitur unggah ditambahkan, validasi tipe/ukuran/nama berkas perlu dibuat — saat ini tidak ada kode unggah yang dapat divalidasi.
4. **Tes JavaScript/UI di browser tidak diotomatisasi** — hanya pemeriksaan HTTP (status, error PHP/SQL, alur data). Mohon cek visual cepat di browser setelah deploy.
5. 6 kelas CSS tidak terpakai (lihat bagian 6) dan `composer.json` tidak memiliki dependensi paket (hanya deklarasi versi PHP/ekstensi dan skrip `lint`/`test`/`serve`); `composer install` tidak diperlukan.
6. XAMPP: pastikan modul `mod_rewrite` aktif dan `AllowOverride All` untuk `htdocs` (bawaan XAMPP). Tanpa itu `.htaccess` tidak berlaku — sebaiknya arahkan Virtual Host ke folder `public/`.
