# Sistem Informasi Klinik Pratama Sehati

Aplikasi manajemen klinik berbasis web — PHP native (≥ 8.0) + MySQL/MariaDB + Bootstrap 5.
Database mengikuti ERD (22 tabel). Kode dipisah menjadi **backend** dan **frontend**, dengan satu pintu masuk (`public/index.php`).

## 1. Instalasi di XAMPP

1. Salin folder `klinik-pratama-sehati` ke `htdocs` (Windows `C:\xampp\htdocs\`, macOS `/Applications/XAMPP/htdocs/`, Linux `/opt/lampp/htdocs/`).
2. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel. Pastikan PHP 8.0+ dengan ekstensi `pdo_mysql` dan `mbstring` (bawaan XAMPP) dan modul Apache `mod_rewrite` aktif (bawaan; `htdocs` harus `AllowOverride All`, juga bawaan).
3. phpMyAdmin (`http://localhost/phpmyadmin`) → tab **Import** → pilih **`database/klinik_pratama_sehati.sql`** → **Import**. Berkas ini membuat database, semua tabel (PK/FK/index), dan data awal. *Mengimpor ulang menghapus & membuat ulang semua tabel — backup dulu (`docs/BACKUP.md`).*
4. Konfigurasi: berkas **`.env`** di akar proyek sudah berisi nilai bawaan XAMPP (user `root`, tanpa password). Sesuaikan bila perlu (lihat bagian 2).
5. Buka **`http://localhost/klinik-pratama-sehati/`**.
6. Login (password semua akun awal `sehati123`, **wajib diganti saat login pertama**):

| Role | Username |
|------|----------|
| Admin | `admin` |
| Pemilik | `pemilik` |
| Dokter | `dokter.andi`, `dokter.sinta` |
| Perawat | `perawat.rina`, `perawat.deni` |
| Apoteker | `apoteker.ani` |

Karyawan **Budi** (Admin) sengaja belum punya akun; buat di menu **Pengguna**.

> **Tanpa `.htaccess`/rewrite?** Arahkan `DocumentRoot` (atau Virtual Host) ke folder **`public/`** dan set `APP_URL=http://nama-host/`. Dengan cara ini seluruh folder lain (termasuk `.env`) berada di luar jangkauan web.

## 2. Konfigurasi (`.env`)

| Variabel | Fungsi | Bawaan |
|---|---|---|
| `APP_URL` | alamat dasar aplikasi, diakhiri `/` | `http://localhost/klinik-pratama-sehati/` |
| `APP_DEBUG` | `true` menampilkan galat di layar (hanya pengembangan) | `false` |
| `APP_TIMEZONE` | zona waktu | `Asia/Jakarta` |
| `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` | koneksi database | `localhost`, `klinik_pratama_sehati`, `root`, *(kosong)* |

`.env.example` adalah templat. `.env` tidak boleh di-commit dan tidak dapat diakses lewat URL. Variabel lingkungan server yang sudah ada diutamakan atas isi `.env`. Galat PHP/DB dicatat ke `storage/logs/app.log`.

## 3. Struktur proyek

```
klinik-pratama-sehati/
├── public/                  ← document root: index.php (front controller), .htaccess, assets/{css,js,images}
├── backend/
│   ├── bootstrap.php        memuat config, helpers, models, services, middleware, router
│   ├── config/              env.php, app.php, database.php
│   ├── routes/              web.php (tabel rute), router.php
│   ├── middleware/          session.php, auth.php, role.php
│   ├── controllers/         logika halaman per role/modul (validasi, pemanggilan model/service)
│   ├── models/              akses data (query SQL) per entitas
│   ├── services/            proses bisnis & transaksi: farmasi, tagihan/pembayaran, rawat inap, notifikasi
│   └── helpers/             format, keamanan (CSRF, flash, redirect), validasi, laporan, obat
├── frontend/
│   ├── views/               HTML (PHP view): auth, admin, dokter, perawat, apoteker, pemilik, laporan, login_logs
│   ├── layouts/             header, sidebar, footer, 404, akses ditolak
│   └── components/          form_*.php, ui.php (field/tombol/badge), rme_timeline.php, laporan_filter.php
├── database/klinik_pratama_sehati.sql   ← satu file SQL utuh
├── storage/logs/            app.log
├── tests/                   lint.sh, cek_erd.py, e2e_test.py, crawl_test.py, run_all.sh
├── docs/                    BACKUP.md, MIGRASI_NATURAL_PK.md, PERBAIKAN_PEMBAYARAN.md, REFACTORING_REPORT.md, RINGKASAN_PERUBAHAN_ERD.md
├── .env, .env.example, .gitignore, .htaccess, composer.json, README.md
```

Alur permintaan: `public/index.php` → `bootstrap` → `resolveRoute()` (tabel `backend/routes/web.php`) → middleware `auth` + `role` (sesuai rute) → controller → view. URL tetap berbentuk `admin/pasien/index.php` (bentuk tanpa ekstensi, mis. `admin/pasien`, juga dikenali). Menambah halaman = membuat controller (+ view) lalu mendaftarkannya di `web.php`.

Laporan admin & pemilik (`laporan/pasien|pemeriksaan|rawat_inap|resep`) dan log login memakai satu controller/view bersama; hak akses per URL ditentukan di tabel rute.

## 4. Database & fitur

Lima tabel master memakai **Natural Primary Key** (`pasien.no_rm`, `karyawan.kode_karyawan`, `dokter.kode_karyawan`, `obat.kode_obat`, `kamar.nomor_kamar`). Untuk database lama jalankan `database/migrasi_natural_pk.sql` (cadangkan dulu); rinciannya di `docs/MIGRASI_NATURAL_PK.md`. Aturan pembayaran (BPJS Rp0, dokter terpilih, harga obat & kamar dari master): `docs/PERBAIKAN_PEMBAYARAN.md` + `database/migrasi_pembayaran.sql`.

Lihat `docs/RINGKASAN_PERUBAHAN_ERD.md` (pemetaan ERD, keputusan desain) dan `docs/REFACTORING_REPORT.md` (struktur & refactoring).
Fitur: login/logout & hak akses per role · dashboard semua role · pasien · pendaftaran & antrean · pengkajian · pemeriksaan dokter (RME, tindakan, resep) · farmasi (resep, stok, riwayat stok) · tagihan & pembayaran · rawat inap & observasi · laporan & monitoring · notifikasi · audit log & login logs · profil.

## 5. Pengujian

Prasyarat: MySQL/MariaDB + klien `mysql`, Python 3, PHP CLI. **Hanya untuk database uji** (SQL diimpor ulang).

```bash
bash tests/run_all.sh            # lint + struktur DB + alur lengkap + semua halaman (server uji di port 8080)
# atau satu per satu (server berjalan):
php -S localhost:8080 -t public public/index.php      # APP_URL=http://localhost:8080/ untuk server ini
bash tests/lint.sh                                    # sintaks PHP seluruh berkas
python3 tests/cek_erd.py                              # struktur DB == ERD
python3 tests/e2e_test.py  http://localhost:8080/     # 80 pemeriksaan alur rawat jalan/inap, farmasi, kasir, akun, CSRF, 403/404
python3 tests/crawl_test.py http://localhost:8080/ 'Sehati#2026'   # buka semua halaman tiap role, cari galat PHP/SQL
```
`e2e_test.py` mengganti password akun seed menjadi `Sehati#2026`. Jika DB uji memakai autentikasi `root` via socket, buat user DB dan isi `.env`.

## 6. Deployment

1. Buat database, impor `database/klinik_pratama_sehati.sql`.
2. Arahkan document root hosting ke `public/` (disarankan). Bila tidak bisa, upload seluruh folder; `.htaccess` akar meneruskan ke `public/`.
3. Salin `.env.example` → `.env`: `APP_URL` (HTTPS), `APP_DEBUG=false`, kredensial DB (jangan `root` tanpa password).
4. Pastikan `storage/logs/` dapat ditulis server web. Aktifkan HTTPS, ganti semua password bawaan, uji setiap role.
